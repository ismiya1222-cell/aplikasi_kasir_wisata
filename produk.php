
<?php
// ==========================================
// 1. HAK AKSES DAN KONEKSI
// ==========================================

include "cek_admin.php";
include "koneksi.php";


// ==========================================
// 2. FUNGSI FORMAT HARGA
// ==========================================

function ubahHargaKeAngka($harga) {
    return (float) preg_replace('/[^0-9]/', '', (string)$harga);
}

function formatHarga($harga) {
    return number_format((float)$harga, 0, ',', '.');
}

function ambilJenis($pilihan, $jenisBaru) {
    if ($pilihan === "Lainnya") {
        return trim($jenisBaru);
    }

    return trim($pilihan);
}


// ==========================================
// 3. FUNGSI UPLOAD FOTO DESTINASI
// ==========================================

// Menyimpan foto menggunakan ID Produk sebagai nama file.
function simpanFotoDestinasi($file, $id) {

    // Jika tidak ada foto baru, foto lama tetap digunakan.
    if (!isset($file) || $file['error'] === UPLOAD_ERR_NO_FILE) {
        return true;
    }

    // Memeriksa kesalahan upload.
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return false;
    }

    // Membatasi ukuran foto maksimal 5 MB.
    if ($file['size'] > 5 * 1024 * 1024) {
        return false;
    }

    // Memeriksa tipe file berdasarkan isi file.
    $finfo = finfo_open(FILEINFO_MIME_TYPE);
    $mime = finfo_file($finfo, $file['tmp_name']);
    finfo_close($finfo);

    // Format gambar yang diperbolehkan.
    $formatGambar = [
        'image/jpeg' => 'jpg',
        'image/png'  => 'png',
        'image/webp' => 'webp'
    ];

    if (!isset($formatGambar[$mime])) {
        return false;
    }

    $ekstensi = $formatGambar[$mime];

    // Lokasi penyimpanan foto.
    $folder = __DIR__ . "/assets/img/destinasi/";

    // Membuat folder otomatis jika belum tersedia.
    if (!is_dir($folder)) {
        mkdir($folder, 0775, true);
    }

    // Menghapus foto lama jika destinasi diedit.
    foreach (['jpg', 'png', 'webp', 'jpeg'] as $ext) {

        $fotoLama = $folder . $id . "." . $ext;

        if (file_exists($fotoLama)) {
            unlink($fotoLama);
        }
    }

    // Nama foto otomatis berdasarkan ID Produk.
    $namaFile = $id . "." . $ekstensi;

    // Memindahkan foto ke folder destinasi.
    return move_uploaded_file(
        $file['tmp_name'],
        $folder . $namaFile
    );
}


// ==========================================
// 4. FUNGSI MENGAMBIL FOTO DESTINASI
// ==========================================

function ambilFotoDestinasi($id) {

    $folder = "assets/img/destinasi/";

    $format = ['jpg', 'jpeg', 'png', 'webp'];

    foreach ($format as $ext) {

        $file = $folder . $id . "." . $ext;

        if (file_exists(__DIR__ . "/" . $file)) {
            return $file;
        }
    }

    return null;
}


// ==========================================
// 5. TAMBAH DATA DESTINASI
// ==========================================

if (isset($_POST['tambah'])) {

    $nama = trim($_POST['NamaProduk'] ?? '');

    $jenis = ambilJenis(
        $_POST['Jenis'] ?? '',
        $_POST['JenisBaru'] ?? ''
    );

    $harga = ubahHargaKeAngka($_POST['Harga'] ?? '');
    $stok = (int)($_POST['Stok'] ?? 0);
    $lokasi = trim($_POST['Lokasi'] ?? '');

    if (
        $nama === '' ||
        $jenis === '' ||
        $lokasi === '' ||
        $harga < 0 ||
        $stok < 0
    ) {
        header("Location: index.php?page=produk&pesan=gagal");
        exit;
    }

    // Menyimpan data destinasi ke database.
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO produk
        (NamaProduk, Jenis, Harga, Stok, Lokasi)
        VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssdis",
        $nama,
        $jenis,
        $harga,
        $stok,
        $lokasi
    );

    mysqli_stmt_execute($stmt);

    // Mengambil ID Produk yang baru dibuat.
    $idBaru = mysqli_insert_id($koneksi);

    mysqli_stmt_close($stmt);

    // Menyimpan foto menggunakan ID Produk tersebut.
    $fotoBerhasil = simpanFotoDestinasi(
        $_FILES['Foto'] ?? null,
        $idBaru
    );

    if (!$fotoBerhasil) {
        header("Location: index.php?page=produk&pesan=foto_gagal");
        exit;
    }

    header("Location: index.php?page=produk&pesan=tambah");
    exit;
}


