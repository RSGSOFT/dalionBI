<?php

namespace App\Services\Dalion;

use Illuminate\Support\Facades\DB;

/** Converts OData rows to typed rows and saves them. */
class Writer
{
    private const EMPTY_GUID = '00000000-0000-0000-0000-000000000000';

    private array $unknown = [];

    public function row(array $columns, array $source): array
    {
        $row = [];
        foreach ($columns as $column => [$field, $type]) {
            $row[$column] = $this->cast($this->pick($source, $field), $type);
        }

        return $row;
    }

    /** OData adds or drops the "_Key" suffix depending on how many types a field allows. */
    private function pick(array $source, string $field): mixed
    {
        if (array_key_exists($field, $source)) {
            return $source[$field];
        }
        $other = str_ends_with($field, '_Key') ? substr($field, 0, -4) : $field.'_Key';
        if (! array_key_exists($other, $source)) {
            $this->unknown[$field] = true;
        }

        return $source[$other] ?? null;
    }

    /** Mapped fields that 1C did not return. */
    public function unknownFields(): array
    {
        return array_keys($this->unknown);
    }

    private function cast(mixed $value, string $type): mixed
    {
        if ($value === null || $value === '' || is_array($value)) {
            return $type === 'boolean' ? false : null;
        }

        return match ($type) {
            'uuid' => $value !== self::EMPTY_GUID && preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/i', (string) $value) ? strtolower($value) : null,
            'boolean' => filter_var($value, FILTER_VALIDATE_BOOLEAN),
            'integer', 'bigInteger' => is_numeric($value) ? (int) $value : null,
            'decimal' => is_numeric($value) ? (string) $value : null,
            'dateTime' => str_starts_with((string) $value, '0001-') ? null : str_replace('T', ' ', substr((string) $value, 0, 19)),
            'date' => str_starts_with((string) $value, '0001-') ? null : substr((string) $value, 0, 10),
            'time' => substr((string) $value, 11, 8) ?: null,
            'string' => mb_substr((string) $value, 0, 255),
            default => (string) $value,
        };
    }

    /** Insert or update catalogue items and documents together with their line tables. */
    public function saveRefs(array $map, array $rows, int $loadId): void
    {
        $head = $lines = $ids = [];
        foreach ($rows as $source) {
            $uuid = strtolower($source['Ref_Key']);
            $ids[] = $uuid;
            $head[$uuid] = ['uuid' => $uuid] + $this->row($map['columns'], $source)
                + ['missing_since' => null, 'load_id' => $loadId, 'synced_at' => now()->toDateTimeString()];
            foreach ($map['lines'] ?? [] as $section => $line) {
                foreach (is_array($source[$section] ?? null) ? $source[$section] : [] as $i => $item) {
                    $lines[$section][] = ['parent_uuid' => $uuid, 'line_no' => (int) ($item['LineNumber'] ?? $i + 1)] + $this->row($line['columns'], $item);
                }
            }
        }

        DB::transaction(function () use ($map, $head, $lines, $ids) {
            foreach ($this->chunks(array_values($head)) as $chunk) {
                DB::table($map['table'])->upsert($chunk, ['uuid']);
            }
            foreach ($map['lines'] ?? [] as $section => $line) {
                foreach (array_chunk($ids, 500) as $chunk) {
                    DB::table($line['table'])->whereIn('parent_uuid', $chunk)->delete();
                }
                $this->insert($line['table'], $lines[$section] ?? []);
            }
        });
    }

    /** Replace everything that $scope selects with $rows. */
    public function replace(string $table, callable $scope, array $rows): void
    {
        DB::transaction(function () use ($table, $scope, $rows) {
            $scope(DB::table($table))->delete();
            $this->insert($table, $rows);
        });
    }

    public function saveRaw(string $entity, array $rows, int $loadId, ?string $dateField): void
    {
        $data = [];
        foreach ($rows as $row) {
            $json = json_encode($row, JSON_UNESCAPED_UNICODE);
            $key = $row['Ref_Key'] ?? sha1($json);
            $data[$key] = [
                'entity' => $entity, 'row_key' => $key, 'payload' => $json, 'load_id' => $loadId,
                'row_date' => $this->cast($dateField ? ($row[$dateField] ?? null) : null, 'dateTime'),
                'missing_since' => null, 'synced_at' => now()->toDateTimeString(),
            ];
        }
        DB::transaction(function () use ($data) {
            foreach ($this->chunks(array_values($data)) as $chunk) {
                DB::table('raw_records')->upsert($chunk, ['entity', 'row_key']);
            }
        });
    }

    private function insert(string $table, array $rows): void
    {
        foreach ($this->chunks($rows) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }

    /** Databases limit the number of bound values in one statement. */
    private function chunks(array $rows): array
    {
        return $rows ? array_chunk($rows, max(1, min(500, intdiv(30000, count($rows[0]))))) : [];
    }
}
