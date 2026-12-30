# SIBAS — Spesifikasi Desain UI (v1)

**Arah:** formal/bersih ala bank, modern. Tenang, kredibel, presisi; data dan tutupan kerja petugas jadi fokus.
**Perkiraan:** 8/10. Bukan sekadar menambah warna.
**Scope:** hanya `design/` (dokumen + mockup statis). Tidak ada perubahan `app/`, `public/`, API, skema, atau logika.
**Mockup:** `mockups/*.html` (statis, data contoh) · `screens/*.png` (390px dan 1280px) · `assets/sibas.css` + `assets/sibas.js`.
**Cara melihat:** buka `mockups/login.html`, lalu tekan Ctrl/Cmd + layar memanjang/ketat (390) atau perbesar ke 1280. Semua halaman responsif tanpa hambatan; tabel punya area scroll internal, bukan horizontal scroll di body.

---

## 1. Audiens dan prioritas

1. **Petugas penimbang di lapangan** — HP 360–430px, sering satu tangan, perlu mencatat dan melihat dengan cepat.
2. **Pengurus/admin** — desktop/tablet, membandingkan rekap dan data nasabah.

Konsekuensi desain: satu kolom di HP, tombol aksi utama mudah dijangkau, angka dan label tabular, tabel tidak memaksa scroll halaman.

## 2. Keputusan desain

1. **Netral sebagai struktur.** Latar `#F4F6F8`, permukaan putih, garis 1px `#DDE3EA`. Shadow hanya untuk elemen yang menempel/kartu login; kartu biasa tanpa shadow.
2. **Satu primer, satu akses.** Primer biru laut `#123B5E` (hover `#0C2C44`). Teal `#146B66` hanya untuk status/aksi positif kecil, bukan tombol utama.
3. **Satu keluarga sans.** Noto Sans → Inter → system-ui. Heading 600–700, body 400. Skala diskrit 11–32px; angka keuangan memakai `font-variant-numeric: tabular-nums`.
4. **Ruang negatif sengaja.** Padding 16px HP, 24–32px desktop; jangan menumpuk padding + margin. Kartu menyelaraskan isi, bukan mempercantik.
5. **Nav topbar, bukan bottom nav.** Pada HP, topbar 52px + baris menu kedua yang bisa digeser horizontal (target 44px). Dipilih karena nav 5–6 item dan aksi utama tetap terlihat; bottom nav menyembunyikan banyak halaman dan berisiko menyentuh area tombol.
6. **Status tidak hanya warna.** Badge punya label teks; error menyebut field dan solusi; loading punya teks (`Menyimpan…`) plus spinner.

## 3. Token

### Warna

| Token | Nilai | Pemakaian |
| --- | --- | --- |
| `--bg` | `#F4F6F8` | latar halaman |
| `--surface` | `#FFFFFF` | kartu, tabel, input |
| `--surface-2` | `#F7F9FB` | hover baris, isi ringan |
| `--surface-3` | `#F2F5F8` | pressed/disabled-soft |
| `--ink` | `#101828` | teks utama (16.1:1 di putih) |
| `--muted` | `#5B6472` | teks sekunder (~6.4:1) |
| `--faint` | `#6B7280` | meta kecil (~4.9:1) — jangan untuk teks panjang |
| `--primary` | `#123B5E` | tombol primer, fokus, aktif |
| `--primary-hover` | `#0C2C44` | hover primer |
| `--primary-soft` | `#E7EDF3` | latar aktif/selected |
| `--primary-soft-text` | `#17456A` | teks di latar soft primer |
| `--teal` | `#146B66` | akses/status positif |
| `--teal-soft` / `--teal-border` | `#E4F0ED` / `#B9D6CF` | latar/border badge positif |
| `--border` | `#DDE3EA` | garis 1px |
| `--border-strong` | `#98A2AE` | border input/fokus di luar ring |
| `--success-bg/text/border` | `#E6F3EC` / `#14452F` / `#B7D8C2` | berhasil |
| `--warn-bg/text/border` | `#FFF4E5` / `#6B4510` / `#F0D9A8` | perhatian |
| `--danger-bg/text/border` | `#FDECEA` / `#8A1F19` / `#F0BDB8` | error/hapus |
| `--info-bg/text/border` | `#E7EDF3` / `#17456A` / `#C3D2DE` | informasi netral |

