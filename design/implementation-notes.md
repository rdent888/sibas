# Catatan Implementasi — Desain UI SIBAS

Dokumen ini memetakan spesifikasi (`spec.md`) ke struktur aplikasi CI4 yang ada, serta halaman yang perlu struktur ulang. **Tidak ada file di `app/`, `public/`, atau backend diubah** oleh desainer. Arah implementasi: formal/bersih bank modern, mobile-first.

## 1. Deliveries desainer

- `design/spec.md` — token, komponen, responsif, state, aksesibilitas.
- `design/mockups/` — 5 halaman kunci statis: `login.html`, `dashboard.html`, `setoran-form.html`, `setoran-list.html`, `rekap.html` (+ `nasabah.html` sebagai referensi tambahan), dengan `assets/sibas.css` dan `assets/sibas.js`.
- `design/screens/` — screenshot 390px dan 1280px untuk kelima halaman.
- `design/implementation-notes.md` — dokumen ini.

Mockup memakai data contoh dan form/login non-fungsional. Aplikasi tetap sumber kebenaran; jangan menyalin data dummy ke produksi.

## 2. Pemetaan halaman → view

| Halaman | View | Struktur pada view | Pemetaan desain |
| --- | --- | --- | --- |
| Login | `app/Views/auth/login.php` | `login-wrap` > `login-card` > brand, form username/password, tombol | Khusus auth, tanpa nav. Pakai kartu radius 16, satu kolom, tombol 48px full. Error umum di atas tombol (`alert bad`), demo credentials sebagai helper. |
| Dashboard | `app/Views/dashboard/index.php` | `page-head` + tombol "+ Catat Setoran"; 4 kartu KPI; kartu "Bulan ini"; tabel setoran terbaru | `grid cards` → 4 kolom desktop / 2 kolom tablet / 1 kolom HP. KPI label 12–13 muted, nilai 22–32 tabular. Tabel di `table-wrap`, header sticky bila panjang. Empty: pesan + aksi. |
| Setoran form | `app/Views/setoran/form.php` | `page-head`; kartu dengan nasabah/tanggal; daftar `baris` (jenis, berat, subtotal, hapus); template baris; tombol tambah; total; tombol simpan | Form 1 kolom HP / 2 kolom ≥640. Setiap baris grid responsif; subtotal per baris dan total keseluruhan tetap dihitung JS (tampilan). Total/sticky di HP: ringkasan menempel dengan `safe-area`. Validasi server tetap sumber kebenaran. |
| Daftar setoran | `app/Views/setoran/index.php` | `page-head` + tombol; kartu; tabel ID/tanggal/nasabah/petugas/total/detail | `table-wrap` → area scroll internal dengan header sticky di HP (`min-width` tabel ~640px). Aksi "Detail" minimal 44px. Empty state dengan pesan. Tambah tautan "Buka Rekap" untuk data lengkap. |
| Rekap | `app/Views/rekap/index.php` | `page-head`; form filter (bulan/nasabah/jenis/terapkan); 4 kartu ringkasan; alert filter jenis; tabel per jenis; tabel per nasabah | Filter 1 kolom HP / 2–4 kolom desktop; kartu ringkasan grid; tabel `table-wrap` scroll. Angka kanan rata tabular. Catatan filter jenis sesuai logika app. Empty per tabel. |
| Nasabah | `app/Views/nasabah/index.php` | `page-head`; form pencarian; tabel kode/nama/no HP/alamat/aksi | `toolbar` + `row`; tabel scroll. Aksi Edit/Hapus per baris: bentuk ulang sebagai tombol 44px (bukan `small` tanpa target), konfirmasi hapus dipertahankan. Hapus inline form sudah ada; jangan ubah perilaku. |
| Jenis sampah | `app/Views/jenis/index.php`, `form.php` | list + form (perlu dicek struktur final) | Komponen list/form yang sama; harga per kg dan satuan ditampilkan jelas; form 1 kolom HP. |
| Penarikan | `app/Views/penarikan/index.php`, `form.php` | list + form | Sama dengan setoran; jumlah/rupiah tabular; validasi saldo tetap di server. |
| Pengguna | `app/Views/pengguna/index.php`, `form.php` | list + form | Komponen list/form; role badge (admin/petugas) pakai `badge` teks, bukan warna saja. |

## 3. CSS dan kelas

