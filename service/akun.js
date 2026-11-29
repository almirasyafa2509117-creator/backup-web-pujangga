// service/akun.js - inisial akun di pojok kanan header + menu petugas di navbar
(function () {
    var tools = document.querySelector(".header-tools");
    if (!tools) { console.warn("[akun.js] .header-tools tidak ada di halaman ini"); return; }
    if (document.querySelector(".akun")) { return; }

    // status.php dicari relatif ke lokasi akun.js (satu folder: service/)
    var skrip = document.currentScript;
    var urlStatus = skrip && skrip.src ? new URL("status.php", skrip.src).href : "service/status.php";

    var css = [
        ".akun { position: relative; margin-left: 4px; }",
        ".akun-avatar { width: 40px; height: 40px; padding: 0; border: 2px solid #fff; border-radius: 50%; cursor: pointer;",
        "  display: grid; place-items: center; background: var(--hijau, #16302B); color: #fff;",
        "  font: 700 18px/1 'Work Sans', 'Segoe UI', Arial, sans-serif; text-transform: uppercase; }",
        ".akun-avatar:hover, .akun-avatar[aria-expanded='true'] { box-shadow: 0 0 0 3px rgba(255,255,255,.55); }",
        ".akun-menu { position: absolute; right: 0; top: calc(100% + 12px); z-index: 100; width: 230px;",
        "  background: var(--putih, #FFFDF8); border: 1px solid var(--border, #CCBA9C); border-radius: 8px;",
        "  box-shadow: 0 14px 30px rgba(0,0,0,.28); overflow: hidden; }",
        ".akun-menu[hidden] { display: none; }",
        ".akun-info { padding: 14px 16px; background: var(--krem, #F3E7D3); border-bottom: 1px solid var(--border, #CCBA9C); }",
        ".akun-info small { display: block; color: var(--teks-muda, #5C4E37); font-size: 11px; }",
        ".akun-info strong { display: block; color: var(--hijau, #16302B); font-size: 15px; overflow-wrap: anywhere; }",
        ".akun-menu a { display: block; padding: 11px 16px; color: var(--teks, #262524); font-size: 13px; font-weight: 600; text-decoration: none; }",
        ".akun-menu a:hover { background: var(--krem, #F3E7D3); }",
        ".akun-menu a.akun-keluar { color: var(--aksen, #A9472E); border-top: 1px solid var(--border-muda, #E0D5C0); }"
    ].join("\n");
    var gaya = document.createElement("style");
    gaya.textContent = css;
    document.head.appendChild(gaya);

    // Navbar: "Login" berubah jadi menu petugas (di halaman .html)
    function ubahNavbar() {
        var nav = document.querySelector(".navbar");
        var login = nav && nav.querySelector('a[href="login.php"]');
        if (!login) { return; }
        [["katalog.php", "Data Koleksi"], ["tambah_koleksi.php", "Tambah Koleksi"], ["logout.php", "Logout"]]
            .forEach(function (m) {
                var a = document.createElement("a");
                a.href = m[0];
                a.textContent = m[1];
                if (m[0] === "logout.php") { a.className = "nav-aksi"; }
                nav.insertBefore(a, login);
            });
        nav.removeChild(login);
    }

    // Lingkaran inisial di header
    function tampilkanAkun(nama) {
        var wadah = document.createElement("div");
        wadah.className = "akun";
        wadah.innerHTML =
            '<button type="button" class="akun-avatar" aria-haspopup="true" aria-expanded="false"></button>' +
            '<div class="akun-menu" hidden>' +
            '<div class="akun-info"><small>Masuk sebagai</small><strong></strong></div>' +
            '<a href="katalog.php">Data Koleksi</a>' +
            '<a href="tambah_koleksi.php">Tambah Koleksi</a>' +
            '<a href="logout.php" class="akun-keluar">Logout</a></div>';

        var tombol = wadah.querySelector(".akun-avatar");
        var menu = wadah.querySelector(".akun-menu");
        tombol.textContent = String(nama).trim().charAt(0).toUpperCase() || "?";
        tombol.setAttribute("aria-label", "Menu akun " + nama);
        wadah.querySelector("strong").textContent = nama;

        function atur(buka) {
            menu.hidden = !buka;
            tombol.setAttribute("aria-expanded", buka ? "true" : "false");
        }
        tombol.addEventListener("click", function (e) { e.stopPropagation(); atur(menu.hidden); });
        document.addEventListener("click", function (e) { if (!wadah.contains(e.target)) { atur(false); } });
        document.addEventListener("keydown", function (e) { if (e.key === "Escape") { atur(false); } });
        tools.appendChild(wadah);
    }

    // Tanya server: sudah login atau belum?
    fetch(urlStatus, { credentials: "same-origin", cache: "no-store" })
        .then(function (r) {
            if (!r.ok) { throw new Error("status.php tidak ketemu (HTTP " + r.status + ") di " + urlStatus); }
            return r.text();
        })
        .then(function (teks) {
            var d;
            try { d = JSON.parse(teks); }
            catch (e) { throw new Error("status.php tidak mengembalikan JSON. Halaman ini kemungkinan tidak dibuka lewat XAMPP (localhost)."); }
            if (d.login) { ubahNavbar(); tampilkanAkun(d.username); }
            else { console.info("[akun.js] belum login di alamat ini"); }
        })
        .catch(function (e) { console.error("[akun.js]", e.message); });
})();