// ==========================================
// 6. HAPUS DATA DESTINASI
// ==========================================

if (isset($_GET['hapus'])) {

    $id = (int)$_GET['hapus'];

    $stmt = mysqli_prepare(
        $koneksi,
        "DELETE FROM produk WHERE ProdukID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $berhasil = mysqli_stmt_affected_rows($stmt) > 0;

    mysqli_stmt_close($stmt);

    if ($berhasil) {

        // Menghapus foto milik destinasi.
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ext) {

            $foto = __DIR__ . "/assets/img/destinasi/" . $id . "." . $ext;

            if (file_exists($foto)) {
                unlink($foto);
            }
        }

        header("Location: index.php?page=produk&pesan=hapus");

    } else {

        header("Location: index.php?page=produk&pesan=hapus_gagal");
    }

    exit;
}


// ==========================================
// 7. EDIT DATA DESTINASI
// ==========================================

if (isset($_POST['edit'])) {

    $id = (int)($_POST['ProdukID'] ?? 0);
    $nama = trim($_POST['NamaProduk'] ?? '');

    $jenis = ambilJenis(
        $_POST['Jenis'] ?? '',
        $_POST['JenisBaru'] ?? ''
    );

    $harga = ubahHargaKeAngka($_POST['Harga'] ?? '');
    $stok = (int)($_POST['Stok'] ?? 0);
    $lokasi = trim($_POST['Lokasi'] ?? '');

    if (
        $id <= 0 ||
        $nama === '' ||
        $jenis === '' ||
        $lokasi === '' ||
        $harga < 0 ||
        $stok < 0
    ) {
        header("Location: index.php?page=produk&pesan=gagal");
        exit;
    }

    // Memperbarui data destinasi.
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE produk
         SET NamaProduk = ?,
             Jenis = ?,
             Harga = ?,
             Stok = ?,
             Lokasi = ?
         WHERE ProdukID = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssdisi",
        $nama,
        $jenis,
        $harga,
        $stok,
        $lokasi,
        $id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    // Mengganti foto jika pengguna mengunggah foto baru.
    $fotoBerhasil = simpanFotoDestinasi(
        $_FILES['Foto'] ?? null,
        $id
    );

    if (!$fotoBerhasil) {
        header("Location: index.php?page=produk&pesan=foto_gagal");
        exit;
    }

    header("Location: index.php?page=produk&pesan=edit");
    exit;
}


// ==========================================
// 8. MENGAMBIL DATA UNTUK EDIT
// ==========================================

$editData = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM produk WHERE ProdukID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasilEdit = mysqli_stmt_get_result($stmt);
    $editData = mysqli_fetch_assoc($hasilEdit);

    mysqli_stmt_close($stmt);
}


// ==========================================
// 9. MENGAMBIL DAFTAR JENIS WISATA
// ==========================================

$daftarJenis = mysqli_query(
    $koneksi,
    "SELECT DISTINCT Jenis
     FROM produk
     WHERE Jenis IS NOT NULL AND Jenis != ''
     ORDER BY Jenis ASC"
);

$jenisTersedia = [];

if ($daftarJenis) {

    while ($j = mysqli_fetch_assoc($daftarJenis)) {
        $jenisTersedia[] = $j['Jenis'];
    }
}


// ==========================================
// 10. PENCARIAN DESTINASI
// ==========================================

$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

$sql = "SELECT ProdukID, NamaProduk, Jenis, Harga, Stok, Lokasi
        FROM produk";

$parameter = [];

