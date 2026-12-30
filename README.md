# SIBAS — Sistem Informasi Bank Sampah (Web + API)

Aplikasi web untuk **Bank Sampah Lestari RW 05**: pencatatan setoran sampah nasabah,
penarikan nilai, dan rekap bulanan. Dibangun dengan **CodeIgniter 4.7** dan **SQLite**
(file database, tidak butuh server DB).

Skenario: 120 nasabah, 10 jenis sampah, ±42 setoran per minggu, pencatatan di lokasi
bank sampah oleh petugas penimbang. Admin adalah pengurus; petugas adalah penimbang.

---

## 1. Prasyarat

- PHP 8.2+ (lingkungan ini: PHP 8.4.29) dengan ekstensi `pdo_sqlite`/`sqlite3`,
  `mbstring`, `intl`, `json`.
- Composer 2.
- Tidak perlu MySQL/MariaDB, tidak perlu root.

## 2. Menjalankan aplikasi

```bash
cd /home/rdent/projects/dev-app/sibas

composer install          # sekali, setelah clone/ambil proyek
php spark migrate         # buat skema (tabel + indeks) dari app/Database/sql/schema.sql
php spark db:seed SibasSeeder   # data demo: 2 user, 120 nasabah, 10 jenis, 42 setoran, 18 penarikan
php spark serve           # http://127.0.0.1:8080
```

Port lain: `php spark serve --port 8090` (atau `PHP -S 127.0.0.1:8090 -t public scripts/router.php`).

Database dev: `writable/sibas.db`. Kalau mau mengulang dari nol data demo:

```bash
php scripts/reset_demo.php && php spark db:seed SibasSeeder
```

`reset_demo.php` hanya mengosongkan data (tabel data) dan reset auto-increment;
skema tidak dihapus.

### Akun demo (dev saja)

| Username | Password | Peran |
|---|---|---|
| `admin` | `admin12345` | admin / pengurus |
| `petugas` | `petugas12345` | petugas penimbang |

Kredensial ini untuk demo/latihan, bukan produksi. Ganti sebelum dipublikasikan.

## 3. Fitur web

| Halaman | Admin | Petugas |
|---|---|---|
| Login/logout, dashboard | ✓ | ✓ |
| Nasabah: CRUD (kode unik, validasi no HP) | ✓ | ✓ (data nasabah dibutuhkan saat mencatat setoran) |
| Jenis sampah: CRUD + riwayat harga | ✓ | ✗ (ditolak redirect) |
| Setoran: input multi-baris, hitung otomatis | ✓ | ✓ |
| Penarikan: validasi saldo | ✓ | ✓ |
| Rekap: filter bulan/nasabah, per jenis, total berat | ✓ | ✓ |
| Pengguna: CRUD | ✓ | ✗ (ditolak redirect) |

Poin penting:

- **Harga saat transaksi disimpan per baris** (`detail_setoran.harga_saat_transaksi`).
  Mengubah harga jenis sampah tidak mengubah nilai setoran lama; riwayat harga
  (`riwayat_harga`) tetap tercatat.
- **Saldo dihitung dari data**: `SUM(setoran.total_nilai) - SUM(penarikan.jumlah)`,
  bukan angka dari form. Penarikan melebihi saldo ditolak (HTTP 422 di API, pesan
  validasi di web).
- **Transaksi atomik**: satu setoran multi-baris disimpan dalam satu transaksi DB;
  bila satu baris gagal, tidak ada setoran/setengah data yang tersisa.
- **CSRF** aktif untuk form web; API memakai Bearer token.
- **Rekap** menampilkan total setoran, total penarikan, saldo, total berat per jenis,
  dan nilai; konsisten dengan data (yang diuji otomatis).

## 4. API JSON

Autentikasi: `POST /api/login` mengembalikan token Bearer (valid 24 jam, disimpan
sebagai SHA-256 hash di tabel `api_tokens`). Kirim header:

```
Authorization: Bearer <token>
```

