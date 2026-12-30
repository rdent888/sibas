# Bukti UI SIBAS

Screenshot utama pada lewat 390px (mobile), plus bukti desktop dan audit responsif.

| File | Layar |
| --- | --- |
| `390-login.png` | Halaman login |
| `390-dashboard.png` | Dashboard |
| `390-setoran-form.png` | Form setoran (2 baris, subtotal per baris + total) |
| `390-rekap.png` | Rekap & laporan |
| `390-nasabah.png` | Daftar nasabah |
| `390-rekap-table.png` | Rekap, tabel digeser ke kanan (kolom lengkap) |
| `1280-login.png` | Login desktop |
| `1280-dashboard.png` | Dashboard desktop |

`audit.json` berisi hasil ukur otomatis pada 360/390/430/1280:

- `overflowX` = 0 (tidak ada horizontal scroll di body)
- `smallCount` = 0 (tombol/input di bawah 44px)
- `inputFontUnder16` = kosong (input 16px, cegah zoom iOS)
- `page_errors` = kosong

Catatan interaksi: `public/js/app.js` menghitung subtotal per baris dan total keseluruhan
saat jenis/berat diubah. Server tetap sumber kebenaran; perubahan ini hanya tampilan.
Total yang lama selalu Rp 0 karena selector CSS gagal pada nama `baris[jenis_sampah_id][]`.