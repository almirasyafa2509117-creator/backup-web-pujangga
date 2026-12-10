<?php
// daftar.php - pendaftaran akun petugas (INSERT ke tabel users, kata sandi di-hash)

session_start();
include "service/database.php";  // koneksi terpusat ($db)

$sudah_login = isset($_SESSION['is_login']);
$errors      = [];
$username    = "";

if (!$sudah_login && $_SERVER["REQUEST_METHOD"] === "POST") {
    // Sanitasi data
    $username   = trim(strip_tags($_POST["username"] ?? ""));
    $password   = $_POST["password"] ?? "";
    $konfirmasi = $_POST["konfirmasi"] ?? "";

    // Validasi
    if (!preg_match('/^[A-Za-z0-9_]{3,30}$/', $username)) {
        $errors["username"] = "Username 3-30 karakter: huruf, angka, atau garis bawah.";
    }
    if (strlen($password) < 6) {
        $errors["password"] = "Kata sandi minimal 6 karakter.";
    }
    if ($password !== $konfirmasi) {
        $errors["konfirmasi"] = "Konfirmasi kata sandi tidak sama.";
    }

    // Username harus unik
    if (!$errors) {
        $cek = mysqli_prepare($db, "SELECT id_user FROM users WHERE username = ? LIMIT 1");
        mysqli_stmt_bind_param($cek, "s", $username);
        mysqli_stmt_execute($cek);
        mysqli_stmt_store_result($cek);
        if (mysqli_stmt_num_rows($cek) > 0) {
            $errors["username"] = "Username sudah digunakan, silakan ganti!";
        }
        mysqli_stmt_close($cek);
    }

    // Simpan: kata sandi disimpan dalam bentuk hash, bukan teks biasa
    if (!$errors) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = mysqli_prepare($db, "INSERT INTO users (username, password) VALUES (?, ?)");
        mysqli_stmt_bind_param($stmt, "ss", $username, $hash);
        try {
            mysqli_stmt_execute($stmt);
            header("Location: login.php?daftar=sukses");
            exit();
        } catch (mysqli_sql_exception $e) {
            $errors["sistem"] = "Pendaftaran gagal disimpan. Coba lagi.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Akun - PUJANGGA</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Fraunces:opsz,wght@9..144,600&family=Work+Sans:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="auth.css?v=<?= @filemtime(__DIR__ . '/auth.css') ?>">
</head>
<body>
    <div class="gelembung-latar" aria-hidden="true"><span></span><span></span><span></span><span></span><span></span><span></span><span></span></div>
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
            <p class="login-desc">Keluar dulu jika ingin mendaftarkan akun lain.</p>
            <a href="logout.php" class="btn-masuk" style="display:flex; align-items:center; justify-content:center; text-decoration:none;">Logout</a>
        <?php else: ?>
            <h2 class="login-title">Daftar Akun</h2>
            <p class="login-desc">Buat akun dulu agar bisa masuk dan mengelola koleksi.</p>

            <?php if (isset($errors["sistem"])): ?>
                <div class="alert" role="alert"><?= htmlspecialchars($errors["sistem"]) ?></div>
            <?php endif; ?>

            <form method="POST" action="daftar.php">
                <div class="field">
                    <label for="username">Username</label>
                    <input type="text" id="username" name="username" maxlength="30"
                           value="<?= htmlspecialchars($username) ?>"
                           class="<?= isset($errors['username']) ? 'is-error' : '' ?>"
                           autocomplete="username" required autofocus>
                    <?php if (isset($errors["username"])): ?>
                        <small class="field-error"><?= htmlspecialchars($errors["username"]) ?></small>
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label for="password">Kata Sandi</label>
                    <input type="password" id="password" name="password"
                           class="<?= isset($errors['password']) ? 'is-error' : '' ?>"
                           autocomplete="new-password" required>
                    <?php if (isset($errors["password"])): ?>
                        <small class="field-error"><?= htmlspecialchars($errors["password"]) ?></small>
                    <?php endif; ?>
                </div>
                <div class="field">
                    <label for="konfirmasi">Ulangi Kata Sandi</label>
                    <input type="password" id="konfirmasi" name="konfirmasi"
                           class="<?= isset($errors['konfirmasi']) ? 'is-error' : '' ?>"
                           autocomplete="new-password" required>
                    <?php if (isset($errors["konfirmasi"])): ?>
                        <small class="field-error"><?= htmlspecialchars($errors["konfirmasi"]) ?></small>
                    <?php endif; ?>
                </div>
                <button type="submit" class="btn-masuk">Daftar</button>
            </form>
            <p class="login-back" style="margin-top:12px;">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        <?php endif; ?>

        <p class="login-back"><a href="index.html">&larr; Kembali ke Beranda</a></p>
    </main>
</body>
</html>