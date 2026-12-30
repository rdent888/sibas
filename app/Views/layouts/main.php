<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= esc($title ?? 'SIBAS') ?> · SIBAS</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
</head>
<body>
<a class="skip" href="#isi">Lewati ke isi</a>

<header class="topbar">
    <a class="brand" href="<?= base_url('dashboard') ?>">
        SIBAS <span>Bank Sampah Lestari RW 05</span>
    </a>

    <?php $user = session('user'); ?>
    <?php $current = uri_string(); ?>
    <nav class="nav" aria-label="Menu utama">
        <a href="<?= base_url('dashboard') ?>" <?= $current === 'dashboard' ? 'aria-current="page"' : '' ?>>Dashboard</a>
        <a href="<?= base_url('setoran') ?>" <?= $current === 'setoran' || str_starts_with($current, 'setoran/') ? 'aria-current="page"' : '' ?>>Setoran</a>
        <a href="<?= base_url('penarikan') ?>" <?= $current === 'penarikan' || str_starts_with($current, 'penarikan/') ? 'aria-current="page"' : '' ?>>Penarikan</a>
        <a href="<?= base_url('rekap') ?>" <?= $current === 'rekap' ? 'aria-current="page"' : '' ?>>Rekap</a>
        <a href="<?= base_url('nasabah') ?>" <?= $current === 'nasabah' || str_starts_with($current, 'nasabah/') ? 'aria-current="page"' : '' ?>>Nasabah</a>
        <?php if (($user['role'] ?? '') === 'admin'): ?>
            <a href="<?= base_url('jenis-sampah') ?>" <?= $current === 'jenis-sampah' || str_starts_with($current, 'jenis-sampah/') ? 'aria-current="page"' : '' ?>>Jenis Sampah</a>
            <a href="<?= base_url('pengguna') ?>" <?= $current === 'pengguna' || str_starts_with($current, 'pengguna/') ? 'aria-current="page"' : '' ?>>Pengguna</a>
        <?php endif; ?>
    </nav>

    <div class="userbox">
        <span class="uname"><?= esc($user['nama'] ?? '') ?></span>
        <span class="badge <?= ($user['role'] ?? '') === 'admin' ? 'badge-admin' : 'badge-petugas' ?>">
            <?= ($user['role'] ?? '') === 'admin' ? 'Admin' : 'Petugas' ?>
        </span>
        <form method="post" action="<?= base_url('logout') ?>" class="inline">
            <?= csrf_field() ?>
            <button class="link" type="submit">Logout</button>
        </form>
    </div>
</header>

<main id="isi" class="container">
    <?php if ($msg = session()->getFlashdata('msg')): ?>
        <div class="alert ok" role="status"><?= esc($msg) ?></div>
    <?php endif; ?>
    <?php if ($error = session()->getFlashdata('error')): ?>
        <div class="alert bad" role="alert"><?= esc($error) ?></div>
    <?php endif; ?>

    <?= $this->renderSection('content') ?>
</main>

<footer class="footer">
    <span>SIBAS · Sistem Informasi Bank Sampah · Latihan/UTS Pemrograman Web 2</span>
    <span>Data: SQLite (<?= esc(env('database.default.database', 'sibas.db')) ?>)</span>
</footer>

<script src="<?= base_url('js/app.js') ?>"></script>
</body>
</html>