if ($cari !== '') {

    $kataKunci = preg_split(
        '/\s+/',
        $cari,
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $kondisi = [];
    $rentangHarga = null;

    foreach ($kataKunci as $kata) {

        // Pencarian rentang harga.
        if (preg_match('/^([0-9][0-9.,]*)-([0-9][0-9.,]*)$/', $kata, $cocok)) {

            $hargaMinimum = (float)preg_replace('/[^0-9]/', '', $cocok[1]);
            $hargaMaksimum = (float)preg_replace('/[^0-9]/', '', $cocok[2]);

            $rentangHarga = [
                min($hargaMinimum, $hargaMaksimum),
                max($hargaMinimum, $hargaMaksimum)
            ];

        } else {

            $angka = preg_replace('/[^0-9]/', '', $kata);

            // Pencarian berdasarkan ID, harga, atau stok.
            if ($angka !== '' && preg_match('/^[0-9.,]+$/', $kata)) {

                $kondisi[] = "(
                    CAST(ProdukID AS CHAR) LIKE ?
                    OR CAST(Harga AS CHAR) LIKE ?
                    OR CAST(Stok AS CHAR) LIKE ?
                )";

                $keyword = "%" . $angka . "%";

                $parameter[] = $keyword;
                $parameter[] = $keyword;
                $parameter[] = $keyword;

            } else {

                // Pencarian nama, jenis, atau lokasi.
                $kondisi[] = "(
                    NamaProduk LIKE ?
                    OR Jenis LIKE ?
                    OR Lokasi LIKE ?
                )";

                $keyword = "%" . $kata . "%";

                $parameter[] = $keyword;
                $parameter[] = $keyword;
                $parameter[] = $keyword;
            }
        }
    }

    if ($rentangHarga !== null) {

        $kondisi[] = "Harga BETWEEN ? AND ?";

        $parameter[] = $rentangHarga[0];
        $parameter[] = $rentangHarga[1];
    }

    if (!empty($kondisi)) {
        $sql .= " WHERE " . implode(" AND ", $kondisi);
    }
}

$sql .= " ORDER BY ProdukID ASC";

if (!empty($parameter)) {

    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        die("Gagal menyiapkan pencarian data.");
    }

    $tipe = str_repeat("s", count($parameter));
    $referensi = [];

    foreach ($parameter as $key => $value) {
        $referensi[$key] = &$parameter[$key];
    }

    array_unshift($referensi, $tipe);
    array_unshift($referensi, $stmt);

    call_user_func_array(
        "mysqli_stmt_bind_param",
        $referensi
    );

    mysqli_stmt_execute($stmt);
    $data = mysqli_stmt_get_result($stmt);

} else {

    $data = mysqli_query($koneksi, $sql);
}

if (!$data) {
    die("Gagal mengambil data destinasi.");
}


// ==========================================
// 11. PESAN NOTIFIKASI
// ==========================================

$pesan = $_GET['pesan'] ?? '';

?>

<style>

/* AREA HALAMAN */
.produk-page {
    color: #25344A;
}

/* JUDUL */
.produk-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    flex-wrap: wrap;
    margin-bottom: 24px;
}

.produk-heading h2 {
    color: #172B4D;
    font-size: 25px;
    font-weight: 700;
    margin-bottom: 5px;
}

.produk-heading p {
    color: #778397;
    margin: 0;
    font-size: 14px;
}

/* TOMBOL */
.btn-produk-primary {
    background: #2786B9;
    color: white;
    border: none;
    border-radius: 9px;
    padding: 11px 17px;
    font-size: 14px;
    font-weight: 600;
}

.btn-produk-primary:hover {
    background: #1D6F9D;
    color: white;
}

/* FORM */
.produk-form-card {
    background: white;
    border: 1px solid #E8EDF3;
    border-radius: 13px;
    box-shadow: 0 4px 15px rgba(23,43,77,0.05);
    margin-bottom: 25px;
    overflow: hidden;
}

.produk-form-header {
    padding: 17px 21px;
    border-bottom: 1px solid #E8EDF3;
    color: #172B4D;
    font-weight: 700;
}

.produk-form-body {
    padding: 22px;
}

.produk-form-body label {
    font-size: 13px;
    font-weight: 600;
    color: #34445B;
    margin-bottom: 7px;
}

.produk-form-body .form-control,
.produk-form-body .form-select {
    min-height: 44px;
    border-radius: 8px;
    border-color: #E0E7EF;
    font-size: 14px;
}

.produk-form-body .form-control:focus,
.produk-form-body .form-select:focus {
    border-color: #2786B9;
    box-shadow: 0 0 0 3px rgba(39,134,185,0.10);
}

/* INPUT FOTO */
.input-foto {
    padding: 12px !important;
    background: #F8FAFC;
}

/* PENCARIAN */
.produk-search-card {
    background: white;
    border: 1px solid #E8EDF3;
    border-radius: 12px;
    padding: 17px;
    margin-bottom: 22px;
}

.produk-search-card .form-control {
    min-height: 44px;
    border-radius: 8px 0 0 8px;
    border-color: #E0E7EF;
    font-size: 13px;
}

.produk-search-card .btn {
    border-radius: 0 8px 8px 0;
}

/* KARTU DESTINASI */
.destinasi-card {
    height: 100%;
    background: white;
    border: 1px solid #E7ECF2;
    border-radius: 13px;
    overflow: hidden;
    transition: 0.2s ease;
}

.destinasi-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 25px rgba(23,43,77,0.10);
}

/* FOTO */
.destinasi-image {
    height: 175px;
    background: linear-gradient(135deg, #172B4D, #2786B9);
    position: relative;
    overflow: hidden;
}

.destinasi-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
}

