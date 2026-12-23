<?php

namespace Tests\Feature;

use App\Http\Middleware\AdminOnly;
use App\Livewire\McpAccess;
use App\Livewire\Objects;
use App\Livewire\Schedule;
use App\Models\AppSetting;
use App\Models\Dalion\Catalog\Receipt;
use App\Models\SyncObject;
use App\Models\SyncRun;
use App\Services\Dalion\Registry;
use App\Services\Dalion\Worker;
use App\Services\Mcp\Server;
use Illuminate\Foundation\Testing\RefreshDatabase;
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
        config(['dalion.url' => 'http://1c.test/odata', 'dalion.user' => 'u', 'dalion.password' => 'p', 'dalion.retry_ms' => 0,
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
        Http::swap(new \Illuminate\Http\Client\Factory);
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

    public function test_register_movements_are_replaced_not_doubled(): void
    {
        $sum = 100;
        $this->fake(function ($url) use (&$sum) { return str_contains($url, "ge datetime'2026-12-22") ? [[
            'Period' => '2026-12-22T10:00:00', 'Recorder' => self::C, 'Recorder_Type' => 'StandardODATA.Document_ОтчетКассовойСмены',
            'LineNumber' => '1', 'Active' => true, 'Сумма' => $sum, 'Количество' => 2, 'Себестоимость' => 60, 'Номенклатура_Key' => self::A, 'Склад_Key' => self::B,
        ]] : []; });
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
        foreach (['/', '/objects/Catalog', '/schedule', '/runs', '/relations', '/mcp-access', '/settings'] as $page) {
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
        Livewire::test(Schedule::class)->call('open', 'Document')->set('scheduleType', 'interval')->set('intervalMinutes', 45)->call('save')->assertHasNoErrors();
        $this->assertSame(45, (int) $this->object('Document_Счет')->interval_minutes);
        $this->assertNotSame(45, (int) $this->object('Document_Затраты')->interval_minutes);

        $id = $this->object('Catalog_Чеки')->id;
        Livewire::test(Objects::class, ['prefix' => 'Catalog'])
            ->call('edit', $id)->set('dailyAt', '99:00')->call('save')->assertHasErrors('dailyAt')
            ->set('dailyAt', '7:15')->call('save')->assertHasNoErrors();
        $this->assertSame('07:15', $this->object('Catalog_Чеки')->daily_at);

        Livewire::test(Objects::class, ['prefix' => 'Catalog'])->set('search', 'фирм')->assertSee('cat_companies')->assertDontSee('cat_receipts')
            ->set('selected', [(string) $this->object('Catalog_Фирмы')->id])->call('bulkEnable', true);
        $this->assertTrue($this->object('Catalog_Фирмы')->enabled);
        $this->assertFalse($this->object('Catalog_Чеки')->enabled);
    }

    private function mcp(string $method, array $params = [], ?string $token = null)
    {
        return $this->postJson('/mcp', ['jsonrpc' => '2.0', 'id' => 1, 'method' => $method, 'params' => $params], $token ? ['Authorization' => "Bearer {$token}"] : []);
    }

    public function test_only_mcp_answers_from_outside(): void
    {
        $outside = [['REMOTE_ADDR' => '192.168.1.50'], ['REMOTE_ADDR' => '127.0.0.1', 'HTTP_X_FORWARDED_FOR' => '8.8.8.8']];
        AppSetting::set('mcp_enabled', '1');
        foreach ($outside as $server) {
            foreach (['/', '/login', '/up', '/mcp-access', '/mcp/x'] as $page) {
                $this->call('GET', $page, server: $server)->assertStatus(403);
            }
            $this->call('POST', '/login', ['login' => 'admin', 'password' => 'secret'], server: $server)->assertStatus(403);
            $this->call('POST', '/livewire/update', server: $server)->assertStatus(403);
            // 401 comes from the token check, so the request got through.
            $this->call('POST', '/mcp', server: $server)->assertStatus(401);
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
        $this->assertCount(8, $tools);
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

    public function test_free_sql_reads_only_the_warehouse(): void
    {
        $guard = app(\App\Services\Mcp\SqlGuard::class);
        DB::table('cat_companies')->insert(['uuid' => self::A, 'name' => 'Фирма; -- app_settings']);
        $this->assertCount(1, $guard->run("with c as (select name from cat_companies where name like '%; -- app%') select * from c;", 10));

        foreach ([
            'delete from cat_companies', 'select * from app_settings', 'select * from "mcp_tokens"', 'select 1; drop table cat_companies',
            'select * from cat_companies -- x', 'select * from sqlite_master', "select pg_read_file('x')", 'select * from SESSIONS',
            'with x as (delete from cat_companies returning *) select * from x', 'select 1) as q; delete from cat_companies',
        ] as $sql) {
            try {
                $guard->run($sql, 10);
                $this->fail("Allowed: {$sql}");
            } catch (\App\Services\Mcp\ToolException) {
                $this->assertSame(1, DB::table('cat_companies')->count());
            }
        }
    }
}
