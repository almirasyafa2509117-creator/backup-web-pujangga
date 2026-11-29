<?php
// service/proses_daftar.php - CONTROLLER pendaftaran anggota (dipanggil formulir.html)
// Menyimpan data ke tabel "anggota" (dipakai validasi.php untuk cek status).
// Hasil untuk tampilan: $pesan_sukses, $pesan_error, $f (nilai isian yang dipertahankan).
$pesan_sukses = "";
$email_baru    = "";
$pesan_error  = "";
$f = ["nama" => "", "email" => "", "hp" => "", "lahir" => ""];

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama      = trim(strip_tags($_POST["nama"] ?? ""));
    $email     = strtolower(trim($_POST["email"] ?? ""));
    $hp        = trim($_POST["hp"] ?? "");
    $lahir     = trim($_POST["lahir"] ?? "");
    $wilayah   = trim($_POST["wilayah"] ?? "");
    $keperluan = trim($_POST["keperluan"] ?? "");
    $kategori  = trim($_POST["kategori"] ?? "");
    $minat     = implode(",", array_intersect((array) ($_POST["minat"] ?? []), ["buku-langka", "naskah-kuno", "surat-kabar", "arsip-sejarah"]));
    $catatan   = trim(strip_tags($_POST["catatan"] ?? ""));
    $setuju    = ($_POST["setuju"] ?? "") === "ya";
    $f = ["nama" => $nama, "email" => $email, "hp" => $hp, "lahir" => $lahir];

    $tgl = DateTime::createFromFormat("Y-m-d", $lahir);
    $tgl_valid = $tgl && $tgl->format("Y-m-d") === $lahir && $lahir >= "1920-01-01" && $lahir <= date("Y-m-d");

    if (mb_strlen($nama) < 3 || mb_strlen($nama) > 60) {
        $pesan_error = "Nama lengkap harus 3-60 karakter.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $pesan_error = "Format email tidak valid. Email harus memakai tanda @.";
    } elseif (!preg_match('/^08[0-9]{8,11}$/', $hp)) {
        $pesan_error = "Nomor HP harus diawali 08 dan terdiri dari 10-13 digit.";
    } elseif (!$tgl_valid) {
        $pesan_error = "Tanggal lahir tidak valid.";
    } elseif (!preg_match('/^[a-z-]{2,40}$/', $wilayah)) {
        $pesan_error = "Asal provinsi wajib dipilih.";
    } elseif (!in_array($keperluan, ["tugas", "penelitian", "belajar", "lainnya"], true)) {
        $pesan_error = "Keperluan utama wajib dipilih.";
    } elseif (!in_array($kategori, ["pelajar", "peneliti", "umum"], true)) {
        $pesan_error = "Kategori anggota wajib dipilih.";
    } elseif (!$setuju) {
        $pesan_error = "Anda harus menyetujui syarat keanggotaan.";
    } else {
        try {
            include_once (is_file(__DIR__ . "/database.php") ? __DIR__ . "/database.php" : __DIR__ . "/service/database.php");   // koneksi terpusat ($db)
            pastikan_tabel($db);
            // Email harus unik: satu email = satu keanggotaan
            $cek = mysqli_prepare($db, "SELECT id_anggota FROM anggota WHERE email = ? LIMIT 1");
            mysqli_stmt_bind_param($cek, "s", $email);
            mysqli_stmt_execute($cek);
            mysqli_stmt_store_result($cek);
            $sudah_ada = mysqli_stmt_num_rows($cek) > 0;
            mysqli_stmt_close($cek);

            if ($sudah_ada) {
                $pesan_error = "Email sudah terdaftar sebagai anggota.";
            } else {
                $stmt = mysqli_prepare($db, "INSERT INTO anggota (nama, email, hp, tgl_lahir, provinsi, keperluan, kategori_anggota, minat, catatan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)");
                mysqli_stmt_bind_param($stmt, "sssssssss", $nama, $email, $hp, $lahir, $wilayah, $keperluan, $kategori, $minat, $catatan);
                mysqli_stmt_execute($stmt);
                mysqli_stmt_close($stmt);
                $pesan_sukses = "Pendaftaran berhasil. Terima kasih, " . $nama . ". Anda kini terdaftar sebagai anggota.";
                $email_baru = $email;
                $f = ["nama" => "", "email" => "", "hp" => "", "lahir" => ""];
            }
        } catch (Throwable $e) {
            error_log("[formulir] " . $e->getMessage());
            $pesan_error = "Pendaftaran gagal disimpan. Coba lagi beberapa saat lagi.";
        }
    }
}