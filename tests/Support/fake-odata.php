<?php

/** Small stand-in for the 1C OData service: php -S 127.0.0.1:8099 tests/Support/fake-odata.php */
$map = require __DIR__.'/../../config/dalion_objects.php';
$n = (int) (getenv('FAKE_ROWS') ?: 250);
if (($_SERVER['PHP_AUTH_USER'] ?? '') !== 'odata' || ($_SERVER['PHP_AUTH_PW'] ?? '') !== 'пароль#1') {
    http_response_code(401);
    exit;
}
$path = ltrim(substr(rawurldecode(parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH)), strlen('/odata/standard.odata')), '/');
parse_str(str_replace('+', '%2B', $_SERVER['QUERY_STRING'] ?? ''), $q);
$guid = fn ($entity, $i) => preg_replace('/^(.{8})(.{4})(.{4})(.{4})(.{12})$/', '$1-$2-$3-$4-$5', substr(md5($entity), 0, 20).sprintf('%012x', $i));
$tables = array_combine(array_column($map, 'table'), array_keys($map));
$out = function ($v) {
    header('Content-Type: application/json');
    echo json_encode(['odata.metadata' => 'x', 'value' => $v], JSON_UNESCAPED_UNICODE);
    exit;
};

if ($path === '') {
    $names = [];
    foreach ($map as $e => $m) {
        $names[] = $e;
        foreach (array_keys($m['lines'] ?? []) as $l) {
            $names[] = $e.'_'.$l;
        }
        if (in_array($m['kind'], ['period', 'balance'], true)) {
            $names[] = $e.'_RecordType';
        }
    }
    $names = [...$names, 'Catalog_Банки', 'Constant_ВалютаУчета', 'Document_УР_Меню', 'Document_УР_Меню_Блюда'];
    $out(array_map(fn ($x) => ['name' => $x, 'url' => $x], $names));
}

$count = str_ends_with($path, '/$count');
$path = $count ? substr($path, 0, -7) : $path;
$balance = str_ends_with($path, '/Balance()');
$entity = preg_replace('~(/Balance\(\)|_RecordType)$~', '', $path);
$m = $map[$entity] ?? null;
if (! $m && ! in_array($entity, ['Catalog_Банки', 'Constant_ВалютаУчета', 'Document_УР_Меню'], true)) {
    http_response_code(404);
    exit(json_encode(['odata.error' => ['code' => '8', 'message' => ['lang' => 'ru', 'value' => 'Сущность не найдена']]], JSON_UNESCAPED_UNICODE));
}
$day = fn ($i) => date('Y-m-d', strtotime('today -'.($i % 100).' days')).'T'.sprintf('%02d', 9 + $i % 12).':15:00';
$value = function ($field, $type, $i, $target) use ($guid, $tables, $day, $n) {
    if (str_ends_with($field, '_Type')) {
        return 'StandardODATA.Document_ОтчетКассовойСмены';
    }

    return match ($type) {
        'uuid' => $target ? $guid($tables[$target], ($i * 7) % $n + 1) : $guid('x', $i),
        'boolean' => $field === 'Active' || $field === 'Posted',
        'integer', 'bigInteger' => (string) $i,
        'decimal' => match (true) { str_starts_with($field, 'Себестоимость') => 60.5, str_starts_with($field, 'Сумма') => 100.25, default => 2.5 },
        'dateTime' => $day($i),
        'date' => substr($day($i), 0, 10).'T00:00:00',
        'time' => '0001-01-01T10:00:00',
        default => ['ТипЧека' => $i % 10 ? 'Продажа' : 'Возврат', 'Статус' => 'Закрыт'][$field] ?? "Значение {$i}",
    };
};
$make = function ($i) use ($m, $entity, $guid, $value) {
    if (! $m) {
        return ['Ref_Key' => $guid($entity, $i), 'Description' => "Запись {$i}", 'Date' => date('Y-m-d').'T10:00:00'];
    }
    $r = $m['kind'] === 'ref' ? ['Ref_Key' => $guid($entity, $i)] : [];
    foreach ($m['columns'] as $c => [$f, $t]) {
        $r[$f] = $value($f, $t, $i, $m['refs'][$c] ?? null);
    }
    if (isset($r['Parent_Key'])) {
        $r['Parent_Key'] = $i < 6 ? '00000000-0000-0000-0000-000000000000' : $guid($entity, $i % 5 + 1);
        $r['IsFolder'] = $i < 6;
    }
    if (isset($r['Description'])) {
        $r['Description'] = "{$m['title']} {$i}";
    }
    foreach ($m['lines'] ?? [] as $s => $l) {
        foreach ([1, 2] as $k) {
            $x = ['Ref_Key' => $r['Ref_Key'], 'LineNumber' => (string) $k];
            foreach ($l['columns'] as $c => [$f, $t]) {
                $x[$f] = $value($f, $t, $i + $k, $l['refs'][$c] ?? null);
            }
            $r[$s][] = $x;
        }
    }

    return $r;
};
$rows = array_map($make, range(1, $n));
if (preg_match_all("/guid'([^']+)'/", $q['$filter'] ?? '', $g)) {
    $rows = array_filter($rows, fn ($r) => in_array($r['Ref_Key'], $g[1], true));
} elseif (preg_match_all("/(\S+) (ge|lt) datetime'([^']+)'/u", $q['$filter'] ?? '', $f, PREG_SET_ORDER)) {
    $rows = array_filter($rows, function ($r) use ($f) {
        foreach ($f as [, $k, $op, $v]) {
            if (! ($op === 'ge' ? $r[$k] >= $v : $r[$k] < $v)) {
                return false;
            }
        }

        return true;
    });
}
if ($count) {
    exit((string) count($rows));
}
[$by, $dir] = array_pad(explode(' ', $q['$orderby'] ?? ''), 2, '');
if ($by) {
    usort($rows, fn ($a, $b) => ($a[$by] <=> $b[$by]) * ($dir === 'desc' ? -1 : 1));
}
$out(array_slice(array_values($rows), (int) ($q['$skip'] ?? 0), isset($q['$top']) ? (int) $q['$top'] : null));
