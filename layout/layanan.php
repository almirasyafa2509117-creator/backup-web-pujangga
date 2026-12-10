<?php
$judul_halaman = "Akses Koleksi";
$halaman_aktif = "akses";

include __DIR__ . "/header.php";

function aman($teks)
{
    return htmlspecialchars((string) $teks, ENT_QUOTES, "UTF-8");
}

// 1. INISIALISASI VARIABEL
$nama_pengunjung = "Almira Syafa Az Zahra";
$status_anggota = "terdaftar";

// 2. MENGAMBIL INPUT FORM
if ($_SERVER["REQUEST_METHOD"] === "POST") {
    $nama_pengunjung = trim($_POST["nama"] ?? "");

    if ($nama_pengunjung === "") {
        $nama_pengunjung = "Pengunjung";
    }

    $status_anggota =
        (($_POST["status"] ?? "") === "terdaftar")
        ? "terdaftar"
        : "belum";
}

// 3. DATA KOLEKSI
$daftar_koleksi = [
    ["id" => 1, "judul" => "Buku Langka",      "kode" => "BL-001", "media" => "Cetak & Digital", "ada_cetak" => true,  "foto" => "buku lama.jpg"],
    ["id" => 2, "judul" => "Naskah Kuno",      "kode" => "NK-001", "media" => "Digital",         "ada_cetak" => false, "foto" => "naskah kuno.jpg"],
    ["id" => 3, "judul" => "Surat Kabar Lama", "kode" => "SK-001", "media" => "Cetak & Digital", "ada_cetak" => true,  "foto" => "surat kabar lama.jpg"],
    ["id" => 4, "judul" => "Arsip Sejarah",    "kode" => "AS-001", "media" => "Digital",         "ada_cetak" => false, "foto" => "arsip sejarah.jpg"],
];

// 4. HAK AKSES BERDASARKAN STATUS
$terdaftar = ($status_anggota === "terdaftar");

if ($terdaftar) {
    $label_status = "Terdaftar";
    $pesan_status = "Anggota terdaftar dapat mengakses koleksi digital dan cetak (ruang baca).";
    $kelas_pill = "tk-pill-ok";
    $kelas_hasil = "";
} else {
    $label_status = "Belum terdaftar";
    $pesan_status = "Belum terdaftar: hanya dapat mengakses koleksi digital. Silakan mendaftar untuk akses cetak.";
    $kelas_pill = "tk-pill-lock";
    $kelas_hasil = "tk-hasil-lock";
}

// 5. HAK AKSES PER KOLEKSI
$jumlah_akses_cetak = 0;

foreach ($daftar_koleksi as $i => $k) {
    if ($k["ada_cetak"] && $terdaftar) {
        $daftar_koleksi[$i]["akses"] = "Digital + Cetak (ruang baca)";
        $daftar_koleksi[$i]["kelas"] = "tk-pill-ok";
        $jumlah_akses_cetak++;
    } else {
        $daftar_koleksi[$i]["akses"] = "Digital saja";
        $daftar_koleksi[$i]["kelas"] = "tk-pill-lock";
    }
}
?>

<style>
    .tk-page {
        width: min(1000px, 92%);
        margin: 0 auto;
        padding: 10px 0 60px;
    }

    .tk-crumb {
        display: flex;
        flex-wrap: wrap;
        gap: 10px;
        padding: 14px 0 18px;
        font-size: 14px;
        color: #6A5640;
    }

    .tk-crumb a {
        font-weight: 600;
        color: #9A4B22;
    }

    /* Kotak putih */
    .tk-card {
        background: #FFFAF1;
        border: 1px solid #DED4C2;
        border-radius: 16px;
        box-shadow: 0 8px 24px rgba(34, 28, 18, 0.08);
        padding: 32px;
        margin-bottom: 28px;
    }

    .tk-card h2 {
        margin: 0 0 6px;
        font-size: 26px;
        color: #3A2415;
    }

    .tk-desc {
        margin: 0 0 22px;
        color: #6A5640;
    }

    /* Form */
    .tk-form {
        display: grid;
        grid-template-columns: 1fr 1fr;
        gap: 18px;
        margin-bottom: 22px;
    }

    .tk-field {
        display: flex;
        flex-direction: column;
        gap: 8px;
    }

    .tk-field label {
        font-weight: 600;
        color: #3A2415;
    }

    .tk-field input,
    .tk-field select {
        width: 100%;
        height: 46px;
        margin: 0;
        padding: 0 14px;
        border: 1px solid #CFC3AF;
        border-radius: 9px;
        background: #FFFAF1;
        color: #221C12;
    }

    .tk-btn {
        grid-column: 1 / -1;
        justify-self: start;
        height: 46px;
        padding: 0 26px;
    }

    /* Kotak hasil */
    .tk-hasil {
        padding: 18px 22px;
        border-left: 5px solid #3A2415;
        border-radius: 10px;
        background: #EAF2EA;
    }

    .tk-hasil-lock {
        border-left-color: #9A4B22;
        background: #F8EADB;
    }

    .tk-hasil p {
        margin: 0 0 8px;
    }

    .tk-hasil p:last-child {
        margin-bottom: 0;
    }

    /* Pil status */
    .tk-pill {
        display: inline-block;
        padding: 4px 12px;
        border-radius: 30px;
        font-size: 13px;
        font-weight: 700;
        white-space: nowrap;
    }

    .tk-pill-ok {
        background: #DCEBDD;
        color: #23683D;
    }

    .tk-pill-lock {
        background: #F4E5C7;
        color: #775019;
    }

    /* TABEL */
    .tk-scroll {
        overflow-x: auto;
    }

    .tk-table {
        width: 100%;
        min-width: 720px;
        margin: 0;
        border-collapse: collapse;
        border: 1px solid #D9CDB8;
    }

    .tk-table th,
    .tk-table td {
        padding: 14px 16px;
        text-align: left;
        vertical-align: middle;
        border: 1px solid #D9CDB8;
        background: #FFFAF1;
        color: #221C12;
    }

    .tk-table thead th {
        background: #E3D8C6;
        color: #3A2415;
        font-weight: 700;
        white-space: nowrap;
    }

    .tk-table tbody tr:hover td {
        background: #F8F2E8;
    }

    .tk-table .tk-no {
        width: 60px;
        text-align: center;
    }

    .tk-table a {
        color: #9A4B22;
        font-weight: 600;
    }

    .tk-table .tk-total td {
        background: #F3EAD9;
        color: #3A2415;
        font-weight: 700;
    }

    .tk-note {
        margin: 22px 0 0;
        padding: 16px 20px;
        background: #F3EAD9;
        color: #6A5640;
        border-left: 4px solid #9A4B22;
        border-radius: 8px;
        font-size: 15px;
    }

    @media (max-width: 640px) {
        .tk-card {
            padding: 22px 16px;
        }

        .tk-card h2 {
            font-size: 22px;
        }

        .tk-form {
            grid-template-columns: 1fr;
        }

        .tk-btn {
            width: 100%;
        }
    }