| Method | Path | Fungsi |
|---|---|---|
| POST | `/api/login` | login username/password → token |
| GET | `/api/nasabah?q=<kode/nama>` | daftar nasabah (opsional filter) |
| POST | `/api/nasabah` | tambah nasabah (`kode_nasabah`, `nama`, `no_hp`) |
| GET | `/api/jenis-sampah` | daftar jenis sampah + harga per kg |
| POST | `/api/setoran` | setoran multi-baris: `baris: [{jenis_sampah_id, berat_kg}]` |
| POST | `/api/penarikan` | penarikan: `nasabah_id`, `tanggal`, `jumlah` |
| GET | `/api/rekap?bulan=YYYY-MM&nasabah_id=<id>` | rekap periode |

Contoh (bash):

```bash
BASE=http://127.0.0.1:8080
TOKEN=$(curl -s -X POST "$BASE/api/login" \
  -H 'Content-Type: application/json' \
  -d '{"username":"admin","password":"admin12345"}' \
  | php -r 'echo json_decode(stream_get_contents(STDIN))->token;')

# daftar jenis sampah
curl -s "$BASE/api/jenis-sampah" -H "Authorization: Bearer $TOKEN"

# setoran 2 baris untuk nasabah id 1 (harga diambil saat ini)
curl -s -X POST "$BASE/api/setoran" \
  -H "Authorization: Bearer $TOKEN" \
  -H 'Content-Type: application/json' \
  -d '{"nasabah_id":1,"tanggal":"2026-12-30","baris":[
        {"jenis_sampah_id":1,"berat_kg":2},
        {"jenis_sampah_id":2,"berat_kg":3.5}
      ]}'

# rekap bulan berjalan untuk semua nasabah
curl -s "$BASE/api/rekap?bulan=2026-12" -H "Authorization: Bearer $TOKEN"
```

Kode response yang dipakai: `200` OK, `201` dibuat, `401` token belum/tidak valid,
`409` data duplikat, `422` validasi/gagal aturan (mis. penarikan > saldo, berat ≤ 0,
jenis tidak terdaftar, setoran tanpa baris).

Contoh respons setoran (ringkas):

```json
{"status":"ok","data":{"setoran":{"id":43,"total_nilai":11200},"detail":[...]}}
```

## 5. Data model & keputusan desain

Tabel (lihat `app/Database/sql/schema.sql`):

- `users(id, nama, username, password, role)`
- `nasabah(id, kode_nasabah, nama, alamat, no_hp)`
- `jenis_sampah(id, nama_jenis, satuan, harga_per_kg)`
- `riwayat_harga(id, jenis_sampah_id, harga_per_kg, dibuat_oleh, dibuat_at)`
- `setoran(id, nasabah_id, user_id, tanggal, total_nilai)`
- `detail_setoran(id, setoran_id, jenis_sampah_id, berat_kg, harga_saat_transaksi, subtotal)`
- `penarikan(id, nasabah_id, user_id, tanggal, jumlah)`
- `api_tokens(id, user_id, token_hash, expires_at, dibuat_at)`

Keputusan:

- **Uang** disimpan `INTEGER` rupiah (tidak memakai float) agar tidak ada galat
  pembulatan; **berat** `REAL` kg (desimal diperbolehkan).
- `setoran.total_nilai` adalah nilai denormalisasi untuk daftar/rekap cepat, dan
  diverifikasi sama dengan `SUM(detail_setoran.subtotal)` saat menyimpan.
- `detail_setoran.harga_saat_transaksi` adalah snapshot harga; perubahan harga tidak
  mengubah transaksi lama.
- Saldo selalu dihitung dari data (tidak ada kolom saldo yang bisa diisi form).
- Token API disimpan hash; token asli hanya muncul saat login.
- SQLite dipilih karena tidak ada server DB di lingkungan ini. Untuk produksi dengan
  banyak pembaca/writer serentak, migrasi ke MySQL/PostgreSQL disarankan (struktur
  tabel portabel; konfigurasi DB di `app/Config/Database.php`).

## 6. Uji otomatis

Unit/integrasi (logika inti: subtotal/total, harga snapshot, atomisitas baris,
penarikan melebihi saldo, saldo dari data, rekap konsisten):

```bash
cd /home/rdent/projects/dev-app/sibas
./vendor/bin/phpunit --testsuite App
```

