<?= $this->extend('layouts/main') ?>

<?= $this->section('content') ?>
<div class="page-head">
    <div>
        <h1>Catat Penarikan</h1>
        <p class="muted">Pilih nasabah dan jumlah. Sistem menolak penarikan melebihi saldo (setoran − penarikan).</p>
    </div>
    <a class="btn" href="<?= base_url('penarikan') ?>">← Kembali</a>
</div>

<?php if ($error !== null): ?>
    <div class="alert bad"><?= esc($error) ?></div>
<?php endif; ?>

<form method="post" action="<?= base_url('penarikan') ?>" class="card">
    <?= csrf_field() ?>

    <div class="row">
        <div class="field">
            <label for="nasabah_id">Nasabah *</label>
            <select id="nasabah_id" name="nasabah_id" required>
                <option value="">— Pilih nasabah —</option>
                <?php foreach ($nasabah as $n): ?>
                    <option value="<?= (int) $n['id'] ?>" <?= $nasabahLama === (int) $n['id'] ? 'selected' : '' ?>>
                        <?= esc($n['kode_nasabah']) ?> — <?= esc($n['nama']) ?> (saldo <?= rp((int) $n['saldo']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </div>
        <div class="field">
            <label for="jumlah">Jumlah (Rp) *</label>
            <input id="jumlah" name="jumlah" type="number" min="1" step="1" required
                   value="<?= esc((string) ($jumlahLama ?? '')) ?>">
        </div>
        <div class="field">
            <label for="tanggal">Tanggal *</label>
            <input id="tanggal" name="tanggal" type="date" required value="<?= esc($tanggalLama) ?>">
        </div>
    </div>

    <button class="btn primary" type="submit">Simpan Penarikan</button>
</form>
<?= $this->endSection() ?>