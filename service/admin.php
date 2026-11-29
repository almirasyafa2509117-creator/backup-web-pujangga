<?php
// service/admin.php - gerbang akses khusus ADMIN (tambah, edit, hapus koleksi)
include __DIR__ . "/auth.php";   // wajib login dulu

if (!adalah_admin()) {
    http_response_code(403);
    ?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak - PUJANGGA</title>
    <style>
        body { font-family: "Segoe UI", Arial, sans-serif; background: #16302B; min-height: 100vh; margin: 0;
               display: flex; align-items: center; justify-content: center; padding: 16px; }
        .kotak { background: #FFFDF8; border-top: 5px solid #A9472E; border-radius: 10px; padding: 30px; max-width: 420px; text-align: center; }
        h1 { color: #16302B; font-size: 22px; margin: 0 0 8px; }
        p { color: #5C4E37; line-height: 1.6; }
        a { color: #A9472E; font-weight: 700; }
    </style>
</head>
<body>
    <main class="kotak">
        <h1>Akses Ditolak</h1>
        <p>Halaman ini hanya untuk <strong>admin</strong>. Akun Anda hanya dapat melihat data koleksi.</p>
        <p><a href="katalog.php">&larr; Kembali ke Data Koleksi</a></p>
    </main>
</body>
</html>
<?php
    exit();
}