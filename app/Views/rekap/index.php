<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Rekap &amp; Laporan</h1>
        <p class="muted">Semua angka dihitung dari setoran, detail setoran, dan penarikan.</p>
    </div>
</div>

<form method="get" action="<?= base_url('rekap') ?>" class="card" style="margin-bottom:16px;">
    <div class="row" style="margin:0;">
        <div class="field" style="margin:0;">
            <label for="bulan">Bulan</label>
            <select id="bulan" name="bulan">
                <option value="">— Semua periode —</option>
                <?php foreach ($bulanPilihan as $b): ?>
                    <option value="<?= esc($b) ?>" <?= $filter['bulan'] === $b ? 'selected' : '' ?>><?= esc(bulan_label($b)) ?></option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="margin:0;">
            <label for="nasabah_id">Nasabah</label>
            <select id="nasabah_id" name="nasabah_id">
                <option value="">— Semua nasabah —</option>
                <?php foreach ($pilihanNasabah as $n): ?>
                    <option value="<?= (int) $n['id'] ?>" <?= $filter['nasabah_id'] === (int) $n['id'] ? 'selected' : '' ?>>
                        <?= esc($n['kode_nasabah']) ?> — <?= esc($n['nama']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="margin:0;">
            <label for="jenis_sampah_id">Jenis sampah</label>
            <select id="jenis_sampah_id" name="jenis_sampah_id">
                <option value="">— Semua jenis —</option>
                <?php foreach ($pilihanJenis as $j): ?>
                    <option value="<?= (int) $j['id'] ?>" <?= $filter['jenis_sampah_id'] === (int) $j['id'] ? 'selected' : '' ?>>
                        <?= esc($j['nama_jenis']) ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field" style="justify-content:flex-end; margin:0;">
            <button class="btn primary" type="submit">Terapkan Filter</button>
        </div>
    </div>
</form>

<section class="grid cards">
    <div class="card">
        <span class="label">Total setoran periode</span>
        <strong class="big"><?= rp($periode['total_setoran']) ?></strong>
        <span class="muted"><?= number_format($periode['jumlah_setoran'], 0, ',', '.') ?> transaksi</span>
    </div>
    <div class="card">
        <span class="label">Total penarikan periode</span>
        <strong class="big"><?= rp($periode['total_penarikan']) ?></strong>
        <span class="muted"><?= number_format($periode['jumlah_penarikan'], 0, ',', '.') ?> transaksi</span>
    </div>
    <div class="card">
        <span class="label">Selisih periode</span>
        <strong class="big"><?= rp($periode['selisih']) ?></strong>
        <span class="muted">Setoran − penarikan</span>
    </div>
    <div class="card">
        <span class="label">Saldo terkini (semua waktu)</span>
        <strong class="big"><?= rp($saldo_terkini) ?></strong>
        <span class="muted">Seluruh nasabah</span>
    </div>
</section>

<?php if ($filter['jenis_sampah_id'] !== null): ?>
    <div class="alert warn">Filter jenis hanya memengaruhi rincian per jenis; total periode tetap untuk seluruh jenis.</div>
<?php endif; ?>

<div class="card">
    <h2>Per jenis sampah</h2>
    <?php if ($per_jenis === []): ?>
        <p class="muted">Tidak ada data pada filter ini.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Jenis</th><th class="num">Berat</th><th class="num">Nilai</th></tr>
            </thead>
            <tbody>
            <?php foreach ($per_jenis as $j): ?>
                <tr>
                    <td><?= esc($j['nama_jenis']) ?> <span class="muted">(<?= esc($j['satuan']) ?>)</span></td>
                    <td class="num"><?= berat($j['berat_kg']) ?></td>
                    <td class="num"><?= rp($j['nilai']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>

<div class="card">
    <h2>Per nasabah</h2>
    <p class="muted">Kolom periode memakai filter bulan/nasabah; saldo terkini adalah saldo semua waktu.</p>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th><th>Nama</th>
                    <th class="num">Setoran periode</th><th class="num">Jumlah</th>
                    <th class="num">Penarikan periode</th><th class="num">Saldo terkini</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($per_nasabah as $n): ?>
                <tr>
                    <td><?= esc($n['kode_nasabah']) ?></td>
                    <td><?= esc($n['nama']) ?></td>
                    <td class="num"><?= rp($n['total_setoran']) ?></td>
                    <td class="num"><?= number_format($n['jumlah_setoran'], 0, ',', '.') ?></td>
                    <td class="num"><?= rp($n['total_penarikan']) ?></td>
                    <td class="num"><?= rp($n['saldo_terkini']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>