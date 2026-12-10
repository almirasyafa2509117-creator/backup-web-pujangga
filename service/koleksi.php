<?php
// service/koleksi.php - fungsi bantu data koleksi.
// Dipakai bersama oleh Beranda, Katalog, Detail, dan halaman admin,
// sehingga koleksi yang ditambah lewat "Data Koleksi" otomatis muncul di semuanya.

if (!function_exists('e')) {
    function e($teks) { return htmlspecialchars((string) $teks, ENT_QUOTES, 'UTF-8'); }
}

/** Menambah kolom wilayah, deskripsi, dan media ke tabel koleksi bila belum ada. */
function siapkan_kolom_koleksi($db)
{
    static $sudah = false;
    if ($sudah || !$db) { return; }
    $sudah = true;
    try {
        $ada = [];
        $res = mysqli_query($db, "SHOW COLUMNS FROM koleksi");
        while ($r = mysqli_fetch_assoc($res)) { $ada[] = $r["Field"]; }
        $tambah = [
            "wilayah"   => "VARCHAR(40) NULL",
            "deskripsi" => "VARCHAR(255) NULL",
            "media"     => "VARCHAR(20) NOT NULL DEFAULT 'digital'",
            "foto"      => "VARCHAR(120) NULL",
        ];
        $foto_baru_dibuat = !in_array("foto", $ada, true);
        foreach ($tambah as $kolom => $definisi) {
            if (!in_array($kolom, $ada, true)) {
                mysqli_query($db, "ALTER TABLE koleksi ADD COLUMN `$kolom` $definisi");
            }
        }
        // Sekali saja saat kolom foto baru dibuat: 4 koleksi awal memakai foto bawaan proyek
        if ($foto_baru_dibuat) {
            foreach (["PJG-BL-001" => "buku lama.jpg", "PJG-NK-001" => "naskah kuno.jpg",
                      "PJG-SK-001" => "surat kabar lama.jpg", "PJG-AS-001" => "arsip sejarah.jpg"] as $no => $berkas) {
                mysqli_query($db, "UPDATE koleksi SET foto = '" . mysqli_real_escape_string($db, $berkas)
                    . "' WHERE nomor_inventaris = '" . mysqli_real_escape_string($db, $no) . "' AND foto IS NULL");
            }
        }
    } catch (mysqli_sql_exception $ex) {
        // tabel koleksi belum ada: biarkan, halaman akan menampilkan daftar kosong
    }
}

/** Menjalankan prepared statement dan mengembalikan semua baris. */
function jalankan_kueri($db, $sql, $tipe = "", $param = [])
{
    $stmt = mysqli_prepare($db, $sql);
    if ($tipe !== "") { mysqli_stmt_bind_param($stmt, $tipe, ...$param); }
    mysqli_stmt_execute($stmt);
    $baris = mysqli_fetch_all(mysqli_stmt_get_result($stmt), MYSQLI_ASSOC);
    mysqli_stmt_close($stmt);
    return $baris;
}

/** Kategori resmi: nama => slug (untuk URL) dan foto bawaan. */
function daftar_kategori_resmi()
{
    return [
        "Buku Langka"   => ["slug" => "buku-langka",   "foto" => "buku lama.jpg"],
        "Naskah Kuno"   => ["slug" => "naskah-kuno",   "foto" => "naskah kuno.jpg"],
        "Surat Kabar"   => ["slug" => "surat-kabar",   "foto" => "surat kabar lama.jpg"],
        "Arsip Sejarah" => ["slug" => "arsip-sejarah", "foto" => "arsip sejarah.jpg"],
    ];
}
function slug_kategori($nama)
{
    $d = daftar_kategori_resmi();
    return $d[$nama]["slug"] ?? "lainnya";
}
function foto_kategori($nama)
{
    $d = daftar_kategori_resmi();
    return rawurlencode_spasi($d[$nama]["foto"] ?? "logo.jpg");
}
function rawurlencode_spasi($berkas) { return str_replace(" ", "%20", $berkas); }
function nama_dari_slug($slug)
{
    foreach (daftar_kategori_resmi() as $nama => $info) {
        if ($info["slug"] === $slug) { return $nama; }
    }
    return null;
}

