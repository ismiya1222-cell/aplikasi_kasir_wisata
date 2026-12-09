
<?php
// Menahan output sementara agar header() tetap bisa digunakan.
ob_start();

// ==========================================
// 1. SESSION DAN KONEKSI
// ==========================================

// Memulai session jika belum aktif.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "koneksi.php";
include "fungsi_shift.php";

// Memastikan pengguna sudah login.
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Mengambil informasi akun dari session.
$level = strtolower($_SESSION['user']['Level'] ?? '');
// ==========================================
// PEMERIKSAAN BATAS WAKTU SHIFT PETUGAS
// ==========================================

$waktuLogoutOtomatis = null;

if ($level === 'petugas') {

    $hasilShift = cekJadwalShift(
        $_SESSION['user']['Shift'] ?? ''
    );

    // Jika shift sudah melewati batas toleransi,
    // hapus session dan arahkan ke halaman login.
    if (!$hasilShift['valid']) {

        session_unset();
        session_destroy();

        header("Location: login.php");
        exit;
    }

    // Menyimpan waktu batas logout untuk JavaScript.
    $waktuLogoutOtomatis = $hasilShift['batas']->getTimestamp();
}

// Memastikan hanya admin dan petugas yang dapat masuk.
if (!in_array($level, ['admin', 'petugas'], true)) {
    session_unset();
    session_destroy();

    header("Location: login.php");
    exit;
}


// ==========================================
// 2. ROUTING HALAMAN
// ==========================================

// Mengambil halaman dari URL.
$page = isset($_GET['page']) && is_string($_GET['page'])
    ? $_GET['page']
    : 'home';

// Daftar halaman yang boleh dibuka.
$allowed_pages = [
    'home',
    'pelanggan',
    'produk',
    'penjualan',
    'detailpenjualan',
    'detail_penjualan',
    'laporan_penjualan',
    'laporan_stok',
    'struk'
];

// Jika halaman tidak terdaftar, kembali ke dashboard.
if (!in_array($page, $allowed_pages, true)) {
    $page = 'home';
}


// ==========================================
// 3. PENGATURAN HAK AKSES
// ==========================================

// Halaman khusus admin.
$admin_pages = [
    'produk',
    'laporan_penjualan',
    'laporan_stok'
];

// Memeriksa apakah pengguna tidak memiliki akses.
$aksesDitolak = false;

if ($level === 'petugas' && in_array($page, $admin_pages, true)) {
    $aksesDitolak = true;
}


// ==========================================
// 4. JUDUL HALAMAN
// ==========================================

$pageTitles = [
    'home' => 'Dashboard',
    'pelanggan' => 'Wisatawan',
    'produk' => 'Destinasi Wisata',
    'penjualan' => 'Penjualan Tiket',
    'detailpenjualan' => 'Detail Tiket',
    'detail_penjualan' => 'Detail Tiket',
    'laporan_penjualan' => 'Laporan Penjualan',
    'laporan_stok' => 'Laporan Stok',
    'struk' => 'Struk Tiket'
];

// Menentukan judul sesuai halaman.
$pageTitle = $aksesDitolak
    ? 'Akses Ditolak'
    : ($pageTitles[$page] ?? 'Dashboard');

?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($pageTitle); ?> - Kasir Wisata</title>

    <!-- Bootstrap 5 dan Font Awesome. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css"
          rel="stylesheet">

    <!-- CSS utama aplikasi. -->
    <link rel="stylesheet" href="css/wisata.css">

</head>

<body>

