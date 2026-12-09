<?php
// KONEKSI DAN SESSION: memastikan pengguna sudah login sebelum membuka dashboard.
include "koneksi.php";

if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// ROUTING HALAMAN: menentukan file yang ditampilkan berdasarkan parameter ?page=.
$page = isset($_GET['page']) ? $_GET['page'] : 'home';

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

if (!in_array($page, $allowed_pages, true)) {
    $page = 'home';
}

// Judul halaman untuk bagian atas konten.
$pageTitles = [
    'home' => 'Dashboard',
    'pelanggan' => 'Data Wisatawan',
    'produk' => 'Destinasi Wisata',
    'penjualan' => 'Penjualan Tiket',
    'detailpenjualan' => 'Detail Tiket',
    'detail_penjualan' => 'Detail Tiket',
    'laporan_penjualan' => 'Laporan Penjualan',
    'laporan_stok' => 'Laporan Stok',
    'struk' => 'Struk Tiket'
];
$pageTitle = $pageTitles[$page] ?? 'Dashboard';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= htmlspecialchars($pageTitle); ?> - Kasir Wisata</title>

    <!-- Bootstrap 5 dan Font Awesome untuk komponen dasar dan ikon. -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css" rel="stylesheet">
    <!-- CSS lokal hanya mengatur kerangka sidebar, navbar, dan responsivitas. -->
    <link rel="stylesheet" href="css/wisata.css">
</head>
<body>
<div class="app-shell">
    <!-- SIDEBAR: navigasi utama aplikasi. -->
    <aside class="sidebar" id="sidebar">
        <a class="sidebar-brand" href="index.php">
            <span>KASIR WISATA</span>
        </a>

        <div class="sidebar-heading">MENU UTAMA</div>
        <a class="sidebar-link <?= $page === 'home' ? 'active' : ''; ?>" href="index.php?page=home">
            <i class="fas fa-gauge-high"></i><span>Dashboard</span>
        </a>

        <div class="sidebar-heading">DATA MASTER</div>
        <a class="sidebar-link <?= $page === 'pelanggan' ? 'active' : ''; ?>" href="index.php?page=pelanggan">
            <i class="fas fa-users"></i><span>Wisatawan</span>
        </a>
        <a class="sidebar-link <?= $page === 'produk' ? 'active' : ''; ?>" href="index.php?page=produk">
            <i class="fas fa-map-location-dot"></i><span>Destinasi Wisata</span>
        </a>

        <div class="sidebar-heading">TRANSAKSI</div>
        <a class="sidebar-link <?= $page === 'penjualan' ? 'active' : ''; ?>" href="index.php?page=penjualan">
            <i class="fas fa-ticket"></i><span>Penjualan Tiket</span>
        </a>
        <a class="sidebar-link <?= in_array($page, ['detailpenjualan', 'detail_penjualan'], true) ? 'active' : ''; ?>" href="index.php?page=detailpenjualan">
            <i class="fas fa-receipt"></i><span>Detail Tiket</span>
        </a>

        <div class="sidebar-heading">LAPORAN</div>
        <a class="sidebar-link <?= $page === 'laporan_penjualan' ? 'active' : ''; ?>" href="index.php?page=laporan_penjualan">
            <i class="fas fa-chart-column"></i><span>Laporan Penjualan</span>
        </a>
        <a class="sidebar-link <?= $page === 'laporan_stok' ? 'active' : ''; ?>" href="index.php?page=laporan_stok">
            <i class="fas fa-boxes-stacked"></i><span>Laporan Stok</span>
        </a>
        <a class="sidebar-link <?= $page === 'struk' ? 'active' : ''; ?>" href="index.php?page=struk">
            <i class="fas fa-print"></i><span>Struk Tiket</span>
        </a>

        <div class="sidebar-bottom">
            <div class="small text-white-50 mb-2">Sistem Kasir Tiket Wisata</div>
            <a class="sidebar-link" href="logout.php" onclick="return confirm('Yakin ingin keluar?')">
                <i class="fas fa-right-from-bracket"></i><span>Logout</span>
            </a>
        </div>
    </aside>

    <div class="main-area">
        <!-- TOPBAR: menampilkan nama akun yang sedang masuk. -->
        <nav class="topbar navbar navbar-expand navbar-light bg-white">
            <button class="btn btn-link d-md-none me-3" id="sidebarToggle" type="button" aria-label="Buka menu">
                <i class="fas fa-bars"></i>
            </button>
            <span class="topbar-title"><?= htmlspecialchars($pageTitle); ?></span>
            <div class="ms-auto d-flex align-items-center">
                <span class="small text-secondary me-2"><?= htmlspecialchars($_SESSION['user']['NamaUser'] ?? 'Petugas'); ?></span>
                <i class="fas fa-user-circle fa-lg text-secondary"></i>
            </div>
        </nav>

        <!-- CONTENT: file halaman dipanggil sesuai menu yang dipilih. -->
        <main class="content-area">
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
        </main>

        <footer class="footer">
            <span>© 2026 Kasir Wisata · Sistem Kasir Tiket Wisata</span>
        </footer>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script>
// Tombol ini menampilkan/menyembunyikan sidebar pada layar kecil.
document.getElementById('sidebarToggle')?.addEventListener('click', function () {
    document.getElementById('sidebar').classList.toggle('show');
});
</script>
</body>
</html>
