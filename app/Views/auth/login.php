<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login · SIBAS</title>
    <link rel="stylesheet" href="<?= base_url('css/app.css') ?>">
</head>
<body class="guest">
<main class="login-wrap">
    <div class="login-card">
        <div class="login-brand">
            <p class="brandline">SIBAS</p>
            <h1>Bank Sampah Lestari RW 05</h1>
            <p class="muted">Sistem informasi setoran dan penarikan sampah keluarga.</p>
        </div>

        <div class="login-form">
            <h2>Masuk</h2>
            <p class="hint">Gunakan akun admin (pengurus) atau petugas penimbang.</p>

            <?php if ($error = session('error')): ?>
                <div class="alert bad" role="alert"><?= esc($error) ?></div>
            <?php endif; ?>

            <form method="post" action="<?= base_url('login') ?>">
                <?= csrf_field() ?>
                <div class="field">
                    <label for="username">Username</label>
                    <input id="username" name="username" type="text" autocomplete="username" required autofocus
                           value="<?= esc(old('username', '')) ?>">
                </div>
                <div class="field">
                    <label for="password">Password</label>
                    <input id="password" name="password" type="password" autocomplete="current-password" required>
                </div>
                <button class="btn primary full" type="submit">Masuk</button>
            </form>

            <p class="hint">
                Demo: admin / admin12345 · petugas / petugas12345
            </p>
        </div>
    </div>
</main>
</body>
</html>