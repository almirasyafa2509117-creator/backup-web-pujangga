<?php
// katalog.php - CONTROLLER + VIEW: menampilkan data koleksi dari MySQL (READ) + pencarian
include "service/auth.php";      // session_start() + cek login
include "service/database.php";  // koneksi terpusat ($db)
include "service/koleksi.php";   // fungsi bantu koleksi
siapkan_kolom_koleksi($db);      // pastikan kolom wilayah/deskripsi/media ada
$admin = adalah_admin();         // hanya admin yang boleh tambah/edit/hapus

$daftar_pesan = [
    "sukses"  => ["Data berhasil disimpan.", false],
    "diubah"  => ["Data berhasil diperbarui.", false],
    "dihapus" => ["Data berhasil dihapus.", false],
    "gagal"   => ["Operasi gagal diproses. Data tidak ditemukan atau terjadi kesalahan.", true],
];
$status = $_GET["status"] ?? "";
$info   = $daftar_pesan[$status] ?? null;

// Kata kunci pencarian (dibersihkan dari tag HTML, dikirim ke SQL lewat prepared statement)
$q = trim(strip_tags($_GET["q"] ?? ""));

// Pencarian memakai fungsi yang sama dengan Beranda dan Katalog (koleksi terbaru tampil paling atas)
$baris = cari_koleksi($db, ["q" => $q]);

$judul_halaman = "Data Koleksi";
$halaman_aktif = "data";
include "layout/header.php";
?>

<main id="konten" class="ak-page">
    <nav class="ak-breadcrumb" aria-label="Breadcrumb">
        <a href="index.html">Beranda</a> <span aria-hidden="true">›</span>
        <span aria-current="page">Data Koleksi</span>
    </nav>

    <div class="ak-heading">
        <p class="ak-eyebrow">DATA KOLEKSI</p>
        <h2>Daftar Koleksi</h2>
        <p><?= $admin ? 'Kelola data koleksi: tambah, ubah, atau hapus.' : 'Lihat dan cari data koleksi.' ?></p>
    </div>

    <?php if ($info): ?>
        <p class="ak-message<?= $info[1] ? ' ak-message--lock' : '' ?>" role="status" style="margin:0 0 18px;"><?= htmlspecialchars($info[0]) ?></p>
    <?php endif; ?>

    <section class="ak-card" aria-labelledby="judulTabel">
        <h3 class="ak-card-title" id="judulTabel">Tabel Koleksi</h3>
        <form method="GET" action="katalog.php" style="display:flex; gap:10px; flex-wrap:wrap; margin-bottom:16px;">
            <input type="search" name="q" value="<?= htmlspecialchars($q) ?>" placeholder="Cari judul, kategori, wilayah, tahun, atau nomor inventaris" aria-label="Cari koleksi" style="flex:1; min-width:200px; height:40px; padding:0 12px;">
            <button type="submit" class="ak-btn">Cari</button>
            <?php if ($admin): ?>
            <a href="tambah_koleksi.php" class="ak-btn" style="display:inline-flex; align-items:center; text-decoration:none;">+ Tambah Koleksi</a>
            <?php endif; ?>
        </form>

        <div class="ak-table-wrap">
            <table class="ak-table">
                <thead>
                    <tr>
                        <th scope="col">No</th>
                        <th scope="col">Nomor Inventaris</th>
                        <th scope="col">Judul Koleksi</th>
                        <th scope="col">Kategori</th>
                        <th scope="col">Tahun</th>
                        <th scope="col">Wilayah</th>
                        <th scope="col">Media</th>
                        <?php if ($admin): ?><th scope="col">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                <?php if (!$baris): ?>
                    <tr><td colspan="<?= $admin ? 8 : 7 ?>">Tidak ada data koleksi<?= $q !== "" ? " yang cocok dengan kata kunci" : "" ?>.</td></tr>
                <?php endif; ?>
                <?php foreach ($baris as $i => $k): ?>
                    <tr>
                        <td><?= $i + 1 ?></td>
                        <td><?= htmlspecialchars($k["nomor_inventaris"]) ?></td>
                        <td><?= htmlspecialchars($k["judul_koleksi"]) ?></td>
                        <td><?= htmlspecialchars($k["kategori_koleksi"] ?? "-") ?></td>
                        <td><?= htmlspecialchars($k["tahun_perolehan"] ?? "-") ?></td>
                        <td><?= htmlspecialchars($k["wilayah"] ?: "-") ?></td>
                        <td><?= htmlspecialchars(label_media($k["media"] ?? "digital")) ?></td>
                        <?php if ($admin): ?>
                        <td>
                            <a href="edit_koleksi.php?no=<?= urlencode($k["nomor_inventaris"]) ?>">Edit</a>
                            <form action="hapus_koleksi.php" method="POST" style="display:inline;" onsubmit="return confirm('Hapus koleksi ini?');">
                                <input type="hidden" name="nomor_inventaris" value="<?= htmlspecialchars($k["nomor_inventaris"]) ?>">
                                <button type="submit" style="background:none; border:none; color:#A8582A; font-weight:700; cursor:pointer;">Hapus</button>
                            </form>
                        </td>
                        <?php endif; ?>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <p class="ak-note">Total: <?= count($baris) ?> koleksi. Koleksi yang ditambah di sini otomatis tampil di <a href="index.html">Beranda</a> dan <a href="katalog.html">Katalog</a>.</p>
    </section>
</main>

<?php include "layout/footer.php"; ?>