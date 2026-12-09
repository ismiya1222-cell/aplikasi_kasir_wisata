
<?php
include "koneksi.php";

// ========================================
// FUNGSI BANTU
// ========================================

function amanPelanggan($teks) {
    return htmlspecialchars((string)($teks ?? ''), ENT_QUOTES, 'UTF-8');
}


// ========================================
// TAMBAH DATA WISATAWAN
// ========================================

if (isset($_POST['tambah'])) {

    $nama = trim($_POST['NamaPelanggan']);
    $alamat = trim($_POST['Alamat']);
    $telepon = trim($_POST['NomorTelepon']);
    $email = trim($_POST['Email']);

    $statusMember = $_POST['StatusMember'] ?? 'Umum';

    if (!in_array($statusMember, ['Member', 'Umum'], true)) {
        $statusMember = 'Umum';
    }

    $tanggalMember = ($statusMember === 'Member')
        ? date('Y-m-d')
        : null;

    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO pelanggan
        (NamaPelanggan, Alamat, NomorTelepon, Email, StatusMember, TanggalMember)
        VALUES (?, ?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssssss",
        $nama,
        $alamat,
        $telepon,
        $email,
        $statusMember,
        $tanggalMember
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal menambahkan wisatawan: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=pelanggan");
    exit;
}


// ========================================
// HAPUS DATA WISATAWAN
// ========================================

if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare(
        $koneksi,
        "DELETE FROM pelanggan WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        echo "<script>
            alert('Data tidak dapat dihapus karena masih digunakan dalam transaksi.');
            window.location='index.php?page=pelanggan';
        </script>";
        exit;
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=pelanggan");
    exit;
}


// ========================================
// EDIT DATA WISATAWAN
// ========================================

if (isset($_POST['edit'])) {

    $id = (int) $_POST['PelangganID'];
    $nama = trim($_POST['NamaPelanggan']);
    $alamat = trim($_POST['Alamat']);
    $telepon = trim($_POST['NomorTelepon']);
    $email = trim($_POST['Email']);

    $statusMember = $_POST['StatusMember'] ?? 'Umum';

    if (!in_array($statusMember, ['Member', 'Umum'], true)) {
        $statusMember = 'Umum';
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE pelanggan
         SET NamaPelanggan = ?,
             Alamat = ?,
             NomorTelepon = ?,
             Email = ?,
             StatusMember = ?,
             TanggalMember = IF(
                 ? = 'Member',
                 COALESCE(TanggalMember, CURDATE()),
                 NULL
             )
         WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ssssssi",
        $nama,
        $alamat,
        $telepon,
        $email,
        $statusMember,
        $statusMember,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal mengubah data: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=pelanggan");
    exit;
}


// ========================================
// AMBIL DATA UNTUK EDIT
// ========================================

$editData = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM pelanggan WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);
}


// ========================================
// PENCARIAN WISATAWAN
// ========================================

$cari = isset($_GET['cari'])
    ? trim($_GET['cari'])
    : '';

if ($cari !== '') {

    $keyword = "%" . $cari . "%";

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT *
         FROM pelanggan
         WHERE NamaPelanggan LIKE ?
            OR Alamat LIKE ?
            OR NomorTelepon LIKE ?
            OR Email LIKE ?
            OR StatusMember LIKE ?
         ORDER BY PelangganID ASC"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "sssss",
        $keyword,
        $keyword,
        $keyword,
        $keyword,
        $keyword
    );

    mysqli_stmt_execute($stmt);

    $data = mysqli_stmt_get_result($stmt);

} else {

    $data = mysqli_query(
        $koneksi,
        "SELECT *
         FROM pelanggan
         ORDER BY PelangganID ASC"
    );
}


// ========================================
// HITUNG JUMLAH DATA
// ========================================

$totalWisatawan = mysqli_num_rows(
    mysqli_query($koneksi, "SELECT PelangganID FROM pelanggan")
);

$totalMember = mysqli_num_rows(
    mysqli_query(
        $koneksi,
        "SELECT PelangganID FROM pelanggan WHERE StatusMember = 'Member'"
    )
);

$totalUmum = $totalWisatawan - $totalMember;

?>

<style>

/* ========================================
   HALAMAN DATA WISATAWAN
======================================== */

