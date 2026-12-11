/* =========================================================
   Bika Ambon & Cake Hannasa - Custom Script
   ========================================================= */

document.addEventListener("DOMContentLoaded", function () {
    // Toggle sidebar pada tampilan mobile (dashboard user/admin)
    var sidebarToggle = document.getElementById("sidebarToggle");
    var sidebar = document.querySelector(".sidebar-hannasa");

    if (sidebarToggle && sidebar) {
        sidebarToggle.setAttribute("aria-label", "Buka atau tutup menu");
        sidebarToggle.setAttribute("aria-expanded", "false");
        function tampilkanMenu(buka) {
            sidebar.classList.toggle("show", buka);
            sidebarToggle.setAttribute("aria-expanded", String(buka));
        }
        sidebarToggle.addEventListener("click", function () {
            tampilkanMenu(!sidebar.classList.contains("show"));
        });
        document.addEventListener("click", function (event) {
            if (!sidebar.contains(event.target) && !sidebarToggle.contains(event.target)) {
                tampilkanMenu(false);
            }
        });
        document.addEventListener("keydown", function (event) {
            if (event.key === "Escape" && sidebar.classList.contains("show")) {
                tampilkanMenu(false);
                sidebarToggle.focus();
            }
        });
    }

    document.querySelectorAll(".pilih-bintang").forEach(function (pilihan) {
        pilihan.addEventListener("change", function (event) {
            pilihan.parentElement.querySelector(".skor-ulasan").textContent = event.target.value + " dari 5 bintang";
        });
    });

    // Pesan sukses (.alert-auto-close) ditampilkan sebagai toast di pojok kanan atas,
    // lalu hilang otomatis setelah beberapa detik
    var autoAlerts = document.querySelectorAll(".alert-auto-close");
    if (autoAlerts.length > 0) {
        var wadahToast = document.createElement("div");
        wadahToast.className = "toast-hannasa";
        wadahToast.setAttribute("role", "status");
        wadahToast.setAttribute("aria-live", "polite");
        document.body.appendChild(wadahToast);

        autoAlerts.forEach(function (alert) {
            wadahToast.appendChild(alert);
            setTimeout(function () {
                alert.classList.add("keluar");
                setTimeout(function () {
                    alert.remove();
                }, 500);
            }, 4500);
        });
    }

    // Pratinjau gambar untuk input file yang punya atribut data-preview="idGambar"
    document.querySelectorAll("input[type=file][data-preview]").forEach(function (input) {
        input.addEventListener("change", function () {
            var preview = document.getElementById(input.getAttribute("data-preview"));
            var file = input.files[0];
            if (!preview || !file) {
                return;
            }
            var reader = new FileReader();
            reader.onload = function (e) {
                preview.src = e.target.result;
                preview.classList.remove("d-none");
            };
            reader.readAsDataURL(file);
        });
    });

    // Tombol "Salin" nomor rekening
    document.querySelectorAll(".btn-salin").forEach(function (btn) {
        btn.addEventListener("click", function () {
            var target = document.getElementById(btn.getAttribute("data-target"));
            if (!target || !navigator.clipboard) {
                return;
            }
            navigator.clipboard.writeText(target.textContent.trim()).then(function () {
                var teksAsli = btn.innerHTML;
                btn.innerHTML = '<i class="bi bi-check2"></i> Tersalin';
                setTimeout(function () {
                    btn.innerHTML = teksAsli;
                }, 2000);
            });
        });
    });

    // Konfirmasi sebelum hapus data (produk, user, dll)
    var deleteButtons = document.querySelectorAll(".btn-delete-confirm");
    deleteButtons.forEach(function (btn) {
        btn.addEventListener("click", function (e) {
            var pesan = btn.getAttribute("data-confirm") || "Apakah Anda yakin ingin menghapus data ini?";
            if (!confirm(pesan)) {
                e.preventDefault();
            }
        });
    });

    // Update otomatis subtotal di halaman keranjang ketika jumlah diubah
    var qtyInputs = document.querySelectorAll(".qty-input");
    qtyInputs.forEach(function (input) {
        input.addEventListener("change", function () {
            var harga = parseFloat(input.getAttribute("data-harga")) || 0;
            var jumlah = parseInt(input.value) || 1;
            var subtotalEl = document.getElementById("subtotal-" + input.getAttribute("data-id"));
            if (subtotalEl) {
                var subtotal = harga * jumlah;
                subtotalEl.textContent = "Rp " + subtotal.toLocaleString("id-ID");
            }
        });
    });

    // Preview gambar sebelum upload (form tambah/edit produk)
    var inputGambar = document.getElementById("gambar");
    var previewGambar = document.getElementById("previewGambar");
    if (inputGambar && previewGambar) {
        inputGambar.addEventListener("change", function () {
            var file = inputGambar.files[0];
            if (file) {
                var reader = new FileReader();
                reader.onload = function (e) {
                    previewGambar.src = e.target.result;
                    previewGambar.classList.remove("d-none");
                };
                reader.readAsDataURL(file);
            }
        });
    }

    // Aktifkan menu navbar/sidebar sesuai halaman yang sedang dibuka
    var currentPage = window.location.pathname.split("/").pop();
    var navLinks = document.querySelectorAll(".navbar-hannasa .nav-link, .sidebar-hannasa .nav-link");
    navLinks.forEach(function (link) {
        var href = link.getAttribute("href");
        if (href && href.indexOf(currentPage) !== -1 && currentPage !== "") {
            link.classList.add("active");
        }
    });
});
