<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Dashboard</h1>
        <p class="muted">Ringkasan operasional bank sampah. Data dihitung otomatis dari setoran dan penarikan.</p>
    </div>
    <a class="btn primary" href="<?= base_url('setoran/tambah') ?>">+ Catat Setoran</a>
</div>

<section class="grid cards">
    <div class="card">
        <span class="label">Jumlah nasabah</span>
        <strong class="big"><?= number_format($jumlahNasabah, 0, ',', '.') ?></strong>
    </div>
    <div class="card">
        <span class="label">Jumlah transaksi setoran</span>
        <strong class="big"><?= number_format($jumlahSetoran, 0, ',', '.') ?></strong>
        <span class="muted"><?= number_format($jumlahPenarikan, 0, ',', '.') ?> penarikan</span>
    </div>
    <div class="card">
        <span class="label">Setoran bulan ini</span>
        <strong class="big"><?= rp($setoranBulanIni) ?></strong>
        <span class="muted"><?= berat($beratBulanIni) ?> sampah</span>
    </div>
    <div class="card">
        <span class="label">Saldo seluruh nasabah</span>
        <strong class="big"><?= rp($saldo) ?></strong>
        <span class="muted">Setoran − penarikan (semua waktu)</span>
    </div>
</section>

<section class="card">
    <h2>Bulan ini: <?= bulan_label(date('Y-m')) ?></h2>
    <div class="grid mini">
        <div><span class="label">Total setoran</span><strong><?= rp($setoranBulanIni) ?></strong></div>
        <div><span class="label">Total penarikan</span><strong><?= rp($penarikanBulanIni) ?></strong></div>
        <div><span class="label">Selisih periode</span><strong><?= rp($setoranBulanIni - $penarikanBulanIni) ?></strong></div>
    </div>
    <p><a href="<?= base_url('rekap?bulan=' . date('Y-m')) ?>">Buka rekap bulan ini →</a></p>
</section>

<section class="card">
    <h2>Setoran terbaru</h2>
    <?php if ($terbaru === []): ?>
        <p class="muted">Belum ada setoran. <a href="<?= base_url('setoran/tambah') ?>">Catat setoran pertama</a>.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Tanggal</th><th>Nasabah</th><th class="num">Total nilai</th><th></th></tr>
            </thead>
            <tbody>
            <?php foreach ($terbaru as $s): ?>
                <tr>
                    <td><?= esc(tanggal_indo($s['tanggal'])) ?></td>
                    <td><?= esc($s['kode_nasabah']) ?> — <?= esc($s['nama']) ?></td>
                    <td class="num"><?= rp((int) $s['total_nilai']) ?></td>
                    <td class="num"><a href="<?= base_url('setoran/' . (int) $s['id']) ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</section>
<?= $this->endSection() ?>