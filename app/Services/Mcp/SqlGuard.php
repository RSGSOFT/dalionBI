<?php

namespace App\Services\Mcp;

use Illuminate\Support\Facades\DB;

/** Runs one SELECT over warehouse tables inside a read-only transaction. */
class SqlGuard
{
    private const BLOCKED = '/\b(app_settings|sessions|users|password_reset_tokens|cache(_locks)?|jobs|job_batches|failed_jobs|migrations|raw_records|sync_\w+|mcp_\w+|sqlite_\w+|pragma\w*|pg_\w+|information_schema|lo_\w+|dblink\w*|set_config|current_setting|load_extension|readfile|writefile|\w+_to_xml\w*|nextval|setval|attach|into|sleep|benchmark|load_file|performance_schema|mysql)\b/iu';

    public function run(string $sql, int $limit): array
    {
        $sql = rtrim(trim($sql), "; \n\r\t");
        $bare = preg_replace("/'(?:[^']|'')*'/u", "''", $sql);

        if (! preg_match('/^(select|with)\b/i', $bare)) {
            throw new ToolException('Разрешён только один запрос SELECT.');
        }
        if (preg_match('~;|--|/\*|\\\\|\$|`|#|\bU&~i', $bare)) {
            throw new ToolException('Запрос не должен содержать комментарии, «;», «$» и обратную косую черту.');
        }
        if (preg_match(self::BLOCKED, $bare, $m)) {
            throw new ToolException("«{$m[0]}» недоступно. Разрешены только таблицы хранилища: cat_, doc_, reg_.");
        }

        return $this->readOnly(fn () => array_map(
            fn ($row) => (array) $row,
            DB::select("select * from ({$sql}) as warehouse_query limit ".($limit + 1)),
        ));
    }

    private function readOnly(callable $query): array
    {
        $driver = DB::getDriverName();
        try {
            if ($driver === 'sqlite') {
                DB::statement('PRAGMA query_only = ON');
                try {
                    return $query();
                } finally {
                    DB::statement('PRAGMA query_only = OFF');
                }
            }
            if ($driver !== 'pgsql') {
                throw new ToolException('Свободный SQL поддержан для PostgreSQL и SQLite.');
            }
            DB::beginTransaction();
            try {
                DB::statement('SET TRANSACTION READ ONLY');
                DB::statement('SET LOCAL statement_timeout = 20000');

                return $query();
            } finally {
                DB::rollBack();
            }
        } catch (\Illuminate\Database\QueryException $e) {
            throw new ToolException('Ошибка SQL: '.mb_substr($e->getPrevious()?->getMessage() ?? $e->getMessage(), 0, 400));
        }
    }
}
