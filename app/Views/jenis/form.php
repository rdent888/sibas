<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1><?= $jenis === null ? 'Tambah Jenis Sampah' : 'Edit Jenis Sampah' ?></h1>
        <p class="muted">Nama, satuan, dan harga per kg.</p>
    </div>
    <a class="btn" href="<?= base_url('jenis-sampah') ?>">← Kembali</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert bad">
        <strong>Perbaiki hal berikut:</strong>
        <ul style="margin:8px 0 0 18px; padding:0;">
            <?php foreach ($errors as $pesan): ?><li><?= esc($pesan) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= $jenis === null ? base_url('jenis-sampah/tambah') : base_url('jenis-sampah/' . (int) $jenis['id']) ?>" class="card">
    <?= csrf_field() ?>

    <div class="row">
        <div class="field">
            <label for="nama_jenis">Nama Jenis *</label>
            <input id="nama_jenis" name="nama_jenis" type="text" required maxlength="80"
                   value="<?= esc(old('nama_jenis', $jenis['nama_jenis'] ?? '')) ?>">
            <?php if (isset($errors['nama_jenis'])): ?><span class="hint bad-text"><?= esc($errors['nama_jenis']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="satuan">Satuan *</label>
            <input id="satuan" name="satuan" type="text" required maxlength="20"
                   value="<?= esc(old('satuan', $jenis['satuan'] ?? 'kg')) ?>">
            <?php if (isset($errors['satuan'])): ?><span class="hint bad-text"><?= esc($errors['satuan']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="harga_per_kg">Harga per kg (Rp) *</label>
            <input id="harga_per_kg" name="harga_per_kg" type="number" min="0" step="1" required
                   value="<?= esc(old('harga_per_kg', $jenis['harga_per_kg'] ?? '')) ?>">
            <?php if (isset($errors['harga_per_kg'])): ?><span class="hint bad-text"><?= esc($errors['harga_per_kg']) ?></span><?php endif; ?>
        </div>
    </div>

    <button class="btn primary" type="submit"><?= $jenis === null ? 'Simpan Jenis' : 'Perbarui Jenis' ?></button>
</form>

<?php if ($jenis !== null): ?>
    <div class="card">
        <h2>Riwayat harga</h2>
        <p class="muted">Setoran lama tidak berubah karena harga disimpan per baris saat transaksi.</p>
        <div class="table-wrap">
            <table>
                <thead><tr><th class="num">Harga/kg</th><th>Tanggal</th><th>Oleh</th></tr></thead>
                <tbody>
                <?php foreach ($riwayat as $r): ?>
                    <tr>
                        <td class="num"><?= rp((int) $r['harga_per_kg']) ?></td>
                        <td><?= esc(tanggal_indo(substr((string) $r['dibuat_at'], 0, 10))) ?></td>
                        <td><?= esc($r['oleh'] ?? 'System') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>