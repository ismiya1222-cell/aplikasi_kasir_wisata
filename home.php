
<?php
// ==========================================
// DASHBOARD KASIR WISATA
// Mengambil ringkasan data dari database.
// ==========================================

// Menghitung jumlah wisatawan.
$jmlPelanggan = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM pelanggan")
)['total'] ?? 0;

// Menghitung jumlah destinasi wisata.
$jmlProduk = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM produk")
)['total'] ?? 0;

// Menghitung jumlah transaksi penjualan.
$jmlPenjualan = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM penjualan")
)['total'] ?? 0;

// Menghitung jumlah detail tiket.
$jmlDetail = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT COUNT(*) AS total FROM detailpenjualan")
)['total'] ?? 0;

// Menghitung total pendapatan.
$dataPendapatan = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT SUM(TotalHarga) AS total FROM penjualan")
);

$totalPendapatan = $dataPendapatan['total'] ?? 0;

// Menghitung total stok tiket.
$dataStok = mysqli_fetch_assoc(
    mysqli_query($koneksi, "SELECT SUM(Stok) AS total FROM produk")
);

$totalStok = $dataStok['total'] ?? 0;

// Menghitung destinasi dengan stok menipis atau habis.
$dataStokMenipis = mysqli_fetch_assoc(
    mysqli_query($koneksi, "
        SELECT COUNT(*) AS total
        FROM produk
        WHERE Stok <= 10
    ")
);

$stokMenipis = $dataStokMenipis['total'] ?? 0;

// Mengambil level dan nama pengguna.
$levelDashboard = strtolower($_SESSION['user']['Level'] ?? '');
$namaDashboard = $_SESSION['user']['NamaUser'] ?? 'Pengguna';

// ==========================================
// INFORMASI SHIFT DAN KEHADIRAN PETUGAS
// ==========================================

$shiftDashboard = $_SESSION['user']['Shift'] ?? '';

$jadwalShift = [
    'Pagi' => '06.00 - 14.00',
    'Siang' => '14.00 - 22.00',
    'Malam' => '22.00 - 06.00'
];

$jamShiftDashboard = $jadwalShift[$shiftDashboard] ?? '-';

$jamLoginDashboard = '-';
$statusKehadiran = 'Tidak tersedia';
$warnaKehadiran = 'secondary';

if ($levelDashboard === 'petugas') {

    $waktuLogin = $_SESSION['waktu_login'] ?? null;

    if ($waktuLogin) {

        $zonaWaktu = new DateTimeZone('Asia/Jakarta');

        $tanggalLogin = new DateTimeImmutable(
            $waktuLogin,
            $zonaWaktu
        );

        $jamLoginDashboard = $tanggalLogin->format('H.i') . ' WIB';

        // Mengambil jadwal mulai shift.
        $infoShift = cekJadwalShift($shiftDashboard);

        if ($infoShift['mulai'] !== null) {

            // Menghitung keterlambatan dalam menit.
            $selisihDetik = max(
                0,
                $tanggalLogin->getTimestamp()
                - $infoShift['mulai']->getTimestamp()
            );

            $menitTerlambat = (int) ceil($selisihDetik / 60);

            if ($menitTerlambat > 0) {
                $statusKehadiran = "Terlambat {$menitTerlambat} menit";
                $warnaKehadiran = 'warning';
            } else {
                $statusKehadiran = 'Tepat waktu';
                $warnaKehadiran = 'success';
            }
        }
    }
}


// Mengambil lima transaksi terbaru.
$transaksiTerbaru = mysqli_query($koneksi, "
    SELECT
        p.PenjualanID,
        p.TanggalPenjualan,
        p.TotalHarga,
        p.MetodePembayaran,
        pl.NamaPelanggan
    FROM penjualan p
    LEFT JOIN pelanggan pl
        ON p.PelangganID = pl.PelangganID
    ORDER BY p.PenjualanID DESC
    LIMIT 5
");
?>

<style>
/* ==========================================
   DASHBOARD KASIR WISATA
========================================== */

.home-dashboard {
    color: #172b4d;
    padding-bottom: 30px;
}

.home-dashboard * {
    box-sizing: border-box;
}

/* BAGIAN SAMBUTAN */

.home-dashboard .welcome-banner {
    position: relative;
    overflow: hidden;
    background: linear-gradient(115deg, #142b4a 0%, #1b527b 65%, #238bb4 100%);
    border-radius: 17px;
    padding: 29px 32px;
    margin-bottom: 24px;
    color: #fff;
    min-height: 185px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 20px;
}

.home-dashboard .welcome-banner::before {
    content: "";
    position: absolute;
    width: 260px;
    height: 260px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: 75px;
    top: -130px;
}

.home-dashboard .welcome-banner::after {
    content: "";
    position: absolute;
    width: 190px;
    height: 190px;
    border: 1px solid rgba(255,255,255,.12);
    border-radius: 50%;
    right: -35px;
    bottom: -115px;
}

.home-dashboard .welcome-content {
    position: relative;
    z-index: 2;
}

.home-dashboard .welcome-label {
    color: #a9d8f2;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 12px;
}

.home-dashboard .welcome-title {
    color: #fff;
    font-size: 33px;
    font-weight: 900;
    letter-spacing: 1px;
    margin: 0 0 9px;
}

.home-dashboard .welcome-description {
    color: rgba(255,255,255,.78);
    font-size: 13px;
    margin: 0;
    line-height: 1.7;
}

.home-dashboard .welcome-user {
    color: #fff;
    font-size: 13px;
    font-weight: 700;
    margin-top: 15px;
}

.home-dashboard .welcome-user span {
    color: #a9d8f2;
    font-weight: 500;
}

.home-dashboard .welcome-art {
    position: relative;
    z-index: 2;
    width: 125px;
    height: 125px;
    flex-shrink: 0;
    border-radius: 30px;
    background: rgba(255,255,255,.12);
    border: 1px solid rgba(255,255,255,.2);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #fff;
    font-size: 55px;
    transform: rotate(5deg);
}

/* JUDUL BAGIAN */

.home-dashboard .section-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    margin: 25px 0 14px;
}

.home-dashboard .section-title {
    color: #172b4d;
    font-size: 16px;
    font-weight: 800;
    margin: 0;
}

.home-dashboard .section-description {
    color: #8795a9;
    font-size: 11px;
    margin: 4px 0 0;
}

/* KARTU STATISTIK */

.home-dashboard .stats-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
}

.home-dashboard .stat-card {
    position: relative;
    overflow: hidden;
    background: #fff;
    border: 1px solid #e8edf4;
    border-radius: 13px;
    padding: 19px;
    min-height: 155px;
    box-shadow: 0 4px 16px rgba(25,55,90,.04);
    transition: .2s;
}

.home-dashboard .stat-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(25,55,90,.09);
}