Semua pasangan teks latar di atas memakai kontras ≥ 4.5:1 (teks kecil); badge tidak mengandalkan warna.

### Tipografi

`--font: "Noto Sans", "Inter", system-ui, -apple-system, "Segoe UI", Roboto, Arial, sans-serif`.

Skala (px): 11 meta, 12, 13, 14, 15 body dasar, 16, 18, 20, 22, 24, 28, 32.
`--lh-tight: 1.25` (heading), `--lh-body: 1.5`. Heading 600–700; body 400; nilai KPI 600–700.
Input 16px (mencegah zoom otomatis iOS); tabel angka tabular.

### Spasi, bentuk, elevasi

Skala 4px: 4/8/12/16/24/32/40/48. Padding kartu 16px HP, 24px desktop; halaman 16px HP, 32px desktop.
Radius: 8 (kecil/badge), 12 (kartu/input/default), 16 (panel login). Border 1px.
Elevasi: `none` default; `bar` elemen menempel (topbar/nav) hanya garis + bayangan sangat halus; `login` kartu login. Tanpa gradasi besar, tanpa shadow tebal.

### Fokus dan gerak

Fokus: `outline: 2px solid var(--primary); outline-offset: 2px`; di latar primer, outline putih. Transisi 120ms `cubic-bezier(0.2,0,0,1)`; `prefers-reduced-motion` mematikan animasi.

## 4. Komponen

- **Tombol.** Tinggi 44px minimal (primer 48px), padding 0 16px, radius 12, font 15/600. Primer: bg primary, teks putih; hover primary-hover; active `#092236`. Ghost/sekunder: border border, teks ink. Danger: bg danger-bg, teks danger-text, border danger-border. Loading: `is-loading` + spinner 16px + teks "Menyimpan…", `aria-busy="true"`, disabled. Lebih dari satu tombol aksi utama per layar; tombol berbahaya butuh konfirmasi.
- **Input/select/textarea.** Tinggi 44–48px, radius 12, border 1px border, bg surface. Font 16 HP / 15 desktop. Label eksplisit di atas, required ditandai `*` + teks "Wajib" (bukan warna saja). Fokus: border primary + ring 3px primary 18% (atau outline 2px offset 2). Error: border danger, pesan 13px danger-text di bawah field, `aria-invalid="true"`, `aria-describedby` ke pesan. Helper 12–13px muted. Angka: `inputmode="decimal"`, `step` sesuai satuan, placeholder "0,0" bila relevan.
- **Kartu.** Radius 12/16, padding 16/24, border 1px, shadow none. Header kartu memakai `card-head` (judul + sub + aksi/badge). Kartu untuk informasi yang dibaca berdampingan, bukan dekoratif.
- **Tabel.** Header 12–13px, huruf kapital/letter-spacing 0.04em, bg surface-2; baris 48–56px; angka kanan rata dan tabular; hover surface-2; `focus-within` primary-soft. Aksi per baris minimal 44px (tombol small boleh 32px tinggi jika diselipkan dalam target 44px).
  - HP: `table-scroll` dengan `min-width` (520–760px) di dalam area scroll, header sticky di atas area scroll, petunjuk geser bila perlu. **Jangan** membuat body horizontal scroll.
  - Desktop: tabel penuh lewat konten, scroll tidak diperlukan.
