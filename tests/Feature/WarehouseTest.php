<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminOnly;
use App\Livewire\McpAccess;
use App\Livewire\Monitoring;
use App\Livewire\Objects;
use App\Livewire\Overview;
use App\Livewire\Schedule;
use App\Livewire\Settings;
use App\Livewire\WarehouseMap;
use App\Models\AppSetting;
use App\Models\Dalion\Catalog\Receipt;
use App\Models\SyncObject;
use App\Models\SyncRun;
use App\Services\Dalion\ODataClient;
use App\Services\Dalion\Registry;
use App\Services\Dalion\Worker;
use App\Services\Mcp\Server;
use App\Services\Mcp\SqlGuard;
use App\Services\Mcp\ToolException;
use App\Services\Mcp\Tools;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Factory;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class WarehouseTest extends TestCase
{
    use RefreshDatabase;

    private const A = '11111111-1111-1111-1111-111111111111';

    private const B = '22222222-2222-2222-2222-222222222222';

    private const C = '33333333-3333-3333-3333-333333333333';

    protected function setUp(): void
    {
        parent::setUp();
        config(['dalion.url' => 'http://1c.test/odata', 'dalion.user' => 'u', 'dalion.password' => 'p', 'dalion.retry_ms' => 0, 'dalion.pause_ms' => 0,
            'dalion.admin' => ['login' => 'admin', 'password' => 'secret'], 'dalion.history_from' => '2026-12-01']);
        Carbon::setTestNow('2026-12-23 12:00:00');
        app(Registry::class)->seed();
    }

    private function object(string $entity): SyncObject
    {
        return SyncObject::where('entity', $entity)->firstOrFail();
    }

    private function load(string $entity, ?string $mode = null): SyncRun
    {
        $run = $this->object($entity)->queueRun('manual', $mode);
        app(Worker::class)->work();

        return $run->fresh();
    }

    /** Answers with rows for the matching part of a URL. */
    private function fake(callable $answer): void
    {
        Http::swap(new Factory);
        Http::fake(function ($request) use ($answer) {
            $result = $answer(rawurldecode($request->url()));

            return is_array($result) ? Http::response(['value' => $result]) : $result;
        });
    }

    public function test_objects_are_grouped_by_the_text_before_the_first_underscore(): void
    {
        $this->fake(fn () => array_map(fn ($n) => ['name' => $n], [
            'Catalog_Чеки', 'Catalog_Чеки_Товары', 'Document_УР_Меню', 'Document_УР_Меню_Блюда', 'Constant_Валюта',
            'AccumulationRegister_Продажи', 'AccumulationRegister_Продажи_RecordType',
        ]));
        $result = app(Registry::class)->refresh();

        $this->assertSame(4, $result['total']);
        $this->assertSame(['Товары'], $this->object('Catalog_Чеки')->children);
        $this->assertSame('УР_Меню', $this->object('Document_УР_Меню')->name);
        $this->assertSame('Constant', $this->object('Constant_Валюта')->prefix);
        $this->assertTrue($this->object('AccumulationRegister_Продажи')->has_record_type);
        $this->assertFalse($this->object('Catalog_Фирмы')->published);
    }

    public function test_repeated_load_updates_and_marks_missing_without_deleting(): void
    {
        $rows = [['Ref_Key' => self::A, 'Code' => '1', 'Description' => 'Один'], ['Ref_Key' => self::B, 'Code' => '2', 'Description' => 'Два']];
        $this->fake(function ($url) use (&$rows) {
            return str_contains($url, '$count') ? Http::response((string) count($rows)) : $rows;
        });
        $this->assertSame('success', $this->load('Catalog_Фирмы')->status);

        $rows = [['Ref_Key' => self::A, 'Code' => '1', 'Description' => 'Один новый']];
        $this->load('Catalog_Фирмы');

        $this->assertSame(2, DB::table('cat_companies')->count());
        $this->assertSame('Один новый', DB::table('cat_companies')->where('uuid', self::A)->value('name'));
        $this->assertNotNull(DB::table('cat_companies')->where('uuid', self::B)->value('missing_since'));
    }

    public function test_incomplete_read_does_not_mark_missing(): void
    {
        DB::table('cat_companies')->insert(['uuid' => self::B, 'name' => 'Старая', 'load_id' => 0]);
        $this->fake(fn ($url) => str_contains($url, '$count') ? Http::response('5') : [['Ref_Key' => self::A, 'Description' => 'Один']]);
        $this->load('Catalog_Фирмы');

        $this->assertNull(DB::table('cat_companies')->where('uuid', self::B)->value('missing_since'));
    }

    public function test_failed_load_continues_from_the_saved_page(): void
    {
        $this->object('Catalog_Фирмы')->update(['page_size' => 10]);
        $broken = true;
        $this->fake(function ($url) use (&$broken) {
            if (str_contains($url, '$count')) {
                return Http::response('11');
            }
            if (str_contains($url, '$skip=10')) {
                return $broken ? Http::response('', 500) : [['Ref_Key' => self::A, 'Description' => 'Последняя']];
            }

            return array_map(fn ($i) => ['Ref_Key' => sprintf('00000000-0000-0000-0000-%012d', $i), 'Description' => "Ф{$i}"], range(1, 10));
        });
        $run = $this->load('Catalog_Фирмы');
        $this->assertSame('failed', $run->status);

        $broken = false;
        $run->update(['status' => 'queued']);
        app(Worker::class)->work();

        $this->assertSame('success', $run->fresh()->status);
        $this->assertSame(11, DB::table('cat_companies')->whereNull('missing_since')->count());
        $this->assertSame(11, (int) $run->fresh()->rows_read);
    }

    /** Does the date filter of a request include this day? */
    private function asksFor(string $url, string $day): bool
    {
        preg_match("/ ge datetime'([\d-]{10})/", $url, $from);
        preg_match("/ lt datetime'([\d-]{10})/", $url, $to);

        return ($from[1] ?? '') <= $day && $day < ($to[1] ?? '9999');
    }

    public function test_history_from_2000_does_not_ask_for_every_empty_week(): void
    {
        $this->object('AccumulationRegister_Продажи')->update(['history_from' => '2000-01-01', 'slice_days' => 7]);
        $asked = [];
        $this->fake(function ($url) use (&$asked) {
            $asked[] = $url;
            $rows = [];
            foreach (['2026-12-05', '2026-12-22'] as $i => $day) {
                if ($this->asksFor($url, $day)) {
                    $rows[] = ['Period' => $day.'T10:00:00', 'Recorder' => self::C, 'LineNumber' => (string) $i, 'Active' => true, 'Сумма' => 10];
                }
            }

            return $rows;
        });
        $this->assertSame('success', $this->load('AccumulationRegister_Продажи')->status);
        $this->assertSame(2, DB::table('reg_sales')->count());
        $this->assertCount(6, $asked); // the search and ranges of 1, 2, 4 and 7 days, then the rest
        $this->assertStringContainsString("ge datetime'2000-01-01T00:00:00' and Period lt datetime'2026-12-06", $asked[1]);
    }

    public function test_start_date_is_changed_in_settings_and_data_is_reloaded_by_month(): void
    {
        $page = Livewire::test(Settings::class)->assertSet('historyFrom', '2026-12-01');
        $page->set('historyFrom', '1999-01-01')->call('saveDate')->assertHasErrors('historyFrom');
        $page->set('historyFrom', '2027-01-01')->call('saveDate')->assertHasErrors('historyFrom');

        $sales = $this->object('AccumulationRegister_Продажи');
        $receipts = $this->object('Catalog_Чеки');
        foreach ([$sales, $receipts, $this->object('Catalog_Склады')] as $o) {
            $o->update(['enabled' => true, 'history_done_at' => now()]);
        }
        foreach (['2026-09-10', '2026-10-10', '2026-11-10'] as $day) { // September is before the new date
            DB::table('reg_sales')->insert(['period' => $day, 'active' => true, 'amount' => 1]);
        }
        DB::table('cat_receipts')->insert([['uuid' => self::A, 'close_date' => '2026-10-05', 'load_id' => 0], ['uuid' => self::B, 'close_date' => '2026-11-05', 'load_id' => 0]]);
        DB::table('cat_receipts_items')->insert(['parent_uuid' => self::B, 'line_no' => 1, 'amount' => 5]);

        $page->set('historyFrom', '2026-10-01')->call('reload')->assertHasNoErrors()->assertSee('2 видов данных');
        $this->assertSame(['reload', 'reload'], SyncRun::orderBy('id')->pluck('mode')->all());

        $down = true;
        $asked = [];
        $this->fake(function ($url) use (&$down, &$asked) {
            $receipts = str_contains($url, 'Catalog_Чеки');
            $receipts || $asked[] = $url;
            if ($down && ! $receipts && str_contains($url, "ge datetime'2026-11-01")) {
                return Http::response('', 500);
            }
            $days = $receipts ? ['2026-10-05'] : ['2026-10-20', '2026-11-20'];
            $rows = array_values(array_filter($days, fn ($d) => $this->asksFor($url, $d)));
            if (str_contains($url, '$count')) {
                return Http::response((string) count($rows));
            }

            return array_map(fn ($d) => $receipts ? ['Ref_Key' => self::A, 'ДатаЗакрытия' => $d.'T10:00:00', 'Сумма' => 7]
                : ['Period' => $d.'T10:00:00', 'Recorder' => self::C, 'LineNumber' => '1', 'Active' => true, 'Сумма' => 100], $rows);
        });
        app(Worker::class)->work();

        // 1C failed on November: October is new, November is untouched, September is kept.
        $all = fn () => DB::table('reg_sales')->orderBy('period')->get()->map(fn ($r) => substr($r->period, 0, 10).' '.(int) $r->amount)->all();
        $this->assertSame(['2026-09-10 1', '2026-10-20 100', '2026-11-10 1'], $all());
        $this->assertSame('failed', $sales->runs()->value('status'));
        $this->assertSame([self::A], DB::table('cat_receipts')->pluck('uuid')->all()); // the other one is gone from 1C
        $this->assertSame(0, DB::table('cat_receipts_items')->count());

        $down = false;
        $sales->runs()->update(['status' => 'queued']);
        app(Worker::class)->work();
        $this->assertSame(['2026-09-10 1', '2026-10-20 100', '2026-11-20 100'], $all());
        $this->assertSame('2026-10-01', $sales->fresh()->loaded_from->toDateString());
        foreach ($asked as $url) { // no request crosses the end of a month, except the open last one
            if (preg_match("/ge datetime'(\d{4}-\d\d)-\d\dT[\d:]+' and Period lt datetime'([\d-]{10})/", $url, $m)) {
                $this->assertLessThanOrEqual(Carbon::parse($m[1].'-01')->addMonth()->toDateString(), $m[2]);
            }
        }

        // A new date during a reload: the running one stops and a fresh one waits.
        $run = $sales->queueReload();
        $run->update(['status' => 'running', 'cursor' => ['from' => '2026-11-01']]);
        $next = $sales->queueReload();
        $this->assertTrue($run->fresh()->stop_requested);
        $this->assertNotSame($run->id, $next->id);

        // 1C suddenly returns nothing at all: nothing is deleted.
        SyncRun::query()->update(['status' => 'stopped']);
        $this->fake(fn ($url) => str_contains($url, '$count') ? Http::response('0') : []);
        $sales->queueReload();
        $receipts->queueReload();
        app(Worker::class)->work();
        $this->assertCount(3, $all());
        $this->assertSame(1, DB::table('cat_receipts')->count());
    }

    public function test_register_movements_are_replaced_not_doubled(): void
    {
        $sum = 100;
        $this->fake(function ($url) use (&$sum) {
            return $this->asksFor($url, '2026-12-22') ? [[
                'Period' => '2026-12-22T10:00:00', 'Recorder' => self::C, 'Recorder_Type' => 'StandardODATA.Document_ОтчетКассовойСмены',
                'LineNumber' => '1', 'Active' => true, 'Сумма' => $sum, 'Количество' => 2, 'Себестоимость' => 60, 'Номенклатура_Key' => self::A, 'Склад_Key' => self::B,
            ]] : [];
        });
        $this->object('AccumulationRegister_Продажи')->update(['slice_days' => 7]);
        $this->load('AccumulationRegister_Продажи');
        $sum = 150;
        $this->load('AccumulationRegister_Продажи', 'history');

        $this->assertSame(1, DB::table('reg_sales')->count());
        $this->assertEquals(150, DB::table('reg_sales')->value('amount'));
        $this->assertNotNull($this->object('AccumulationRegister_Продажи')->history_done_at);
        $this->assertSame('recent', $this->object('AccumulationRegister_Продажи')->defaultMode());
    }

    public function test_empty_answer_keeps_stock_already_loaded(): void
    {
        DB::table('reg_stock_balances')->insert(['snapshot_date' => '2026-12-22', 'taken_at' => now(), 'quantity' => 5]);
        $this->fake(fn () => []);

        $this->assertSame('failed', $this->load('AccumulationRegister_ОстаткиНоменклатуры')->status);
        $this->assertSame(1, DB::table('reg_stock_balances')->count());
    }

    public function test_trial_load_takes_100_and_fetches_related_records(): void
    {
        $asked = '';
        $this->fake(function ($url) use (&$asked) {
            if (str_contains($url, 'Catalog_Чеки')) {
                $asked = $url;

                return [['Ref_Key' => self::A, 'ДатаЗакрытия' => '2026-12-22T10:00:00', 'Сумма' => 10, 'Склад_Key' => self::C,
                    'Товары' => [['LineNumber' => '1', 'Номенклатура_Key' => self::B, 'Количество' => 1, 'Сумма' => 10]]]];
            }

            return match (true) {
                str_contains($url, 'Catalog_Номенклатура') => [['Ref_Key' => self::B, 'Code' => '5', 'Description' => 'Финики']],
                str_contains($url, 'Catalog_Склады') => [['Ref_Key' => self::C, 'Description' => 'Чиланзар']],
                default => [],
            };
        });
        $this->load('Catalog_Чеки', 'sample');

        $this->assertStringContainsString('$top=100', $asked);
        $this->assertStringContainsString('ДатаЗакрытия desc', $asked);
        $receipt = Receipt::with('items.product', 'warehouse')->first();
        $this->assertSame('Финики', $receipt->items[0]->product->name);
        $this->assertSame('Чиланзар', $receipt->warehouse->name);
        $this->assertNull($this->object('Catalog_Чеки')->history_done_at);
    }

    public function test_only_read_requests_are_sent_to_1c(): void
    {
        $this->fake(fn ($url) => str_contains($url, '$count') ? Http::response('0') : []);
        foreach (['Catalog_Фирмы', 'Document_Счет', 'AccumulationRegister_Продажи'] as $entity) {
            $this->load($entity);
        }
        Http::assertSentCount(count(Http::recorded(fn ($r) => $r->method() === 'GET')));
    }

    public function test_schedule_times(): void
    {
        $o = $this->object('Catalog_Фирмы');
        $o->fill(['enabled' => true, 'schedule_type' => 'daily', 'daily_at' => '02:00, 14:30']);
        $this->assertSame('2026-12-23 14:30', $o->computeNextRun()->format('Y-m-d H:i'));
        $this->assertSame('2026-12-24 02:00', $o->computeNextRun(Carbon::parse('2026-12-23 14:30'))->format('Y-m-d H:i'));
        $o->schedule_type = 'interval';
        $o->interval_minutes = 90;
        $this->assertSame('13:30', $o->computeNextRun()->format('H:i'));
        $o->schedule_type = 'manual';
        $this->assertNull($o->computeNextRun());
        $this->assertSame([], SyncObject::parseTimes('25:00'));
    }

    public function test_due_object_is_loaded_once(): void
    {
        $this->fake(fn ($url) => str_contains($url, '$count') ? Http::response('0') : []);
        $this->object('Catalog_Фирмы')->update(['enabled' => true, 'next_run_at' => now()->subMinute()]);
        app(Worker::class)->work();
        app(Worker::class)->work();

        $this->assertSame(1, SyncRun::count());
        $this->assertSame('2026-12-24 02:00', $this->object('Catalog_Фирмы')->next_run_at->format('Y-m-d H:i'));
    }

    public function test_frequent_loads_are_light_and_a_deeper_check_runs_once_a_day(): void
    {
        $sales = $this->object('AccumulationRegister_Продажи');
        $this->assertSame(['interval', 20, 'daily'], [$sales->schedule_type, (int) $sales->interval_minutes, $this->object('Catalog_Номенклатура')->schedule_type]);
        $this->assertSame('interval', $this->object('Catalog_Чеки')->schedule_type);

        $sales->update(['enabled' => true, 'history_done_at' => now()->subDays(9), 'next_run_at' => now()]);
        $asked = [];
        $this->fake(function ($url) use (&$asked) {
            $asked[] = $url;

            return [];
        });
        $modes = [];
        foreach (['12:00', '12:10', '12:20', '12:40'] as $time) {
            Carbon::setTestNow("2026-12-23 {$time}:00");
            app(Worker::class)->work();
            $modes[] = $sales->runs()->orderByDesc('id')->value('mode');
        }
        $this->assertSame(['recent', 'recent', 'quick', 'quick'], $modes);
        $this->assertSame(3, SyncRun::count());
        $this->assertStringContainsString("ge datetime'2026-12-22T00:00:00'", $asked[count($asked) - 2]);
        $this->assertStringEndsWith("ge datetime'2026-12-23T00:00:00'", $asked[count($asked) - 1]);

        Carbon::setTestNow('2026-12-24 01:50:00');
        app(Worker::class)->work();
        $this->assertSame('quick', $sales->runs()->orderByDesc('id')->value('mode'));
        Carbon::setTestNow('2026-12-24 02:10:00');
        app(Worker::class)->work();
        $this->assertSame('recent', $sales->runs()->orderByDesc('id')->value('mode'));

        Carbon::setTestNow('2026-12-29 12:00:00');
        $sales->update(['next_run_at' => null]);
        app(Worker::class)->work();
        $this->assertSame(['recent', 'recent'], SyncRun::orderBy('id')->pluck('mode')->all()); // old light loads leave the log
    }

    public function test_frequent_loads_start_from_the_newest_stored_day(): void
    {
        DB::table('cat_receipts')->insert(['uuid' => self::A, 'close_date' => '2026-12-23 09:00:00']);
        DB::table('doc_purchase_invoices')->insert([['uuid' => self::A, 'date' => '2026-12-20 18:00:00'], ['uuid' => self::B, 'date' => '2027-03-01 00:00:00']]);
        DB::table('reg_sales')->insert(['period' => '2026-12-22 10:00:00', 'active' => true]);
        $asked = [];
        $this->fake(function ($url) use (&$asked) {
            $asked[] = $url;

            return str_contains($url, '$count') ? Http::response('0') : [];
        });
        $first = function (string $entity, string $mode) use (&$asked) {
            $asked = [];
            $this->assertSame('success', $this->load($entity, $mode)->status);
            preg_match("/ge datetime'([\d-]{10})/", $asked[0], $m);

            return $m[1];
        };
        $this->assertSame('2026-12-23', $first('Catalog_Чеки', 'quick'));
        $this->assertCount(2, $asked); // the count and one page
        $this->assertSame('2026-12-20', $first('Document_ПриходнаяНакладная', 'quick')); // the future date is ignored
        $this->assertSame('2026-12-22', $first('AccumulationRegister_Продажи', 'quick'));

        // Nothing was loaded for three weeks: both kinds of load go back to the last success.
        $this->object('Catalog_Чеки')->update(['last_success_at' => '2026-12-02 15:00:00']);
        $this->assertSame('2026-12-02', $first('Catalog_Чеки', 'recent'));
        $this->object('Catalog_Чеки')->update(['last_success_at' => '2026-12-02 15:00:00']);
        $this->assertSame('2026-12-02', $first('Catalog_Чеки', 'quick'));
    }

    public function test_requests_become_smaller_when_1c_is_slow(): void
    {
        $slow = fn () => throw new ConnectionException('cURL error 28: Operation timed out after 60000 milliseconds');
        $tops = [];
        $this->fake(function ($url) use (&$tops, $slow) {
            if (str_contains($url, '$count')) {
                return Http::response('130');
            }
            preg_match('/top=(\d+)(?:.*skip=(\d+))?/', $url, $m);
            $tops[] = (int) $m[1];
            $skip = (int) ($m[2] ?? 0);

            return $m[1] > 70 ? $slow() : array_map(fn ($i) => ['Ref_Key' => sprintf('00000000-0000-0000-0000-%012d', $i), 'Description' => "Ф{$i}"],
                $skip < 130 ? range($skip + 1, min(130, $skip + $m[1])) : []);
        });
        config(['dalion.fast_ms' => 0]); // never faster, so it does not grow back
        $this->assertSame('success', $this->load('Catalog_Фирмы')->status);
        $this->assertSame([250, 125, 62, 62, 62], $tops);
        $this->assertSame(130, DB::table('cat_companies')->count());

        // Registers: no day is lost or read twice when a range is split.
        config(['dalion.fast_ms' => 2000]);
        $this->fake(function ($url) use ($slow) {
            preg_match("/ge datetime'([\d-]{10}).*?(?:lt datetime'([\d-]{10})|$)/", $url, $m);
            $days = array_filter(range(1, 23), fn ($d) => $this->asksFor($url, sprintf('2026-12-%02d', $d)));

            return str_contains($url, 'orderby') ? [['Period' => '2026-12-01T10:00:00']] : (count($days) > 2 ? $slow() : array_values(array_map(fn ($d) => ['Period' => sprintf('2026-12-%02dT10:00:00', $d),
                'Recorder' => self::C, 'LineNumber' => '1', 'Active' => true, 'Сумма' => 1], $days)));
        });
        $run = $this->load('AccumulationRegister_Продажи');
        $this->assertSame(['success', 23], [$run->status, (int) $run->rows_read]);
        $this->assertSame(23, DB::table('reg_sales')->distinct()->count('period'));

        // Slow but successful answers make the next request smaller too.
        config(['dalion.slow_ms' => 0, 'dalion.fast_ms' => -1]);
        $asked = [];
        $this->fake(function ($url) use (&$asked) {
            $asked[] = $url;

            return str_contains($url, '$count') ? Http::response('0') : [];
        });
        $this->load('AccumulationRegister_Продажи', 'recent');
        $this->assertCount(31, $asked); // one day at a time
    }

    public function test_client_rests_between_requests(): void
    {
        config(['dalion.pause_ms' => 60]);
        $this->fake(fn () => []);
        $client = app(ODataClient::class);
        $started = microtime(true);
        $client->rows('Catalog_Фирмы');
        $client->rows('Catalog_Фирмы');
        $client->rows('Catalog_Фирмы');
        $this->assertGreaterThan(0.11, microtime(true) - $started);
    }

    public function test_failed_first_load_continues_later_and_waits_longer_each_time(): void
    {
        $sales = $this->object('AccumulationRegister_Продажи');
        $sales->update(['enabled' => true, 'next_run_at' => now()]);
        $down = true;
        $this->fake(function ($url) use (&$down) {
            if (str_contains($url, 'orderby')) {
                return [['Period' => '2026-12-01T10:00:00']];
            }

            return $down && $this->asksFor($url, '2026-12-10') ? Http::response('', 500)
                : ($this->asksFor($url, '2026-12-01') ? [['Period' => '2026-12-01T10:00:00', 'Recorder' => self::C, 'LineNumber' => '1', 'Active' => true, 'Сумма' => 1]] : []);
        });
        foreach ([20, 40, 80] as $minutes) {
            app(Worker::class)->work();
            $this->assertSame($minutes, (int) round(now()->diffInMinutes($sales->fresh()->next_run_at, true)));
            Carbon::setTestNow($sales->fresh()->next_run_at);
        }
        $down = false;
        app(Worker::class)->work();
        $this->assertSame(1, SyncRun::count());
        $this->assertSame('success', $sales->runs()->value('status'));
        $this->assertSame(1, DB::table('reg_sales')->count()); // what was loaded before the failure is kept

        // Stopped by the user: the schedule does not start it again.
        $sales->update(['history_done_at' => null, 'next_run_at' => now()]);
        $sales->runs()->update(['status' => 'stopped']);
        app(Worker::class)->work();
        $this->assertSame('stopped', $sales->runs()->value('status'));
        $this->assertTrue($sales->fresh()->next_run_at->isFuture());
    }

    public function test_old_default_schedule_becomes_20_minutes(): void
    {
        $this->object('AccumulationRegister_Продажи')->update(['enabled' => true, 'interval_minutes' => 120, 'next_run_at' => now()->addHours(2)]);
        $this->object('AccumulationRegister_Закупки')->update(['interval_minutes' => 45]);
        $this->object('Catalog_Чеки')->update(['schedule_type' => 'daily', 'daily_at' => '06:00', 'interval_minutes' => 120]);
        (require database_path('migrations/2026_12_23_210000_sync_every_20_minutes.php'))->up();

        $this->assertSame(['interval', 20], [$this->object('Catalog_Чеки')->schedule_type, (int) $this->object('Catalog_Чеки')->interval_minutes]);
        $this->assertSame(45, (int) $this->object('AccumulationRegister_Закупки')->interval_minutes); // chosen by the user
        $this->assertSame('12:20', $this->object('AccumulationRegister_Продажи')->next_run_at->format('H:i'));
    }

    public function test_second_worker_waits(): void
    {
        AppSetting::set('worker_lock', 'other|'.now()->addMinutes(5)->timestamp);
        $this->assertNull(app(Worker::class)->work());
        AppSetting::set('worker_lock', 'other|'.now()->subMinute()->timestamp);
        $this->assertSame(0, app(Worker::class)->work());
    }

    public function test_login(): void
    {
        $this->get('/')->assertRedirect('/login');
        $this->post('/login', ['login' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('login');
        $this->post('/login', ['login' => 'admin', 'password' => 'secret'])->assertRedirect('/');
        foreach (['/', '/data/sales', '/monitoring', '/schedule', '/runs', '/relations', '/mcp-access', '/settings'] as $page) {
            $this->get($page)->assertOk();
        }
        config(['dalion.admin.password' => 'changed']);
        $this->get('/')->assertRedirect('/login');
    }

    public function test_empty_admin_password_blocks_login(): void
    {
        config(['dalion.admin' => ['login' => '', 'password' => '']]);
        $this->withSession(['admin' => AdminOnly::fingerprint()])->get('/')->assertRedirect('/login');
    }

    public function test_panel_actions_need_a_login(): void
    {
        $page = $this->withSession(['admin' => AdminOnly::fingerprint()])->get('/mcp-access')->getContent();
        preg_match('/wire:snapshot="([^"]+)"/', $page, $m);
        $call = ['components' => [['snapshot' => html_entity_decode($m[1], ENT_QUOTES), 'updates' => [], 'calls' => [['path' => '', 'method' => 'toggleServer', 'params' => []]]]]];

        $this->flushSession();
        $this->withHeaders(['X-Livewire' => '1'])->postJson('/livewire/update', $call)->assertRedirect('/login');
        $this->assertFalse(Server::isOn());
        $this->withSession(['admin' => AdminOnly::fingerprint()])->withHeaders(['X-Livewire' => '1'])->postJson('/livewire/update', $call)->assertOk();
        $this->assertTrue(Server::isOn());
    }

    public function test_group_and_single_schedule_change(): void
    {
        $this->object('Document_Счет')->update(['enabled' => true]);
        Livewire::test(Schedule::class)->call('open', 'sales')->set('scheduleType', 'interval')->set('intervalMinutes', 45)->call('save')->assertHasNoErrors();
        $this->assertSame(45, (int) $this->object('Document_Счет')->interval_minutes);
        $this->assertNotSame(45, (int) $this->object('Document_РасходнаяНакладная')->interval_minutes);

        $id = $this->object('Catalog_Чеки')->id;
        Livewire::test(Objects::class, ['topic' => 'sales'])
            ->call('edit', $id)->set('scheduleType', 'daily')->set('dailyAt', '99:00')->call('save')->assertHasErrors('dailyAt')
            ->set('dailyAt', '7:15')->call('save')->assertHasNoErrors();
        $this->assertSame('07:15', $this->object('Catalog_Чеки')->daily_at);

        Livewire::test(Objects::class, ['topic' => 'company'])->set('search', 'фирм')->assertSee('Ваши юридические лица')->assertDontSee('Кассиры')
            ->set('selected', [(string) $this->object('Catalog_Фирмы')->id])->call('bulkEnable', true);
        $this->assertTrue($this->object('Catalog_Фирмы')->enabled);
        $this->assertFalse($this->object('Catalog_Чеки')->enabled);
    }

    private function mcp(string $method, array $params = [], ?string $token = null)
    {
        return $this->postJson('/api/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], $token ? ['Authorization' => "Bearer {$token}"] : []);
    }

    public function test_every_mapped_object_is_explained(): void
    {
        $listed = array_merge(...array_map(fn ($t) => array_keys($t['objects']), array_values(config('dalion_topics'))));
        $this->assertEqualsCanonicalizing(array_keys(config('dalion_objects')), $listed);
        $this->assertSame(0, SyncObject::inTopic('other')->count());

        $raw = new SyncObject(['entity' => 'InformationRegister_ГрафикРаботыТО', 'name' => 'ГрафикРаботыТО']);
        $this->assertSame(['other', 'График работы то', null], [$raw->topic(), $raw->label(), $raw->about()]);
        $page = Livewire::test(Objects::class, ['topic' => 'purchases']);
        $this->assertSame('AccumulationRegister_Закупки', $page->viewData('objects')->first()->entity);

        // Changing the first day and pressing the button in the form loads from the new day.
        $prices = $this->object('InformationRegister_ЦеныНоменклатуры');
        Livewire::test(Objects::class, ['topic' => 'products'])->call('edit', $prices->id)->set('historyFrom', '2020-01-01')->call('loadHistory')->assertHasNoErrors();
        $this->assertSame('2020-01-01', $prices->fresh()->history_from->toDateString());
        $this->assertSame('history', $prices->runs()->value('mode'));
    }

    public function test_main_page_loads_reports_data_in_full(): void
    {
        $sales = $this->object('AccumulationRegister_Продажи');
        $waiting = $sales->queueRun('manual', 'sample');
        $busy = $this->object('Catalog_Склады')->queueRun('manual', 'sample');
        $busy->update(['status' => 'running']);

        Livewire::test(Overview::class)->assertSee('Загрузить полностью')->call('loadForReports');
        $this->assertSame('history', $waiting->fresh()->mode);
        $this->assertSame('sample', $busy->fresh()->mode); // a load that already runs is left alone
        $this->assertSame('full', $this->object('Catalog_Номенклатура')->runs()->value('mode'));
        $this->assertSame('snapshot', $this->object('AccumulationRegister_ОстаткиНоменклатуры')->runs()->value('mode'));
        $this->assertSame(count(SyncObject::reportObjects()), SyncObject::where('enabled', true)->count());

        SyncObject::query()->update(['history_done_at' => now()]);
        Livewire::test(Overview::class)->assertDontSee('Загрузить полностью');
    }

    public function test_warehouse_map(): void
    {
        DB::table('cat_products')->insert([['uuid' => self::A, 'name' => 'A'], ['uuid' => self::B, 'name' => 'B']]);
        DB::table('cat_receipts')->insert(['uuid' => self::A]);
        foreach ([1, 2, 3] as $line) {
            DB::table('cat_receipts_items')->insert(['parent_uuid' => self::A, 'line_no' => $line]);
        }
        $page = Livewire::test(WarehouseMap::class)->assertSee('Карта хранилища')->assertSee('Чеки: строки');
        $nodes = $page->viewData('nodes');
        $this->assertCount(count(config('dalion_objects')), $nodes);
        $this->assertSame([4, 2, 0], [$nodes['Catalog_Чеки']['rows'], $nodes['Catalog_Номенклатура']['rows'], $nodes['Catalog_Склады']['rows']]);
        $this->assertSame(['3', '6'], [$page->viewData('totals')['С данными'], $page->viewData('totals')['Записей']]);
        $pairs = array_map(fn ($l) => [$l['from'], $l['to']], $page->viewData('links'));
        $this->assertContains([$nodes['Catalog_Чеки']['id'], $nodes['Catalog_Номенклатура']['id']], $pairs); // through the receipt lines

        DB::table('cat_products')->delete();
        $this->assertSame(2, Livewire::test(WarehouseMap::class)->viewData('nodes')['Catalog_Номенклатура']['rows']); // kept for 10 minutes
        $this->assertSame(0, $page->call('refreshStats')->viewData('nodes')['Catalog_Номенклатура']['rows']);
    }

    public function test_monitoring_shows_job_states(): void
    {
        $this->assertSame(0, SyncObject::where('enabled', true)->count());
        $make = function (string $entity, ?array $run, string $next = '2026-12-24 02:00:00') {
            $object = $this->object($entity);
            $object->update(['enabled' => true, 'next_run_at' => $next]);
            $run && $object->runs()->create($run + ['mode' => 'full', 'trigger' => 'schedule', 'started_at' => now()->subHour()]);

            return $object;
        };
        $failed = $make('Catalog_Фирмы', ['status' => 'failed', 'error' => 'Нет связи с 1С']);
        $make('Catalog_Склады', ['status' => 'running', 'heartbeat_at' => now()->subMinutes(30)]);
        $make('Catalog_Номенклатура', ['status' => 'running', 'heartbeat_at' => now()]);
        $make('Catalog_Контрагенты', ['status' => 'success', 'finished_at' => now()], '2026-12-23 11:00:00');
        $good = $make('Catalog_Сотрудники', ['status' => 'success', 'finished_at' => now()]);
        $good->runs()->create(['mode' => 'sample', 'trigger' => 'manual', 'status' => 'failed']); // a trial load does not count
        $make('Catalog_ВидыОплаты', null);
        $make('Catalog_Чеки', null)->update(['schedule_type' => 'manual']);

        $page = Livewire::test(Monitoring::class)->assertSee('Нет связи с 1С')->assertSee('Планировщик не работает');
        $states = $page->viewData('jobs')->mapWithKeys(fn ($j) => [$j['object']->name => $j['state']])->all();
        $this->assertSame(['Склады' => 'stuck', 'Фирмы' => 'failed', 'Контрагенты' => 'overdue', 'Номенклатура' => 'running', 'ВидыОплаты' => 'new', 'Сотрудники' => 'success'], $states);
        $this->assertCount(3, $page->set('onlyProblems', true)->viewData('jobs'));

        $page->call('start', $failed->id);
        $this->assertSame(['queued'], $failed->runs()->pluck('status')->all());
        AppSetting::set('scheduler_seen_at', now()->toDateTimeString());
        Livewire::test(Monitoring::class)->assertSee('Планировщик работает');
    }

    public function test_only_the_api_answers_from_outside(): void
    {
        $outside = [['REMOTE_ADDR' => '192.168.1.50'], ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8']];
        AppSetting::set('mcp_enabled', '1');
        foreach ($outside as $server) {
            foreach (['/', '/login', '/up', '/mcp-access', '/mcp', '/apix/mcp'] as $page) {
                $this->call('GET', $page, server: $server)->assertStatus(403);
            }
            $this->call('POST', '/login', ['login' => 'admin', 'password' => 'secret'], server: $server)->assertStatus(403);
            $this->call('POST', '/livewire/update', server: $server)->assertStatus(403);
            // 401 comes from the token check, so the request got through.
            $this->call('POST', '/api/mcp', server: $server)->assertStatus(401);
        }
        $this->call('GET', '/login', server: ['REMOTE_ADDR' => '127.0.0.1'])->assertOk();
    }

    public function test_mcp_access_and_reports(): void
    {
        $this->mcp('tools/list')->assertStatus(403);
        AppSetting::set('mcp_enabled', '1');
        $this->mcp('tools/list')->assertStatus(401);
        $token = Livewire::test(McpAccess::class)->set('name', 'Тест')->call('create')->get('newToken');
        $this->assertDatabaseMissing('mcp_tokens', ['token_hash' => $token]);
        $this->mcp('initialize', ['protocolVersion' => '2025-03-26'], $token)->assertJsonPath('result.protocolVersion', '2025-03-26');

        $tools = $this->mcp('tools/list', [], $token)->json('result.tools');
        $this->assertCount(15, $tools);
        foreach ($tools as $tool) {
            $this->assertTrue($tool['annotations']['readOnlyHint']);
        }

        DB::table('cat_products')->insert(['uuid' => self::A, 'code' => 5, 'name' => 'Финики Меджул', 'is_folder' => false]);
        DB::table('reg_sales')->insert([
            ['period' => '2026-12-20 10:00:00', 'active' => true, 'product_uuid' => self::A, 'quantity' => 3, 'amount' => 300, 'cost' => 200, 'discount_amount' => 0],
            ['period' => '2026-12-21 10:00:00', 'active' => true, 'product_uuid' => self::A, 'quantity' => -1, 'amount' => -100, 'cost' => -60, 'discount_amount' => 0],
            ['period' => '2026-12-22 00:00:00', 'active' => true, 'product_uuid' => self::A, 'quantity' => 9, 'amount' => 999, 'cost' => 1, 'discount_amount' => 0],
        ]);
        $answer = json_decode($this->mcp('tools/call', ['name' => 'sales_report', 'arguments' => ['date_from' => '2026-12-20', 'date_to' => '2026-12-21', 'group_by' => 'product']], $token)->json('result.content.0.text'), true);
        $this->assertSame('Финики Меджул', $answer['rows'][0]['product']);
        $this->assertEquals(200, $answer['rows'][0]['revenue']);
        $this->assertEquals(60, $answer['rows'][0]['profit']);
        $this->assertEquals(30, $answer['rows'][0]['margin_percent']);
        $this->assertArrayHasKey('note', $answer);

        $found = json_decode($this->mcp('tools/call', ['name' => 'find_products', 'arguments' => ['search' => 'меджул']], $token)->json('result.content.0.text'), true);
        $this->assertCount(1, $found['rows']);

        AppSetting::set('mcp_tool_run_select', '0');
        $this->mcp('tools/call', ['name' => 'run_select', 'arguments' => ['sql' => 'select 1']], $token)->assertJsonPath('result.isError', true);
        DB::table('mcp_tokens')->update(['revoked_at' => now()]);
        $this->mcp('ping', [], $token)->assertStatus(401);
    }

    private function sale(string $day, string $product, float $quantity, float $amount, float $cost, ?string $warehouse = null): void
    {
        DB::table('reg_sales')->insert(['period' => $day.' 10:00:00', 'active' => true, 'product_uuid' => $product, 'warehouse_uuid' => $warehouse,
            'quantity' => $quantity, 'amount' => $amount, 'cost' => $cost, 'discount_amount' => 0]);
    }

    private function tool(string $name, array $args = []): array
    {
        return json_decode(json_encode(app(Tools::class)->call($name, $args)), true);
    }

    public function test_compare_periods_explains_the_change(): void
    {
        DB::table('cat_products')->insert([['uuid' => self::A, 'name' => 'A'], ['uuid' => self::B, 'name' => 'B'], ['uuid' => self::C, 'name' => 'C']]);
        $this->sale('2026-10-31', self::A, 100, 9999, 1); // outside both periods
        $this->sale('2026-11-30', self::A, 10, 100, 60);
        $this->sale('2026-11-05', self::B, 1, 50, 30);
        $this->sale('2026-12-01', self::A, 12, 144, 84);
        $this->sale('2026-12-31', self::C, 1, 20, 5);

        $args = ['date_from' => '2026-12-01', 'date_to' => '2026-12-31', 'compare_with' => 'previous_month'];
        $answer = $this->tool('compare_periods', $args);
        $this->assertSame(['date_from' => '2026-11-01', 'date_to' => '2026-11-30'], $answer['summary']['previous']);
        $row = $answer['rows'][0];
        foreach (['revenue' => 164, 'revenue_before' => 150, 'revenue_change' => 14, 'volume_effect' => 20, 'price_effect' => 24, 'new_products' => 20,
            'lost_products' => -50, 'other_effect' => 0, 'unit_cost_effect' => -12, 'profit_change' => 15] as $key => $value) {
            $this->assertEquals($value, $row[$key], $key);
        }
        $this->assertSame(['B', 'A', 'C'], array_column($this->tool('compare_periods', $args + ['group_by' => 'product'])['rows'], 'product'));
        // Test history starts on 1 December, so November is flagged.
        $this->assertStringContainsString('2026-11-01', $answer['note']);

        $answer = $this->tool('compare_periods', ['date_from' => '2026-12-11', 'date_to' => '2026-12-20']);
        $this->assertSame(['date_from' => '2026-12-01', 'date_to' => '2026-12-10'], $answer['summary']['previous']);
        $this->assertNull($this->tool('compare_periods', ['date_from' => '2025-01-01', 'date_to' => '2025-01-02'])['rows'][0]['revenue'] ?? null);

        $this->expectException(ToolException::class);
        $this->tool('compare_periods', ['date_from' => '2026-10-01', 'date_to' => '2026-12-15', 'compare_with' => 'previous_month']);
    }

    public function test_stock_health_statuses(): void
    {
        $ids = [];
        foreach (['soon', 'dead', 'much', 'gone', 'minus', 'fine', 'work', 'old'] as $i => $name) {
            $ids[$name] = sprintf('%08d-0000-0000-0000-000000000000', $i + 1);
            DB::table('cat_products')->insert(['uuid' => $ids[$name], 'name' => $name, 'service' => $name === 'work', 'is_archived' => $name === 'old']);
        }
        DB::table('cat_warehouses')->insert([['uuid' => self::A, 'name' => 'Центр'], ['uuid' => self::B, 'name' => 'Рынок']]);
        foreach (['soon' => 5, 'dead' => 4, 'much' => 1000, 'minus' => -2, 'fine' => 30] as $name => $quantity) {
            DB::table('reg_stock_balances')->insert(['snapshot_date' => '2026-12-23', 'taken_at' => '2026-12-23 08:00:00', 'product_uuid' => $ids[$name], 'warehouse_uuid' => self::A, 'quantity' => $quantity]);
        }
        DB::table('reg_stock_balances')->insert(['snapshot_date' => '2026-12-22', 'taken_at' => '2026-12-22 08:00:00', 'product_uuid' => $ids['soon'], 'warehouse_uuid' => self::A, 'quantity' => 777]);
        foreach (['soon', 'much', 'gone', 'fine', 'work', 'old'] as $name) {
            $this->sale('2026-12-10', $ids[$name], 30, 300, 150, self::A);
        }
        $this->sale('2026-12-23', $ids['soon'], 500, 5000, 2500, self::A); // unfinished snapshot day
        DB::table('reg_purchases')->insert(['period' => '2026-12-05 00:00:00', 'active' => true, 'product_uuid' => $ids['dead'], 'quantity' => 10, 'cost' => 70]);

        $answer = $this->tool('stock_health');
        $rows = array_column($answer['rows'], null, 'product');
        $this->assertSame(['minus' => 'negative', 'gone' => 'out_of_stock', 'soon' => 'runs_out', 'dead' => 'no_sales', 'much' => 'overstock', 'fine' => 'ok'], array_map(fn ($r) => $r['status'], $rows));
        $this->assertEquals(5, $rows['soon']['days_left']);
        $this->assertEquals(25, $rows['soon']['stock_value']);
        $this->assertEquals(28, $rows['dead']['stock_value']);
        $this->assertSame('2026-12-05', $rows['dead']['last_purchase']);

        $only = $this->tool('stock_health', ['status' => 'no_sales', 'group_by' => 'product_warehouse', 'warehouse' => 'центр']);
        $this->assertCount(1, $only['rows']);
        $this->assertSame('Центр', $only['rows'][0]['warehouse']);
        $this->assertSame(1, $only['summary']['statuses']['overstock']['positions']);
        $this->assertSame([], $this->tool('stock_health', ['warehouse' => 'Рынок'])['rows']);
    }

    public function test_abc_xyz_classes(): void
    {
        DB::table('cat_products')->insert([['uuid' => self::A, 'name' => 'A'], ['uuid' => self::B, 'name' => 'B'], ['uuid' => self::C, 'name' => 'C']]);
        foreach (['2026-12-01', '2026-12-08', '2026-12-15', '2026-12-22'] as $day) {
            $this->sale($day, self::A, 10, 300, 100);
        }
        $this->sale('2026-12-01', self::B, 6, 250, 100);
        $this->sale('2026-12-08', self::C, 1, 10, 40);
        $this->sale('2026-12-29', self::A, 99, 0, 0); // incomplete fifth week

        $args = ['date_from' => '2026-12-01', 'date_to' => '2026-12-29'];
        $answer = $this->tool('abc_xyz', $args);
        $this->assertSame(['A' => 'AX', 'B' => 'BZ', 'C' => 'CZ'], array_column($answer['rows'], 'class', 'product'));
        $this->assertEquals(0, $answer['rows'][0]['variation']);
        $this->assertEquals(1.732, $answer['rows'][1]['variation']);
        $this->assertEquals(['products' => 1, 'revenue' => 10, 'profit' => -30], $answer['summary']['classes']['CZ']);
        $this->assertSame(['B', 'C'], array_column($this->tool('abc_xyz', $args + ['class' => 'z'])['rows'], 'product'));
        $this->assertSame('A', $this->tool('abc_xyz', ['date_from' => '2026-12-01', 'date_to' => '2026-12-10'])['rows'][0]['class']);
    }

    public function test_named_periods_and_what_they_are_compared_with(): void
    {
        $expected = [ // today is Wednesday, 23 December 2026
            'today' => ['2026-12-23', '2026-12-23', '2026-12-16', '2026-12-16'],
            'this_week' => ['2026-12-21', '2026-12-23', '2026-12-14', '2026-12-16'],
            'last_week' => ['2026-12-14', '2026-12-20', '2026-12-07', '2026-12-13'],
            'this_month' => ['2026-12-01', '2026-12-23', '2026-11-01', '2026-11-23'],
            'last_month' => ['2026-11-01', '2026-11-30', '2026-10-01', '2026-10-31'],
            'this_quarter' => ['2026-10-01', '2026-12-23', '2026-07-01', '2026-09-23'],
            'last_quarter' => ['2026-07-01', '2026-09-30', '2026-04-01', '2026-06-30'],
            'this_year' => ['2026-01-01', '2026-12-23', '2025-01-01', '2025-12-23'],
            'last_30_days' => ['2026-11-23', '2026-12-22', '2026-10-24', '2026-11-22'],
        ];
        foreach ($expected as $name => $days) {
            $s = $this->tool('compare_periods', ['period' => $name])['summary'];
            $this->assertSame($days, [...array_values($s['current']), ...array_values($s['previous'])], $name);
        }
        $answer = $this->tool('sales_report', ['period' => 'last_month']);
        $this->assertSame('2026-11-30', $answer['summary']['period']['date_to']);
        $this->assertStringContainsString('Предложения', $answer['report_ending']);
        $this->assertArrayNotHasKey('report_ending', $this->tool('list_tables'));
    }

    public function test_receipts_and_baskets(): void
    {
        DB::table('cat_products')->insert([['uuid' => self::A, 'name' => 'Чай'], ['uuid' => self::B, 'name' => 'Сахар'], ['uuid' => self::C, 'name' => 'Соль']]);
        DB::table('cat_warehouses')->insert(['uuid' => self::A, 'name' => 'Центр']);
        $receipt = function (int $n, string $date, array $lines, string $type = 'Продажа') {
            $uuid = sprintf('%08d-0000-0000-0000-000000000000', $n);
            DB::table('cat_receipts')->insert(['uuid' => $uuid, 'close_date' => $date, 'check_type' => $type, 'status' => 'Закрыт', 'warehouse_uuid' => self::A, 'amount' => array_sum(array_column($lines, 2))]);
            foreach ($lines as $i => [$product, $quantity, $amount, $storno]) {
                DB::table('cat_receipts_items')->insert(['parent_uuid' => $uuid, 'line_no' => $i + 1, 'product_uuid' => $product, 'quantity' => $quantity, 'amount' => $amount, 'storno' => $storno]);
            }
        };
        $receipt(1, '2026-12-21 10:05:00', [[self::A, 1, 10, false], [self::B, 2, 10, false]]);
        $receipt(2, '2026-12-21 10:30:00', [[self::A, 1, 10, false], [self::B, 1, 5, false], [self::C, 1, 3, true]]); // voided line
        $receipt(3, '2026-12-22 18:00:00', [[self::A, 3, 30, false], [self::C, 1, 3, false], [self::C, -1, -3, false]]); // reversed line
        $receipt(4, '2026-12-22 18:10:00', [[self::A, 1, 10, false]], 'Возврат');

        $total = $this->tool('receipts_report', ['period' => 'this_month'])['rows'][0];
        $this->assertEquals([3, 1, 1.67, 2.67], [$total['receipts'], $total['return_receipts'], $total['products_per_receipt'], $total['units_per_receipt']]);
        $hours = $this->tool('receipts_report', ['period' => 'this_month', 'group_by' => 'warehouse_hour', 'warehouse' => 'центр'])['rows'];
        $this->assertEqualsCanonicalizing([['Центр', 10, 2, 2], ['Центр', 18, 1, 1]], array_map(fn ($r) => [$r['warehouse'], (int) $r['hour'], $r['receipts'], $r['products_per_receipt']], $hours));
        foreach (['day' => ['2026-12-21', '2026-12-22'], 'month' => ['2026-12'], 'hour' => ['10', '18']] as $by => $values) {
            $this->assertSame($values, array_map('strval', array_column($this->tool('receipts_report', ['period' => 'this_month', 'group_by' => $by])['rows'], $by)));
        }
        $this->assertSame(['Понедельник', 'Вторник'], array_column($this->tool('receipts_report', ['period' => 'this_month', 'group_by' => 'weekday'])['rows'], 'weekday'));

        $answer = $this->tool('basket_report', ['period' => 'this_month']);
        $this->assertSame(['Чай' => 3, 'Сахар' => 2], array_column($answer['rows'], 'receipts', 'product'));
        $pairs = $this->tool('basket_report', ['period' => 'this_month', 'mode' => 'pairs', 'product' => 'сахар'])['rows'];
        $this->assertCount(1, $pairs);
        $this->assertEquals(['Сахар', 'Чай', 2, 100, 1], [$pairs[0]['product'], $pairs[0]['bought_with'], $pairs[0]['receipts_together'], $pairs[0]['percent_of_product_receipts'], $pairs[0]['lift']]);
    }

    public function test_supplier_report(): void
    {
        [$x, $y, $buyer] = ['aaaaaaaa-0000-0000-0000-000000000000', 'bbbbbbbb-0000-0000-0000-000000000000', 'cccccccc-0000-0000-0000-000000000000'];
        DB::table('cat_counterparties')->insert([['uuid' => $x, 'name' => 'Икс'], ['uuid' => $y, 'name' => 'Игрек'], ['uuid' => $buyer, 'name' => 'Покупатель']]);
        DB::table('cat_contracts')->insert([['uuid' => $x, 'owner_uuid' => $x, 'contract_type' => 'СПоставщиком'], ['uuid' => $y, 'owner_uuid' => $y, 'contract_type' => 'СПоставщиком'], ['uuid' => $buyer, 'owner_uuid' => $buyer, 'contract_type' => 'СПокупателем']]);
        DB::table('cat_products')->insert([['uuid' => self::A, 'name' => 'Чай', 'main_supplier_uuid' => $y], ['uuid' => self::B, 'name' => 'Кофе', 'main_supplier_uuid' => null]]);
        $buy = fn ($day, $contract, $quantity, $cost, $document = null) => DB::table('reg_purchases')->insert(['period' => $day, 'active' => true, 'product_uuid' => self::A, 'contract_uuid' => $contract, 'quantity' => $quantity, 'cost' => $cost, 'incoming_document_uuid' => $document]);
        $buy('2026-11-05', $x, 10, 100);
        $buy('2026-12-05', $x, 3, 40, self::C);
        $buy('2026-12-06', $x, -1, -10);
        $buy('2026-12-07', $y, 1, 15);
        $buy('2026-12-07', $buyer, 5, 50);
        $sell = fn ($product, $amount, $document) => DB::table('reg_sales')->insert(['period' => '2026-12-10', 'active' => true, 'product_uuid' => $product, 'quantity' => 1, 'amount' => $amount, 'cost' => 10, 'incoming_document_uuid' => $document]);
        $sell(self::A, 30, self::C); // the document leads to the first supplier
        $sell(self::A, 15, null);    // only the product card is left
        $sell(self::B, 12, null);

        $answer = $this->tool('supplier_report', ['period' => 'this_month']);
        $rows = array_column($answer['rows'], null, 'supplier');
        $this->assertSame(['Икс', 'Игрек', 'Поставщик не определён'], array_keys($rows));
        $this->assertEquals([40, 100, 10, 33.33, 1, 30, 20, 0], array_values(array_intersect_key($rows['Икс'], array_flip(['purchased', 'purchased_before', 'returned', 'purchase_price_change_percent', 'products_dearer', 'revenue', 'profit', 'estimated_percent']))));
        $this->assertEquals([5, 100], [$rows['Игрек']['profit'], $rows['Игрек']['estimated_percent']]);

        $prices = $this->tool('supplier_report', ['period' => 'this_month', 'product' => 'чай'])['rows'];
        $this->assertEquals([['Икс', 13.33, 0], ['Игрек', 15, 12.5]], array_map(fn ($r) => [$r['supplier'], $r['average_price'], $r['above_best_percent']], $prices));
    }

    public function test_catalog_and_price_reports(): void
    {
        [$retail, $second, $purchase] = ['aaaaaaaa-0000-0000-0000-000000000000', 'bbbbbbbb-0000-0000-0000-000000000000', 'cccccccc-0000-0000-0000-000000000000'];
        $folder = 'dddddddd-0000-0000-0000-000000000000';
        DB::table('cat_products')->insert([
            ['uuid' => self::A, 'name' => 'Чай  чёрный', 'parent_uuid' => $folder, 'main_supplier_uuid' => $folder, 'is_archived' => false],
            ['uuid' => self::B, 'name' => 'чай чёрный', 'parent_uuid' => null, 'main_supplier_uuid' => null, 'is_archived' => false],
            ['uuid' => self::C, 'name' => 'Старый', 'parent_uuid' => null, 'main_supplier_uuid' => null, 'is_archived' => true],
        ]);
        foreach ([self::A, self::B] as $uuid) {
            DB::table('reg_barcodes')->insert(['product_uuid' => $uuid, 'barcode' => '460', 'not_used' => false]);
        }
        DB::table('reg_stock_balances')->insert(['snapshot_date' => '2026-12-23', 'taken_at' => '2026-12-23', 'product_uuid' => self::C, 'quantity' => 4]);

        $this->assertNull($this->tool('catalog_report')['summary']['problems']['no_barcode']); // barcodes are not loaded
        SyncObject::query()->update(['history_done_at' => now()]);
        $answer = $this->tool('catalog_report');
        $this->assertEquals(['no_folder' => 1, 'no_supplier' => 1, 'no_barcode' => 0, 'no_price' => 2, 'duplicate_name' => 2, 'duplicate_barcode' => 2, 'archived_with_stock' => 1], $answer['summary']['problems']);
        $this->assertSame('Старый', $answer['rows'][0]['product']);
        $this->assertCount(1, $this->tool('catalog_report', ['problem' => 'no_supplier'])['rows']);

        DB::table('cat_price_categories')->insert([['uuid' => $retail, 'name' => 'Розница'], ['uuid' => $second, 'name' => 'Рынок'], ['uuid' => $purchase, 'name' => 'Закупка']]);
        DB::table('cat_stores')->insert(['uuid' => self::A, 'name' => 'Магазин', 'purchase_price_category_uuid' => $purchase]);
        DB::table('cat_warehouses')->insert(['uuid' => self::A, 'name' => 'Центр']);
        DB::table('reg_warehouse_price_categories')->insert([['period' => '2026-01-01', 'warehouse_uuid' => self::A, 'price_category_uuid' => $second], ['period' => '2026-02-01', 'warehouse_uuid' => self::A, 'price_category_uuid' => $retail]]);
        $price = fn ($product, $category, $day, $value) => DB::table('reg_prices')->insert(['product_uuid' => $product, 'price_category_uuid' => $category, 'period' => $day, 'price' => $value, 'active' => true]);
        $price(self::A, $retail, '2026-11-01', 20);
        $price(self::A, $retail, '2026-12-01', 14);
        $price(self::A, $retail, '2027-01-01', 99); // not in force yet
        $price(self::A, $second, '2026-03-01', 15);
        $price(self::A, $purchase, '2026-12-01', 1);
        $price(self::B, $retail, '2026-12-01', 50);
        DB::table('reg_purchases')->insert(['period' => '2026-12-01', 'active' => true, 'product_uuid' => self::A, 'quantity' => 2, 'cost' => 29]);

        $rows = $this->tool('price_report', ['view' => 'below_cost'])['rows'];
        $this->assertCount(1, $rows);
        $this->assertEquals(['Розница', ['Центр'], 14, 20, 14.5, -3.45], [$rows[0]['price_category'], $rows[0]['warehouses'], $rows[0]['price'], $rows[0]['previous_price'], $rows[0]['unit_cost'], $rows[0]['markup_percent']]);
        $stale = $this->tool('price_report', ['view' => 'stale']);
        $this->assertSame(['low_markup', 'stale'], $stale['rows'][0]['problems']);
        $this->assertSame(1, $stale['summary']['price_categories']['Розница']['no_cost']);
        $different = $this->tool('price_report', ['view' => 'different_prices'])['rows'];
        $this->assertCount(1, $different);
        $this->assertEquals(7.14, $different[0]['difference_percent']);
    }

    public function test_free_sql_reads_only_the_warehouse(): void
    {
        $guard = app(SqlGuard::class);
        DB::table('cat_companies')->insert(['uuid' => self::A, 'name' => 'Фирма; -- app_settings']);
        $this->assertSame([['Имя' => 1]], array_map(fn ($r) => array_map('intval', $r), $guard->run('select count(*) as "Имя" from cat_companies', 10)));
        $this->assertCount(1, $guard->run("with c as (select name from cat_companies where name like '%; -- app%') select * from c;", 10));

        foreach ([
            'delete from cat_companies', 'select * from app_settings', 'select * from "mcp_tokens"', 'select 1; drop table cat_companies',
            'select * from cat_companies -- x', 'select * from sqlite_master', "select pg_read_file('x')", 'select * from SESSIONS',
            'with x as (delete from cat_companies returning *) select * from x', 'select 1) as q; delete from cat_companies',
            // quotes that would hide a table from the check
            "select 1 as \"'\", (select max(value) from app_settings) as \"'\"", "select E'\\'', (select max(value) from app_settings), ''",
            "select '\\'', (select max(token_hash) from mcp_tokens), ''", 'select "value" from "app_settings"', "select get_lock('a', 1)",
        ] as $sql) {
            try {
                $guard->run($sql, 10);
                $this->fail("Allowed: {$sql}");
            } catch (ToolException) {
                $this->assertSame(1, DB::table('cat_companies')->count());
            }
        }
    }
}
