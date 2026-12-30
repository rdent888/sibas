<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Detail Setoran #<?= (int) $setoran['id'] ?></h1>
        <p class="muted">
            <?= esc(tanggal_indo($setoran['tanggal'])) ?> ·
            <?= esc($setoran['kode_nasabah']) ?> — <?= esc($setoran['nama_nasabah']) ?> ·
            Petugas: <?= esc($setoran['petugas']) ?>
        </p>
    </div>
    <a class="btn" href="<?= base_url('setoran') ?>">← Kembali</a>
</div>

<div class="card">
    <h2>Rincian sampah</h2>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>Jenis sampah</th><th class="num">Berat</th><th class="num">Harga saat transaksi</th><th class="num">Subtotal</th></tr>
            </thead>
            <tbody>
            <?php foreach ($detail as $d): ?>
                <tr>
                    <td><?= esc($d['nama_jenis']) ?></td>
                    <td class="num"><?= berat((float) $d['berat_kg']) ?></td>
                    <td class="num"><?= rp((int) $d['harga_saat_transaksi']) . '/kg' ?></td>
                    <td class="num"><?= rp((int) $d['subtotal']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
            <tfoot>
                <tr>
                    <th colspan="3">Total</th>
                    <th class="num"><?= rp((int) $setoran['total_nilai']) ?></th>
                </tr>
            </tfoot>
        </table>
    </div>
</div>
<?= $this->endSection() ?>