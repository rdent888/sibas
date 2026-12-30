/* SIBAS — mockup interaksi statis.
   Tujuannya: membuktikan state (total otomatis, tambah/hapus baris, dialog)
   tanpa menyimpan data. Semua aksi menampilkan status "mockup". */
(function () {
  "use strict";

  var IDR = new Intl.NumberFormat("id-ID", {
    style: "currency",
    currency: "IDR",
    maximumFractionDigits: 0
  });

  function rp(value) {
    return IDR.format(Math.round(Number(value) || 0));
  }

  /* ---------- login (mockup: kredensial tidak divalidasi) ---------- */
  var loginForm = document.getElementById("login-form");
  if (loginForm) {
    loginForm.addEventListener("submit", function (event) {
      event.preventDefault();
      if (!loginForm.checkValidity()) {
        loginForm.reportValidity();
        return;
      }
      window.location.href = "dashboard.html";
    });
  }

  function statusEl(container) {
    var box = container.querySelector("[data-status]");
    if (box) return box;
    box = document.createElement("div");
    box.setAttribute("data-status", "");
    box.className = "alert alert-info";
    box.setAttribute("role", "status");
    box.hidden = true;
    var head = container.querySelector(".page-head");
    if (head) head.after(box);
    else container.prepend(box);
    return box;
  }

  function notify(container, message) {
    var box = statusEl(container);
    box.textContent = message;
    box.hidden = false;
  }

  /* ---------- form setoran: baris, subtotal, total ---------- */
  var form = document.querySelector("[data-setoran-form]");
  if (form) {
    var body = form.querySelector("[data-baris-body]");
    var template = form.querySelector("[data-baris-template]");
    var totalPreview = form.querySelector("[data-total-preview]");
    var totalLive = form.querySelector("[data-total-live]");

    function rowTotal(row) {
      var select = row.querySelector("[data-jenis]");
      var berat = row.querySelector("[data-berat]");
      var subtotal = row.querySelector("[data-subtotal]");
      var price = 0;
      if (select && select.selectedOptions.length) {
        price = Number(select.selectedOptions[0].getAttribute("data-harga")) || 0;
      }
      var kg = Number(berat && berat.value);
      if (!isFinite(kg) || kg < 0) kg = 0;
      var value = Math.round(kg * price);
      if (subtotal) subtotal.textContent = rp(value);
      return value;
    }

    function recompute() {
      var total = 0;
      Array.prototype.forEach.call(body.querySelectorAll("[data-baris-row]"), function (row) {
        total += rowTotal(row);
      });
      if (totalPreview) {
        var strong = totalPreview.querySelector("strong");
        if (strong) strong.textContent = rp(total);
        else totalPreview.textContent = "Total: " + rp(total);
      }
      if (totalLive) totalLive.textContent = rp(total);
    }

    form.addEventListener("input", recompute);
    form.addEventListener("change", recompute);

    form.addEventListener("click", function (event) {
      var add = event.target.closest("[data-tambah-baris]");
      if (add && template && body) {
        var node = template.content.firstElementChild.cloneNode(true);
        body.appendChild(node);
        recompute();
        var input = node.querySelector("[data-berat]");
        if (input) input.focus();
        return;
      }

      var del = event.target.closest("[data-hapus-baris]");
      if (del) {
        var rows = body.querySelectorAll("[data-baris-row]");
        if (rows.length > 1) {
          del.closest("[data-baris-row]").remove();
        } else {
          var only = rows[0];
          var select = only.querySelector("[data-jenis]");
          var input = only.querySelector("[data-berat]");
          if (select) select.selectedIndex = 0;
          if (input) input.value = "";
          rowTotal(only);
        }
        recompute();
      }
    });

    form.addEventListener("submit", function (event) {
      event.preventDefault();
      notify(form, "Mode mockup: setoran tidak disimpan.");
    });

    recompute();
  }

  /* ---------- dialog detail setoran ---------- */
  var detail = document.getElementById("detail-dialog");
  if (detail) {
    detail.querySelectorAll("[data-close-dialog]").forEach(function (btn) {
      btn.addEventListener("click", function () { detail.close(); });
    });
    detail.addEventListener("click", function (event) {
      if (event.target === detail) detail.close();
    });

    document.addEventListener("click", function (event) {
      var trigger = event.target.closest("[data-detail-row]");
      if (!trigger) return;
      var id = trigger.getAttribute("data-detail");
      document.getElementById("detail-title").textContent = "Detail Setoran #" + id;
      document.getElementById("detail-nasabah").textContent = trigger.getAttribute("data-nasabah") || "—";
      document.getElementById("detail-tanggal").textContent = trigger.getAttribute("data-tanggal") || "—";
      document.getElementById("detail-petugas").textContent = trigger.getAttribute("data-petugas") || "—";
      document.getElementById("detail-total").textContent = rp(trigger.getAttribute("data-total") || 0);

      var items = document.getElementById("detail-items");
      items.textContent = "";
      var raw = [];
      try {
        raw = JSON.parse(trigger.getAttribute("data-items") || "[]");
      } catch (err) {
        raw = [];
      }
      raw.forEach(function (item) {
        var tr = document.createElement("tr");
        var nama = document.createElement("td");
        nama.textContent = item[0] || "—";
        var berat = document.createElement("td");
        berat.className = "num";
        berat.textContent = item[1] || "—";
        var nilai = document.createElement("td");
        nilai.className = "num";
        nilai.textContent = item[2] || "—";
        tr.appendChild(nama);
        tr.appendChild(berat);
        tr.appendChild(nilai);
        items.appendChild(tr);
      });

      if (!detail.open) detail.showModal();
    });
  }

  /* ---------- dialog tambah/edit nasabah ---------- */
  var nasabahDialog = document.getElementById("nasabah-dialog");
  if (nasabahDialog) {
    var formNasabah = nasabahDialog.querySelector("[data-nasabah-form]");
    var title = document.getElementById("nasabah-dialog-title");
    var submitLabel = document.getElementById("nasabah-submit-label");
    var status = document.getElementById("nasabah-status");

    function openNasabah(mode, data) {
      var isEdit = mode === "edit";
      title.textContent = isEdit ? "Edit Nasabah" : "Tambah Nasabah";
      submitLabel.textContent = isEdit ? "Perbarui Nasabah" : "Simpan Nasabah";
      formNasabah.reset();
      if (isEdit && data) {
        formNasabah.elements.kode_nasabah.value = data.kode || "";
        formNasabah.elements.nama.value = data.nama || "";
        formNasabah.elements.no_hp.value = data.no_hp || "";
        formNasabah.elements.alamat.value = data.alamat || "";
      }
      if (status) { status.hidden = true; status.textContent = ""; }
      if (!nasabahDialog.open) nasabahDialog.showModal();
    }

    document.addEventListener("click", function (event) {
      var add = event.target.closest("[data-nasabah-add]");
      if (add) { openNasabah("add"); return; }

      var edit = event.target.closest("[data-edit-nasabah]");
      if (edit) {
        openNasabah("edit", {
          kode: edit.getAttribute("data-kode") || "",
          nama: edit.getAttribute("data-nama") || "",
          no_hp: edit.getAttribute("data-no-hp") || "",
          alamat: edit.getAttribute("data-alamat") || ""
        });
      }
    });

    nasabahDialog.querySelectorAll("[data-close-dialog]").forEach(function (btn) {
      btn.addEventListener("click", function () { nasabahDialog.close(); });
    });

    nasabahDialog.addEventListener("click", function (event) {
      if (event.target === nasabahDialog) nasabahDialog.close();
    });

    formNasabah.addEventListener("submit", function (event) {
      event.preventDefault();
      if (status) {
        status.textContent = "Mode mockup: data nasabah tidak disimpan.";
        status.hidden = false;
      }
    });
  }

  /* ---------- pencarian nasabah (mockup: filter 6 contoh) ---------- */
  var searchForm = document.querySelector("[data-search-form]");
  if (searchForm) {
    var searchInput = searchForm.querySelector("[data-search-input]");
    var tbody = document.querySelector("[data-tbody]");
    var count = document.querySelector("[data-count]");

    function applyFilter() {
      if (!searchInput || !tbody) return;
      var q = (searchInput.value || "").trim().toLowerCase();
      var rows = Array.prototype.slice.call(tbody.querySelectorAll("tr[data-search]"));
      var shown = 0;
      rows.forEach(function (row) {
        var hay = (row.getAttribute("data-search") || "").toLowerCase();
        var match = !q || hay.indexOf(q) !== -1;
        row.hidden = !match;
        if (match) shown += 1;
      });
      var empty = tbody.querySelector("tr[data-empty]");
      if (empty) empty.hidden = shown !== 0;
      if (count) count.textContent = shown + " dari 120 nasabah";
    }

    searchForm.addEventListener("submit", function (event) {
      event.preventDefault();
      applyFilter();
    });
    if (searchInput) searchInput.addEventListener("input", applyFilter);
    applyFilter();
  }

  /* ---------- konfirmasi hapus (statis) ---------- */
  document.addEventListener("submit", function (event) {
    var form = event.target.closest("[data-confirm]");
    if (!form) return;
    event.preventDefault();
    var ok = window.confirm(form.getAttribute("data-confirm") || "Lanjutkan?");
    if (ok) {
      notify(document.body, "Mode mockup: data tidak dihapus.");
    }
  });
})();