/** Jenis media: nilai di database => label. */
function daftar_media()
{
    return ["digital" => "Digital", "cetak" => "Cetak", "cetak-digital" => "Cetak & Digital"];
}
function label_media($nilai)
{
    $d = daftar_media();
    return $d[$nilai] ?? "Digital";
}
function ada_digital($nilai) { return in_array($nilai, ["digital", "cetak-digital"], true); }

/** Koleksi dianggap "Baru" bila masuk dalam 14 hari terakhir. */
function koleksi_baru($tanggal_masuk)
{
    $t = strtotime((string) $tanggal_masuk);
    return $t !== false && $t > time() - 14 * 86400;
}

/**
 * Mengambil koleksi (terbaru dulu).
 * $f: q, kategori (array nama), wilayah, media (array), dari, sampai
 */
function cari_koleksi($db, $f = [], $batas = 0)
{
    if (!$db) { return []; }
    $where = []; $tipe = ""; $par = [];

    if (!empty($f["q"])) {
        // Tiap kata harus cocok di salah satu kolom (judul, nomor, deskripsi, wilayah, kategori, tahun, media)
        $kata = array_slice(preg_split('/\s+/', trim($f["q"]), -1, PREG_SPLIT_NO_EMPTY), 0, 6);
        foreach ($kata as $kt) {
            $where[] = "(judul_koleksi LIKE ? OR nomor_inventaris LIKE ? OR deskripsi LIKE ? OR wilayah LIKE ?
                         OR kategori_koleksi LIKE ? OR CAST(tahun_perolehan AS CHAR) LIKE ? OR media LIKE ?)";
            $like = "%" . str_replace(["\\", "%", "_"], ["\\\\", "\\%", "\\_"], $kt) . "%";
            $tipe .= "sssssss";
            array_push($par, $like, $like, $like, $like, $like, $like, $like);
        }
    }
    if (!empty($f["kategori"])) {
        $where[] = "kategori_koleksi IN (" . implode(",", array_fill(0, count($f["kategori"]), "?")) . ")";
        foreach ($f["kategori"] as $k) { $tipe .= "s"; $par[] = $k; }
    }
    if (!empty($f["wilayah"])) {
        $where[] = "wilayah = ?"; $tipe .= "s"; $par[] = $f["wilayah"];
    }
    if (!empty($f["media"])) {
        $m = [];
        if (in_array("digital", $f["media"], true)) { $m[] = "media IN ('digital','cetak-digital')"; }
        if (in_array("cetak", $f["media"], true))   { $m[] = "media IN ('cetak','cetak-digital')"; }
        if ($m) { $where[] = "(" . implode(" OR ", $m) . ")"; }
    }
    if (!empty($f["dari"]))   { $where[] = "tahun_perolehan >= ?"; $tipe .= "i"; $par[] = (int) $f["dari"]; }
    if (!empty($f["sampai"])) { $where[] = "tahun_perolehan <= ?"; $tipe .= "i"; $par[] = (int) $f["sampai"]; }

    $sql = "SELECT id_koleksi, nomor_inventaris, judul_koleksi, tahun_perolehan, kategori_koleksi,
                   tanggal_masuk, wilayah, deskripsi, media, foto FROM koleksi";
    if ($where) { $sql .= " WHERE " . implode(" AND ", $where); }
    $sql .= " ORDER BY tanggal_masuk DESC, id_koleksi DESC";
    if ($batas > 0) { $sql .= " LIMIT " . (int) $batas; }

    try { return jalankan_kueri($db, $sql, $tipe, $par); }
    catch (mysqli_sql_exception $ex) { return []; }
}