.destinasi-image-placeholder {
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: rgba(255,255,255,0.9);
    font-size: 14px;
    font-weight: 600;
    letter-spacing: 1px;
}

/* INFORMASI */
.destinasi-card-body {
    padding: 18px;
}

.destinasi-jenis {
    display: inline-block;
    padding: 5px 10px;
    border-radius: 20px;
    background: #EAF4FA;
    color: #1D6F9D;
    font-size: 11px;
    font-weight: 700;
    margin-bottom: 10px;
}

.destinasi-card h5 {
    color: #172B4D;
    font-size: 17px;
    font-weight: 700;
    margin-bottom: 12px;
}

.destinasi-info {
    color: #778397;
    font-size: 13px;
    margin-bottom: 9px;
}

.destinasi-info i {
    width: 19px;
    color: #2786B9;
}

.destinasi-harga {
    color: #087F8C;
    font-size: 19px;
    font-weight: 700;
    margin-top: 13px;
}

/* FOOTER KARTU */
.destinasi-card-footer {
    padding: 13px 18px;
    border-top: 1px solid #EDF0F4;
    display: flex;
    gap: 8px;
}

.destinasi-card-footer .btn {
    flex: 1;
    font-size: 12px;
    font-weight: 600;
    border-radius: 7px;
}

.btn-detail {
    background: #EAF4FA;
    color: #1D6F9D;
    border: none;
}

.btn-detail:hover {
    background: #D7EAF5;
    color: #172B4D;
}

/* MODAL */
.produk-modal-title {
    color: #172B4D;
    font-weight: 700;
}

.produk-detail-label {
    color: #778397;
    font-size: 12px;
    margin-bottom: 3px;
}

.produk-detail-value {
    color: #25344A;
    font-size: 15px;
    font-weight: 600;
    margin-bottom: 15px;
}

/* KOSONG */
.produk-empty {
    padding: 45px 20px;
    text-align: center;
    background: white;
    border: 1px dashed #D6DFE9;
    border-radius: 12px;
    color: #778397;
}

.produk-empty i {
    font-size: 35px;
    margin-bottom: 13px;
    color: #AAB7C7;
}

@media (max-width: 576px) {

    .produk-heading h2 {
        font-size: 21px;
    }

    .produk-heading .btn {
        width: 100%;
    }

    .produk-form-body {
        padding: 16px;
    }
}



