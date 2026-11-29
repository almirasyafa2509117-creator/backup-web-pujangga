// tema.js - mode gelap/terang. Pilihan disimpan di localStorage; default mengikuti sistem.
(function () {
    var KUNCI = "pj_tema";
    var akar = document.documentElement;
    var tema = null;
    try { tema = localStorage.getItem(KUNCI); } catch (e) {}
    if (tema !== "dark" && tema !== "light") {
        tema = (window.matchMedia && matchMedia("(prefers-color-scheme: dark)").matches) ? "dark" : "light";
    }
    akar.setAttribute("data-theme", tema);   // dipasang sebelum halaman digambar (tanpa kedip)

    var IKON_BULAN = '<svg viewBox="0 0 24 24" width="20" height="20" fill="currentColor" aria-hidden="true"><path d="M21 14.5A9 9 0 0 1 9.5 3a9 9 0 1 0 11.5 11.5z"/></svg>';
    var IKON_MATAHARI = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><circle cx="12" cy="12" r="4.5" fill="currentColor"/><path d="M12 2v2.5M12 19.5V22M2 12h2.5M19.5 12H22M4.9 4.9l1.8 1.8M17.3 17.3l1.8 1.8M4.9 19.1l1.8-1.8M17.3 6.7l1.8-1.8"/></svg>';

    function perbarui(tombol) {
        var gelap = akar.getAttribute("data-theme") === "dark";
        var label = gelap ? "Ganti ke mode terang" : "Ganti ke mode gelap";
        tombol.setAttribute("aria-pressed", gelap ? "true" : "false");
        tombol.setAttribute("aria-label", label);
        tombol.title = label;
        tombol.innerHTML = gelap ? IKON_MATAHARI : IKON_BULAN;
    }

    document.addEventListener("DOMContentLoaded", function () {
        var wadah = document.querySelector(".header-tools");
        if (!wadah) { return; }
        var tombol = document.createElement("button");
        tombol.type = "button";
        tombol.className = "tema-toggle";
        perbarui(tombol);
        tombol.addEventListener("click", function () {
            var baru = akar.getAttribute("data-theme") === "dark" ? "light" : "dark";
            akar.setAttribute("data-theme", baru);
            try { localStorage.setItem(KUNCI, baru); } catch (e) {}
            perbarui(tombol);
        });
        wadah.insertBefore(tombol, wadah.querySelector(".akun"));
    });
})();

// Sorotan menu mengikuti bagian yang sedang dilihat (Tentang Kami, Layanan, Testimoni) di beranda.
(function () {
    document.addEventListener("DOMContentLoaded", function () {
        var nav = document.querySelector(".navbar");
        if (!nav) { return; }
        var tautan = [].slice.call(nav.querySelectorAll("a"));
        var beranda = null, bagian = [];
        tautan.forEach(function (a) {
            var href = a.getAttribute("href") || "";
            var i = href.indexOf("#");
            if (href === "index.html") { beranda = a; }
            if (i > -1 && href.slice(0, i) === "index.html") {
                var el = document.getElementById(href.slice(i + 1));
                if (el) { bagian.push({ a: a, el: el }); }
            }
        });
        if (!beranda || bagian.length === 0) { return; }   // hanya di halaman beranda

        function aktifkan(target) {
            [beranda].concat(bagian.map(function (b) { return b.a; })).forEach(function (a) {
                var hidup = (a === target);
                a.classList.toggle("active", hidup);
                if (hidup) { a.setAttribute("aria-current", "page"); } else { a.removeAttribute("aria-current"); }
            });
        }
        function periksa() {
            var batas = nav.offsetHeight + 120, saatIni = beranda;
            bagian.forEach(function (b) {
                if (b.el.getBoundingClientRect().top <= batas) { saatIni = b.a; }
            });
            if (window.innerHeight + window.scrollY >= document.body.scrollHeight - 4) {
                saatIni = bagian[bagian.length - 1].a;   // dasar halaman = bagian terakhir
            }
            aktifkan(saatIni);
        }
        window.addEventListener("scroll", periksa, { passive: true });
        window.addEventListener("resize", periksa);
        bagian.forEach(function (b) { b.a.addEventListener("click", function () { aktifkan(b.a); }); });
        periksa();
    });
})();