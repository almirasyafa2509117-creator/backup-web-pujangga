<?php
// hapus_koleksi.php - CONTROLLER: menghapus satu koleksi (hanya untuk petugas yang sudah login)
include "service/admin.php";      // session_start() + cek login
include "service/database.php";  // koneksi terpusat ($db)

// Hanya menerima POST agar data tidak terhapus lewat tautan biasa
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomor = trim(strip_tags($_POST["nomor_inventaris"] ?? ""));

    if ($nomor !== "") {
        $stmt = mysqli_prepare($db, "DELETE FROM koleksi WHERE nomor_inventaris = ?");
        mysqli_stmt_bind_param($stmt, "s", $nomor);
        try {
            mysqli_stmt_execute($stmt);
            header("Location: katalog.php?status=dihapus");
            exit();
        } catch (mysqli_sql_exception $e) {
            header("Location: katalog.php?status=gagal");
            exit();
        }
    }
}
header("Location: katalog.php");
exit();