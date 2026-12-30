<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1><?= $nasabah === null ? 'Tambah Nasabah' : 'Edit Nasabah' ?></h1>
        <p class="muted">Isi data keluarga nasabah. Kode nasabah harus unik.</p>
    </div>
    <a class="btn" href="<?= base_url('nasabah') ?>">← Kembali</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert bad">
        <strong>Perbaiki hal berikut:</strong>
        <ul style="margin:8px 0 0 18px; padding:0;">
            <?php foreach ($errors as $pesan): ?><li><?= esc($pesan) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= $nasabah === null ? base_url('nasabah') : base_url('nasabah/' . (int) $nasabah['id']) ?>" class="card">
    <?= csrf_field() ?>

    <div class="row">
        <div class="field">
            <label for="kode_nasabah">Kode Nasabah *</label>
            <input id="kode_nasabah" name="kode_nasabah" type="text" required maxlength="20"
                   value="<?= esc(old('kode_nasabah', $nasabah['kode_nasabah'] ?? '')) ?>">
            <?php if (isset($errors['kode_nasabah'])): ?><span class="hint bad-text"><?= esc($errors['kode_nasabah']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="nama">Nama *</label>
            <input id="nama" name="nama" type="text" required maxlength="120"
                   value="<?= esc(old('nama', $nasabah['nama'] ?? '')) ?>">
            <?php if (isset($errors['nama'])): ?><span class="hint bad-text"><?= esc($errors['nama']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="no_hp">No HP</label>
            <input id="no_hp" name="no_hp" type="text" maxlength="20"
                   value="<?= esc(old('no_hp', $nasabah['no_hp'] ?? '')) ?>" placeholder="08xxxxxxxxxx">
            <?php if (isset($errors['no_hp'])): ?><span class="hint bad-text"><?= esc($errors['no_hp']) ?></span><?php endif; ?>
        </div>
    </div>

    <div class="field">
        <label for="alamat">Alamat</label>
        <textarea id="alamat" name="alamat" maxlength="255"><?= esc(old('alamat', $nasabah['alamat'] ?? '')) ?></textarea>
        <?php if (isset($errors['alamat'])): ?><span class="hint bad-text"><?= esc($errors['alamat']) ?></span><?php endif; ?>
    </div>

    <button class="btn primary" type="submit"><?= $nasabah === null ? 'Simpan Nasabah' : 'Perbarui Nasabah' ?></button>
</form>
<?= $this->endSection() ?>