</style>

<main id="konten" class="tk-page">

    <!-- BREADCRUMB -->
    <nav class="tk-crumb" aria-label="Breadcrumb">
        <a href="../index.html">Beranda</a>
        <span aria-hidden="true">›</span>
        <span aria-current="page">Akses Koleksi</span>
    </nav>

    <!-- KOTAK 1: FORM + HASIL -->
    <div class="tk-card">
        <h2>Validasi Hak Akses Koleksi</h2>
        <p class="tk-desc">
            Periksa hak akses koleksi berdasarkan status keanggotaan pengunjung PUJANGGA.
        </p>

        <form class="tk-form" method="post" action="layanan.php">
            <div class="tk-field">
                <label for="nama">Nama Pengunjung</label>
                <input type="text" id="nama" name="nama" value="<?= aman($nama_pengunjung) ?>" required maxlength="60">
            </div>

            <div class="tk-field">
                <label for="status">Status Keanggotaan</label>
                <select id="status" name="status">
                    <option value="terdaftar" <?= $terdaftar ? "selected" : "" ?>>Terdaftar</option>
                    <option value="belum" <?= !$terdaftar ? "selected" : "" ?>>Belum terdaftar</option>
                </select>
            </div>

            <button type="submit" class="tk-btn">Periksa Akses</button>
        </form>

        <div class="tk-hasil <?= $kelas_hasil ?>" aria-live="polite">
            <p><strong>Pengunjung:</strong> <?= aman($nama_pengunjung) ?></p>
            <p>
                <strong>Status:</strong>
                <span class="tk-pill <?= $kelas_pill ?>"><?= aman($label_status) ?></span>
            </p>
            <p><?= aman($pesan_status) ?></p>
        </div>
    </div>

    <!-- KOTAK 2: TABEL -->
    <div class="tk-card">
        <h2>Hak Akses per Koleksi</h2>
        <p class="tk-desc">
            Daftar koleksi dan hak aksesnya berdasarkan status keanggotaan yang dipilih.
        </p>

        <div class="tk-scroll">
            <table class="tk-table">
                <thead>
                    <tr>
                        <th class="tk-no" scope="col">No</th>
                        <th scope="col">Nama Koleksi</th>
                        <th scope="col">Kode</th>
                        <th scope="col">Jenis Media</th>
                        <th scope="col">Hak Akses</th>
                        <th scope="col">Berkas</th>
                    </tr>
                </thead>

                <tbody>
                    <?php foreach ($daftar_koleksi as $i => $k): ?>
                        <tr>
                            <td class="tk-no"><?= $i + 1 ?></td>
                            <td>
                                <a href="../detail.html?id=<?= (int) $k["id"] ?>">
                                    <?= aman($k["judul"]) ?>
                                </a>
                            </td>
                            <td><?= aman($k["kode"]) ?></td>
                            <td><?= aman($k["media"]) ?></td>
                            <td>
                                <span class="tk-pill <?= $k["kelas"] ?>">
                                    <?= aman($k["akses"]) ?>
                                </span>
                            </td>
                            <td>
                                <a href="../<?= rawurlencode($k["foto"]) ?>" target="_blank" rel="noopener noreferrer">
                                    Lihat berkas
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                    <tr class="tk-total">
                        <td colspan="4">Koleksi yang bisa diakses cetak</td>
                        <td colspan="2"><?= $jumlah_akses_cetak ?> dari <?= count($daftar_koleksi) ?> koleksi</td>
                    </tr>
                </tbody>
            </table>
        </div>

        <p class="tk-note">
            <strong>Catatan:</strong>
            Halaman ini merupakan simulasi logika back-end. Status keanggotaan dipilih
            secara manual. Pada sistem perpustakaan sebenarnya, status anggota diambil
            dari data pendaftaran yang tersimpan di sistem.
        </p>
    </div>

</main>

<?php include __DIR__ . "/footer.php"; ?>