.home-dashboard .stat-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 17px;
}

.home-dashboard .stat-label {
    color: #75849a;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .5px;
}

.home-dashboard .stat-icon {
    width: 39px;
    height: 39px;
    border-radius: 11px;
    display: flex;
    justify-content: center;
    align-items: center;
    font-size: 17px;
}

.home-dashboard .stat-number {
    color: #172b4d;
    font-size: 29px;
    line-height: 1;
    font-weight: 900;
    margin-bottom: 13px;
}

.home-dashboard .stat-link {
    display: flex;
    justify-content: space-between;
    align-items: center;
    color: #1684c7;
    font-size: 11px;
    font-weight: 700;
    text-decoration: none;
}

.home-dashboard .stat-link:hover {
    color: #105c8b;
}

.home-dashboard .stat-blue .stat-icon {
    background: #e8f4ff;
    color: #1684c7;
}

.home-dashboard .stat-coral .stat-icon {
    background: #fff0ed;
    color: #e47762;
}

.home-dashboard .stat-teal .stat-icon {
    background: #e7f6f5;
    color: #168b88;
}

.home-dashboard .stat-purple .stat-icon {
    background: #f0edff;
    color: #7868c7;
}

/* INFORMASI TAMBAHAN */

.home-dashboard .bottom-grid {
    display: grid;
    grid-template-columns: 1.55fr 1fr;
    gap: 17px;
    margin-top: 22px;
}

