<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Setoran</h1>
        <p class="muted">100 transaksi terbaru. Untuk data lengkap, gunakan Rekap.</p>
    </div>
    <a class="btn primary" href="<?= base_url('setoran/tambah') ?>">+ Catat Setoran</a>
</div>

<div class="card">
    <?php if ($setoran === []): ?>
        <p class="muted">Belum ada setoran.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Tanggal</th><th>Nasabah</th><th>Petugas</th><th class="num">Total nilai</th><th class="num">Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($setoran as $s): ?>
                <tr>
                    <td class="num">#<?= (int) $s['id'] ?></td>
                    <td><?= esc(tanggal_indo($s['tanggal'])) ?></td>
                    <td><?= esc($s['kode_nasabah']) ?> — <?= esc($s['nama_nasabah']) ?></td>
                    <td><?= esc($s['petugas']) ?></td>
                    <td class="num"><?= rp((int) $s['total_nilai']) ?></td>
                    <td class="num"><a class="btn small" href="<?= base_url('setoran/' . (int) $s['id']) ?>">Detail</a></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>