<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1><?= $pengguna === null ? 'Tambah Pengguna' : 'Edit Pengguna' ?></h1>
        <p class="muted">Akun admin (pengurus) atau petugas penimbang.</p>
    </div>
    <a class="btn" href="<?= base_url('pengguna') ?>">← Kembali</a>
</div>

<?php if ($errors !== []): ?>
    <div class="alert bad">
        <strong>Perbaiki hal berikut:</strong>
        <ul style="margin:8px 0 0 18px; padding:0;">
            <?php foreach ($errors as $pesan): ?><li><?= esc($pesan) ?></li><?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="<?= $pengguna === null ? base_url('pengguna/tambah') : base_url('pengguna/' . (int) $pengguna['id']) ?>" class="card">
    <?= csrf_field() ?>

    <div class="row">
        <div class="field">
            <label for="nama">Nama *</label>
            <input id="nama" name="nama" type="text" required maxlength="100"
                   value="<?= esc(old('nama', $pengguna['nama'] ?? '')) ?>">
            <?php if (isset($errors['nama'])): ?><span class="hint bad-text"><?= esc($errors['nama']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="username">Username *</label>
            <input id="username" name="username" type="text" required maxlength="30"
                   value="<?= esc(old('username', $pengguna['username'] ?? '')) ?>">
            <?php if (isset($errors['username'])): ?><span class="hint bad-text"><?= esc($errors['username']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="role">Role *</label>
            <select id="role" name="role" required>
                <option value="petugas" <?= old('role', $pengguna['role'] ?? 'petugas') === 'petugas' ? 'selected' : '' ?>>Petugas</option>
                <option value="admin" <?= old('role', $pengguna['role'] ?? '') === 'admin' ? 'selected' : '' ?>>Admin</option>
            </select>
            <?php if (isset($errors['role'])): ?><span class="hint bad-text"><?= esc($errors['role']) ?></span><?php endif; ?>
        </div>
        <div class="field">
            <label for="password">Password <?= $pengguna === null ? '*' : '(kosongkan jika tidak diubah)' ?></label>
            <input id="password" name="password" type="password" minlength="8" <?= $pengguna === null ? 'required' : '' ?>
                   autocomplete="new-password">
            <?php if (isset($errors['password'])): ?><span class="hint bad-text"><?= esc($errors['password']) ?></span><?php endif; ?>
        </div>
    </div>

    <button class="btn primary" type="submit"><?= $pengguna === null ? 'Simpan Pengguna' : 'Perbarui Pengguna' ?></button>
</form>
<?= $this->endSection() ?>