.pelanggan-page {
    padding: 24px;
    color: #24364b;
}

.pelanggan-page * {
    box-sizing: border-box;
}

.pelanggan-page .page-heading {
    background: linear-gradient(115deg, #102a43 0%, #176b87 58%, #2296a6 100%);
    border-radius: 16px;
    padding: 25px 28px;
    margin-bottom: 22px;
    color: white;
    box-shadow: 0 9px 22px rgba(16,42,67,.13);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
}

.pelanggan-page .page-title {
    color: white;
    font-size: 26px;
    font-weight: 800;
    margin: 0 0 6px;
}

.pelanggan-page .page-description {
    color: rgba(255,255,255,.82);
    font-size: 12px;
    margin: 0;
}

.pelanggan-page .btn-blue {
    background: linear-gradient(120deg, #176b87, #2296a6);
    color: white;
    border: 0;
    border-radius: 9px;
    padding: 11px 17px;
    font-size: 13px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    text-decoration: none;
    cursor: pointer;
    transition: .2s;
}

.pelanggan-page .btn-blue:hover {
    background: #145a70;
    color: white;
    transform: translateY(-1px);
}

.pelanggan-page .page-heading .btn-blue {
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.28);
}

.pelanggan-page .page-heading .btn-blue:hover {
    background: rgba(255,255,255,.25);
}

.pelanggan-page .btn-light-custom {
    background: #f1f5f8;
    color: #587084;
    border: 1px solid #dce7ed;
    padding: 10px 16px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    cursor: pointer;
}

.pelanggan-page .btn-light-custom:hover {
    background: #e6eff3;
    color: #294b60;
}

.pelanggan-page .btn-edit-custom {
    background: #e8f4f7;
    color: #176b87;
    border: 1px solid #d5e9ee;
    padding: 8px 11px;
    border-radius: 7px;
}

.pelanggan-page .btn-edit-custom:hover {
    background: #176b87;
    color: white;
}

.pelanggan-page .btn-danger-custom {
    background: #fff0ef;
    color: #d65f58;
    border: 1px solid #ffe0dd;
    padding: 8px 11px;
    border-radius: 7px;
}

.pelanggan-page .btn-danger-custom:hover {
    background: #d65f58;
    color: white;
}


/* ========================================
   STATISTIK
======================================== */

.pelanggan-page .stats-grid {
    display: grid;
    grid-template-columns: repeat(3, minmax(0,1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.pelanggan-page .stat-card {
    background: white;
    border: 1px solid #e1eaf0;
    border-top: 3px solid #2396a6;
    border-radius: 14px;
    padding: 19px 20px;
    box-shadow: 0 5px 16px rgba(31,71,91,.055);
}

.pelanggan-page .stat-card:nth-child(2) {
    border-top-color: #3977bd;
}

.pelanggan-page .stat-card:nth-child(3) {
    border-top-color: #25a58b;
}

.pelanggan-page .stat-label {
    color: #71849a;
    font-size: 12px;
    margin-bottom: 9px;
}

.pelanggan-page .stat-number {
    color: #183b56;
    font-size: 27px;
    font-weight: 800;
}

.pelanggan-page .stat-note {
    color: #91a0b1;
    font-size: 11px;
    margin-top: 6px;
}


/* ========================================
   KARTU KONTEN
======================================== */

.pelanggan-page .content-card {
    background: white;
    border: 1px solid #e1eaf0;
    border-radius: 14px;
    box-shadow: 0 6px 20px rgba(26,65,85,.055);
    margin-bottom: 22px;
    overflow: hidden;
}

.pelanggan-page .content-header {
    background: #f7fbfc;
    border-bottom: 1px solid #e7eff2;
    padding: 17px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.pelanggan-page .content-title {
    color: #17445a;
    font-size: 15px;
    font-weight: 750;
    margin: 0;
}

.pelanggan-page .content-subtitle {
    color: #8b9bad;
    font-size: 11px;
    margin-top: 4px;
}

.pelanggan-page .content-body {
    padding: 20px;
}


/* ========================================
   FORM
======================================== */

.pelanggan-page .form-label {
    color: #40596d;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 7px;
}

.pelanggan-page .form-control,
.pelanggan-page .form-select {
    border: 1px solid #dbe6ec;
    border-radius: 8px;
    padding: 11px 13px;
    color: #334e62;
    font-size: 13px;
    box-shadow: none;
}

.pelanggan-page .form-control:focus,
.pelanggan-page .form-select:focus {
    border-color: #2396a6;
    box-shadow: 0 0 0 3px rgba(35,150,166,.12);
}

.pelanggan-page .member-info {
    background: #fff6ed;
    border: 1px solid #ffe5d1;
    color: #b96d42;
    border-radius: 8px;
    padding: 12px 14px;
    font-size: 12px;
    line-height: 1.6;
}

.pelanggan-page .tanggal-info {
    background: #eaf4f7;
    border: 1px solid #d8e9ee;
    border-radius: 8px;
    padding: 13px;
    color: #176b87;
    font-size: 12px;
}

.pelanggan-page .form-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 18px;
}


/* ========================================
   PENCARIAN
======================================== */

.pelanggan-page .search-area {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.pelanggan-page .search-input {
    flex: 1;
    min-width: 200px;
    position: relative;
}

.pelanggan-page .search-input i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #a3afbf;
}

.pelanggan-page .search-input input {
    padding-left: 39px;
    min-height: 43px;
}


/* ========================================
   TABEL
======================================== */

.pelanggan-page .table-responsive {
    border: 1px solid #e2ebef;
    border-radius: 10px;
}

.pelanggan-page .table {
    margin: 0;
    min-width: 1050px;
}

.pelanggan-page .table thead th {
    background: #eaf3f6;
    color: #31566a;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .3px;
    padding: 14px 13px;
    border-bottom: 1px solid #dce9ee;
    white-space: nowrap;
}

.pelanggan-page .table tbody td {
    color: #52677a;
    font-size: 12px;
    padding: 14px 13px;
    border-bottom: 1px solid #edf2f5;
    vertical-align: middle;
}

.pelanggan-page .table tbody tr:last-child td {
    border-bottom: none;
}

.pelanggan-page .table tbody tr:hover {
    background: #f5fafb;
}

.pelanggan-page .nama-wisatawan {
    color: #183b56;
    font-weight: 700;
    font-size: 12px;
}

.pelanggan-page .id-wisatawan {
    color: #91a1b0;
    font-size: 10px;
    margin-top: 3px;
}

.pelanggan-page .member-badge {
    background: #fff1e8;
    color: #bd6b3c;
    border: 1px solid #ffe1d0;
    border-radius: 20px;
    padding: 6px 10px;
    font-size: 10px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 5px;
}

.pelanggan-page .umum-badge {
    background: #eaf3f6;
    color: #426477;
    border: 1px solid #dce9ee;
    border-radius: 20px;
    padding: 6px 10px;
    font-size: 10px;
    font-weight: 650;
    display: inline-block;
}

.pelanggan-page .empty-state {
    text-align: center;
    padding: 45px 15px !important;
    color: #91a1b0 !important;
}

.pelanggan-page .empty-state i {
    font-size: 30px;
    display: block;
    margin-bottom: 12px;
    color: #c3cedb;
}

.pelanggan-page .action-buttons {
    display: flex;
    justify-content: center;
    gap: 6px;
}


/* ========================================
   KOLOM KARTU MEMBER
======================================== */

.pelanggan-page .btn-lihat-kartu {
    background: #e8f5f7;
    color: #176b87;
    border: 1px solid #cfe8ed;
    border-radius: 7px;
    padding: 8px 11px;
    font-size: 11px;
    font-weight: 700;
    display: inline-flex;
    align-items: center;
    gap: 6px;
    white-space: nowrap;
    cursor: pointer;
    transition: .2s;
}

.pelanggan-page .btn-lihat-kartu:hover {
    background: #176b87;
    color: white;
}

.pelanggan-page .non-kartu {
    background: #f1f4f7;
    color: #8493a3;
    border: 1px solid #e3e9ee;
    border-radius: 7px;
    padding: 8px 11px;
    font-size: 11px;
    display: inline-block;
}


/* ========================================
   MODAL KARTU MEMBER
======================================== */

.member-modal {
    display: none;
    position: fixed;
    inset: 0;
    z-index: 99999;
    background: rgba(9,25,40,.72);
    backdrop-filter: blur(4px);
    justify-content: center;
    align-items: center;
    padding: 20px;
    overflow-y: auto;
}

.member-modal.active {
    display: flex;
}

.member-modal-box {
    background: white;
    width: 100%;
    max-width: 540px;
    border-radius: 16px;
    padding: 23px;
    box-shadow: 0 15px 50px rgba(0,0,0,.2);
    animation: kartuMuncul .25s ease;
}

@keyframes kartuMuncul {
    from {
        opacity: 0;
        transform: translateY(12px);
    }
    to {
        opacity: 1;
        transform: translateY(0);
    }
}

.member-modal-header {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 20px;
}

.member-modal-title {
    color: #183b56;
    font-size: 16px;
    font-weight: 800;
    margin: 0;
}

.member-modal-close {
    border: none;
    background: #f0f4f6;
    color: #63788a;
    border-radius: 8px;
    width: 34px;
    height: 34px;
    cursor: pointer;
    font-size: 16px;
}


/* ========================================
   DESAIN KARTU MEMBER
   Ukuran asli 85,6 x 54 mm
======================================== */

.member-card {
    width: 100%;
    max-width: 430px;
    aspect-ratio: 1.586;
    margin: 0 auto;
    border-radius: 13px;
    overflow: hidden;
    position: relative;
    padding: 19px 22px;
    color: white;
    background: linear-gradient(135deg, #102a43 0%, #176b87 58%, #2296a6 100%);
    box-shadow: 0 10px 25px rgba(16,42,67,.24);
    display: flex;
    flex-direction: column;
    justify-content: space-between;
    isolation: isolate;
}

.member-card::before {
    content: "";
    position: absolute;
    width: 190px;
    height: 190px;
    border: 1px solid rgba(255,255,255,.13);
    border-radius: 50%;
    right: -65px;
    top: -95px;
    z-index: -1;
}

.member-card::after {
    content: "";
    position: absolute;
    width: 145px;
    height: 145px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: -35px;
    bottom: -95px;
    z-index: -1;
}

.kartu-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
}

.kartu-brand {
    display: flex;
    align-items: center;
    gap: 9px;
}

.kartu-logo {
    width: 33px;
    height: 33px;
    border-radius: 9px;
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.25);
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 17px;
}

.kartu-brand-name {
    font-size: 13px;
    font-weight: 800;
    letter-spacing: .7px;
}

.kartu-brand-sub {
    font-size: 8px;
    color: rgba(255,255,255,.7);
    letter-spacing: 1.5px;
    margin-top: 2px;
}

.kartu-label {
    background: rgba(255,255,255,.17);
    border: 1px solid rgba(255,255,255,.25);
    padding: 5px 9px;
    border-radius: 20px;
    font-size: 9px;
    font-weight: 800;
    letter-spacing: 1px;
}

.kartu-middle {
    margin-top: 8px;
}

.kartu-caption {
    color: rgba(255,255,255,.68);
    font-size: 8px;
    letter-spacing: 2px;
    margin-bottom: 6px;
}

.kartu-nama {
    font-size: clamp(15px, 4vw, 21px);
    font-weight: 850;
    letter-spacing: .6px;
    text-transform: uppercase;
    overflow-wrap: anywhere;
    line-height: 1.2;
}

.kartu-bottom {
    display: flex;
    justify-content: space-between;
    align-items: flex-end;
    gap: 8px;
}

.kartu-id-label {
    font-size: 8px;
    color: rgba(255,255,255,.68);
    letter-spacing: 1px;
    margin-bottom: 3px;
}

.kartu-id {
    font-size: 12px;
    font-weight: 800;
    letter-spacing: 1.1px;
}

.kartu-tanggal {
    font-size: 9px;
    color: rgba(255,255,255,.85);
    text-align: right;
}

.kartu-footer-text {
    font-size: 7px;
    color: rgba(255,255,255,.65);
    letter-spacing: 1px;
    margin-top: 4px;
}

.kartu-modal-actions {
    display: flex;
    justify-content: center;
    gap: 10px;
    margin-top: 23px;
    flex-wrap: wrap;
}

.btn-cetak-kartu {
    background: linear-gradient(120deg, #176b87, #2296a6);
    color: white;
    border: none;
    padding: 11px 20px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 700;
    cursor: pointer;
}

.btn-cetak-kartu:hover {
    background: #145a70;
}

.btn-tutup-kartu {
    background: #f1f5f8;
    color: #587084;
    border: 1px solid #dce7ed;
    padding: 11px 20px;
    border-radius: 9px;
    font-size: 13px;
    font-weight: 650;
    cursor: pointer;
}


/* ========================================
   RESPONSIVE
======================================== */

@media (max-width: 768px) {

    .pelanggan-page {
        padding: 15px;
    }

    .pelanggan-page .stats-grid {
        grid-template-columns: 1fr;
    }

    .pelanggan-page .page-heading {
        padding: 20px;
    }

    .pelanggan-page .page-title {
        font-size: 23px;
    }

    .pelanggan-page .content-body {
        padding: 15px;
    }

    .member-modal-box {
        padding: 17px;
    }

    .member-card {
        padding: 14px 16px;
    }

}


/* ========================================
   PENGATURAN CETAK KARTU
======================================== */

@media print {

    @page {
        size: 85.6mm 54mm;
        margin: 0;
    }

    html, body {
        width: 85.6mm !important;
        height: 54mm !important;
        margin: 0 !important;
        padding: 0 !important;
        overflow: hidden !important;
        background: white !important;
    }

    body * {
        visibility: hidden !important;
    }

    #areaCetakKartu,
    #areaCetakKartu * {
        visibility: visible !important;
    }

    #areaCetakKartu {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 85.6mm !important;
        height: 54mm !important;
        max-width: none !important;
        margin: 0 !important;
        padding: 0 !important;
        border-radius: 0 !important;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

    #areaCetakKartu .member-card {
        width: 85.6mm !important;
        height: 54mm !important;
        max-width: none !important;
        aspect-ratio: auto !important;
        border-radius: 0 !important;
        margin: 0 !important;
        box-shadow: none !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }

}

</style>


<div class="pelanggan-page">

    <!-- JUDUL HALAMAN -->

    <div class="page-heading">

        <div>
            <h2 class="page-title">Data Wisatawan</h2>

            <p class="page-description">
                Kelola informasi wisatawan dan status keanggotaan pelanggan.
            </p>
        </div>

        <?php if (!$editData) { ?>

            <button type="button"
                    class="btn-blue"
                    onclick="tampilkanFormWisatawan()">

                <i class="fas fa-plus"></i>
                Tambah Wisatawan

            </button>

        <?php } ?>

    </div>


    <!-- STATISTIK -->

    <div class="stats-grid">

        <div class="stat-card">

            <div class="stat-label">Total Wisatawan</div>

            <div class="stat-number">
                <?= number_format($totalWisatawan, 0, ',', '.') ?>
            </div>

            <div class="stat-note">
                Seluruh data wisatawan terdaftar
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-label">Wisatawan Member</div>

            <div class="stat-number">
                <?= number_format($totalMember, 0, ',', '.') ?>
            </div>

            <div class="stat-note">
                Mendapatkan diskon tiket 10%
            </div>

        </div>


        <div class="stat-card">

            <div class="stat-label">Wisatawan Umum</div>

            <div class="stat-number">
                <?= number_format($totalUmum, 0, ',', '.') ?>
            </div>

            <div class="stat-note">
                Belum terdaftar sebagai member
            </div>

        </div>

    </div>


    <!-- FORM TAMBAH / EDIT -->

    <div class="content-card"
         id="formWisatawan"
         style="<?= $editData ? '' : 'display:none;' ?>">

        <div class="content-header">

            <div>
                <h5 class="content-title">
                    <?= $editData ? 'Edit Data Wisatawan' : 'Tambah Wisatawan Baru' ?>
                </h5>

                <div class="content-subtitle">
                    Lengkapi informasi wisatawan pada formulir berikut.
                </div>
            </div>

            <?php if (!$editData) { ?>

                <button type="button"
                        class="btn-light-custom"
                        onclick="tutupFormWisatawan()">

                    <i class="fas fa-times"></i>
                    Tutup

                </button>

            <?php } ?>

        </div>


        <div class="content-body">

            <form method="POST"
                  action="index.php?page=pelanggan<?= $editData ? '&edit=' . (int)$editData['PelangganID'] : '' ?>">

                <?php if ($editData) { ?>

                    <input type="hidden"
                           name="PelangganID"
                           value="<?= (int)$editData['PelangganID'] ?>">

                <?php } ?>


                <div class="row g-3">

                    <div class="col-md-6">

                        <label class="form-label">Nama Wisatawan</label>

                        <input type="text"
                               name="NamaPelanggan"
                               class="form-control"
                               placeholder="Masukkan nama lengkap"
                               required
                               value="<?= amanPelanggan($editData['NamaPelanggan'] ?? '') ?>">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">Nomor Telepon</label>

                        <input type="tel"
                               name="NomorTelepon"
                               class="form-control"
                               placeholder="Contoh: 081234567890"
                               required
                               value="<?= amanPelanggan($editData['NomorTelepon'] ?? '') ?>">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">Alamat</label>

                        <textarea name="Alamat"
                                  class="form-control"
                                  rows="3"
                                  placeholder="Masukkan alamat lengkap"
                                  required><?= amanPelanggan($editData['Alamat'] ?? '') ?></textarea>

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">Email</label>

                        <input type="email"
                               name="Email"
                               class="form-control"
                               placeholder="Contoh: nama@email.com"
                               required
                               value="<?= amanPelanggan($editData['Email'] ?? '') ?>">

                    </div>


                    <div class="col-md-6">

                        <label class="form-label">
                            Status Keanggotaan
                        </label>

                        <select name="StatusMember"
                                class="form-select"
                                required>

                            <option value="Umum"
                                <?= ($editData['StatusMember'] ?? 'Umum') === 'Umum' ? 'selected' : '' ?>>
                                Umum
                            </option>

                            <option value="Member"
                                <?= ($editData['StatusMember'] ?? '') === 'Member' ? 'selected' : '' ?>>
                                Member
                            </option>

                        </select>

                        <div class="member-info mt-2">

                            <i class="fas fa-crown me-1"></i>

                            Member mendapatkan diskon 10% untuk pembelian tiket wisata.

                        </div>

                    </div>


                    <?php if ($editData && !empty($editData['TanggalMember'])) { ?>

                        <div class="col-md-6 d-flex align-items-end">

                            <div class="tanggal-info w-100">

                                <div class="mb-1">
                                    Terdaftar sebagai member sejak
                                </div>

                                <strong>

                                    <i class="fas fa-calendar-check me-1"></i>

                                    <?= date(
                                        'd-m-Y',
                                        strtotime($editData['TanggalMember'])
                                    ) ?>

                                </strong>

                            </div>

                        </div>

                    <?php } ?>

                </div>


                <div class="form-footer">

                    <?php if ($editData) { ?>

                        <button type="submit"
                                name="edit"
                                class="btn-blue">

                            <i class="fas fa-save"></i>
                            Simpan Perubahan

                        </button>

                        <a href="index.php?page=pelanggan"
                           class="btn-light-custom">

                            Batal

                        </a>

                    <?php } else { ?>

                        <button type="submit"
                                name="tambah"
                                class="btn-blue">

                            <i class="fas fa-plus"></i>
                            Simpan Wisatawan

                        </button>

                        <button type="button"
                                class="btn-light-custom"
                                onclick="tutupFormWisatawan()">

                            Batal

                        </button>

                    <?php } ?>

                </div>

            </form>

        </div>

    </div>


    <!-- DAFTAR WISATAWAN -->

    <div class="content-card">

        <div class="content-header">

            <div>
                <h5 class="content-title">Daftar Wisatawan</h5>

                <div class="content-subtitle">
                    Informasi seluruh wisatawan yang terdaftar dalam sistem.
                </div>
            </div>

            <span class="umum-badge">
                <?= number_format($totalWisatawan, 0, ',', '.') ?> Data
            </span>

        </div>


        <div class="content-body">

            <!-- PENCARIAN -->

            <form method="GET"
                  action="index.php"
                  class="search-area">

                <input type="hidden"
                       name="page"
                       value="pelanggan">

                <div class="search-input">

                    <i class="fas fa-search"></i>

                    <input type="text"
                           name="cari"
                           class="form-control"
                           placeholder="Cari nama, alamat, telepon, email, atau status member..."
                           value="<?= amanPelanggan($cari) ?>">

                </div>


                <button type="submit" class="btn-blue">

                    <i class="fas fa-search"></i>
                    Cari

                </button>


                <?php if ($cari !== '') { ?>

                    <a href="index.php?page=pelanggan"
                       class="btn-light-custom">

                        <i class="fas fa-redo"></i>
                        Reset

                    </a>

                <?php } ?>

            </form>


            <!-- TABEL DATA -->

            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>

                        <tr>
                            <th>No.</th>
                            <th>Nama Wisatawan</th>
                            <th>Alamat</th>
                            <th>Nomor Telepon</th>
                            <th>Email</th>
                            <th>Status Member</th>
                            <th class="text-center">Kartu</th>
                            <th class="text-center">Aksi</th>
                        </tr>

                    </thead>


                    <tbody>

                    <?php

                    $no = 1;

                    if ($data && mysqli_num_rows($data) > 0) {

                        while ($row = mysqli_fetch_assoc($data)) {

                            $idPelanggan = (int)$row['PelangganID'];

                            $namaPelanggan = $row['NamaPelanggan'];

                            $tanggalKartu = !empty($row['TanggalMember'])
                                ? date('d-m-Y', strtotime($row['TanggalMember']))
                                : '-';

                    ?>

                        <tr>

                            <td>
                                <?= $no++ ?>
                            </td>


                            <td>

                                <div class="nama-wisatawan">
                                    <?= amanPelanggan($namaPelanggan) ?>
                                </div>

                                <div class="id-wisatawan">
                                    ID: #<?= $idPelanggan ?>
                                </div>

                            </td>


                            <td>
                                <?= amanPelanggan($row['Alamat'] ?: '-') ?>
                            </td>


                            <td>
                                <?= amanPelanggan($row['NomorTelepon'] ?: '-') ?>
                            </td>


                            <td>
                                <?= amanPelanggan($row['Email'] ?: '-') ?>
                            </td>


                            <!-- STATUS TETAP -->

                            <td>

                                <?php if ($row['StatusMember'] === 'Member') { ?>

                                    <span class="member-badge">

                                        <i class="fas fa-crown"></i>
                                        Member

                                    </span>

                                <?php } else { ?>

                                    <span class="umum-badge">
                                        Umum
                                    </span>

                                <?php } ?>

                            </td>


                            <!-- KOLOM KARTU -->

                            <td class="text-center">

                                <?php if ($row['StatusMember'] === 'Member') { ?>

                                    <button type="button"
                                            class="btn-lihat-kartu"
                                            onclick="bukaKartuMember(
                                                <?= $idPelanggan ?>,
                                                '<?= amanPelanggan($namaPelanggan) ?>',
                                                '<?= $tanggalKartu ?>'
                                            )">

                                        <i class="fas fa-id-card"></i>
                                        Lihat Kartu

                                    </button>

                                <?php } else { ?>

                                    <span class="non-kartu">
                                        <i class="fas fa-minus-circle"></i>
                                        Non Kartu
                                    </span>

                                <?php } ?>

                            </td>


                            <!-- AKSI -->

                            <td>

                                <div class="action-buttons">

                                    <a href="index.php?page=pelanggan&edit=<?= $idPelanggan ?>"
                                       class="btn-edit-custom"
                                       title="Edit data">

                                        <i class="fas fa-pen"></i>

                                    </a>


                                    <a href="index.php?page=pelanggan&hapus=<?= $idPelanggan ?>"
                                       class="btn-danger-custom"
                                       title="Hapus data"
                                       onclick="return confirm('Yakin ingin menghapus data wisatawan ini?')">

                                        <i class="fas fa-trash"></i>

                                    </a>

                                </div>

                            </td>

                        </tr>

                    <?php

                        }

                    } else {

                    ?>

                        <tr>

                            <td colspan="8" class="empty-state">

                                <i class="fas fa-users"></i>

                                <?php if ($cari !== '') { ?>

                                    Data wisatawan dengan kata kunci
                                    <strong><?= amanPelanggan($cari) ?></strong>
                                    tidak ditemukan.

                                <?php } else { ?>

                                    Belum ada data wisatawan.

                                <?php } ?>

                            </td>

                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>


<!-- ========================================
     MODAL KARTU MEMBER
======================================== -->

<div class="member-modal"
     id="modalKartuMember"
     onclick="tutupKartuJikaLuar(event)">

    <div class="member-modal-box">

        <div class="member-modal-header">

            <h5 class="member-modal-title">
                <i class="fas fa-id-card me-2"></i>
                Kartu Member Wisata
            </h5>

            <button type="button"
                    class="member-modal-close"
                    onclick="tutupKartuMember()">

                <i class="fas fa-times"></i>

            </button>

        </div>


        <!-- BAGIAN KARTU YANG AKAN DICETAK -->

        <div id="areaCetakKartu" class="member-card">

            <div class="kartu-top">

                <div class="kartu-brand">

                    <div class="kartu-logo">
                        <i class="fas fa-mountain"></i>
                    </div>

                    <div>

                        <div class="kartu-brand-name">
                            KASIR WISATA
                        </div>

                        <div class="kartu-brand-sub">
                            TOURISM MEMBERSHIP
                        </div>

                    </div>

                </div>


                <div class="kartu-label">
                    MEMBER
                </div>

            </div>


            <div class="kartu-middle">

                <div class="kartu-caption">
                    TOURIST MEMBER CARD
                </div>

                <div class="kartu-nama"
                     id="namaKartu">

                    NAMA WISATAWAN

                </div>

            </div>


            <div class="kartu-bottom">

                <div>

                    <div class="kartu-id-label">
                        ID MEMBER
                    </div>

                    <div class="kartu-id"
                         id="idKartu">

                        MBR-0001

                    </div>

                    <div class="kartu-footer-text">
                        KARTU ANGGOTA WISATA
                    </div>

                </div>


                <div>

                    <div class="kartu-id-label">
                        MEMBER SINCE
                    </div>

                    <div class="kartu-tanggal"
                         id="tanggalKartu">

                        01-01-2026

                    </div>

                </div>

            </div>

        </div>


        <!-- TOMBOL MODAL -->

        <div class="kartu-modal-actions">

            <button type="button"
                    class="btn-cetak-kartu"
                    onclick="cetakKartuMember()">

                <i class="fas fa-print me-2"></i>
                Cetak Kartu

            </button>


            <button type="button"
                    class="btn-tutup-kartu"
                    onclick="tutupKartuMember()">

                Tutup

            </button>

        </div>

    </div>

</div>


<!-- ========================================
     JAVASCRIPT
======================================== -->

<script>

// ========================================
// FORM WISATAWAN
// ========================================

function tampilkanFormWisatawan() {

    const form = document.getElementById('formWisatawan');

    form.style.display = 'block';

    form.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });

}


