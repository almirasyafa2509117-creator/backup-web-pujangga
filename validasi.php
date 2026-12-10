<?php
$judul_halaman = "Validasi Akses Koleksi";
include "layout/header.php";

// ===== SEQUENCE: inisialisasi variabel =====
$nama_pengunjung    = "Pengunjung";   // string
$status_anggota     = "belum";        // "terdaftar" / "belum": ditentukan dari DATA PENDAFTARAN (tabel anggota), bukan pilihan pengguna
$jumlah_akses_cetak = 0;              // integer (penghitung)
$email_cek          = "";
$sudah_cek          = false;
$pesan_cek          = "";

// Cek status keanggotaan berdasarkan email yang dipakai saat mendaftar
if ($_SERVER["REQUEST_METHOD"] === "POST" || isset($_GET["email"])) {
    $email_cek = strtolower(trim($_POST["email"] ?? $_GET["email"] ?? ""));
    $sudah_cek = true;

    if (!filter_var($email_cek, FILTER_VALIDATE_EMAIL)) {
        $pesan_cek = "Format email tidak valid.";
    } else {
        try {
            include_once "service/database.php";   // koneksi terpusat ($db)
            pastikan_tabel($db);
            $stmt = mysqli_prepare($db, "SELECT nama FROM anggota WHERE LOWER(email) = ? LIMIT 1");
            mysqli_stmt_bind_param($stmt, "s", $email_cek);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_bind_result($stmt, $nama_db);
            if (mysqli_stmt_fetch($stmt)) {
                $status_anggota   = "terdaftar";
                $nama_pengunjung  = htmlspecialchars($nama_db);
            } else {
                $pesan_cek = "Email belum terdaftar sebagai anggota.";
            }
            mysqli_stmt_close($stmt);
        } catch (Throwable $e) {
            error_log("[validasi] " . $e->getMessage());
            $pesan_cek = "Layanan sedang bermasalah. Silakan coba beberapa saat lagi.";
        }
    }
}

// Data koleksi diambil dari database (otomatis ikut bertambah saat admin menambah koleksi)
define("DB_LUNAK", true);
include_once "service/database.php";
include_once "service/koleksi.php";
siapkan_kolom_koleksi($db);
$daftar_koleksi = [];
foreach (cari_koleksi($db) as $r) {
    $media = $r["media"] ?? "digital";
    $daftar_koleksi[] = [
        "judul"     => e($r["judul_koleksi"]),
        "kode"      => e($r["nomor_inventaris"]),
        "media"     => e(label_media($media)),
        "ada_cetak" => in_array($media, ["cetak", "cetak-digital"], true),
        "foto"      => url_foto($r) ?: "logo.jpg",
    ];
}

// ===== SELECTION: status pengunjung =====
if ($status_anggota === "terdaftar") {
    $pesan_status = "Anggota terdaftar: dapat mengakses koleksi digital dan cetak (ruang baca).";
    $label_status = "Terdaftar";
    $chip_status  = "ak-chip--ok";
    $kelas_pesan  = "ak-message";
} else {
    $pesan_status = $sudah_cek
        ? $pesan_cek . " Hanya dapat mengakses koleksi digital. Silakan mendaftar untuk akses cetak."
        : "Masukkan email pendaftaran untuk memeriksa status keanggotaan. Tanpa keanggotaan, hanya koleksi digital yang dapat diakses.";
    $label_status = "Belum terdaftar";
    $chip_status  = "ak-chip--lock";
    $kelas_pesan  = "ak-message ak-message--lock";
}

// ===== ITERATION + SELECTION: hitung hak akses tiap koleksi =====
$hasil_koleksi = [];
foreach ($daftar_koleksi as $k) {
    if ($k["ada_cetak"] && $status_anggota === "terdaftar") {
        $k["akses"] = "Digital + Cetak (ruang baca)";
        $k["chip"]  = "ak-chip--ok";
        $jumlah_akses_cetak++;
    } elseif ($k["ada_cetak"]) {
        $k["akses"] = "Digital saja (cetak terkunci)";
        $k["chip"]  = "ak-chip--lock";
    } else {
        $k["akses"] = "Digital saja";
        $k["chip"]  = "ak-chip--off";
    }
    $hasil_koleksi[] = $k;
}
?>

