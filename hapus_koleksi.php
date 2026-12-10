<?php
// hapus_koleksi.php - CONTROLLER: menghapus satu koleksi (hanya untuk petugas yang sudah login)
include "service/admin.php";      // session_start() + cek login
include "service/database.php";  // koneksi terpusat ($db)
include "service/koleksi.php";   // fungsi bantu koleksi
siapkan_kolom_koleksi($db);

// Hanya menerima POST agar data tidak terhapus lewat tautan biasa
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nomor = trim(strip_tags($_POST["nomor_inventaris"] ?? ""));

    if ($nomor !== "") {
        // Catat foto unggahan agar berkasnya ikut dihapus
        $foto_lama = null;
        try {
            $r = jalankan_kueri($db, "SELECT foto FROM koleksi WHERE nomor_inventaris = ? LIMIT 1", "s", [$nomor]);
            $foto_lama = $r[0]["foto"] ?? null;
        } catch (mysqli_sql_exception $e) {}

        $stmt = mysqli_prepare($db, "DELETE FROM koleksi WHERE nomor_inventaris = ?");
        mysqli_stmt_bind_param($stmt, "s", $nomor);
        try {
            mysqli_stmt_execute($stmt);
            hapus_foto_unggahan($foto_lama);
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