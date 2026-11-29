<?php
/* layout/header.php - header + navbar untuk halaman PHP (+ fungsi avatar inisial) */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

// Hanya akun "admin" yang boleh mengelola koleksi
if (!function_exists('adalah_admin')) {
    function adalah_admin() {
        return isset($_SESSION['is_login']) && ($_SESSION['username'] ?? '') === 'admin';
    }
}

// CSS avatar + dropdown (hanya keluar kalau sudah login)
function avatar_css() {
    if (!isset($_SESSION['is_login'])) { return ''; }
    return <<<'CSS'
<style>
.akun { position: relative; margin-left: 4px; }
.akun summary { list-style: none; }
.akun summary::-webkit-details-marker { display: none; }
.akun-avatar {
    width: 40px; height: 40px; border-radius: 50%;
    border: 2px solid #fff; background: var(--hijau, #16302B); color: #fff;
    display: flex; align-items: center; justify-content: center;
    font-size: 18px; font-weight: 700; cursor: pointer; user-select: none;
}
.akun-avatar:hover, .akun[open] .akun-avatar { box-shadow: 0 0 0 3px rgba(255, 255, 255, .55); }
.akun-menu {
    position: absolute; right: 0; top: calc(100% + 12px); z-index: 100; width: 230px;
    background: var(--putih, #FFFDF8); border: 1px solid var(--border, #CCBA9C); border-radius: 8px;
    box-shadow: 0 14px 30px rgba(0, 0, 0, .28); overflow: hidden;
}
.akun-info { padding: 14px 16px; background: var(--krem, #F3E7D3); border-bottom: 1px solid var(--border, #CCBA9C); }
.akun-info small { display: block; color: var(--teks-muda, #5C4E37); font-size: 11px; }
.akun-info strong { display: block; color: var(--hijau, #16302B); font-size: 15px; overflow-wrap: anywhere; }
.akun-menu a { display: block; padding: 11px 16px; color: var(--teks, #262524); font-size: 13px; font-weight: 600; }
.akun-menu a:hover { background: var(--krem, #F3E7D3); text-decoration: none; }
.akun-menu a.akun-keluar { color: var(--aksen, #A9472E); border-top: 1px solid var(--border-muda, #E0D5C0); }
</style>
CSS;
}

// Lingkaran inisial + menu dropdown (hanya keluar kalau sudah login)
function avatar_html() {
    if (!isset($_SESSION['is_login'])) { return ''; }

    $nama    = $_SESSION['username'] ?? 'Petugas';
    $inisial = mb_strtoupper(mb_substr($nama, 0, 1));
    $nama_h  = htmlspecialchars($nama, ENT_QUOTES, 'UTF-8');
    $ini_h   = htmlspecialchars($inisial, ENT_QUOTES, 'UTF-8');

    return '<details class="akun">'
         . '<summary class="akun-avatar" title="' . $nama_h . '" aria-label="Menu akun ' . $nama_h . '">' . $ini_h . '</summary>'
         . '<div class="akun-menu">'
         . '<div class="akun-info"><small>Masuk sebagai</small><strong>' . $nama_h . '</strong></div>'
         . '<a href="katalog.php">Data Koleksi</a>'
         . (adalah_admin() ? '<a href="tambah_koleksi.php">Tambah Koleksi</a>' : '')
         . '<a href="logout.php" class="akun-keluar">Logout</a>'
         . '</div>'
         . '</details>';
}

// Halaman .html hanya butuh fungsi di atas, bukan tampilan header di bawah
if (defined("HANYA_FUNGSI")) { return; }
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($judul_halaman ?? "PUJANGGA") ?> - PUJANGGA</title>
    <link rel="stylesheet" href="style.css?v=<?= @filemtime(dirname(__DIR__) . '/style.css') ?>">
    <script src="tema.js?v=<?= @filemtime(dirname(__DIR__) . '/tema.js') ?>"></script>
    <?= avatar_css() ?>
</head>
<body>
    <a href="#konten" class="skip-link">Lewati ke konten utama</a>

    <header class="header">
        <a href="index.html" class="brand">
            <div class="logo"><img src="logo.jpg" alt="Logo PUJANGGA"></div>
            <div class="brand-text">
                <h1>PUJANGGA</h1>
                <p>Pustaka Jawa Tengah Gumelar</p>
            </div>
        </a>
        <div class="header-tools">
            <form class="header-search" action="katalog.html" role="search" aria-label="Pencarian koleksi">
                <input type="search" name="q" placeholder="Cari judul, pengarang atau kata kunci..." aria-label="Cari koleksi">
                <button type="submit">Cari</button>
            </form>
            <?= avatar_html() ?>
        </div>
    </header>

    <?php
    // Penanda halaman aktif (diisi dari halaman yang memanggil header ini)
    $halaman_aktif = $halaman_aktif ?? "akses";
    $sudah_login = isset($_SESSION['is_login']);
    ?>
    <nav class="navbar" aria-label="Navigasi utama">
        <a href="index.html">Beranda</a>
        <a href="index.html#tentang">Tentang Kami</a>
        <a href="index.html#layanan">Layanan</a>
        <a href="katalog.html">Katalog</a>
        <a href="formulir.html">Pendaftaran</a>
        <a href="validasi.php" <?= $halaman_aktif === "akses" ? 'class="active" aria-current="page"' : "" ?>>Akses Koleksi</a>
        <a href="index.html#testimoni">Testimoni</a>
        <?php if ($sudah_login): ?>
        <a href="katalog.php" <?= $halaman_aktif === "data" ? 'class="active" aria-current="page"' : "" ?>>Data Koleksi</a>
        <?php if (adalah_admin()): ?>
        <a href="tambah_koleksi.php" <?= $halaman_aktif === "tambah" ? 'class="active" aria-current="page"' : "" ?>>Tambah Koleksi</a>
        <?php endif; ?>
        <a href="logout.php" class="nav-aksi">Logout</a>
        <?php else: ?>
        <a href="login.php" class="nav-aksi">Login</a>
        <?php endif; ?>
    </nav>