- Token desain sudah ada di `public/css/app.css` (navy `#123b5e`, teal `#146b66`, netral `#f4f6f8`/`#ffffff`, border `#dde3ea`, radius 12). Kelola token di `:root`, jangan menulis warna inline di view.
- View memakai: `.page-head`, `.card`, `.card-head`, `.row`, `.field`, `.btn` (termasuk `.primary`, `.danger`, `.small`, `.full`), `.alert` (`ok`/`bad`/`warn`), `.badge` (`badge-admin`/`badge-petugas`), `.table-wrap`, `.toolbar`, `.baris`, `.total-baris`, `.total-preview`.
- Konsistensikan nama kelas dengan mockup: `.table-scroll` (area scroll + header sticky) dan `.submitbar`/ringkasan sticky. Jika diganti `.table-wrap`, pastikan perilakunya setara: scroll internal, header sticky, `min-width` tabel, tidak merambat ke body.
- Tambahkan state yang belum terwakili: `aria-busy`/loading pada tombol simpan, `:disabled` yang jelas, focus-visible konsisten, `prefers-reduced-motion`.
- Jangan menambah gradasi besar, shadow tebal, atau radius berlebih. Spasi 4px, gap 12–16, padding kartu 16/24.
- CSS baru hanya di `public/css`; JS baru hanya di `public/js` (mis. pengaman total/hapus baris bila perlu), tanpa mengubah logika server.

## 4. Halaman yang perlu struktur ulang (prioritas)

1. **Daftar setoran** — ganti `.table-wrap` polos dengan area scroll + header sticky; tambah empty state dan tautan Rekap; pastikan kolom aksi punya target 44px.
2. **Nasabah** — buang inline `style="white-space:nowrap"` pada aksi; kelompokkan tombol Edit/Hapus dalam satu target/cluster yang tetap 44px; pertahankan CSRF dan konfirmasi.
3. **Rekap** — rapikan toolbar filter (label berasistem, tidak menyatu dengan tombol) dan pastikan tabel per jenis/per nasabah punya empty state sendiri.
4. **Dashboard** — pastikan grid KPI tidak memaksa lebar; tabel terbaru scroll di HP; empty state punya aksi.
5. **Form setoran** — pastikan baris tambah/hapus tetap bekerja di HP, subtotal/total konsisten, dan ringkasan sticky tidak menutupi tombol simpan (hitung `safe-area`).
6. **Login** — satu kolom, tombol 48px, error di atas tombol; demo credentials dapat disembunyikan bila publikasi.

Halaman jenis sampah, penarikan, pengguna: samakan komponen dan padding; belum ada bukti struktur yang berbeda secara besar.

## 5. Verifikasi (untuk dev)

- Screenshot 360/390/430 dan 1280 untuk login, dashboard, form setoran, daftar setoran, rekap; cek tidak ada horizontal scroll body.
- Audit: tombol/input <44px = 0; input font <16px = kosong; `page_errors` kosong.
- Interaksi setoran: tambah/hapus baris, subtotal per baris, total keseluruhan; server tetap sumber kebenaran.
- `vendor/bin/phpunit` dan `bash scripts/smoke.sh 8099` (43 lulus 0 gagal); smoke LAN bila host/redirect berubah.
- Kontras/focus: badge dan teks sekunder ≥4.5:1; fokus terlihat pada keyboard; target 44px.
- Commit lokal, tanpa push.

## 6. Keputusan dan kompromi

- **Nav: topbar dua baris di HP**, bukan bottom nav. Alasan: 5–6 menu tetap terlihat, aksi utama tidak tersembunyi, dan tidak menambah zona tombol berisiko. Bila petugas meminta satu tangan murni, ini titik perubahan pertama — namun bukan untuk v1.
- **Tabel scroll internal**, bukan halaman horizontal. Alasan: data tetap terbaca dan body tetap tidak scroll.
- **Mockup memakai data contoh**; angka bukan komitmen operasional.
- Bila spesifikasi bertentangan dengan kestabilan/fitur, pilih yang tidak merusak fungsi dan catat di sini.

## 7. Limitasi

- Screenshot mockup statis, bukan bukti QA browser penuh untuk semua state (error/loading/empty) di aplikasi.
- Mockup tidak memproses login; tidak ada pengujian auth/peran di sini.
- Implementasi visual final bergantung pada pengerjaan `app/Views` dan `public/css` oleh dev; dokumen ini acuan, bukan pengganti pengujian.