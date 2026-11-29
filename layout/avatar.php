<?php
/* layout/avatar.php - lingkaran inisial akun di header (muncul kalau sudah login) */
if (session_status() === PHP_SESSION_NONE) { session_start(); }

if (isset($_SESSION['is_login'])):
    $nama_akun = $_SESSION['username'] ?? "Petugas";
    $inisial   = mb_substr($nama_akun, 0, 1);
?>
<details class="akun">
    <summary class="akun-avatar" title="<?= htmlspecialchars($nama_akun) ?>" aria-label="Menu akun <?= htmlspecialchars($nama_akun) ?>"><?= htmlspecialchars($inisial) ?></summary>
    <div class="akun-menu">
        <div class="akun-info">
            <small>Masuk sebagai</small>
            <strong><?= htmlspecialchars($nama_akun) ?></strong>
        </div>
        <a href="katalog.php">Data Koleksi</a>
        <a href="tambah_koleksi.php">Tambah Koleksi</a>
        <a href="logout.php" class="akun-keluar">Logout</a>
    </div>
</details>
<?php endif; ?>