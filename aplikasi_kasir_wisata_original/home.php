<?php
// DASHBOARD: menghitung jumlah data pada empat tabel utama.
$jmlPelanggan = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM pelanggan"));
$jmlProduk = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM produk"));
$jmlPenjualan = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM penjualan"));
$jmlDetail = mysqli_num_rows(mysqli_query($koneksi, "SELECT * FROM detailpenjualan"));
?>

<div class="container-fluid px-0">
    <h1 class="h3 mb-1 text-gray-800">Dashboard</h1>
    <p class="mb-4 text-secondary">Sistem Kasir Tiket Wisata </p>

    <!-- EMPAT KOTAK STATISTIK: angka diambil langsung dari database. -->
    <div class="row g-3">
        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-primary dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase mb-1">Wisatawan</div>
                            <div class="h2 mb-0 fw-bold"><?= $jmlPelanggan; ?></div>
                        </div>
                    </div>
                </div>
                <a class="card-footer text-white small text-decoration-none" href="index.php?page=pelanggan">
                    Lihat Data <i class="fas fa-arrow-right float-end mt-1"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-warning dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase mb-1">Destinasi Wisata</div>
                            <div class="h2 mb-0 fw-bold"><?= $jmlProduk; ?></div>
                        </div>
                    </div>
                </div>
                <a class="card-footer text-white small text-decoration-none" href="index.php?page=produk">
                    Lihat Data <i class="fas fa-arrow-right float-end mt-1"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-success dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase mb-1">Penjualan Tiket</div>
                            <div class="h2 mb-0 fw-bold"><?= $jmlPenjualan; ?></div>
                        </div>
                    </div>
                </div>
                <a class="card-footer text-white small text-decoration-none" href="index.php?page=penjualan">
                    Lihat Data <i class="fas fa-arrow-right float-end mt-1"></i>
                </a>
            </div>
        </div>

        <div class="col-xl-3 col-md-6">
            <div class="card text-white bg-danger dashboard-card h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center">
                        <div>
                            <div class="small text-uppercase mb-1">Detail Tiket</div>
                            <div class="h2 mb-0 fw-bold"><?= $jmlDetail; ?></div>
                        </div>
                    </div>
                </div>
                <a class="card-footer text-white small text-decoration-none" href="index.php?page=detailpenjualan">
                    Lihat Data <i class="fas fa-arrow-right float-end mt-1"></i>
                </a>
            </div>
        </div>
    </div>
</div>