function ambil_koleksi($db, $id)
{
    if (!$db) { return null; }
    try {
        $r = jalankan_kueri($db,
            "SELECT id_koleksi, nomor_inventaris, judul_koleksi, tahun_perolehan, kategori_koleksi,
                    tanggal_masuk, wilayah, deskripsi, media, foto FROM koleksi WHERE id_koleksi = ? LIMIT 1",
            "i", [(int) $id]);
        return $r[0] ?? null;
    } catch (mysqli_sql_exception $ex) { return null; }
}

/** Angka ringkas untuk Beranda: total, jumlah kategori, jumlah wilayah. */
function statistik_koleksi($db)
{
    $nol = ["total" => 0, "kategori" => 0, "wilayah" => 0];
    if (!$db) { return $nol; }
    try {
        $r = jalankan_kueri($db, "SELECT COUNT(*) AS total,
                COUNT(DISTINCT kategori_koleksi) AS kategori,
                COUNT(DISTINCT NULLIF(wilayah, '')) AS wilayah FROM koleksi");
        return $r ? array_map("intval", $r[0]) : $nol;
    } catch (mysqli_sql_exception $ex) { return $nol; }
}

/** Jumlah koleksi per kategori: nama kategori => jumlah. */
function jumlah_per_kategori($db)
{
    $hasil = [];
    if (!$db) { return $hasil; }
    try {
        foreach (jalankan_kueri($db, "SELECT kategori_koleksi, COUNT(*) AS n FROM koleksi GROUP BY kategori_koleksi") as $r) {
            $hasil[$r["kategori_koleksi"]] = (int) $r["n"];
        }
    } catch (mysqli_sql_exception $ex) {}
    return $hasil;
}

/** Daftar wilayah yang sudah tercatat (untuk pilihan filter). */
function daftar_wilayah($db)
{
    if (!$db) { return []; }
    try {
        return array_column(jalankan_kueri($db,
            "SELECT DISTINCT wilayah FROM koleksi WHERE wilayah IS NOT NULL AND wilayah <> '' ORDER BY wilayah"), "wilayah");
    } catch (mysqli_sql_exception $ex) { return []; }
}

/** Satu kartu koleksi (dipakai Beranda dan Katalog). $kelas_foto/$ringkas opsional. */
function kartu_koleksi($k, $ringkas = false)
{
    $kat   = $k["kategori_koleksi"];
    $meta  = [];
    $meta[] = !empty($k["tahun_perolehan"]) ? "Perolehan " . e($k["tahun_perolehan"]) : "Tahun belum dicatat";
    if (!empty($k["wilayah"]))         { $meta[] = e($k["wilayah"]); }
    $meta_teks = $meta ? implode(" · ", $meta) : "Data belum lengkap";
    $desk  = trim((string) ($k["deskripsi"] ?? ""));
    if ($desk === "") { $desk = $kat . " koleksi PUJANGGA."; }
    if (mb_strlen($desk) > 110) { $desk = mb_substr($desk, 0, 107) . "..."; }
    $media = $k["media"] ?? "digital";
    $lencana = (ada_digital($media) ? "✔ " : "") . label_media($media);
    $baru  = koleksi_baru($k["tanggal_masuk"] ?? "") ? '<span class="kartu-baru">Baru</span>' : "";

    return '<article class="kartu">'
        . '<div class="kartu-foto">' . foto_atau_sampul($k) . '<span class="kartu-tag">' . e($kat) . '</span>' . $baru . '</div>'
        . '<div class="kartu-isi">'
        . '<span class="kartu-meta">' . $meta_teks . '</span>'
        . '<h3>' . e($k["judul_koleksi"]) . '</h3>'
        . '<p>' . e($desk) . '</p>'
        . '<div class="kartu-bawah"><span class="pj-badge">' . e($lencana) . '</span>'
        . '<a href="detail.html?id=' . (int) $k["id_koleksi"] . '" aria-label="Lihat detail ' . e($k["judul_koleksi"]) . '">Lihat detail →</a></div>'
        . '</div></article>';
}


/* ================= Foto koleksi & sampul bawaan ================= */

/** Alamat foto koleksi (relatif dari folder proyek) bila berkasnya ada; selain itu null. */
function url_foto($k)
{
    $f = trim((string) ($k["foto"] ?? ""));
    if ($f === "" || strpos($f, "..") !== false || !preg_match('~^[A-Za-z0-9 _./-]+$~', $f)) { return null; }
    return is_file(dirname(__DIR__) . "/" . $f) ? str_replace(" ", "%20", $f) : null;
}

/** Sampul PUJANGGA, ditampilkan bila koleksi belum punya foto. */
function sampul_html($judul = "")
{
    return '<div class="sampul" role="img" aria-label="Sampul belum tersedia' . ($judul !== "" ? ' untuk ' . e($judul) : '') . '">'
        . '<div class="sampul-bingkai">'
        . '<span class="sampul-aksara" aria-hidden="true">ꦥꦸꦗꦁꦒ</span><i class="sampul-garis" aria-hidden="true"></i>'
        . '<strong>PUJANGGA</strong><em>Pustaka Jawa Tengah Gumelar</em>'
        . '<span class="sampul-ket">Sampul belum tersedia</span>'
        . '</div></div>';
}

/** Foto koleksi bila ada, kalau tidak sampul bawaan. */
function foto_atau_sampul($k)
{
    $u = url_foto($k);
    if ($u) { return '<img src="' . e($u) . '" alt="' . e($k["judul_koleksi"]) . '" loading="lazy">'; }
    return sampul_html($k["judul_koleksi"]);
}

/**
 * Menyimpan foto unggahan ke folder uploads/. Mengembalikan "uploads/namafile" atau null.
 * $galat berisi pesan bila ada masalah (kosong bila tidak ada foto / berhasil).
 */
function simpan_foto_unggahan($berkas, &$galat)
{
    $galat = "";
    if (!is_array($berkas) || ($berkas["error"] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_NO_FILE) { return null; }
    if ($berkas["error"] !== UPLOAD_ERR_OK) { $galat = "Foto gagal diunggah (kode " . (int) $berkas["error"] . ")."; return null; }
    if ($berkas["size"] > 2 * 1024 * 1024) { $galat = "Ukuran foto maksimal 2 MB."; return null; }

    $info = @getimagesize($berkas["tmp_name"]);
    $ekstensi = [IMAGETYPE_JPEG => "jpg", IMAGETYPE_PNG => "png", IMAGETYPE_WEBP => "webp"];
    if (!$info || !isset($ekstensi[$info[2]])) { $galat = "Foto harus berformat JPG, PNG, atau WebP."; return null; }

    $dir = dirname(__DIR__) . "/uploads";
    if (!is_dir($dir) && !@mkdir($dir, 0755, true)) { $galat = "Folder uploads tidak bisa dibuat."; return null; }
    $ht = $dir . "/.htaccess";   // cegah berkas di folder ini dijalankan sebagai skrip
    if (!is_file($ht)) {
        @file_put_contents($ht, implode("\n", ['<FilesMatch "\.(php|phtml|phar|html?)$">', '    Require all denied', '</FilesMatch>', 'Options -Indexes', '']));
    }
    $nama = "koleksi_" . bin2hex(random_bytes(8)) . "." . $ekstensi[$info[2]];   // nama acak, bukan nama asli
    if (!move_uploaded_file($berkas["tmp_name"], $dir . "/" . $nama)) { $galat = "Foto gagal disimpan."; return null; }
    return "uploads/" . $nama;
}

/** Menghapus berkas foto unggahan (hanya yang ada di folder uploads/). */
function hapus_foto_unggahan($foto)
{
    if (is_string($foto) && preg_match('~^uploads/[A-Za-z0-9_.-]+$~', $foto) && strpos($foto, "..") === false) {
        @unlink(dirname(__DIR__) . "/" . $foto);
    }
}