.home-dashboard .content-panel {
    background: #fff;
    border: 1px solid #e8edf4;
    border-radius: 13px;
    overflow: hidden;
    box-shadow: 0 4px 16px rgba(25,55,90,.04);
}

.home-dashboard .panel-heading {
    padding: 18px 20px;
    border-bottom: 1px solid #edf1f6;
}

.home-dashboard .panel-heading h3 {
    color: #172b4d;
    font-size: 14px;
    font-weight: 800;
    margin: 0 0 5px;
}

.home-dashboard .panel-heading p {
    color: #8795a9;
    font-size: 11px;
    margin: 0;
}

.home-dashboard .transaction-list {
    padding: 0 20px;
}

.home-dashboard .transaction-item {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
    padding: 14px 0;
    border-bottom: 1px solid #edf1f6;
}

.home-dashboard .transaction-item:last-child {
    border-bottom: none;
}

.home-dashboard .transaction-left {
    display: flex;
    align-items: center;
    gap: 11px;
    min-width: 0;
}

.home-dashboard .transaction-icon {
    width: 36px;
    height: 36px;
    flex-shrink: 0;
    border-radius: 10px;
    background: #e8f4ff;
    color: #1684c7;
    display: flex;
    align-items: center;
    justify-content: center;
}

.home-dashboard .transaction-name {
    color: #263b59;
    font-size: 12px;
    font-weight: 700;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.home-dashboard .transaction-date {
    color: #8795a9;
    font-size: 10px;
    margin-top: 4px;
}

.home-dashboard .transaction-price {
    color: #172b4d;
    font-size: 12px;
    font-weight: 800;
    white-space: nowrap;
}

.home-dashboard .empty-activity {
    text-align: center;
    color: #8795a9;
    padding: 28px 10px;
    font-size: 12px;
}

/* PANEL STOK */

.home-dashboard .stock-content {
    padding: 20px;
}

.home-dashboard .stock-number {
    color: #172b4d;
    font-size: 30px;
    font-weight: 900;
    margin-bottom: 4px;
}

.home-dashboard .stock-caption {
    color: #8795a9;
    font-size: 11px;
    margin-bottom: 19px;
}

.home-dashboard .stock-info {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 12px 0;
    border-top: 1px solid #edf1f6;
    font-size: 11px;
}

.home-dashboard .stock-info span:first-child {
    color: #718096;
}

.home-dashboard .stock-info strong {
    color: #172b4d;
    font-size: 12px;
}

.home-dashboard .stock-warning {
    color: #d87946 !important;
}

.home-dashboard .stock-link {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-top: 12px;
    padding: 11px 13px;
    border-radius: 8px;
    background: #edf6fc;
    color: #1679ae;
    font-size: 11px;
    font-weight: 800;
    text-decoration: none;
}

.home-dashboard .stock-link:hover {
    background: #e1f0fa;
    color: #105c8b;
}

/* RESPONSIVE */

@media (max-width: 1100px) {
    .home-dashboard .stats-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 760px) {
    .home-dashboard .bottom-grid {
        grid-template-columns: 1fr;
    }

    .home-dashboard .welcome-art {
        width: 90px;
        height: 90px;
        font-size: 40px;
    }
}

@media (max-width: 520px) {
    .home-dashboard .welcome-banner {
        padding: 23px 20px;
    }

    .home-dashboard .welcome-title {
        font-size: 25px;
    }

    .home-dashboard .welcome-art {
        display: none;
    }

    .home-dashboard .stats-grid {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .home-dashboard .stat-card {
        padding: 13px;
        min-height: 140px;
    }

    .home-dashboard .stat-number {
        font-size: 24px;
    }

    .home-dashboard .stat-label {
        font-size: 9px;
    }

    .home-dashboard .stat-icon {
        width: 32px;
        height: 32px;
        font-size: 14px;
    }
}
</style>

<div class="home-dashboard">

    <!-- ===============================
         BANNER SAMBUTAN
    ================================== -->

    <div class="welcome-banner">

        <div class="welcome-content">

           

            <h1 class="welcome-title">
                KASIR WISATA NUSANTARA
            </h1>

            <p class="welcome-description">
                Kelola destinasi, wisatawan, dan penjualan tiket
                dalam satu sistem yang terintegrasi.
            </p>

            
<div class="welcome-user">

    Selamat datang,
    <?= htmlspecialchars($levelDashboard === 'petugas'
        ? 'Petugas Kasir ' . $shiftDashboard
        : $namaDashboard) ?>!

    <span>Semoga aktivitas hari ini berjalan lancar.</span>

</div>

<?php if ($levelDashboard === 'petugas'): ?>

    <div style="
        margin-top: 18px;
        padding: 13px 16px;
        max-width: 430px;
        border-radius: 10px;
        background: rgba(255,255,255,.12);
        border: 1px solid rgba(255,255,255,.18);
    ">

        <div style="font-size:12px; font-weight:700; margin-bottom:9px;">
            <i class="fas fa-clock me-2"></i>
            INFORMASI SHIFT
        </div>

        <div style="font-size:12px; margin-bottom:7px;">
            Jadwal kerja:
            <strong><?= htmlspecialchars($jamShiftDashboard) ?></strong>
        </div>

        <div style="font-size:12px; margin-bottom:7px;">
            Jam login:
            <strong><?= htmlspecialchars($jamLoginDashboard) ?></strong>
        </div>

        <div style="font-size:12px;">
            Kehadiran:
            <strong><?= htmlspecialchars($statusKehadiran) ?></strong>
        </div>

    </div>

<?php endif; ?>

        </div>

        <div class="welcome-art">
            <i class="fa-solid fa-compass"></i>
        </div>

    </div>


    <!-- ===============================
         STATISTIK UTAMA
    ================================== -->

    <div class="section-heading">
        <div>
            <h2 class="section-title">Ringkasan Data</h2>
            <p class="section-description">
                Informasi jumlah data yang tersimpan dalam sistem.
            </p>
        </div>
    </div>

    <div class="stats-grid">

        <!-- TOTAL WISATAWAN -->
        <div class="stat-card stat-blue">

            <div class="stat-top">
                <span class="stat-label">Total Wisatawan</span>

                <span class="stat-icon">
                    <i class="fa-solid fa-users"></i>
                </span>
            </div>

            <div class="stat-number">
                <?= number_format((int) $jmlPelanggan, 0, ',', '.') ?>
            </div>

            <a href="index.php?page=pelanggan" class="stat-link">
                Lihat data wisatawan
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>


        <!-- TOTAL DESTINASI -->
        <?php if ($levelDashboard === 'admin'): ?>

            <div class="stat-card stat-coral">

                <div class="stat-top">
                    <span class="stat-label">Destinasi Wisata</span>

                    <span class="stat-icon">
                        <i class="fa-solid fa-map-location-dot"></i>
                    </span>
                </div>

                <div class="stat-number">
                    <?= number_format((int) $jmlProduk, 0, ',', '.') ?>
                </div>

                <a href="index.php?page=produk" class="stat-link">
                    Lihat destinasi
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        <?php endif; ?>


        <!-- TOTAL PENJUALAN -->
        <div class="stat-card stat-teal">

            <div class="stat-top">
                <span class="stat-label">Penjualan Tiket</span>

                <span class="stat-icon">
                    <i class="fa-solid fa-ticket"></i>
                </span>
            </div>

            <div class="stat-number">
                <?= number_format((int) $jmlPenjualan, 0, ',', '.') ?>
            </div>

            <a href="index.php?page=penjualan" class="stat-link">
                Lihat transaksi
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>


                <!-- TOTAL DETAIL -->
        <div class="stat-card stat-purple">

            <div class="stat-top">
                <span class="stat-label">Detail Tiket</span>

                <span class="stat-icon">
                    <i class="fa-solid fa-list-check"></i>
                </span>
            </div>

            <div class="stat-number">
                <?= number_format((int) $jmlDetail, 0, ',', '.') ?>
            </div>

            <a href="index.php?page=detailpenjualan" class="stat-link">
                Lihat detail tiket
                <i class="fa-solid fa-arrow-right"></i>
            </a>

        </div>


        <!-- TOTAL STRUK TIKET KHUSUS PETUGAS -->
        <?php if ($levelDashboard === 'petugas'): ?>

            <div class="stat-card stat-coral">

                <div class="stat-top">
                    <span class="stat-label">Struk Tiket</span>

                    <span class="stat-icon">
                        <i class="fa-solid fa-receipt"></i>
                    </span>
                </div>

                <div class="stat-number">
                    <?= number_format((int) $jmlPenjualan, 0, ',', '.') ?>
                </div>

                <a href="index.php?page=struk" class="stat-link">
                    Lihat data struk
                    <i class="fa-solid fa-arrow-right"></i>
                </a>

            </div>

        <?php endif; ?>

    </div>


    <!-- ===============================
         INFORMASI TAMBAHAN
    ================================== -->

    <?php if ($levelDashboard === 'admin'): ?>

        <div class="section-heading">
            <div>
                <h2 class="section-title">Informasi Operasional</h2>
                <p class="section-description">
                    Pantau aktivitas transaksi dan ketersediaan tiket.
                </p>
            </div>
        </div>

        <div class="bottom-grid">

            <!-- TRANSAKSI TERBARU -->
            <div class="content-panel">

                <div class="panel-heading">
                    <h3>Transaksi Terbaru</h3>
                    <p>Lima transaksi terakhir yang tercatat dalam sistem.</p>
                </div>

                <div class="transaction-list">

                    <?php if ($transaksiTerbaru && mysqli_num_rows($transaksiTerbaru) > 0): ?>

                        <?php while ($transaksi = mysqli_fetch_assoc($transaksiTerbaru)): ?>

                            <div class="transaction-item">

                                <div class="transaction-left">

                                    <div class="transaction-icon">
                                        <i class="fa-solid fa-receipt"></i>
                                    </div>

                                    <div style="min-width:0;">

                                        <div class="transaction-name">
                                            <?= htmlspecialchars(
                                                $transaksi['NamaPelanggan'] ?? 'Wisatawan'
                                            ) ?>
                                        </div>

                                        <div class="transaction-date">
                                            JN-<?= str_pad(
                                                (string) $transaksi['PenjualanID'],
                                                6,
                                                '0',
                                                STR_PAD_LEFT
                                            ) ?>

                                            &bull;

                                            <?= !empty($transaksi['TanggalPenjualan'])
                                                ? date(
                                                    'd/m/Y H:i',
                                                    strtotime($transaksi['TanggalPenjualan'])
                                                )
                                                : '-' ?>
                                        </div>

                                    </div>

                                </div>

                                <div class="transaction-price">
                                    Rp <?= number_format(
                                        (float) $transaksi['TotalHarga'],
                                        0,
                                        ',',
                                        '.'
                                    ) ?>
                                </div>

                            </div>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <div class="empty-activity">
                            <i class="fa-solid fa-inbox mb-2"></i>
                            <br>
                            Belum ada transaksi yang tercatat.
                        </div>

                    <?php endif; ?>

                </div>

            </div>


            <!-- RINGKASAN STOK -->
            <div class="content-panel">

                <div class="panel-heading">
                    <h3>Ringkasan Persediaan</h3>
                    <p>Kondisi stok tiket seluruh destinasi wisata.</p>
                </div>

                <div class="stock-content">

                    <div class="stock-number">
                        <?= number_format((int) $totalStok, 0, ',', '.') ?>
                    </div>

                    <div class="stock-caption">
                        Total tiket tersedia dalam persediaan.
                    </div>

                    <div class="stock-info">
                        <span>Jumlah destinasi</span>
                        <strong>
                            <?= number_format((int) $jmlProduk, 0, ',', '.') ?>
                        </strong>
                    </div>

                    <div class="stock-info">
                        <span>Stok menipis atau habis</span>
                        <strong class="stock-warning">
                            <?= number_format((int) $stokMenipis, 0, ',', '.') ?>
                        </strong>
                    </div>

                    <a href="index.php?page=laporan_stok" class="stock-link">
                        Lihat laporan stok
                        <i class="fa-solid fa-arrow-right"></i>
                    </a>

                </div>

            </div>

        </div>

    <?php endif; ?>

</div>