- **Nav.** Topbar 52–64px: brand + sublabel (disembunyikan <640), menu, identitas pengguna. Menu aktif: bg primary-soft + teks primary + 600 (bukan hanya warna). Item min-height 44px. Menu menyusul ke baris kedua di HP, bisa digeser.
- **Form.** Grid 1 kolom <640px, 2 kolom ≥640px; gap 12–16px. Field pendapat sisi muka; kombinasi "tanggal + nasabah" boleh 2 kolom di tablet/desktop. Ringkasan total sticky di bawah HP (`padding-bottom: env(safe-area-inset-bottom)`), label + total + tombol simpan. Validasi: pesan ringkas di atas form + per field; `aria-live="polite"` untuk status.
- **Badge/status.** Tinggi 24px, padding 0 8px, radius 999, font 12/600. Varian success/warn/danger/info/admin/petugas dengan bg, teks, border dari token; label teks wajib. Badge bukan pengganti teks keputusan.
- **Empty/loading/error.** Empty: ikon sederhana (bukan ilustrasi besar), judul, penjelasan 1 kalimat, satu aksi. Loading: skeleton baris atau spinner + teks; jangan kosong tanpa indikator. Error form: alert di atas form + per field; error global menampilkan langkah solusi (coba lagi/kontak).
- **Pagination/ringkasan.** Tahap 8/100 contoh; tombol sebelumnya/berikutnya disabled di batas; ringkasan jumlah transaksi di antara tabel dan aksi.
- **Alert.** 4 varian (ok/warn/bad/info) dengan ikon teks/ikon, padding 12–14, radius 12, border 1px; `role="status"` untuk sukses, `role="alert"` untuk error.

## 5. Responsif

- **360, 390, 430px** (HP): satu kolom; judul dan aksi utama ditata ulang; form 1 kolom; tombol submit lebar penuh; tabel di area scroll; nav baris kedua; tidak ada horizontal scroll di body.
- **768–1023px** (tablet): 2 kolom form/kartu bila muat; tabel tetap scroll bila `min-width` lebih lebar.
- **≥1024px** (desktop): konten maks 1200px, padding 32px; kartu grid 2–4 kolom; tabel penuh; nav satu baris.
- Aturan keras: tidak ada `overflow-x` di body; tombol/input ≥44px; input 16px; target sentuh kecil (ikon Hapus) harus punya area 44px; layar 360 diuji dengan data panjang (nama/angka).

## 6. Aksesibilitas

- Kontras: teks utama ≥7:1, sekunder ≥4.5:1, badge/error/warning sesuai tabel; tidak memakai faint untuk teks panjang.
- Setiap interaktif target ≥44×44px; label `<label for>` untuk semua input; `autocomplete` tepat (`username`, `current-password`); `inputmode` numeric; `enterkeyhint` sesuai konteks.
- Fokus terlihat di semua state; tidak menghapus outline; urutan keyboard logis; skip link.
- Tabel: `caption`/`aria-label`, `scope` pada `th`, area scroll fokuskan bila perlu; hindari informasi hanya warna.
- `lang="id"`, satu `h1` per halaman, judul unik; reduced motion dihormati.

## 7. Halaman (kunci)

| Halaman | Tuntutan desain |
| --- | --- |
| Login | Satu tujuan: masuk. Identitas + kata sandi, show/hide opsional, error umum di atas tombol, demo credentials jelas (latihan). Kartu maks 420px desktop, full-bleed minus padding HP. |
| Dashboard | 3–4 KPI (jumlah nasabah, transaksi, setoran bulan ini, saldo). Angka besar 22–32px, label 12–13 muted. Kartu "Bulan ini" + 5 setoran terbaru; empty state punya aksi "Catat setoran pertama". |
| Form setoran | Nasabah + tanggal; baris jenis/berat/subtotal/hapus; tombol tambah baris; total hidup. Ringkasan sticky di HP. Angka format ribuan; validasi per baris dan total. |
| Daftar setoran | 100 transaksi terbaru: ID, tanggal, nasabah, petugas, total, aksi Detail. Area scroll tabel di HP; empty state; tautan ke Rekap untuk data lengkap. |
| Rekap | Filter bulan/nasabah/jenis + terapkan; 4 kartu ringkasan; tabel per jenis dan per nasabah; angka kanan rata; hasil kosong punya pesan; catatan bahwa filter jenis tidak mengubah total periode (sesuai logika app). |

Halaman lain (jenis sampah, penarikan, pengguna) memakai komponen yang sama: list + form, toolbar pencarian/filter, tabel scroll, empty/error. Tidak ada gaya khusus per halaman.

## 8. Asumsi dan batasan

- Semua data di mockup adalah contoh (nama, kode, angka) — bukan data produksi.
- Mockup login tidak memproses nyata; aplikasi tetap memakai sesi/auth asli.
- Tidak menambah fitur/business rule, tidak mengubah API/skema/db/logika.
- Jika konflik desain vs kestabilan: pilih yang tidak merusak fungsi; catat keputusan dan lanjutkan.