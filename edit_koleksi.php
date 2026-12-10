<?php
// edit_koleksi.php - CONTROLLER: menampilkan form ubah data (GET) lalu UPDATE ke MySQL (POST)
include "service/admin.php";      // session_start() + cek login
include "service/database.php";  // koneksi terpusat ($db)
include "service/koleksi.php";   // fungsi bantu koleksi
siapkan_kolom_koleksi($db);      // pastikan kolom wilayah/deskripsi/media ada

// Daftar kategori diambil dari pilihan ENUM kolom kategori_koleksi
$kolom = mysqli_fetch_assoc(mysqli_query($db, "SHOW COLUMNS FROM koleksi LIKE 'kategori_koleksi'"));
preg_match_all("/'([^']+)'/", $kolom['Type'], $cocok);
$daftar_kategori = $cocok[1];

// Nomor inventaris = kunci data; tidak boleh diubah di halaman ini
$nomor = trim(strip_tags($_GET["no"] ?? ($_POST["nomor_inventaris"] ?? "")));

// Ambil data lama
$stmt = mysqli_prepare($db, "SELECT judul_koleksi, tahun_perolehan, kategori_koleksi, wilayah, deskripsi, media, foto FROM koleksi WHERE nomor_inventaris = ? LIMIT 1");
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
$wilayah     = (string) ($data["wilayah"] ?? "");
$deskripsi   = (string) ($data["deskripsi"] ?? "");
$media       = (string) ($data["media"] ?? "digital");

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $judul       = trim(strip_tags($_POST["judul_koleksi"] ?? ""));
    $kategori    = trim($_POST["kategori_koleksi"] ?? "");
    $tahun_input = trim($_POST["tahun_perolehan"] ?? "");
    $tahun       = ($tahun_input !== "") ? (int) $tahun_input : null;
    $wilayah     = trim(strip_tags($_POST["wilayah"] ?? ""));
    $deskripsi   = trim(strip_tags($_POST["deskripsi"] ?? ""));
    $media       = trim($_POST["media"] ?? "digital");

    if ($judul === "") {
        $pesan_error = "Judul koleksi wajib diisi.";
    } elseif (!in_array($kategori, $daftar_kategori, true)) {
        $pesan_error = "Kategori tidak valid.";
    } elseif (!array_key_exists($media, daftar_media())) {
        $pesan_error = "Jenis media tidak valid.";
    } elseif ($tahun !== null && ($tahun < 1901 || $tahun > 2155)) {
        $pesan_error = "Tahun perolehan harus antara 1901 dan 2155.";
    } elseif (($foto_baru = simpan_foto_unggahan($_FILES["foto"] ?? null, $galat_foto)) === null && $galat_foto !== "") {
        $pesan_error = $galat_foto;
    } else {
        $foto_lama   = $data["foto"] ?? null;
        $foto_simpan = $foto_lama;
        if ($foto_baru !== null)               { $foto_simpan = $foto_baru; }   // ganti foto
        elseif (!empty($_POST["hapus_foto"]))  { $foto_simpan = null; }         // hapus foto
        // Kueri UPDATE memakai prepared statement (aman dari SQL injection)
        $sql = "UPDATE koleksi
                SET judul_koleksi = ?, tahun_perolehan = ?, kategori_koleksi = ?,
                    wilayah = ?, deskripsi = ?, media = ?, foto = ?,
                    id_kategori_fk = (SELECT id_kategori FROM kategori WHERE nama_kategori = ? LIMIT 1)
                WHERE nomor_inventaris = ?";
        $stmt = mysqli_prepare($db, $sql);
        mysqli_stmt_bind_param($stmt, "sisssssss", $judul, $tahun, $kategori, $wilayah, $deskripsi, $media, $foto_simpan, $kategori, $nomor);
        try {
            mysqli_stmt_execute($stmt);
            if ($foto_simpan !== $foto_lama) { hapus_foto_unggahan($foto_lama); }   // buang berkas foto lama
            header("Location: katalog.php?status=diubah");
            exit();
        } catch (mysqli_sql_exception $e) {
            hapus_foto_unggahan($foto_baru);   // update gagal: buang foto baru yang terlanjur diunggah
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

        <form action="edit_koleksi.php" method="POST" enctype="multipart/form-data" style="display:grid; grid-template-columns:1fr 1fr; gap:16px;">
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
                <?php if ($foto_sekarang = url_foto($data)): ?>
                <img src="<?= e($foto_sekarang) ?>" alt="Foto saat ini" style="display:block; max-width:140px; border-radius:10px; margin:8px 0;">
                <label style="font-weight:400;"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto ini (pakai sampul PUJANGGA)</label>
                <?php endif; ?>
            </div>
            <div style="grid-column:1 / -1; display:flex; gap:12px; flex-wrap:wrap;">
                <button type="submit" name="ubah" class="ak-btn" style="background:var(--aksen); color:#fff; border:none; border-radius:5px; cursor:pointer; font-weight:700;">Simpan Perubahan</button>
                <a href="katalog.php" class="ak-btn" style="display:inline-flex; align-items:center; background:#fff; border:1px solid var(--aksen); color:var(--aksen); border-radius:5px; text-decoration:none; font-weight:700;">Batal</a>
            </div>
        </form>
    </section>
</main>

<?php include "layout/footer.php"; ?>