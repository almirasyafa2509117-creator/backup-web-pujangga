<?php
// tambah_koleksi.php - CONTROLLER: menerima form (POST) lalu INSERT ke MySQL
include "service/admin.php";      // session_start() + cek login (harus paling atas)
include "service/database.php";  // koneksi terpusat ($db)
include "service/koleksi.php";   // fungsi bantu koleksi
siapkan_kolom_koleksi($db);      // pastikan kolom wilayah/deskripsi/media ada

// Daftar kategori diambil dari pilihan ENUM kolom kategori_koleksi
$kolom = mysqli_fetch_assoc(mysqli_query($db, "SHOW COLUMNS FROM koleksi LIKE 'kategori_koleksi'"));
preg_match_all("/'([^']+)'/", $kolom['Type'], $cocok);
$daftar_kategori = $cocok[1];

$pesan_error = "";
$nomor = $judul = $kategori = $tahun_input = $wilayah = $deskripsi = "";
$media = "digital";

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    // Sanitasi data: buang spasi berlebih dan tag HTML
    $nomor       = trim(strip_tags($_POST["nomor_inventaris"] ?? ""));
    $judul       = trim(strip_tags($_POST["judul_koleksi"] ?? ""));
    $kategori    = trim($_POST["kategori_koleksi"] ?? "");
    $tahun_input = trim($_POST["tahun_perolehan"] ?? "");
    $tahun       = ($tahun_input !== "") ? (int) $tahun_input : null;
    $wilayah     = trim(strip_tags($_POST["wilayah"] ?? ""));
    $deskripsi   = trim(strip_tags($_POST["deskripsi"] ?? ""));
    $media       = trim($_POST["media"] ?? "digital");

    if ($nomor === "" || $judul === "") {
        $pesan_error = "Nomor inventaris dan judul koleksi wajib diisi.";
    } elseif (!in_array($kategori, $daftar_kategori, true)) {
        $pesan_error = "Kategori tidak valid.";
    } elseif (!array_key_exists($media, daftar_media())) {
        $pesan_error = "Jenis media tidak valid.";
    } elseif ($tahun !== null && ($tahun < 1901 || $tahun > 2155)) {
        $pesan_error = "Tahun perolehan harus antara 1901 dan 2155.";
    } elseif (($foto = simpan_foto_unggahan($_FILES["foto"] ?? null, $galat_foto)) === null && $galat_foto !== "") {
        $pesan_error = $galat_foto;
    } else {
        // Kueri INSERT memakai prepared statement (aman dari SQL injection)
        $sql = "INSERT INTO koleksi (nomor_inventaris, judul_koleksi, tahun_perolehan, kategori_koleksi, wilayah, deskripsi, media, foto, id_kategori_fk)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, (SELECT id_kategori FROM kategori WHERE nama_kategori = ? LIMIT 1))";
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, "ssissssss", $nomor, $judul, $tahun, $kategori, $wilayah, $deskripsi, $media, $foto, $kategori);

        try {
            mysqli_stmt_execute($stmt);
            header("Location: katalog.php?status=sukses");
            exit();
        } catch (mysqli_sql_exception $e) {
            hapus_foto_unggahan($foto);   // simpan gagal: buang foto yang terlanjur diunggah
            $pesan_error = "Gagal menyimpan: nomor inventaris sudah digunakan!";
        }
    }
}

$judul_halaman = "Tambah Koleksi";
$halaman_aktif = "tambah";
include "layout/header.php";
?>

<main id="konten" class="ak-page">
    <nav class="ak-breadcrumb" aria-label="Breadcrumb">
        <a href="index.html">Beranda</a> <span aria-hidden="true">›</span>
        <a href="katalog.php">Data Koleksi</a> <span aria-hidden="true">›</span>
        <span aria-current="page">Tambah Koleksi</span>
    </nav>

    <div class="ak-heading">
        <p class="ak-eyebrow">ENTRI DATA</p>
        <h2>Tambah Koleksi Baru</h2>
        <p>Isi data koleksi, lalu tekan Simpan.</p>
    </div>

    <section class="ak-card" aria-labelledby="judulForm">
        <h3 class="ak-card-title" id="judulForm">Formulir Koleksi</h3>
        <p class="ak-card-desc">Semua kolom bertanda * wajib diisi.</p>

        <?php if ($pesan_error !== ""): ?>
            <p class="ak-message ak-message--lock" role="alert" style="margin:0 0 18px;"><?= htmlspecialchars($pesan_error) ?></p>
        <?php endif; ?>

        <form action="tambah_koleksi.php" method="POST" enctype="multipart/form-data" style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
            <div class="ak-field">
                <label for="nomor_inventaris">Nomor Inventaris *</label>
                <input type="text" id="nomor_inventaris" name="nomor_inventaris" maxlength="30"
                       value="<?= htmlspecialchars($nomor) ?>" placeholder="Contoh: BL-011" required>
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
                       value="<?= htmlspecialchars($judul) ?>" placeholder="Contoh: Serat Centhini" required>
            </div>
            <div class="ak-field">
                <label for="tahun_perolehan">Tahun Perolehan</label>
                <input type="number" id="tahun_perolehan" name="tahun_perolehan" min="1901" max="2155"
                       value="<?= htmlspecialchars($tahun_input) ?>" placeholder="Contoh: 1935">
            </div>
            <div class="ak-field">
                <label for="wilayah">Asal Wilayah</label>
                <input type="text" id="wilayah" name="wilayah" maxlength="40" list="daftar_wilayah"
                       value="<?= htmlspecialchars($wilayah) ?>" placeholder="Contoh: Semarang">
                <datalist id="daftar_wilayah">
                    <?php foreach (["Semarang","Surakarta","Magelang","Kudus","Pekalongan","Salatiga","Banyumas","Demak","Jepara","Klaten"] as $w) { ?><option value="<?= $w ?>"><?php } ?>
                </datalist>
            </div>
            <div class="ak-field">
                <label for="media">Jenis Media</label>
                <select id="media" name="media">
                    <?php foreach (daftar_media() as $nilai => $label) { ?>
                        <option value="<?= $nilai ?>" <?= $nilai === $media ? "selected" : "" ?>><?= $label ?></option>
                    <?php } ?>
                </select>
            </div>
            <div class="ak-field" style="grid-column:1 / -1;">
                <label for="deskripsi">Deskripsi Singkat</label>
                <textarea id="deskripsi" name="deskripsi" rows="3" maxlength="255" placeholder="Ringkasan isi koleksi (maks. 255 karakter)"><?= htmlspecialchars($deskripsi) ?></textarea>
            </div>
            <div class="ak-field" style="grid-column:1 / -1;">
                <label for="foto">Foto / Sampul (opsional)</label>
                <input type="file" id="foto" name="foto" accept="image/jpeg,image/png,image/webp">
                <small>JPG, PNG, atau WebP, maksimal 2 MB. Jika dikosongkan, koleksi memakai sampul PUJANGGA.</small>
            </div>
            <div style="grid-column:1 / -1; display:flex; gap:12px; flex-wrap:wrap;">
                <button type="submit" name="simpan" class="ak-btn" style="background:var(--aksen); color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:700;">Simpan Koleksi</button>
                <a href="katalog.php" class="ak-btn" style="display:inline-flex; align-items:center; background:#fff; border:1px solid var(--aksen); color:var(--aksen); border-radius:5px; text-decoration:none; font-weight:700;">Batal</a>
            </div>
        </form>
    </section>
</main>

<?php include "layout/footer.php"; ?>