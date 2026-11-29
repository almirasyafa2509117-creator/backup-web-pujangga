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
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px 16px;
            font-family: "Work Sans", "Segoe UI", Arial, sans-serif;
            font-size: 14px;
            line-height: 1.6;
            color: #262524;
            background: #16302B;
        }

        .login-card {
            width: 100%;
            max-width: 400px;
            background: #FFFDF8;
            border-top: 5px solid #A9472E;
            border-radius: 10px;
            padding: 34px 30px 28px;
            box-shadow: 0 18px 40px rgba(0, 0, 0, .35);
        }

        .login-brand { text-align: center; margin-bottom: 24px; }
        .login-logo {
            width: 76px; height: 76px; margin: 0 auto 12px;
            border-radius: 50%; overflow: hidden;
            border: 3px solid #A9472E; background: #F3E7D3;
            display: grid; place-items: center;
        }
        .login-logo img { width: 100%; height: 100%; object-fit: contain; }
        .login-brand h1 { font-size: 24px; letter-spacing: 1px; color: #16302B; }
        .login-brand p  { font-size: 12px; color: #5C4E37; }

        .login-title { font-size: 18px; color: #16302B; margin-bottom: 4px; }
        .login-desc  { font-size: 13px; color: #5C4E37; margin-bottom: 18px; }

        .alert {
            background: #F8E9DF; color: #7A2F12;
            border-left: 4px solid #A9472E; border-radius: 6px;
            padding: 10px 12px; font-size: 13px; margin-bottom: 16px;
            word-break: break-word;
        }

        .field { margin-bottom: 16px; }
        .field label {
            display: block; font-size: 13px; font-weight: 700;
            color: #16302B; margin-bottom: 6px;
        }
        .field input {
            width: 100%; height: 44px; padding: 0 12px;
            border: 1px solid #CCBA9C; border-radius: 6px;
            background: #fff; color: #262524; font-size: 14px;
        }
        .field input:focus {
            outline: 3px solid rgba(169, 71, 46, .3);
            border-color: #A9472E;
        }
        .field input.is-error { border-color: #A9472E; background: #FDF3EE; }
        .field-error { display: block; margin-top: 5px; font-size: 12px; color: #7A2F12; }

        .btn-masuk {
            width: 100%; height: 46px; margin-top: 6px;
            border: none; border-radius: 6px; cursor: pointer;
            background: #A9472E; color: #fff;
            font-size: 14px; font-weight: 700; letter-spacing: .3px;
            transition: background .2s;
        }
        .btn-masuk:hover { background: #8C3A25; }
        .btn-alt { background: transparent; color: #A9472E; border: 2px solid #A9472E; }
        .btn-alt:hover { background: #A9472E; color: #fff; }

        .login-back { text-align: center; margin-top: 14px; font-size: 13px; }
        .login-back a { color: #A9472E; font-weight: 700; text-decoration: none; }
        .login-back a:hover { text-decoration: underline; }
    </style>
</head>
<body>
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