Hasil terakhir: **13 tests, 44 assertions, lulus** (warning "No code coverage driver"
murni environmental; bisa ditambah `--no-coverage` jika tidak ingin warning).

Smoke end-to-end (server lokal, login web + API, setoran multi-baris, penarikan
valid/ditolak, rekap, pembagian peran, CSRF, pembersihan data uji):

```bash
bash scripts/smoke.sh          # pakai port 8099; argumen bisa port lain
```

Hasil terakhir: **43 lulus, 0 gagal** (termasuk halaman render admin/petugas dan
pembersihan data `SMOKE-*`).

Skrip pendukung: `scripts/reset_demo.php`, `scripts/smoke_cleanup.php`,
`scripts/json_value.php`, `scripts/router.php` (PHP built-in server).

## 7. Asumsi & kompromi

- **Nasabah**: petugas boleh CRUD nasabah karena data nasabah dibutuhkan saat mencatat
  setoran di lapangan; jenis sampah dan pengguna hanya admin. Ini keputusan desain;
  jika perusahaan ingin NASABAH khusus admin, ubah filter route di
  `app/Config/Routes.php` menjadi `['auth','admin']`.
- **Rekap** tidak punya grafik (sesuai brief: cukup angka) dan tidak mengekspor
  PDF/Excel.
- **Akun nasabah** tidak dibuat (sesuai brief: pencatatan oleh petugas).
- **API token** berlaku 24 jam dan tidak ada rotasi/revoke manual di UI; tabel
  `api_tokens` bisa dibersihkan manual.
- **SQLite** satu file, cocok untuk skala kantor; concurrent write bisa membatasi
  skala besar.
- Data demo memakai nama/alamat contoh; jangan dipakai sebagai data nasabah asli.
- Harga/berat divalidasi sisi server; formulir web menampilkan total sementara
  (kalkulasi klien hanya untuk kenyamanan, sumber kebenaran adalah server).

## 8. Struktur proyek (ringkas)

```
app/
  Config/{Database,Filters,Routes}.php
  Controllers/         Auth, Dashboard, Nasabah, JenisSampah, Setoran, Penarikan,
                      Rekap, Pengguna, Api/{Auth,Nasabah,JenisSampah,Setoran,Penarikan,Rekap}
  Filters/             AuthFilter, AdminFilter, ApiAuthFilter, ApiTokenRepo
  Libraries/           SibasService (inti transaksi), Rekap, ApiAuth
  Helpers/sibas_helper.php
  Database/sql/schema.sql
  Database/Migrations/  CreateSibasSchema
  Database/Seeds/       SibasSeeder
app/Views/             layout, auth, dashboard, nasabah, jenis, setoran, penarikan, rekap, pengguna
public/css/app.css, public/js/app.js
scripts/               smoke.sh, smoke_cleanup.php, reset_demo.php, json_value.php, router.php
tests/Libraries/       SibasServiceTest.php (13 test)
writable/sibas.db      database dev (di-ignore git; dibuat oleh migrate+seed)
```

## 9. Keamanan

- `password_hash`/`password_verify` (bcrypt/argon sesuai PHP default).
- CSRF pada form web; token API di-hash saat disimpan; prepared statements di seluruh
  query builder/query.
- Output di-escape oleh CI4 view; input divalidasi di server (bukan hanya JS).
- Tidak ada kredensial asli di repositori; kredensial demo hanya untuk latihan.
- Jangan menjalankan `php spark serve` di internet tanpa reverse proxy + HTTPS;
  untuk produksi aktifkan `secureheaders`/HTTPS dan ganti kredensial.

## 10. Troubleshooting

- **Port sudah dipakai**: `php spark serve --port 8090`.
- **`unable to open database file`**: pastikan `writable/` bisa ditulis (chmod/owner).
- **Skema berubah**: hapus `writable/sibas.db`, jalankan `php spark migrate` lalu
  `php spark db:seed SibasSeeder` (data demo hilang, oleh karena itu sengaja tidak
  di-commit).
- **Form web ditolak CSRF (303/403)**: login ulang dan ambil token form baru; jangan
  kirim form tanpa token. API tidak memakai CSRF, memakai Bearer token.