<div class="app-shell">

    <!-- ======================================
         5. SIDEBAR / MENU NAVIGASI
         ====================================== -->

    <aside class="sidebar" id="sidebar">

        <!-- BRAND APLIKASI -->
        <a class="sidebar-brand" href="index.php">
            <span>KASIR WISATA</span>
        </a>


        <!-- MENU UTAMA -->
        <div class="sidebar-heading">MENU UTAMA</div>

        <a class="sidebar-link <?= $page === 'home' ? 'active' : ''; ?>"
           href="index.php?page=home">

            <i class="fas fa-gauge-high"></i>
            <span>Dashboard</span>

        </a>


        <!-- DATA MASTER -->
        <div class="sidebar-heading">DATA MASTER</div>

        <a class="sidebar-link <?= $page === 'pelanggan' ? 'active' : ''; ?>"
           href="index.php?page=pelanggan">

            <i class="fas fa-users"></i>
            <span>Wisatawan</span>

        </a>


        <!-- DESTINASI WISATA: KHUSUS ADMIN -->
        <?php if ($level === 'admin'): ?>

            <a class="sidebar-link <?= $page === 'produk' ? 'active' : ''; ?>"
               href="index.php?page=produk">

                <i class="fas fa-map-location-dot"></i>
                <span>Destinasi Wisata</span>

            </a>

        <?php endif; ?>


        <!-- TRANSAKSI -->
        <div class="sidebar-heading">TRANSAKSI</div>

        <a class="sidebar-link <?= $page === 'penjualan' ? 'active' : ''; ?>"
           href="index.php?page=penjualan">

            <i class="fas fa-ticket"></i>
            <span>Penjualan Tiket</span>

        </a>

        <a class="sidebar-link <?= in_array($page, ['detailpenjualan', 'detail_penjualan'], true) ? 'active' : ''; ?>"
           href="index.php?page=detailpenjualan">

            <i class="fas fa-receipt"></i>
            <span>Detail Tiket</span>

        </a>


        <!-- LAPORAN: KHUSUS ADMIN -->
        <?php if ($level === 'admin'): ?>

            <div class="sidebar-heading">LAPORAN</div>

            <a class="sidebar-link <?= $page === 'laporan_penjualan' ? 'active' : ''; ?>"
               href="index.php?page=laporan_penjualan">

                <i class="fas fa-chart-column"></i>
                <span>Laporan Penjualan</span>

            </a>

            <a class="sidebar-link <?= $page === 'laporan_stok' ? 'active' : ''; ?>"
               href="index.php?page=laporan_stok">

                <i class="fas fa-boxes-stacked"></i>
                <span>Laporan Stok</span>

            </a>

        <?php endif; ?>


        <!-- BUKTI TRANSAKSI -->
        <div class="sidebar-heading">BUKTI TRANSAKSI</div>

        <a class="sidebar-link <?= $page === 'struk' ? 'active' : ''; ?>"
           href="index.php?page=struk">

            <i class="fas fa-print"></i>
            <span>Struk Tiket</span>

        </a>


        <!-- BAGIAN BAWAH SIDEBAR -->
        <div class="sidebar-bottom">

            <div class="small text-white-50 px-3 mb-2">
                Sistem Kasir Tiket Wisata
            </div>

            <a class="sidebar-link"
               href="logout.php"
               onclick="return confirm('Yakin ingin keluar?')">

                <i class="fas fa-right-from-bracket"></i>
                <span>Logout</span>

            </a>

        </div>

    </aside>


    <!-- ======================================
         6. AREA UTAMA APLIKASI
         ====================================== -->

    <div class="main-area">

        <!-- TOPBAR -->
        <nav class="topbar navbar navbar-expand navbar-light bg-white">

            <button class="btn btn-link d-md-none me-3"
                    id="sidebarToggle"
                    type="button"
                    aria-label="Buka menu">

                <i class="fas fa-bars"></i>

            </button>

            <span class="topbar-title">
                <?= htmlspecialchars($pageTitle); ?>
            </span>


            <!-- INFORMASI PENGGUNA -->
            <div class="ms-auto d-flex align-items-center">

                <span class="small text-secondary me-2">
                    <?= htmlspecialchars($_SESSION['user']['NamaUser'] ?? 'Pengguna'); ?>
                </span>

                <span class="badge bg-primary me-2">
                    <?= htmlspecialchars(ucfirst($level)); ?>
                </span>

                <i class="fas fa-user-circle fa-lg text-secondary"></i>

            </div>

        </nav>


        <!-- ======================================
             7. CONTENT / ISI HALAMAN
             ====================================== -->

        <main class="content-area">

            <?php if ($aksesDitolak): ?>

                <!-- PESAN AKSES DITOLAK -->

                <div class="container py-5">

                    <div class="card border-0 shadow-sm mx-auto text-center p-4"
                         style="max-width: 550px;">

                        <div class="card-body">

                            <div class="mb-3">
                                <i class="fas fa-lock text-danger"
                                   style="font-size: 50px;"></i>
                            </div>

                            <h3 class="text-danger mb-3">
                                Akses Ditolak
                            </h3>

                            <p class="text-secondary">
                                Maaf, Anda tidak memiliki izin untuk
                                mengakses halaman ini.
                            </p>

                            <p class="text-secondary">
                                Halaman ini hanya dapat diakses oleh
                                <strong>Administrator</strong>.
                                Silakan hubungi Administrator jika
                                Anda memerlukan akses tersebut.
                            </p>

                            <a href="index.php?page=home"
                               class="btn btn-primary mt-2">

                                <i class="fas fa-arrow-left me-1"></i>
                                Kembali ke Dashboard

                            </a>

                        </div>

                    </div>

                </div>

            <?php else: ?>

                <!-- ROUTING HALAMAN -->

                <?php

                switch ($page) {

                    case 'home':
                        include 'home.php';
                        break;

                    case 'pelanggan':
                        include 'pelanggan.php';
                        break;

                    case 'produk':
                        include 'produk.php';
                        break;

                    case 'penjualan':
                        include 'penjualan.php';
                        break;

                    case 'detailpenjualan':
                    case 'detail_penjualan':
                        include 'detailpenjualan.php';
                        break;

                    case 'laporan_penjualan':
                        include 'laporan_penjualan.php';
                        break;

                    case 'laporan_stok':
                        include 'laporan_stok.php';
                        break;

                    case 'struk':
                        include 'struk.php';
                        break;

                    default:
                        include 'home.php';
                        break;
                }

                ?>

            <?php endif; ?>

        </main>


        <!-- FOOTER -->
        <footer class="footer">

            <span>
                © 2026 Kasir Wisata · Sistem Kasir Tiket Wisata
            </span>

        </footer>

    </div>

</div>


<!-- BOOTSTRAP JAVASCRIPT -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>

<script>

// Tombol untuk membuka dan menutup sidebar pada layar kecil.
document.getElementById('sidebarToggle')?.addEventListener('click', function () {

    document.getElementById('sidebar').classList.toggle('show');

});

</script>

<?php if ($level === 'petugas' && $waktuLogoutOtomatis !== null): ?>

<script>
// Menghitung waktu tersisa berdasarkan waktu server.
const waktuBatasShift = <?= (int) $waktuLogoutOtomatis; ?>;
const waktuSekarang = Math.floor(Date.now() / 1000);

const sisaWaktu = Math.max(
    1000,
    (waktuBatasShift - waktuSekarang + 1) * 1000
);

// Otomatis keluar ketika batas shift tercapai.
setTimeout(function () {
    window.location.href = "logout.php?alasan=shift";
}, sisaWaktu);

</script>

<?php endif; ?>
</body>
</html>