/* =========================================
   TEMA NAVY - TEAL | DESTINASI WISATA
   Perubahan CSS saja; fungsi dan struktur tetap.
========================================= */
.produk-page { color:#24364b; padding-bottom:28px; }
.produk-heading {
    background:linear-gradient(115deg,#102a43 0%,#176b87 58%,#2296a6 100%);
    border-radius:16px; padding:25px 28px; margin-bottom:22px;
    color:#fff; box-shadow:0 9px 22px rgba(16,42,67,.13);
}
.produk-heading h2 { color:#fff; font-size:26px; font-weight:800; margin:0 0 6px; }
.produk-heading p { color:rgba(255,255,255,.82); font-size:12px; margin:0; }
.produk-heading .btn-produk-primary {
    background:rgba(255,255,255,.16); color:#fff;
    border:1px solid rgba(255,255,255,.28); border-radius:9px;
}
.produk-heading .btn-produk-primary:hover { background:rgba(255,255,255,.26); color:#fff; }
.produk-page .btn-produk-primary {
    background:linear-gradient(120deg,#176b87,#2296a6); color:#fff;
    border:0; border-radius:9px; padding:11px 17px; font-weight:700;
}
.produk-page .btn-produk-primary:hover { background:#145a70; color:#fff; }
.produk-form-card,.produk-search-card,.destinasi-card {
    border:1px solid #e1eaf0; border-radius:14px;
    box-shadow:0 6px 20px rgba(26,65,85,.055); overflow:hidden;
}
.produk-form-header {
    background:#f7fbfc; border-bottom:1px solid #e7eff2;
    border-top:3px solid #2396a6; color:#17445a; padding:17px 20px; font-weight:800;
}
.produk-form-body { padding:20px; }
.produk-form-body label { color:#40596d; font-weight:700; }
.produk-form-body .form-control,.produk-form-body .form-select,
.produk-search-card .form-control {
    border:1px solid #dbe6ec; border-radius:8px; color:#334e62;
}
.produk-form-body .form-control:focus,.produk-form-body .form-select:focus,
.produk-search-card .form-control:focus {
    border-color:#2396a6; box-shadow:0 0 0 3px rgba(35,150,166,.12);
}
.input-foto { background:#f7fbfc; }
.produk-search-card {
    background:#fff; padding:18px 20px; margin-bottom:22px;
    border-top:3px solid #3977bd;
}
.produk-search-card .form-control { min-height:44px; }
.produk-search-card .btn { border-radius:8px; }
.produk-search-card .btn-light { background:#f1f5f8; color:#587084; border-color:#dce7ed; }
.produk-page h5.fw-bold { color:#17445a !important; }
.destinasi-card {
    border-top:3px solid #2396a6; transition:transform .18s ease,box-shadow .18s ease;
}
.destinasi-card:hover { transform:translateY(-3px); box-shadow:0 10px 24px rgba(26,65,85,.12); }
.destinasi-image { background:linear-gradient(135deg,#102a43,#2296a6); }
.destinasi-card-body { padding:18px 19px; }
.destinasi-jenis { background:#e8f4f6; color:#176b87; border:1px solid #d5e9ee; }
.destinasi-card h5 { color:#183b56; font-weight:800; }
.destinasi-info { color:#71849a; }
.destinasi-info i { color:#2296a6; }
.destinasi-harga { color:#087f78; font-size:20px; font-weight:800; }
.destinasi-card-footer { background:#f8fbfc; border-top:1px solid #e7eff2; padding:13px 15px; }
.destinasi-card-footer .btn { border-radius:8px; font-weight:700; }
.destinasi-card-footer .btn-detail { background:#e8f4f6; color:#176b87; border:1px solid #d5e9ee; }
.destinasi-card-footer .btn-detail:hover { background:#176b87; color:#fff; }
.destinasi-card-footer .btn-warning { background:#fff5df; color:#9a6a16; border:1px solid #f5e4b9; }
.destinasi-card-footer .btn-danger { background:#fff0ef; color:#d65f58; border:1px solid #ffe0dd; }
.produk-empty { border:1px dashed #cbdde4; border-radius:14px; background:#f8fbfc; }
.produk-empty i { color:#2296a6; }
.produk-modal-title { color:#17445a; }
.modal-content { border-radius:14px; overflow:hidden; }
.modal-header { background:#f3f9fa; border-bottom:1px solid #e1edf0; }
.modal-footer { background:#f8fbfc; border-top:1px solid #e1edf0; }
@media(max-width:576px) {
    .produk-heading { padding:20px; }
    .produk-heading h2 { font-size:23px; }
    .produk-heading .btn { width:auto; }
}

</style>


<div class="container-fluid px-0 produk-page">

    <!-- JUDUL DAN TOMBOL TAMBAH -->

    <div class="produk-heading">

        <div>
            <h2>Destinasi Wisata</h2>
            <p>Kelola informasi dan tiket destinasi wisata.</p>
        </div>

        <button type="button"
                class="btn btn-produk-primary"
                id="btnTambah">

            <i class="fas fa-plus me-2"></i>
            Tambah Destinasi

        </button>

    </div>


    <!-- NOTIFIKASI -->

    <?php if ($pesan === 'tambah'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Destinasi berhasil ditambahkan.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($pesan === 'edit'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Data destinasi berhasil diperbarui.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($pesan === 'hapus'): ?>

        <div class="alert alert-success alert-dismissible fade show">
            Destinasi berhasil dihapus.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($pesan === 'hapus_gagal'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            Destinasi tidak dapat dihapus. Data mungkin masih digunakan dalam transaksi.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($pesan === 'foto_gagal'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            Foto gagal diunggah. Pastikan format JPG, PNG, atau WEBP dan ukuran maksimal 5 MB.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php elseif ($pesan === 'gagal'): ?>

        <div class="alert alert-danger alert-dismissible fade show">
            Data belum lengkap atau tidak valid. Periksa kembali isian.
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>

    <?php endif; ?>


    <!-- FORM TAMBAH DAN EDIT -->

    <div class="produk-form-card"
         id="formDestinasi"
         style="<?= $editData ? 'display:block;' : 'display:none;'; ?>">

        <div class="produk-form-header">

            <?= $editData ? 'Edit Destinasi Wisata' : 'Tambah Destinasi Wisata'; ?>

        </div>

        <div class="produk-form-body">

            <form method="POST"
                  enctype="multipart/form-data"
                  action="index.php?page=produk<?= $editData ? '&edit=' . (int)$editData['ProdukID'] : ''; ?>">

                <?php if ($editData): ?>

                    <input type="hidden"
                           name="ProdukID"
                           value="<?= (int)$editData['ProdukID']; ?>">

                <?php endif; ?>


                <div class="row g-3">

                    <!-- NAMA DESTINASI -->

                    <div class="col-md-6">

                        <label class="form-label">Nama Destinasi</label>

                        <input type="text"
                               name="NamaProduk"
                               class="form-control"
                               placeholder="Contoh: Gunung Sindoro"
                               value="<?= htmlspecialchars($editData['NamaProduk'] ?? ''); ?>"
                               required>

                    </div>


                    <!-- JENIS WISATA -->

                    <div class="col-md-6">

                        <label class="form-label">Jenis Wisata</label>

                        <select name="Jenis"
                                id="jenis"
                                class="form-select"
                                required>

                            <option value="">-- Pilih Jenis Wisata --</option>

                            <?php foreach ($jenisTersedia as $namaJenis): ?>

                                <option value="<?= htmlspecialchars($namaJenis); ?>"
                                    <?= (($editData['Jenis'] ?? '') === $namaJenis) ? 'selected' : ''; ?>>

                                    <?= htmlspecialchars($namaJenis); ?>

                                </option>

                            <?php endforeach; ?>

                            <option value="Lainnya"
                                <?= (
                                    $editData &&
                                    !in_array($editData['Jenis'], $jenisTersedia, true)
                                ) ? 'selected' : ''; ?>>

                                Lainnya

                            </option>

                        </select>

                    </div>


                    <!-- JENIS BARU -->

                    <div class="col-md-6"
                         id="jenisBaru"
                         style="display:none;">

                        <label class="form-label">Masukkan Jenis Baru</label>

                        <input type="text"
                               name="JenisBaru"
                               id="inputJenisBaru"
                               class="form-control"
                               placeholder="Contoh: Candi Bersejarah"
                               value="<?= (
                                   $editData &&
                                   !in_array($editData['Jenis'], $jenisTersedia, true)
                               ) ? htmlspecialchars($editData['Jenis']) : ''; ?>">

                    </div>


                    <!-- HARGA -->

                    <div class="col-md-6">

                        <label class="form-label">Harga Tiket (Rp)</label>

                        <input type="text"
                               name="Harga"
                               id="Harga"
                               class="form-control"
                               inputmode="numeric"
                               placeholder="Contoh: 50.000"
                               value="<?= $editData ? formatHarga($editData['Harga']) : ''; ?>"
                               required>

                        <small class="text-muted">
                            Masukkan angka tanpa mengetik Rp.
                        </small>

                    </div>


                    <!-- STOK -->

                    <div class="col-md-6">

                        <label class="form-label">Stok Tiket</label>

                        <input type="number"
                               name="Stok"
                               class="form-control"
                               min="0"
                               placeholder="Masukkan jumlah stok"
                               value="<?= htmlspecialchars((string)($editData['Stok'] ?? '0')); ?>"
                               required>

                    </div>


                    <!-- LOKASI -->

                    <div class="col-md-6">

                        <label class="form-label">Lokasi</label>

                        <input type="text"
                               name="Lokasi"
                               class="form-control"
                               placeholder="Contoh: Temanggung, Jawa Tengah"
                               value="<?= htmlspecialchars($editData['Lokasi'] ?? ''); ?>"
                               required>

                    </div>


                    <!-- UPLOAD FOTO -->

                    <div class="col-md-12">

                        <label class="form-label">
                            Foto Destinasi Wisata
                        </label>

                        <input type="file"
                               name="Foto"
                               class="form-control input-foto"
                               accept=".jpg,.jpeg,.png,.webp">

                        <small class="text-muted d-block mt-2">

                            Format JPG, JPEG, PNG, atau WEBP.
                            Maksimal 5 MB.

                            <?php if ($editData): ?>

                                Foto lama akan tetap digunakan jika tidak memilih foto baru.

                            <?php endif; ?>

                        </small>

                        <?php if ($editData): ?>

                            <?php $fotoEdit = ambilFotoDestinasi($editData['ProdukID']); ?>

                            <?php if ($fotoEdit): ?>

                                <div class="mt-3">

                                    <p class="small fw-semibold mb-2">
                                        Foto saat ini:
                                    </p>

                                    <img src="<?= htmlspecialchars($fotoEdit); ?>"
                                         style="width:180px;height:110px;object-fit:cover;border-radius:9px;">

                                </div>

                            <?php endif; ?>

                        <?php endif; ?>

                    </div>

                </div>


                <!-- TOMBOL FORM -->

                <div class="mt-4 d-flex gap-2 flex-wrap">

                    <?php if ($editData): ?>

                        <button type="submit"
                                name="edit"
                                class="btn btn-warning px-4">

                            <i class="fas fa-save me-1"></i>
                            Simpan Perubahan

                        </button>

                        <a href="index.php?page=produk"
                           class="btn btn-light border px-4">

                            Batal

                        </a>

                    <?php else: ?>

                        <button type="submit"
                                name="tambah"
                                class="btn btn-produk-primary px-4">

                            <i class="fas fa-plus me-1"></i>
                            Simpan Destinasi

                        </button>

                        <button type="button"
                                class="btn btn-light border px-4"
                                id="btnBatalTambah">

                            Batal

                        </button>

                    <?php endif; ?>

                </div>

            </form>

        </div>

    </div>


    <!-- PENCARIAN DESTINASI -->

    <div class="produk-search-card">

        <form method="GET" action="index.php">

            <input type="hidden"
                   name="page"
                   value="produk">

            <div class="input-group">

                <input type="text"
                       name="cari"
                       class="form-control"
                       placeholder="Cari nama, ID, jenis, lokasi, stok, atau harga..."
                       value="<?= htmlspecialchars($cari); ?>">

                <button type="submit"
                        class="btn btn-produk-primary">

                    <i class="fas fa-search me-1"></i>
                    Cari

                </button>

                <?php if ($cari !== ''): ?>

                    <a href="index.php?page=produk"
                       class="btn btn-light border">

                        Reset

                    </a>

                <?php endif; ?>

            </div>

            <small class="text-muted d-block mt-2">
                Contoh pencarian: Gunung, Pantai, Temanggung, 50000, atau 50000-100000.
            </small>

        </form>

    </div>


    <!-- DAFTAR DESTINASI -->

    <div class="d-flex justify-content-between align-items-center mb-3">

        <div>

            <h5 class="fw-bold mb-1" style="color:#172B4D;">
                Daftar Destinasi
            </h5>

            <small class="text-muted">
                <?= mysqli_num_rows($data); ?> destinasi ditemukan
            </small>

        </div>

    </div>


    <div class="row g-4">

        <?php if (mysqli_num_rows($data) > 0): ?>

            <?php while ($row = mysqli_fetch_assoc($data)): ?>

                <?php

                $idProduk = (int)$row['ProdukID'];

                // Mengambil foto berdasarkan ID Produk.
                $gambar = ambilFotoDestinasi($idProduk);

                ?>

                <div class="col-xl-4 col-md-6">

                    <div class="destinasi-card">

                        <!-- GAMBAR DESTINASI -->

                        <div class="destinasi-image">

                            <?php if ($gambar): ?>

                                <img src="<?= htmlspecialchars($gambar); ?>"
                                     alt="<?= htmlspecialchars($row['NamaProduk']); ?>">

                            <?php else: ?>

                                <div class="destinasi-image-placeholder">

                                    KASIR WISATA

                                </div>

                            <?php endif; ?>

                        </div>


                        <!-- INFORMASI DESTINASI -->

                        <div class="destinasi-card-body">

                            <span class="destinasi-jenis">

                                <?= htmlspecialchars($row['Jenis']); ?>

                            </span>

                            <h5>
                                <?= htmlspecialchars($row['NamaProduk']); ?>
                            </h5>

                            <div class="destinasi-info">

                                <i class="fas fa-location-dot"></i>

                                <?= htmlspecialchars($row['Lokasi']); ?>

                            </div>

                            <div class="destinasi-info">

                                <i class="fas fa-ticket"></i>

                                Stok tiket:

                                <?= number_format((int)$row['Stok'], 0, ',', '.'); ?>

                            </div>

                            <div class="destinasi-harga">

                                Rp <?= formatHarga($row['Harga']); ?>

                            </div>

                        </div>


                        <!-- TOMBOL AKSI -->

                        <div class="destinasi-card-footer">

                            <button type="button"
                                    class="btn btn-detail"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalDetail"

                                    data-id="<?= $idProduk; ?>"
                                    data-nama="<?= htmlspecialchars($row['NamaProduk'], ENT_QUOTES); ?>"
                                    data-jenis="<?= htmlspecialchars($row['Jenis'], ENT_QUOTES); ?>"
                                    data-harga="<?= formatHarga($row['Harga']); ?>"
                                    data-stok="<?= (int)$row['Stok']; ?>"
                                    data-lokasi="<?= htmlspecialchars($row['Lokasi'], ENT_QUOTES); ?>">

                                <i class="fas fa-eye me-1"></i>
                                Detail

                            </button>


                            <a href="index.php?page=produk&edit=<?= $idProduk; ?>"
                               class="btn btn-warning">

                                <i class="fas fa-pen me-1"></i>
                                Edit

                            </a>


                            <a href="index.php?page=produk&hapus=<?= $idProduk; ?>"
                               class="btn btn-danger"
                               onclick="return confirm('Yakin ingin menghapus destinasi ini?')">

                                <i class="fas fa-trash me-1"></i>
                                Hapus

                            </a>

                        </div>

                    </div>

                </div>

            <?php endwhile; ?>

        <?php else: ?>

            <div class="col-12">

                <div class="produk-empty">

                    <i class="fas fa-map-location-dot d-block"></i>

                    <h5 class="fw-bold">
                        Destinasi Tidak Ditemukan
                    </h5>

                    <p class="mb-0">
                        Coba gunakan kata kunci pencarian yang berbeda.
                    </p>

                </div>

            </div>

        <?php endif; ?>

    </div>

</div>


<!-- MODAL DETAIL DESTINASI -->

<div class="modal fade"
     id="modalDetail"
     tabindex="-1"
     aria-hidden="true">

    <div class="modal-dialog modal-dialog-centered">

        <div class="modal-content border-0 shadow">

            <div class="modal-header">

                <h5 class="modal-title produk-modal-title">
                    Detail Destinasi Wisata
                </h5>

                <button type="button"
                        class="btn-close"
                        data-bs-dismiss="modal"
                        aria-label="Tutup"></button>

            </div>

            <div class="modal-body p-4">

                <div class="produk-detail-label">ID Destinasi</div>
                <div class="produk-detail-value" id="detailID">-</div>

                <div class="produk-detail-label">Nama Destinasi</div>
                <div class="produk-detail-value" id="detailNama">-</div>

                <div class="produk-detail-label">Jenis Wisata</div>
                <div class="produk-detail-value" id="detailJenis">-</div>

                <div class="produk-detail-label">Harga Tiket</div>
                <div class="produk-detail-value" id="detailHarga">-</div>

                <div class="produk-detail-label">Stok Tiket</div>
                <div class="produk-detail-value" id="detailStok">-</div>

                <div class="produk-detail-label">Lokasi</div>
                <div class="produk-detail-value mb-0" id="detailLokasi">-</div>

            </div>

            <div class="modal-footer">

                <button type="button"
                        class="btn btn-light border"
                        data-bs-dismiss="modal">

                    Tutup

                </button>

            </div>

        </div>

    </div>

</div>


<script>

// ==========================================
// 1. MENAMPILKAN DAN MENYEMBUNYIKAN FORM
// ==========================================

const btnTambah = document.getElementById('btnTambah');
const formDestinasi = document.getElementById('formDestinasi');
const btnBatalTambah = document.getElementById('btnBatalTambah');

btnTambah?.addEventListener('click', function () {

    formDestinasi.style.display = 'block';

    formDestinasi.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });

});

btnBatalTambah?.addEventListener('click', function () {

    formDestinasi.style.display = 'none';

});


// ==========================================
// 2. INPUT JENIS WISATA BARU
// ==========================================

const pilihanJenis = document.getElementById('jenis');
const bagianJenisBaru = document.getElementById('jenisBaru');
const inputJenisBaru = document.getElementById('inputJenisBaru');

function periksaJenis() {

    if (!pilihanJenis) return;

    if (pilihanJenis.value === 'Lainnya') {

        bagianJenisBaru.style.display = 'block';
        inputJenisBaru.required = true;

    } else {

        bagianJenisBaru.style.display = 'none';
        inputJenisBaru.required = false;
        inputJenisBaru.value = '';

    }

}

pilihanJenis?.addEventListener('change', periksaJenis);

periksaJenis();


// ==========================================
// 3. FORMAT OTOMATIS HARGA
// ==========================================

const inputHarga = document.getElementById('Harga');

inputHarga?.addEventListener('input', function () {

    let angka = this.value.replace(/[^0-9]/g, '');

    if (angka !== '') {

        this.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');

    } else {

        this.value = '';

    }

});


// ==========================================
// 4. MENAMPILKAN DETAIL DESTINASI
// ==========================================

const modalDetail = document.getElementById('modalDetail');

modalDetail?.addEventListener('show.bs.modal', function (event) {

    const tombol = event.relatedTarget;

    document.getElementById('detailID').textContent =
        tombol.dataset.id;

    document.getElementById('detailNama').textContent =
        tombol.dataset.nama;

    document.getElementById('detailJenis').textContent =
        tombol.dataset.jenis;

    document.getElementById('detailHarga').textContent =
        'Rp ' + tombol.dataset.harga;

    document.getElementById('detailStok').textContent =
        tombol.dataset.stok;

    document.getElementById('detailLokasi').textContent =
        tombol.dataset.lokasi;

});

</script>