<main id="konten" class="ak-page">
    <nav class="ak-breadcrumb" aria-label="Breadcrumb">
        <a href="index.html">Beranda</a> <span aria-hidden="true">›</span>
        <a href="index.html#layanan">Layanan</a> <span aria-hidden="true">›</span>
        <span aria-current="page">Akses Koleksi</span>
    </nav>

    <div class="ak-heading">
        <p class="ak-eyebrow">LAYANAN</p>
        <h2>Validasi Hak Akses Koleksi</h2>
        <p>Periksa jenis akses yang bisa kamu gunakan berdasarkan status keanggotaan.</p>
    </div>

    <!-- FORM -->
    <section class="ak-card" aria-labelledby="judulForm">
        <h3 class="ak-card-title" id="judulForm">Periksa Akses</h3>
        <p class="ak-card-desc">Masukkan email yang dipakai saat mendaftar anggota, lalu tekan Periksa Akses. Status ditentukan dari data pendaftaran.</p>
        <form method="post" class="ak-form">
            <div class="ak-field">
                <label for="email">Email Pendaftaran</label>
                <input type="email" id="email" name="email" value="<?= htmlspecialchars($email_cek) ?>" placeholder="nama@contoh.com" required>
            </div>
            <button type="submit" class="ak-btn">Periksa Akses</button>
        </form>
    </section>

    <!-- HASIL -->
    <section class="ak-card" aria-labelledby="judulHasil" aria-live="polite">
        <h3 class="ak-card-title" id="judulHasil">Hasil Validasi</h3>
        <div class="ak-result">
            <div class="ak-tile">
                <span class="ak-tile-label">Pengunjung</span>
                <span class="ak-tile-value"><?= $nama_pengunjung ?></span>
            </div>
            <div class="ak-tile">
                <span class="ak-tile-label">Status</span>
                <span class="ak-tile-value"><span class="ak-chip <?= $chip_status ?>"><?= $label_status ?></span></span>
            </div>
            <div class="ak-tile">
                <span class="ak-tile-label">Bisa diakses cetak</span>
                <span class="ak-tile-value"><?= $jumlah_akses_cetak ?> dari <?= count($daftar_koleksi) ?> koleksi</span>
            </div>
        </div>
        <p class="<?= $kelas_pesan ?>"><?= $pesan_status ?></p>
    </section>

    <!-- TABEL -->
    <section class="ak-card" aria-labelledby="judulTabel">
        <h3 class="ak-card-title" id="judulTabel">Hak Akses per Koleksi</h3>
        <p class="ak-card-desc">Daftar koleksi beserta jenis akses untuk <?= $nama_pengunjung ?>.</p>
        <div class="ak-table-wrap">
            <table class="ak-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Koleksi</th>
                        <th scope="col">Kode</th>
                        <th scope="col">Jenis Media</th>
                        <th scope="col">Hak Akses</th>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$hasil_koleksi): ?>
                    <tr><td colspan="5">Belum ada data koleksi.</td></tr>
                <?php endif; ?>
                <?php foreach ($hasil_koleksi as $i => $k): ?>
                    <tr>
                        <td class="ak-td-no"><?= $i + 1 ?></td>
                        <td class="ak-td-item" data-label="Koleksi">
                            <div class="ak-item">
                                <img class="ak-thumb" src="<?= htmlspecialchars($k["foto"]) ?>" alt="">
                                <span class="ak-item-title"><?= $k["judul"] ?></span>
                            </div>
                        </td>
                        <td data-label="Kode"><?= $k["kode"] ?></td>
                        <td data-label="Jenis Media"><?= $k["media"] ?></td>
                        <td data-label="Hak Akses"><span class="ak-chip <?= $k["chip"] ?>"><?= $k["akses"] ?></span></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="ak-note">Belum jadi anggota? <a href="formulir.html">Daftar di sini</a> untuk membuka akses cetak (ruang baca).</p>
    </section>
</main>

<?php include "layout/footer.php"; ?>