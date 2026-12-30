<?php

declare(strict_types=1);

/**
 * Baca nilai JSON dari STDIN dengan path titik.
 * Kalau hasil akhir list, cetak jumlah elemennya.
 *
 * Contoh: php scripts/json_value.php data.periode.total_setoran < body.json
 */

$keys = explode('.', (string) ($argv[1] ?? ''));
$value = json_decode(stream_get_contents(STDIN), true);

foreach ($keys as $key) {
    if (! is_array($value) || ! array_key_exists($key, $value)) {
        exit(2);
    }
    $value = $value[$key];
}

if (is_array($value)) {
    echo array_is_list($value) ? count($value) : json_encode($value), PHP_EOL;
} else {
    echo $value, PHP_EOL;
}