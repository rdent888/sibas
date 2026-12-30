-- SIBAS — schema initial (SQLite 3)
-- Uang disimpan sebagai INTEGER rupiah agar tidak ada galat pembulatan float;
-- berat sampah REAL (kg) karena bisa desimal. Lihat README (Asumsi & kompromi).

CREATE TABLE users (
    id         INTEGER PRIMARY KEY AUTOINCREMENT,
    nama       TEXT    NOT NULL,
    username   TEXT    NOT NULL UNIQUE,
    password   TEXT    NOT NULL,
    role       TEXT    NOT NULL CHECK (role IN ('admin', 'petugas')),
    created_at TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE nasabah (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    kode_nasabah   TEXT    NOT NULL UNIQUE,
    nama           TEXT    NOT NULL,
    alamat         TEXT,
    no_hp          TEXT,
    created_at     TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE TABLE jenis_sampah (
    id             INTEGER PRIMARY KEY AUTOINCREMENT,
    nama_jenis     TEXT    NOT NULL UNIQUE,
    satuan         TEXT    NOT NULL DEFAULT 'kg',
    harga_per_kg   INTEGER NOT NULL DEFAULT 0 CHECK (harga_per_kg >= 0),
    created_at     TEXT    NOT NULL DEFAULT (datetime('now'))
);

-- Riwayat harga: tiap perubahan harga menambah baris, sehingga setoran lama
-- tidak berubah (nilai disimpan di detail_setoran.harga_saat_transaksi).
CREATE TABLE riwayat_harga (
    id               INTEGER PRIMARY KEY AUTOINCREMENT,
    jenis_sampah_id  INTEGER NOT NULL REFERENCES jenis_sampah (id) ON DELETE CASCADE,
    harga_per_kg     INTEGER NOT NULL CHECK (harga_per_kg >= 0),
    dibuat_oleh      INTEGER REFERENCES users (id),
    dibuat_at        TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_riwayat_harga_jenis ON riwayat_harga (jenis_sampah_id);

CREATE TABLE setoran (
    id            INTEGER PRIMARY KEY AUTOINCREMENT,
    nasabah_id    INTEGER NOT NULL REFERENCES nasabah (id),
    user_id       INTEGER NOT NULL REFERENCES users (id),
    tanggal       TEXT    NOT NULL,              -- YYYY-MM-DD
    total_nilai   INTEGER NOT NULL DEFAULT 0,    -- rupiah
    created_at    TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_setoran_tanggal ON setoran (tanggal);
CREATE INDEX idx_setoran_nasabah ON setoran (nasabah_id);

CREATE TABLE detail_setoran (
    id                      INTEGER PRIMARY KEY AUTOINCREMENT,
    setoran_id              INTEGER NOT NULL REFERENCES setoran (id) ON DELETE CASCADE,
    jenis_sampah_id         INTEGER NOT NULL REFERENCES jenis_sampah (id),
    berat_kg                REAL    NOT NULL CHECK (berat_kg > 0),
    harga_saat_transaksi    INTEGER NOT NULL CHECK (harga_saat_transaksi >= 0),
    subtotal                INTEGER NOT NULL CHECK (subtotal >= 0)
);

CREATE INDEX idx_detail_setoran_setoran ON detail_setoran (setoran_id);
CREATE INDEX idx_detail_setoran_jenis ON detail_setoran (jenis_sampah_id);

CREATE TABLE penarikan (
    id           INTEGER PRIMARY KEY AUTOINCREMENT,
    nasabah_id   INTEGER NOT NULL REFERENCES nasabah (id),
    user_id      INTEGER NOT NULL REFERENCES users (id),
    tanggal      TEXT    NOT NULL,              -- YYYY-MM-DD
    jumlah       INTEGER NOT NULL CHECK (jumlah > 0)
);

CREATE INDEX idx_penarikan_tanggal ON penarikan (tanggal);
CREATE INDEX idx_penarikan_nasabah ON penarikan (nasabah_id);

-- Token API: hanya hash disimpan, bukan token mentah.
CREATE TABLE api_tokens (
    id          INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id     INTEGER NOT NULL REFERENCES users (id) ON DELETE CASCADE,
    token_hash  TEXT    NOT NULL UNIQUE,
    expires_at  TEXT    NOT NULL,
    dibuat_at   TEXT    NOT NULL DEFAULT (datetime('now'))
);

CREATE INDEX idx_api_tokens_user ON api_tokens (user_id);