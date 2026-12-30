// Helper tampilan: baris setoran dinamis + total saat ini (server tetap sumber kebenaran).
(function () {
    document.addEventListener('DOMContentLoaded', function () {
        var form = document.querySelector('form[data-setoran-form]');
        if (!form) return;

        var template = form.querySelector('[data-baris-template]');
        var tbody = form.querySelector('[data-baris-body]');
        var totalEl = form.querySelector('[data-total-preview]');
        var harga = {};
        try {
            harga = JSON.parse(form.getAttribute('data-harga') || '{}');
        } catch (e) {
            harga = {};
        }

        function barisHTML(jenisId, berat) {
            if (!template) return '';
            return template.innerHTML
                .replace(/__JENIS__/g, jenisId === undefined ? '' : String(jenisId))
                .replace(/__BERAT__/g, berat === undefined ? '' : String(berat));
        }

        function hitungTotal() {
            var total = 0;
            form.querySelectorAll('[data-baris-row]').forEach(function (row) {
                var id = row.querySelector('select[name*="jenis_sampah_id"]');
                var berat = row.querySelector('input[name*="berat_kg"]');
                var rowEl = row.querySelector('.total-baris');
                var rowTotal = 0;
                if (id && berat) {
                    var hargaSatu = Number(harga[id.value] || 0);
                    var kg = parseFloat(berat.value);
                    if (kg > 0 && hargaSatu > 0) {
                        rowTotal = Math.round(kg * hargaSatu);
                    }
                }
                if (rowEl) {
                    rowEl.textContent = 'Rp ' + rowTotal.toLocaleString('id-ID');
                }
                total += rowTotal;
            });
            if (totalEl) totalEl.textContent = 'Total: Rp ' + total.toLocaleString('id-ID');
        }

        form.addEventListener('click', function (e) {
            var tambah = e.target.closest('[data-tambah-baris]');
            if (tambah) {
                if (!tbody) return;
                tbody.insertAdjacentHTML('beforeend', barisHTML());
                var baris = tbody.lastElementChild;
                if (baris) {
                    var input = baris.querySelector('input, select');
                    if (input) input.focus();
                }
                hitungTotal();
                return;
            }

            var hapus = e.target.closest('[data-hapus-baris]');
            if (hapus) {
                var row = hapus.closest('[data-baris-row]');
                if (row) {
                    row.remove();
                    hitungTotal();
                }
            }
        });

        form.addEventListener('input', hitungTotal);
        form.addEventListener('change', hitungTotal);
        hitungTotal();

        // Konfirmasi aksi destruktif (hapus nasabah/setoran/penarikan).
        form.querySelectorAll('form[data-confirm]').forEach(function (f) {
            f.addEventListener('submit', function (e) {
                if (!window.confirm(f.getAttribute('data-confirm'))) {
                    e.preventDefault();
                }
            });
        });

        // State loading tombol simpan (teks asli dipertahankan untuk screen reader via aria-busy).
        document.querySelectorAll('form').forEach(function (f) {
            f.addEventListener('submit', function () {
                var btn = f.querySelector('button[type="submit"]');
                if (btn && !btn.classList.contains('danger')) {
                    btn.classList.add('is-loading');
                    btn.setAttribute('aria-busy', 'true');
                    btn.setAttribute('disabled', 'disabled');
                }
            });
        });
    });
})();