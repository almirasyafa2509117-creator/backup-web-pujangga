<?php
// edit_koleksi.php - CONTROLLER: menampilkan form ubah data (GET) lalu UPDATE ke MySQL (POST)
include "service/admin.php";      // session_start() + cek login
include "service/database.php";  // koneksi terpusat ($db)

// Daftar kategori diambil dari pilihan ENUM kolom kategori_koleksi
$kolom = mysqli_fetch_assoc(mysqli_query($db, "SHOW COLUMNS FROM koleksi LIKE 'kategori_koleksi'"));
preg_match_all("/'([^']+)'/", $kolom['Type'], $cocok);
$daftar_kategori = $cocok[1];

// Nomor inventaris = kunci data; tidak boleh diubah di halaman ini
$nomor = trim(strip_tags($_GET["no"] ?? ($_POST["nomor_inventaris"] ?? "")));

// Ambil data lama
$stmt = mysqli_prepare($db, "SELECT judul_koleksi, tahun_perolehan, kategori_koleksi FROM koleksi WHERE nomor_inventaris = ? LIMIT 1");
mysqli_stmt_bind_param($stmt, "s", $nomor);
mysqli_stmt_execute($stmt);
$data = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if ($nomor === "" || !$data) {
    header("Location: katalog.php?status=gagal");
    exit();
}

$pesan_error = "";
$judul       = $data["judul_koleksi"];
$kategori    = $data["kategori_koleksi"];
$tahun_input = (string) ($data["tahun_perolehan"] ?? "");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $judul       = trim(strip_tags($_POST["judul_koleksi"] ?? ""));
    $kategori    = trim($_POST["kategori_koleksi"] ?? "");
    $tahun_input = trim($_POST["tahun_perolehan"] ?? "");
    $tahun       = ($tahun_input !== "") ? (int) $tahun_input : null;

    if ($judul === "") {
        $pesan_error = "Judul koleksi wajib diisi.";
    } elseif (!in_array($kategori, $daftar_kategori, true)) {
        $pesan_error = "Kategori tidak valid.";
    } elseif ($tahun !== null && ($tahun < 1901 || $tahun > 2155)) {
        $pesan_error = "Tahun perolehan harus antara 1901 dan 2155.";
    } else {
        // Kueri UPDATE memakai prepared statement (aman dari SQL injection)
        $sql = "UPDATE koleksi
                SET judul_koleksi = ?, tahun_perolehan = ?, kategori_koleksi = ?,
                    id_kategori_fk = (SELECT id_kategori FROM kategori WHERE nama_kategori = ? LIMIT 1)
                WHERE nomor_inventaris = ?";
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, "sisss", $judul, $tahun, $kategori, $kategori, $nomor);
        try {
            mysqli_stmt_execute($stmt);
            header("Location: katalog.php?status=diubah");
            exit();
        } catch (mysqli_sql_exception $e) {
            $pesan_error = "Gagal memperbarui data. Silakan coba lagi.";
        }
    }
}

$judul_halaman = "Edit Koleksi";
$halaman_aktif = "data";
include "layout/header.php";
?>

<main id="konten" class="ak-page">
    <nav class="ak-breadcrumb" aria-label="Breadcrumb">
        <a href="index.html">Beranda</a> <span aria-hidden="true">›</span>
        <a href="katalog.php">Data Koleksi</a> <span aria-hidden="true">›</span>
        <span aria-current="page">Edit Koleksi</span>
    </nav>

    <div class="ak-heading">
        <p class="ak-eyebrow">UBAH DATA</p>
        <h2>Edit Koleksi</h2>
        <p>Ubah data koleksi, lalu tekan Simpan Perubahan.</p>
    </div>

    <section class="ak-card" aria-labelledby="judulForm">
        <h3 class="ak-card-title" id="judulForm">Formulir Edit Koleksi</h3>
        <p class="ak-card-desc">Nomor inventaris tidak dapat diubah.</p>

        <?php if ($pesan_error !== ""): ?>
            <p class="ak-message ak-message--lock" role="alert" style="margin:0 0 18px;"><?= htmlspecialchars($pesan_error) ?></p>
        <?php endif; ?>

        <form action="edit_koleksi.php" method="POST" style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <input type="hidden" name="nomor_inventaris" value="<?= htmlspecialchars($nomor) ?>">
            <div class="ak-field">
                <label for="no_tampil">Nomor Inventaris</label>
                <input type="text" id="no_tampil" value="<?= htmlspecialchars($nomor) ?>" readonly>
            </div>
            <div class="ak-field">
                <label for="kategori_koleksi">Kategori *</label>
                <select id="kategori_koleksi" name="kategori_koleksi" required>
                    <?php foreach ($daftar_kategori as $nama) { ?>
                        <option value="<?= htmlspecialchars($nama) ?>" <?= $nama === $kategori ? "selected" : "" ?>><?= htmlspecialchars($nama) ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="ak-field" style="grid-column:1 / -1;">
                <label for="judul_koleksi">Judul Koleksi *</label>
                <input type="text" id="judul_koleksi" name="judul_koleksi" maxlength="150"
                       value="<?= htmlspecialchars($judul) ?>" required>
            </div>
            <div class="ak-field">
                <label for="tahun_perolehan">Tahun Perolehan</label>
                <input type="number" id="tahun_perolehan" name="tahun_perolehan" min="1901" max="2155"
                       value="<?= htmlspecialchars($tahun_input) ?>">
            </div>
            <div style="grid-column:1 / -1; display:flex; gap:12px; flex-wrap:wrap;">
                <button type="submit" name="ubah" class="ak-btn" style="background:var(--aksen); color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:700;">Simpan Perubahan</button>
                <a href="katalog.php" class="ak-btn" style="display:inline-flex; align-items:center; background:#fff; border:1px solid var(--aksen); color:var(--aksen); border-radius:5px; text-decoration:none; font-weight:700;">Batal</a>
            </div>
        </form>
    </section>
</main>

<?php include "layout/footer.php"; ?>