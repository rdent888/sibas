<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Penarikan</h1>
        <p class="muted">100 penarikan terbaru. Penarikan ditolak bila melebihi saldo nasabah.</p>
    </div>
    <a class="btn primary" href="<?= base_url('penarikan/tambah') ?>">+ Catat Penarikan</a>
</div>

<div class="card">
    <?php if ($penarikan === []): ?>
        <p class="muted">Belum ada penarikan.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Tanggal</th><th>Nasabah</th><th>Petugas</th><th class="num">Jumlah</th></tr>
            </thead>
            <tbody>
            <?php foreach ($penarikan as $p): ?>
                <tr>
                    <td class="num">#<?= (int) $p['id'] ?></td>
                    <td><?= esc(tanggal_indo($p['tanggal'])) ?></td>
                    <td><?= esc($p['kode_nasabah']) ?> — <?= esc($p['nama_nasabah']) ?></td>
                    <td><?= esc($p['petugas']) ?></td>
                    <td class="num"><?= rp((int) $p['jumlah']) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>