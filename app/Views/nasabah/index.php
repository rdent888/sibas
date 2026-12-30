<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Nasabah</h1>
        <p class="muted">Data 120 keluarga nasabah. Kode unik, nama wajib, no HP format sederhana.</p>
    </div>
    <a class="btn primary" href="<?= base_url('nasabah/tambah') ?>">+ Tambah Nasabah</a>
</div>

<form method="get" action="<?= base_url('nasabah') ?>" class="card" style="margin-bottom:16px; padding:12px 16px;">
    <div class="row" style="margin:0;">
        <div class="field" style="margin:0;">
            <label for="q">Cari kode / nama</label>
            <input id="q" name="q" type="search" value="<?= esc($q) ?>" placeholder="cth. NS-0001 atau Budi">
        </div>
        <div class="field" style="justify-content:flex-end; margin:0;">
            <button class="btn" type="submit">Cari</button>
        </div>
    </div>
</form>

<div class="card">
    <?php if ($nasabah === []): ?>
        <p class="muted">Belum ada nasabah.</p>
    <?php else: ?>
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Kode</th><th>Nama</th><th>No HP</th><th>Alamat</th><th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($nasabah as $n): ?>
                <tr>
                    <td><?= esc($n['kode_nasabah']) ?></td>
                    <td><?= esc($n['nama']) ?></td>
                    <td><?= esc($n['no_hp'] ?? '') ?></td>
                    <td><?= esc($n['alamat'] ?? '') ?></td>
                    <td class="num" style="white-space:nowrap;">
                        <a class="btn small" href="<?= base_url('nasabah/' . (int) $n['id'] . '/edit') ?>">Edit</a>
                        <form method="post" action="<?= base_url('nasabah/' . (int) $n['id'] . '/hapus') ?>" class="inline"
                              data-confirm="Hapus nasabah ini? Tindakan tidak bisa dibatalkan.">
                            <?= csrf_field() ?>
                            <button class="btn small danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
    <?php endif; ?>
</div>
<?= $this->endSection() ?>