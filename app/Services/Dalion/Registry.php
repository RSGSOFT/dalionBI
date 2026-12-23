<?php

namespace App\Services\Dalion;

use App\Models\AppSetting;
use App\Models\SyncObject;

/** Keeps sync_objects in step with the table map and with the list published by 1C. */
class Registry
{
    public function __construct(private ODataClient $client) {}

    public function seed(): void
    {
        $known = SyncObject::pluck('entity')->flip();

        foreach (config('dalion_objects') as $entity => $map) {
            if (! $known->has($entity)) {
                $this->create($entity, $map['kind'], $map['title'], $map['table']);
            }
        }
    }

    /** @return array{total:int,new:int,missing:int} */
    public function refresh(): array
    {
        $this->seed();
        $names = $this->client->objects();
        if (! $names) {
            throw new ODataException('В OData не опубликован ни один объект. Состав задаётся обработкой НастройкаOData.epf.');
        }

        [$objects, $children] = $this->split($names);
        $known = SyncObject::all()->keyBy('entity');
        $new = 0;

        foreach ($objects as $entity) {
            $kids = $children[$entity] ?? [];
            $record = in_array($entity.'_RecordType', $kids, true);
            $object = $known[$entity] ?? null;
            if (! $object) {
                $object = $this->create($entity, $this->guessKind($entity, $record));
                $new++;
            }
            $object->update([
                'published' => true,
                'has_record_type' => $record,
                'children' => array_values(array_map(
                    fn ($k) => mb_substr($k, mb_strlen($entity) + 1),
                    array_filter($kids, fn ($k) => $k !== $entity.'_RecordType'),
                )),
            ]);
        }

        SyncObject::whereNotIn('entity', $objects)->update(['published' => false]);
        AppSetting::set('objects_refreshed_at', now()->toDateTimeString());

        return [
            'total' => count($objects),
            'new' => $new,
            'missing' => SyncObject::where('published', false)->whereIn('entity', array_keys(config('dalion_objects')))->count(),
        ];
    }

    /** Line tables such as Catalog_Чеки_Товары belong to their parent. */
    private function split(array $names): array
    {
        $set = array_flip($names);
        $map = config('dalion_objects');
        $objects = $children = [];

        foreach (array_unique($names) as $name) {
            $parent = null;
            if (! isset($map[$name])) {
                $probe = $name;
                while (($pos = mb_strrpos($probe, '_')) !== false) {
                    $probe = mb_substr($probe, 0, $pos);
                    if (isset($set[$probe])) {
                        $parent = $probe;
                    }
                }
            }
            $parent ? $children[$parent][] = $name : $objects[] = $name;
        }

        return [$objects, $children];
    }

    private function guessKind(string $entity, bool $recordType): string
    {
        return match (true) {
            str_starts_with($entity, 'Catalog_'), str_starts_with($entity, 'Document_') => 'ref',
            $recordType => 'period',
            default => 'full',
        };
    }

    private function create(string $entity, string $kind, ?string $title = null, ?string $table = null): SyncObject
    {
        [$prefix, $name] = array_pad(explode('_', $entity, 2), 2, '');
        // Data with dates is loaded often in small parts; what 1C can only give whole is loaded at night.
        $daily = ($prefix === 'Catalog' && $entity !== 'Catalog_Чеки') || in_array($kind, ['balance', 'full'], true);

        return SyncObject::create([
            'entity' => $entity,
            'prefix' => $prefix,
            'name' => $name,
            'title' => $title,
            'table_name' => $table,
            'kind' => $kind,
            'schedule_type' => $daily ? 'daily' : 'interval',
            'interval_minutes' => 20,
            'daily_at' => '02:00',
            'recent_days' => $entity === 'Catalog_Чеки' ? 7 : 30,
            'page_size' => $entity === 'Catalog_Чеки' ? 500 : 1000,
        ]);
    }
}
