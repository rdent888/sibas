<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<?php
    $baris = $baris ?? [];
    if ($baris === []) {
        $baris = [[]];
    }
    $harga = [];
    foreach ($jenis as $j) {
        $harga[(int) $j['id']] = (int) $j['harga_per_kg'];
    }
?>
<div class="page-head">
    <div>
        <h1>Catat Setoran</h1>
        <p class="muted">Bisa memuat beberapa jenis sampah dalam satu transaksi. Total dihitung otomatis.</p>
    </div>
    <a class="btn" href="<?= base_url('setoran') ?>">← Kembali</a>
</div>

<?php if ($error !== null): ?>
    <div class="alert bad"><?= esc($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= base_url('setoran') ?>" data-setoran-form data-harga="<?= esc(json_encode($harga), 'attr') ?>">
    <?= csrf_field() ?>

    <div class="card">
        <div class="row">
            <div class="field">
                <label for="nasabah_id">Nasabah *</label>
                <select id="nasabah_id" name="nasabah_id" required>
                    <option value="">— Pilih nasabah —</option>
                    <?php foreach ($nasabah as $n): ?>
                        <option value="<?= (int) $n['id'] ?>" <?= $nasabahLama === (int) $n['id'] ? 'selected' : '' ?>>
                            <?= esc($n['kode_nasabah']) ?> — <?= esc($n['nama']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="tanggal">Tanggal *</label>
                <input id="tanggal" name="tanggal" type="date" required value="<?= esc($tanggalLama) ?>">
            </div>
        </div>

        <div class="card-head">
            <div>
                <h2>Jenis sampah</h2>
                <p class="hint">Tambahkan jenis dan berat untuk setiap sampah.</p>
            </div>
        </div>

        <div data-baris-body>
            <?php foreach ($baris as $b): ?>
                <?php
                    $jenisLama = (int) ($b['jenis_sampah_id'] ?? 0);
                    $beratLama = (string) ($b['berat_kg'] ?? '');
                ?>
                <div class="baris" data-baris-row>
                    <select name="baris[jenis_sampah_id][]" aria-label="Jenis sampah">
                        <option value="">— Pilih jenis —</option>
                        <?php foreach ($jenis as $j): ?>
                            <option value="<?= (int) $j['id'] ?>" <?= $jenisLama === (int) $j['id'] ? 'selected' : '' ?>>
                                <?= esc($j['nama_jenis']) ?> (Rp <?= number_format((int) $j['harga_per_kg'], 0, ',', '.') ?>/kg)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="number" name="baris[berat_kg][]" step="0.1" min="0" inputmode="decimal"
                           value="<?= esc($beratLama) ?>" placeholder="0.0" aria-label="Berat kg">
                    <span class="total-baris">Rp 0</span>
                    <button type="button" class="btn small danger" data-hapus-baris>Hapus</button>
                </div>
            <?php endforeach; ?>
        </div>

        <template data-baris-template>
            <div class="baris" data-baris-row>
                <select name="baris[jenis_sampah_id][]" aria-label="Jenis sampah">
                    <option value="">— Pilih jenis —</option>
                    <?php foreach ($jenis as $j): ?>
                        <option value="<?= (int) $j['id'] ?>">
                            <?= esc($j['nama_jenis']) ?> (Rp <?= number_format((int) $j['harga_per_kg'], 0, ',', '.') ?>/kg)
                        </option>
                    <?php endforeach; ?>
                </select>
                <input type="number" name="baris[berat_kg][]" step="0.1" min="0" inputmode="decimal" placeholder="0.0" aria-label="Berat kg">
                <span class="total-baris">Rp 0</span>
                <button type="button" class="btn small danger" data-hapus-baris>Hapus</button>
            </div>
        </template>

        <div class="tombol-baris">
            <button type="button" class="btn" data-tambah-baris>+ Tambah jenis sampah</button>
            <span class="total-preview" data-total-preview>Total: Rp 0</span>
        </div>

        <button class="btn primary" type="submit">Simpan Setoran</button>
    </div>
</form>
<?= $this->endSection() ?>