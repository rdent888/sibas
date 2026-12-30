<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Pengguna</h1>
        <p class="muted">Admin dapat mengelola akun. Petugas hanya melihat data operasional.</p>
    </div>
    <a class="btn primary" href="<?= base_url('pengguna/tambah') ?>">+ Tambah Pengguna</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr><th>ID</th><th>Nama</th><th>Username</th><th>Role</th><th>Dibuat</th><th class="num">Aksi</th></tr>
            </thead>
            <tbody>
            <?php foreach ($pengguna as $u): ?>
                <tr>
                    <td class="num"><?= (int) $u['id'] ?></td>
                    <td><?= esc($u['nama']) ?></td>
                    <td><?= esc($u['username']) ?></td>
                    <td>
                        <span class="badge <?= $u['role'] === 'admin' ? 'badge-admin' : 'badge-petugas' ?>">
                            <?= $u['role'] === 'admin' ? 'Admin' : 'Petugas' ?>
                        </span>
                    </td>
                    <td><?= esc(substr((string) $u['created_at'], 0, 10)) ?></td>
                    <td class="num" style="white-space:nowrap;">
                        <a class="btn small" href="<?= base_url('pengguna/' . (int) $u['id'] . '/edit') ?>">Edit</a>
                        <form method="post" action="<?= base_url('pengguna/' . (int) $u['id'] . '/hapus') ?>" class="inline"
                              data-confirm="Hapus pengguna ini?">
                            <?= csrf_field() ?>
                            <button class="btn small danger" type="submit">Hapus</button>
                        </form>
                    </td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?= $this->endSection() ?>