function tutupFormWisatawan() {

    const form = document.getElementById('formWisatawan');

    form.style.display = 'none';

}


// ========================================
// MEMBUKA KARTU MEMBER
// ========================================

function bukaKartuMember(id, nama, tanggal) {

    const modal = document.getElementById('modalKartuMember');

    // Mengisi nama wisatawan.
    document.getElementById('namaKartu').textContent = nama;

    // Membuat ID member berdasarkan ID wisatawan.
    const nomorMember = String(id).padStart(4, '0');

    document.getElementById('idKartu').textContent =
        'MBR-' + nomorMember;

    // Mengisi tanggal pendaftaran member.
    document.getElementById('tanggalKartu').textContent = tanggal;

    // Menampilkan modal.
    modal.classList.add('active');

    document.body.style.overflow = 'hidden';

}


// ========================================
// MENUTUP KARTU MEMBER
// ========================================

function tutupKartuMember() {

    const modal = document.getElementById('modalKartuMember');

    modal.classList.remove('active');

    document.body.style.overflow = '';

}


// Menutup modal jika area luar kartu diklik.
function tutupKartuJikaLuar(event) {

    if (event.target.id === 'modalKartuMember') {
        tutupKartuMember();
    }

}


// ========================================
// CETAK KARTU MEMBER
// ========================================

function cetakKartuMember() {

    window.print();

}


// Menutup modal dengan tombol Escape.
document.addEventListener('keydown', function(event) {

    if (event.key === 'Escape') {
        tutupKartuMember();
    }

});

</script>
