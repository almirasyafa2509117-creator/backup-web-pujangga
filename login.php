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
                <div class="alert" role="status" style="background:#E7F0E8; color:#16302B; border-left-color:#3F7D58;">Pendaftaran berhasil. Silakan masuk.</div>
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