<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Jenis Sampah & Harga</h1>
        <p class="muted">Harga per kg. Perubahan harga tidak mengubah nilai setoran lama.</p>
    </div>
    <a class="btn primary" href="<?= base_url('jenis-sampah/tambah') ?>">+ Tambah Jenis</a>
</div>

<div class="card">
    <div class="table-wrap">
        <table>
            <thead>
                <tr>
                    <th>Jenis</th><th>Satuan</th><th class="num">Harga/kg</th>
                    <th class="num">Total berat</th><th class="num">Total nilai</th>
                    <th class="num">Setoran</th><th class="num">Aksi</th>
                </tr>
            </thead>
            <tbody>
            <?php foreach ($jenis as $j): ?>
                <tr>
                    <td><?= esc($j['nama_jenis']) ?></td>
                    <td><?= esc($j['satuan']) ?></td>
                    <td class="num"><?= rp((int) $j['harga_per_kg']) ?></td>
                    <td class="num"><?= berat((float) $j['total_berat']) ?></td>
                    <td class="num"><?= rp((int) $j['total_nilai']) ?></td>
                    <td class="num"><?= number_format((int) $j['jumlah_setoran'], 0, ',', '.') ?></td>
                    <td class="num" style="white-space:nowrap;">
                        <a class="btn small" href="<?= base_url('jenis-sampah/' . (int) $j['id'] . '/edit') ?>">Edit</a>
                        <form method="post" action="<?= base_url('jenis-sampah/' . (int) $j['id'] . '/hapus') ?>" class="inline"
                              data-confirm="Hapus jenis sampah ini?">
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