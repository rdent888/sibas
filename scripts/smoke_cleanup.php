<?php

declare(strict_types=1);

/**
 * Menghapus data uji smoke (nasabah kode SMOKE-% beserta transaksinya).
 * Dipakai scripts/smoke.sh sebelum & sesudah pengujian.
 */

$db = new PDO('sqlite:' . __DIR__ . '/../writable/sibas.db');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$ids = $db->query("SELECT id FROM nasabah WHERE kode_nasabah LIKE 'SMOKE%'")->fetchAll(PDO::FETCH_COLUMN);
if ($ids !== []) {
    $placeholders = implode(',', array_fill(0, count($ids), '?'));

    $stmt = $db->prepare("DELETE FROM detail_setoran WHERE setoran_id IN (SELECT id FROM setoran WHERE nasabah_id IN ({$placeholders}))");
    $stmt->execute($ids);

    $stmt = $db->prepare("DELETE FROM penarikan WHERE nasabah_id IN ({$placeholders})");
    $stmt->execute($ids);

    $stmt = $db->prepare("DELETE FROM setoran WHERE nasabah_id IN ({$placeholders})");
    $stmt->execute($ids);

    $stmt = $db->prepare("DELETE FROM nasabah WHERE id IN ({$placeholders})");
    $stmt->execute($ids);
}

echo "SMOKE data siap (lama dibersihkan)\n";