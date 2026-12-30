# SIBAS — Desain UI (formal/bersih modern)

Deliverable desainer untuk redesign UI SIBAS. Tidak ada perubahan `app/`, `public/`, atau backend.

- `spec.md` — spesifikasi desain: token (warna, tipografi, spasi, radius, elevasi), komponen, responsive rules, state, aksesibilitas.
- `implementation-notes.md` — mapping ke view CI4, halaman yang perlu struktur ulang, keputusan & limitasi.
- `mockups/` — mockup HTML statis 6 halaman (login, dashboard, setoran-form, setoran-list, rekap, nasabah) + `assets/sibas.css` & `sibas.js`. Buka langsung di browser; responsif 390→1280.
- `screens/` — screenshot render mockup di 390px dan 1280px (12 PNG).

Cara review cepat: buka `mockups/login.html`, lalu halaman lain; lihat `screens/` untuk gambar jadi.
Target implementasi: `app/Views` + `public/css|js` oleh monkey-dev sesuai `implementation-notes.md`.
