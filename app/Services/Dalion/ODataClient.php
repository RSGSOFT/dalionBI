<?php

namespace App\Services\Dalion;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/** Read-only client: it only ever sends GET requests to 1C. */
class ODataClient
{
    /** How long 1C worked on the last request. */
    public int $lastMs = 0;

    private float $restUntil = 0;

    /** @return string[] names of the published objects (atom:title) */
    public function objects(): array
    {
        $body = $this->get('', ['$format' => 'json']);
        $json = json_decode($body, true);

        if (is_array($json)) {
            return array_values(array_filter(array_column($json['value'] ?? [], 'name')));
        }
        // Some publications answer with the Atom service document whatever the format.
        if (preg_match_all('~<(?:atom:)?title[^>]*>([^<]+)</(?:atom:)?title>~u', $body, $m)) {
            return array_values(array_filter($m[1], fn ($t) => str_contains($t, '_')));
        }

        throw new ODataException('1С ответила, но это не список объектов OData. Проверьте адрес в .env.');
    }

    /** @param bool $repeatSlow false when the caller asks for less after a timeout instead of repeating */
    public function rows(string $path, array $query = [], bool $repeatSlow = true): array
    {
        $json = json_decode($this->get($path, ['$format' => 'json'] + $query, $repeatSlow), true, 512, JSON_BIGINT_AS_STRING);

        if (! is_array($json) || ! array_key_exists('value', $json)) {
            throw new ODataException("1С вернула неожиданный ответ для {$path}.");
        }

        return $json['value'];
    }

    public function count(string $entity, ?string $filter = null): ?int
    {
        try {
            $value = trim($this->get($entity.'/$count', $filter ? ['$filter' => $filter] : []));
        } catch (ODataException) {
            return null;
        }

        return ctype_digit($value) ? (int) $value : null;
    }

    public static function date(\DateTimeInterface $date): string
    {
        return "datetime'".$date->format('Y-m-d\TH:i:s')."'";
    }

    private function get(string $path, array $query, bool $repeatSlow = true): string
    {
        $base = config('dalion.url');
        if (! $base) {
            throw new ODataException('В .env не задан DALION_ODATA_URL.');
        }

        $path = implode('/', array_map(
            fn ($part) => strtr(rawurlencode($part), ['%24' => '$', '%28' => '(', '%29' => ')']),
            explode('/', $path),
        ));
        $pairs = [];
        foreach ($query as $key => $value) {
            $pairs[] = $key.'='.rawurlencode((string) $value);
        }
        $url = $base.'/'.$path.($pairs ? '?'.implode('&', $pairs) : '');

        for ($try = 1; ; $try++) {
            $wait = (int) config('dalion.retry_ms', 2000) * $try;
            $this->rest();
            $started = microtime(true);
            try {
                $response = Http::withBasicAuth(config('dalion.user'), config('dalion.password'))
                    ->withOptions(['allow_redirects' => false])
                    ->connectTimeout(15)
                    ->timeout(config('dalion.timeout'))
                    ->get($url);
                $this->worked($started);
                if ($response->status() < 500 || $try >= 3) {
                    return $this->body($response);
                }
            } catch (ConnectionException $e) {
                $this->worked($started);
                // 1C may still be busy with the request that was given up, so it is repeated once, after a long wait.
                if (str_contains($e->getMessage(), 'Operation timed out')) {
                    if (! $repeatSlow || $try >= 2) {
                        throw new ODataTimeout('1С не ответила за '.config('dalion.timeout').' секунд.');
                    }
                    $wait *= 15;
                }
                if ($try >= 3) {
                    throw new ODataException('Нет связи с сервером 1С: '.$this->reason($e->getMessage()));
                }
            }
            usleep($wait * 1000);
        }
    }

    private function worked(float $started): void
    {
        $this->lastMs = (int) ((microtime(true) - $started) * 1000);
        $pause = (int) config('dalion.pause_ms');
        $this->restUntil = $pause ? microtime(true) + min(10000, max($pause, $this->lastMs)) / 1000 : 0;
    }

    /** Leaves 1C free for the shops between two requests. */
    private function rest(): void
    {
        $left = $this->restUntil - microtime(true);
        if ($left > 0) {
            usleep((int) ($left * 1_000_000));
        }
    }

    private function body(Response $response): string
    {
        $body = preg_replace('/^\xEF\xBB\xBF/', '', $response->body());

        if ($response->successful()) {
            return $body;
        }

        $detail = json_decode($body, true)['odata.error']['message']['value'] ?? null;
        if (! $detail && preg_match('~<(?:m:)?message[^>]*>([^<]+)<~u', $body, $m)) {
            $detail = $m[1];
        }

        throw new ODataException(match ($response->status()) {
            401 => '1С не приняла логин или пароль (401). Проверьте DALION_ODATA_USER и DALION_ODATA_PASSWORD.',
            403 => 'Доступ запрещён (403). У пользователя 1С нет прав или сервер закрыт по IP.',
            404 => 'Объект или адрес не найден (404). '.($detail ?? 'Возможно, объект не опубликован в OData.'),
            default => 'Ошибка 1С (HTTP '.$response->status().'). '.mb_substr((string) $detail, 0, 500),
        });
    }

    private function reason(string $message): string
    {
        return match (true) {
            str_contains($message, 'timed out') => 'превышено время ожидания.',
            str_contains($message, 'refused') => 'сервер отклонил подключение.',
            str_contains($message, 'resolve host') => 'имя сервера не найдено.',
            default => mb_substr(preg_replace('~ for https?://\S+~', '', $message), 0, 200),
        };
    }
}
