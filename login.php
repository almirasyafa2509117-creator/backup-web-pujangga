<?php
// login.php - otentikasi petugas memakai session + database (db_glam, tabel users)

session_start();

$sudah_login    = isset($_SESSION['is_login']);
if ($sudah_login) {
    // Cookie nama untuk inisial di pojok kanan atas (dibaca akun.js)
    setcookie("pj_user", $_SESSION['username'] ?? "Petugas", 0, "/");
}
$error_username = "";
$error_password = "";
$error_sistem   = "";
$username       = "";
$info_daftar    = (($_GET["daftar"] ?? "") === "sukses");

if (!$sudah_login && $_SERVER["REQUEST_METHOD"] === "POST") {
    $username = trim($_POST["username"] ?? "");
    $password = $_POST["password"] ?? "";

    try {
        // Matikan mode exception bawaan PHP 8.1+ supaya error ditangani manual di bawah
        mysqli_report(MYSQLI_REPORT_OFF);

        $koneksi = @new mysqli("127.0.0.1", "root", "", "db_glam");
        if ($koneksi->connect_errno) {
            throw new Exception("Tidak bisa terhubung ke database: " . $koneksi->connect_error);
        }

        $stmt = $koneksi->prepare("SELECT id_user, username, password FROM users WHERE username = ? LIMIT 1");
        if (!$stmt) {
            throw new Exception("Query gagal disiapkan: " . $koneksi->error);
        }

        $stmt->bind_param("s", $username);
        $stmt->execute();
        $stmt->bind_result($db_id, $db_username, $db_password);
        $ketemu = $stmt->fetch();
        $stmt->close();
        $koneksi->close();

        if (!$ketemu) {
            $error_username = "Username tidak ditemukan.";
        } elseif (!password_verify($password, $db_password)) {
            $error_password = "Kata sandi salah.";
        } else {
            session_regenerate_id(true);
            $_SESSION['is_login'] = true;
            $_SESSION['username'] = $db_username;
            setcookie("pj_user", $db_username, 0, "/");   // dibaca akun.js untuk inisial
            header("Location: index.html");
            exit();
        }
    } catch (Throwable $e) {
        // Tampil di halaman, bukan layar putih
        error_log("[login.php] " . $e->getMessage());
        $error_sistem = "Layanan sedang bermasalah. Silakan coba beberapa saat lagi.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk Petugas - PUJANGGA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Work+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="auth.css?v=<?= @filemtime(__DIR__ . '/auth.css') ?>">
</head>
<body class="tanpa-gelembung">
    <main class="login-card">
        <div class="login-brand">
            <div class="login-logo">
                <img src="logo.jpg" alt="Logo PUJANGGA" onerror="this.style.display='none'">
            </div>
            <h1>PUJANGGA</h1>
            <p>Pustaka Jawa Tengah Gumelar</p>
        </div>

        <?php if ($sudah_login): ?>
            <h2 class="login-title">Kamu sudah masuk</h2>
            <p class="login-desc">Masuk sebagai <strong><?= htmlspecialchars($_SESSION['username'] ?? "Petugas") ?></strong>. Silakan kelola data koleksi.</p>
            <?php if (($_SESSION['username'] ?? '') === 'admin'): ?>
            <a href="tambah_koleksi.php" class="btn-masuk" style="display:flex; align-items:center; justify-content:center; text-decoration:none;">Tambah Koleksi</a>
            <?php endif; ?>
            <a href="katalog.php" class="btn-masuk btn-alt" style="display:flex; align-items:center; justify-content:center; text-decoration:none;">Lihat Data Koleksi</a>
            <a href="logout.php" class="btn-masuk btn-alt" style="display:flex; align-items:center; justify-content:center; text-decoration:none;">Logout</a>
        <?php else: ?>
            <h2 class="login-title">Masuk Petugas</h2>
            <p class="login-desc">Masuk untuk mengelola data koleksi.</p>

            <?php if ($info_daftar): ?>
                <div class="alert" role="status" style="background:#E7F0E8; color:#3A2415; border-left-color:#3F7D58;">Pendaftaran berhasil. Silakan masuk.</div>
            <?php endif; ?>
            <?php if ($error_sistem !== ""): ?>
                <div class="alert" role="alert"><?= htmlspecialchars($error_sistem) ?></div>
            <?php endif; ?>

            <form method="POST" action="login.php">
                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username"
                           value="<?= htmlspecialchars($username) ?>"
                           class="<?= $error_username ? 'is-error' : '' ?>"
                           autocomplete="username" required autofocus>
                    <?php if ($error_username): ?>
                        <small class="field-error"><?= htmlspecialchars($error_username) ?></small>
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password"
                           class="<?= $error_password ? 'is-error' : '' ?>"
                           autocomplete="current-password" required>
                    <?php if ($error_password): ?>
                        <small class="field-error"><?= htmlspecialchars($error_password) ?></small>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn-masuk">Masuk</button>
            </form>
            <p class="login-back" style="margin-top:12px;">Belum punya akun? <a href="daftar.php">Daftar di sini</a></p>
        <?php endif; ?>

        <p class="login-back"><a href="index.html">&larr; Kembali ke Beranda</a></p>
    </main>
</body>
</html>