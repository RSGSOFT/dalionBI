<?php

namespace App\Services\Mcp;

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;

/** Runs one SELECT over warehouse tables inside a read-only transaction. */
class SqlGuard
{
    private const BLOCKED = '/\b(app_settings|sessions|users|password_reset_tokens|cache(_locks)?|jobs|job_batches|failed_jobs|migrations|raw_records|sync_\w+|mcp_\w+|sqlite_\w+|pragma\w*|pg_\w+|information_schema|lo_\w+|dblink\w*|set_config|current_setting|load_extension|readfile|writefile|\w+_to_xml\w*|nextval|setval|attach|into|sleep|benchmark|load_file|performance_schema|mysql|sys|(get|release|is_free|is_used)_\w*lock\w*)\b/iu';

    public function run(string $sql, int $limit): array
    {
        $sql = rtrim(trim($sql), "; \n\r\t");
        // Escapes such as E'\\'' or MySQL '\\'' would make the text below look different to the database.
        if (str_contains($sql, '\\')) {
            throw new ToolException('Запрос не должен содержать обратную косую черту.');
        }
        // Text is cut out before the checks; names in double quotes stay and may not hide a text quote.
        $bare = preg_replace_callback("/'(?:[^']|'')*'|\"(?:[^\"]|\"\")*\"/u", function ($m) {
            if ($m[0][0] === '"' && str_contains($m[0], "'")) {
                throw new ToolException('Имя в двойных кавычках не должно содержать апостроф.');
            }

            return $m[0][0] === '"' ? $m[0] : "''";
        }, $sql);
        if ($bare === null) {
            throw new ToolException('Запрос содержит неверные символы.');
        }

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
            if (in_array($driver, ['mysql', 'mariadb'], true)) {
                return $this->readOnlyMysql($query);
            }
            if ($driver !== 'pgsql') {
                throw new ToolException('Свободный SQL поддержан для MySQL, PostgreSQL и SQLite.');
            }
            DB::beginTransaction();
            try {
                DB::statement('SET TRANSACTION READ ONLY');
                DB::statement('SET LOCAL statement_timeout = 20000');

                return $query();
            } finally {
                DB::rollBack();
            }
        } catch (QueryException $e) {
            throw new ToolException('Ошибка SQL: '.mb_substr($e->getPrevious()?->getMessage() ?? $e->getMessage(), 0, 400));
        }
    }

    private function readOnlyMysql(callable $query): array
    {
        $before = DB::selectOne('select @@session.sql_mode as mode, version() as version');
        $maria = str_contains(strtolower($before->version), 'mariadb');
        $limit = fn (int $seconds) => DB::statement($maria ? "SET SESSION max_statement_time = {$seconds}" : 'SET SESSION max_execution_time = '.$seconds * 1000);
        try {
            // The same quoting rules as in the check above.
            DB::statement("SET SESSION sql_mode = 'ANSI_QUOTES,NO_BACKSLASH_ESCAPES,STRICT_TRANS_TABLES'");
            DB::statement('SET SESSION TRANSACTION READ ONLY');
            $limit(20);
            DB::beginTransaction();
            try {
                return $query();
            } finally {
                DB::rollBack();
            }
        } finally {
            $limit(0);
            DB::statement('SET SESSION TRANSACTION READ WRITE');
            DB::statement('SET SESSION sql_mode = ?', [$before->mode]);
        }
    }
}
