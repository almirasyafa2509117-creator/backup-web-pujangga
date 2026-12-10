<?php
// service/database.php - koneksi terpusat + pemeriksaan tabel otomatis
$hostname      = "localhost";
$username      = "root";
$password      = "";
$database_name = "db_glam";

mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

try {
    $db = mysqli_connect($hostname, $username, $password, $database_name);
    mysqli_set_charset($db, "utf8mb4");
} catch (mysqli_sql_exception $e) {
    if (defined("DB_LUNAK")) {
        $db = null;   // halaman publik tetap tampil, tanpa data koleksi
    } else {
        die("Koneksi basis data gagal: " . $e->getMessage());
    }
}

/**
 * Memastikan tabel "users" dan "anggota" ada dan kolomnya lengkap.
 * Penyebab umum "sudah daftar tapi belum terdaftar": tabel anggota belum dibuat
 * atau kolomnya tidak sama dengan yang dipakai INSERT.
 */
function pastikan_tabel($db)
{
    mysqli_query($db, "CREATE TABLE IF NOT EXISTS users (
        id_user  INT AUTO_INCREMENT PRIMARY KEY,
        username VARCHAR(30)  NOT NULL UNIQUE,
        password VARCHAR(255) NOT NULL
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    mysqli_query($db, "CREATE TABLE IF NOT EXISTS anggota (
        id_anggota       INT AUTO_INCREMENT PRIMARY KEY,
        nama             VARCHAR(60)  NOT NULL,
        email            VARCHAR(120) NOT NULL UNIQUE,
        hp               VARCHAR(15)  NOT NULL,
        tgl_lahir        DATE         NOT NULL,
        provinsi         VARCHAR(40)  NOT NULL,
        keperluan        VARCHAR(20)  NOT NULL,
        kategori_anggota VARCHAR(20)  NOT NULL,
        minat            VARCHAR(100) NOT NULL DEFAULT '',
        catatan          VARCHAR(200) NOT NULL DEFAULT '',
        dibuat_pada      TIMESTAMP DEFAULT CURRENT_TIMESTAMP
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

    // Jika tabel anggota lama sudah ada tetapi kolomnya kurang, tambahkan.
    $wajib = [
        "nama"             => "VARCHAR(60) NOT NULL DEFAULT ''",
        "email"            => "VARCHAR(120) NOT NULL DEFAULT ''",
        "hp"               => "VARCHAR(15) NOT NULL DEFAULT ''",
        "tgl_lahir"        => "DATE NULL",
        "provinsi"         => "VARCHAR(40) NOT NULL DEFAULT ''",
        "keperluan"        => "VARCHAR(20) NOT NULL DEFAULT ''",
        "kategori_anggota" => "VARCHAR(20) NOT NULL DEFAULT ''",
        "minat"            => "VARCHAR(100) NOT NULL DEFAULT ''",
        "catatan"          => "VARCHAR(200) NOT NULL DEFAULT ''",
    ];
    $ada = [];
    $res = mysqli_query($db, "SHOW COLUMNS FROM anggota");
    while ($r = mysqli_fetch_assoc($res)) { $ada[] = $r["Field"]; }
    foreach ($wajib as $kolom => $definisi) {
        if (!in_array($kolom, $ada, true)) {
            mysqli_query($db, "ALTER TABLE anggota ADD COLUMN `$kolom` $definisi");
        }
    }
}