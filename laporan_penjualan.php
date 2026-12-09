
<?php
/* =========================================================
   LAPORAN PENJUALAN KASIR WISATA
   Menampilkan laporan berdasarkan periode dan pencarian.
   Diskon dipisahkan menjadi Diskon Member dan Diskon Target.
========================================================= */

ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

date_default_timezone_set('Asia/Jakarta');

include "koneksi.php";


// =========================================================
// 1. PENGATURAN PERIODE LAPORAN
// =========================================================

$periode = $_POST['periode'] ?? 'harian';

$daftarPeriode = [
    'harian',
    'mingguan',
    'bulanan',
    'tahunan',
    'semua'
];

if (!in_array($periode, $daftarPeriode, true)) {
    $periode = 'harian';
}


// Validasi tanggal acuan.
$tanggalInput = $_POST['tanggal'] ?? date('Y-m-d');

$tanggalObjek = DateTimeImmutable::createFromFormat(
    '!Y-m-d',
    $tanggalInput
);

if (
    !$tanggalObjek ||
    $tanggalObjek->format('Y-m-d') !== $tanggalInput
) {
    $tanggalObjek = new DateTimeImmutable('today');
    $tanggalInput = $tanggalObjek->format('Y-m-d');
}


// =========================================================
// 2. MENENTUKAN RENTANG TANGGAL
// =========================================================

$tanggalMulai = '';
$tanggalSelesai = '';

$judulPeriode = '';
$keteranganPeriode = '';

switch ($periode) {

    case 'harian':

        $tanggalMulai = $tanggalObjek->format('Y-m-d');

        $tanggalSelesai = $tanggalObjek
            ->modify('+1 day')
            ->format('Y-m-d');

        $judulPeriode = 'Harian';

        $keteranganPeriode = $tanggalObjek->format('d-m-Y');

        break;


    case 'mingguan':

        $awalMinggu = $tanggalObjek->modify('monday this week');

        $akhirMinggu = $awalMinggu->modify('+7 days');

        $tanggalMulai = $awalMinggu->format('Y-m-d');

        $tanggalSelesai = $akhirMinggu->format('Y-m-d');

        $judulPeriode = 'Mingguan';

        $hariMinggu = $akhirMinggu->modify('-1 day');

        $keteranganPeriode =
            $awalMinggu->format('d-m-Y') .
            ' s/d ' .
            $hariMinggu->format('d-m-Y');

        break;


    case 'bulanan':

        $awalBulan = $tanggalObjek->modify('first day of this month');

        $akhirBulan = $awalBulan->modify('+1 month');

        $tanggalMulai = $awalBulan->format('Y-m-d');

        $tanggalSelesai = $akhirBulan->format('Y-m-d');

        $judulPeriode = 'Bulanan';

        $namaBulan = [
            1 => 'Januari',
            2 => 'Februari',
            3 => 'Maret',
            4 => 'April',
            5 => 'Mei',
            6 => 'Juni',
            7 => 'Juli',
            8 => 'Agustus',
            9 => 'September',
            10 => 'Oktober',
            11 => 'November',
            12 => 'Desember'
        ];

        $keteranganPeriode =
            $namaBulan[(int)$tanggalObjek->format('n')] .
            ' ' .
            $tanggalObjek->format('Y');

        break;


    case 'tahunan':

        $awalTahun = $tanggalObjek->setDate(
            (int)$tanggalObjek->format('Y'),
            1,
            1
        );

        $akhirTahun = $awalTahun->modify('+1 year');

        $tanggalMulai = $awalTahun->format('Y-m-d');

        $tanggalSelesai = $akhirTahun->format('Y-m-d');

        $judulPeriode = 'Tahunan';

        $keteranganPeriode = $tanggalObjek->format('Y');

        break;


    case 'semua':

        $judulPeriode = 'Semua Periode';

        $keteranganPeriode = 'Seluruh riwayat transaksi';

        break;
}


// =========================================================
// 3. MENGAMBIL DATA PENJUALAN
// =========================================================

$sql = "

    SELECT
        p.PenjualanID,
        p.TanggalPenjualan,
        p.PelangganID,
        pl.NamaPelanggan,
        p.MetodePembayaran,
        p.Subtotal,
        p.DiskonMember,
        p.DiskonTarget,
        p.TotalHarga,

        (
            COALESCE(p.DiskonMember, 0) +
            COALESCE(p.DiskonTarget, 0)
        ) AS TotalDiskon,

        COALESCE(dt.TotalTiket, 0) AS TotalTiket

    FROM penjualan p

    LEFT JOIN pelanggan pl
        ON p.PelangganID = pl.PelangganID

    LEFT JOIN (
        SELECT
            PenjualanID,
            SUM(JumlahProduk) AS TotalTiket
        FROM detailpenjualan
        GROUP BY PenjualanID
    ) dt
        ON p.PenjualanID = dt.PenjualanID

";


if ($periode !== 'semua') {

    $sql .= "
        WHERE
            p.TanggalPenjualan >= ?
            AND p.TanggalPenjualan < ?
    ";

}


$sql .= "
    ORDER BY
        p.TanggalPenjualan ASC,
        p.PenjualanID ASC
";


$stmt = mysqli_prepare($koneksi, $sql);

if (!$stmt) {
    die("Gagal menyiapkan laporan: " . mysqli_error($koneksi));
}


if ($periode !== 'semua') {

    mysqli_stmt_bind_param(
        $stmt,
        "ss",
        $tanggalMulai,
        $tanggalSelesai
    );

}


if (!mysqli_stmt_execute($stmt)) {
    die("Gagal menjalankan laporan: " . mysqli_stmt_error($stmt));
}


$query = mysqli_stmt_get_result($stmt);

if (!$query) {
    die("Gagal mengambil laporan: " . mysqli_error($koneksi));
}


// =========================================================
// 4. MENGHITUNG RINGKASAN LAPORAN
// =========================================================

$dataLaporan = [];

$totalTransaksi = 0;
$totalTiketTerjual = 0;
$totalSubtotal = 0;
$totalDiskonMember = 0;
$totalDiskonTarget = 0;
$totalDiskon = 0;
$totalPendapatan = 0;


while ($row = mysqli_fetch_assoc($query)) {

    $dataLaporan[] = $row;

    $totalTransaksi++;

    $totalTiketTerjual += (int)$row['TotalTiket'];

    $totalSubtotal += (float)$row['Subtotal'];

    $totalDiskonMember += (float)$row['DiskonMember'];

    $totalDiskonTarget += (float)$row['DiskonTarget'];

    $totalDiskon += (float)$row['TotalDiskon'];

    $totalPendapatan += (float)$row['TotalHarga'];

}


mysqli_stmt_close($stmt);


// =========================================================
// 5. KETERANGAN SEMUA PERIODE
// =========================================================

if ($periode === 'semua') {

    if (count($dataLaporan) > 0) {

        $transaksiPertama = $dataLaporan[0];

        $transaksiTerakhir = $dataLaporan[
            count($dataLaporan) - 1
        ];

        $tanggalAwalSemua = date(
            'd-m-Y',
            strtotime($transaksiPertama['TanggalPenjualan'])
        );

        $tanggalAkhirSemua = date(
            'd-m-Y',
            strtotime($transaksiTerakhir['TanggalPenjualan'])
        );

        $keteranganPeriode =
            $tanggalAwalSemua .
            ' s/d ' .
            $tanggalAkhirSemua;

    } else {

        $keteranganPeriode = 'Belum ada transaksi';

    }

}


// =========================================================
// 6. FUNGSI FORMAT RUPIAH
// =========================================================

function formatRupiahLaporan($angka) {

    return 'Rp ' . number_format(
        (float)$angka,
        0,
        ',',
        '.'
    );

}

?>


<style>

/* =========================================================
   DESAIN HALAMAN LAPORAN PENJUALAN
========================================================= */

.laporan-page {
    padding: 20px;
    color: #263b50;
    background: #f5f8fc;
}

.laporan-page * {
    box-sizing: border-box;
}


/* HEADER */

.laporan-page .page-heading {
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 18px;
    min-height: 104px;
    padding: 23px 28px;
    margin-bottom: 22px;
    border-radius: 16px;
    background: linear-gradient(
        115deg,
        #102a43 0%,
        #176b87 58%,
        #2296a6 100%
    );
    box-shadow: 0 9px 22px rgba(16,42,67,.14);
}

.laporan-page .heading-title {
    color: #fff;
    font-size: 25px;
    font-weight: 800;
    letter-spacing: -.4px;
    margin: 0 0 7px;
}

.laporan-page .heading-description {
    color: rgba(255,255,255,.82);
    font-size: 12px;
    margin: 0;
}


/* PANEL */

.laporan-page .panel {
    background: #fff;
    border: 1px solid #e1eaf2;
    border-radius: 15px;
    box-shadow: 0 5px 18px rgba(24,52,81,.055);
    margin-bottom: 22px;
    overflow: hidden;
}

.laporan-page .panel-header {
    padding: 17px 21px;
    background: linear-gradient(90deg,#edf5fa,#f8fbfd);
    border-bottom: 1px solid #e3edf4;
    border-left: 4px solid #168da0;
}

.laporan-page .panel-title {
    color: #153a56;
    font-size: 15px;
    font-weight: 800;
    margin: 0;
}

.laporan-page .panel-subtitle {
    color: #71869a;
    font-size: 11px;
    margin: 5px 0 0;
}

.laporan-page .panel-body {
    padding: 22px;
}


/* FORM FILTER */

.laporan-page .form-label {
    display: block;
    color: #29465f;
    font-size: 12px;
    font-weight: 750;
    margin-bottom: 8px;
}

.laporan-page .form-control {
    width: 100%;
    min-height: 43px;
    padding: 10px 12px;
    border: 1px solid #d6e2ec;
    border-radius: 9px;
    background: #fff;
    color: #233d55;
    font-size: 13px;
    outline: none;
    transition: .2s;
}

.laporan-page .form-control:focus {
    border-color: #2095a5;
    box-shadow: 0 0 0 3px rgba(32,149,165,.12);
}

.laporan-page .btn-filter,
.laporan-page .btn-cetak {
    border: 0;
    border-radius: 9px;
    background: linear-gradient(120deg,#176b87,#2099a5);
    color: #fff;
    padding: 11px 17px;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    box-shadow: 0 4px 10px rgba(23,107,135,.15);
    transition: .2s;
}

.laporan-page .btn-filter:hover,
.laporan-page .btn-cetak:hover {
    background: linear-gradient(120deg,#125a73,#168795);
    transform: translateY(-1px);
    box-shadow: 0 6px 14px rgba(23,107,135,.22);
}


/* INFORMASI PERIODE */

.laporan-page .period-info {
    display: flex;
    align-items: center;
    gap: 13px;
    padding: 13px 15px;
    margin-top: 18px;
    border-radius: 10px;
    background: #edf7fa;
    border: 1px solid #d5edf1;
    border-left: 4px solid #2096a5;
}

.laporan-page .period-icon {
    width: 38px;
    height: 38px;
    flex-shrink: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 10px;
    background: #d8f0f2;
    color: #117b8a;
    font-size: 16px;
}

.laporan-page .period-name {
    color: #16465b;
    font-size: 13px;
    font-weight: 800;
    margin-bottom: 3px;
}

.laporan-page .period-date {
    color: #6c8797;
    font-size: 11px;
}


/* KARTU RINGKASAN */

.laporan-page .summary-grid {
    display: grid;
    grid-template-columns: repeat(4,minmax(0,1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.laporan-page .summary-card {
    position: relative;
    overflow: hidden;
    padding: 19px 20px;
    min-height: 116px;
    background: #fff;
    border: 1px solid #e1eaf2;
    border-top: 4px solid #1597a7;
    border-radius: 14px;
    box-shadow: 0 5px 16px rgba(24,52,81,.045);
}

.laporan-page .summary-card::after {
    content: "";
    position: absolute;
    width: 75px;
    height: 75px;
    border: 13px solid rgba(39,139,209,.07);
    border-radius: 50%;
    right: -22px;
    bottom: -28px;
}

.laporan-page .summary-card:nth-child(2) {
    border-top-color: #397cc8;
}

.laporan-page .summary-card:nth-child(3) {
    border-top-color: #19a889;
}

.laporan-page .summary-label {
    color: #71869a;
    font-size: 11px;
    font-weight: 600;
    margin-bottom: 11px;
}

.laporan-page .summary-value {
    color: #153a56;
    font-size: 22px;
    font-weight: 800;
    margin: 0;
    overflow-wrap: anywhere;
}

.laporan-page .summary-card.revenue {
    border: 0;
    border-top: 4px solid #55c4c3;
    background: linear-gradient(
        120deg,
        #102a43,
        #176b87 70%,
        #208d9c
    );
}

.laporan-page .summary-card.revenue .summary-label {
    color: rgba(255,255,255,.78);
}

.laporan-page .summary-card.revenue .summary-value {
    color: #fff;
}


/* PENCARIAN */

.laporan-page .search-box {
    width: 100%;
    max-width: 420px;
    min-height: 41px;
    border: 1px solid #d6e2ec;
    border-radius: 9px;
    padding: 9px 13px;
    font-size: 12px;
    outline: none;
}

.laporan-page .search-box:focus {
    border-color: #2095a5;
    box-shadow: 0 0 0 3px rgba(32,149,165,.12);
}

.laporan-page .search-info {
    color: #75899b;
    font-size: 11px;
    margin-top: 7px;
}


/* TABEL */

.laporan-page .table-wrap {
    width: 100%;
    overflow-x: auto;
    border: 1px solid #e4ebf2;
    border-radius: 11px;
}

.laporan-page table {
    width: 100%;
    min-width: 1250px;
    border-collapse: collapse;
    font-size: 12px;
}

.laporan-page table thead th {
    background: #eaf2f8;
    color: #294b65;
    font-weight: 800;
    text-align: left;
    padding: 14px 12px;
    border-bottom: 1px solid #dce7ef;
    white-space: nowrap;
}

.laporan-page table tbody td {
    padding: 13px 12px;
    border-bottom: 1px solid #edf1f5;
    color: #40566b;
    vertical-align: middle;
}

.laporan-page table tbody tr:nth-child(even) {
    background: #fbfdff;
}

.laporan-page table tbody tr:hover {
    background: #eff8fa;
}

.laporan-page .transaction-id,
.laporan-page .total-money {
    color: #087f91;
    font-weight: 800;
}

.laporan-page .customer-name {
    color: #203e58;
    font-weight: 700;
}

.laporan-page .payment-label {
    display: inline-block;
    background: #e5f3f6;
    color: #13788a;
    border-radius: 6px;
    padding: 5px 8px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.laporan-page .money {
    white-space: nowrap;
    font-weight: 600;
}

.laporan-page tfoot th {
    padding: 13px 12px;
    background: #eaf2f8;
    color: #1d405a;
    border-top: 1px solid #dce7ef;
    white-space: nowrap;
}

.laporan-page .empty-row td {
    text-align: center;
    padding: 30px 15px;
    color: #8294a5;
}


/* FOOTER TABEL */

.laporan-page .table-footer {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
    margin-top: 15px;
}

.laporan-page .data-count {
    color: #75899b;
    font-size: 11px;
}


/* CETAK */

.laporan-page .judul-cetak,
.laporan-page .info-cetak,
.laporan-page .footer-cetak,
.laporan-page .judul-tabel-cetak {
    display: none;
}


/* RESPONSIVE */

@media (max-width: 950px) {

    .laporan-page .summary-grid {
        grid-template-columns: repeat(2,minmax(0,1fr));
    }

}

@media (max-width: 600px) {

    .laporan-page {
        padding: 14px;
    }

    .laporan-page .page-heading {
        align-items: flex-start;
        min-height: auto;
        padding: 21px 19px;
        border-radius: 13px;
    }

    .laporan-page .heading-title {
        font-size: 21px;
    }

    .laporan-page .summary-grid {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .laporan-page .summary-card {
        padding: 14px;
        min-height: 105px;
        border-radius: 11px;
    }

    .laporan-page .summary-value {
        font-size: 17px;
    }

    .laporan-page .panel-header {
        padding: 15px 16px;
    }

    .laporan-page .panel-body {
        padding: 15px;
    }

}


/* =========================================================
   PENGATURAN CETAK A4 LANDSCAPE
========================================================= */

@media print {

    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    body * {
        visibility: hidden !important;
    }

    #areaCetakLaporan,
    #areaCetakLaporan * {
        visibility: visible !important;
    }

    #areaCetakLaporan {
        display: block !important;
        position: absolute !important;
        top: 0 !important;
        left: 0 !important;
        width: 100% !important;
        margin: 0 !important;
        padding: 0 !important;
        background: white !important;
        color: #222 !important;
        font-family: Arial,sans-serif !important;
        font-size: 9px !important;
    }

    #areaCetakLaporan .table-wrap {
        overflow: visible !important;
        width: 100% !important;
        border: none !important;
    }

    .laporan-page .judul-cetak {
        display: block !important;
        text-align: center !important;
        margin-bottom: 18px !important;
        padding-bottom: 12px !important;
        border-bottom: 2px solid #333 !important;
    }

    .laporan-page .judul-cetak h2 {
        font-size: 22px !important;
        font-weight: bold !important;
        margin: 0 0 5px !important;
        color: #172b4d !important;
    }

    .laporan-page .judul-cetak h4 {
        font-size: 15px !important;
        font-weight: bold !important;
        margin: 0 0 7px !important;
        color: #222 !important;
    }

    .laporan-page .judul-cetak p {
        font-size: 10px !important;
        margin: 3px 0 !important;
    }

    .laporan-page .info-cetak {
        display: grid !important;
        grid-template-columns: repeat(4,1fr) !important;
        gap: 12px !important;
        padding: 10px 0 !important;
        margin-bottom: 15px !important;
        border-bottom: 1px solid #aaa !important;
    }

    .laporan-page .info-cetak div {
        font-size: 10px !important;
    }

    .laporan-page .judul-tabel-cetak {
        display: block !important;
        font-size: 12px !important;
        font-weight: bold !important;
        margin: 0 0 10px !important;
    }

    #areaCetakLaporan table {
        width: 100% !important;
        min-width: 0 !important;
        border-collapse: collapse !important;
        font-size: 8px !important;
        margin: 0 !important;
    }

    #areaCetakLaporan th,
    #areaCetakLaporan td {
        border: 1px solid #777 !important;
        padding: 6px 4px !important;
        color: #222 !important;
        background: white !important;
        vertical-align: middle !important;
    }

    #areaCetakLaporan thead {
        display: table-header-group !important;
    }

    #areaCetakLaporan th {
        background: #eee !important;
        font-weight: bold !important;
        text-align: center !important;
    }

    #areaCetakLaporan tfoot {
        display: table-row-group !important;
        font-weight: bold !important;
    }

    #areaCetakLaporan tr {
        page-break-inside: avoid !important;
    }

    #areaCetakLaporan #barisKosong td {
        text-align: center !important;
        padding: 15px !important;
    }

    .laporan-page .footer-cetak {
        display: block !important;
        text-align: center !important;
        margin-top: 25px !important;
        padding-top: 10px !important;
        border-top: 1px solid #ccc !important;
        font-size: 9px !important;
        color: #555 !important;
    }

    .laporan-page .no-print {
        display: none !important;
    }

}

</style>


<div class="laporan-page">

    <!-- JUDUL HALAMAN -->

    <div class="page-heading">

        <div>
            <h1 class="heading-title">Laporan Penjualan</h1>

            <p class="heading-description">
                Pantau transaksi, tiket terjual, diskon, dan pendapatan wisata.
            </p>
        </div>

    </div>


    <!-- FILTER PERIODE -->

    <div class="panel no-print">

        <div class="panel-header">

            <h3 class="panel-title">Filter Laporan</h3>

            <p class="panel-subtitle">
                Pilih periode untuk menampilkan data penjualan.
            </p>

        </div>


        <div class="panel-body">

            <form method="POST">

                <div class="row align-items-end">

                    <div class="col-md-5 mb-3">

                        <label class="form-label">
                            Jenis Laporan
                        </label>

                        <select
                            name="periode"
                            id="pilihPeriode"
                            class="form-control"
                            required
                        >

                            <option value="harian"
                                <?= $periode === 'harian' ? 'selected' : '' ?>>
                                Laporan Harian
                            </option>

                            <option value="mingguan"
                                <?= $periode === 'mingguan' ? 'selected' : '' ?>>
                                Laporan Mingguan
                            </option>

                            <option value="bulanan"
                                <?= $periode === 'bulanan' ? 'selected' : '' ?>>
                                Laporan Bulanan
                            </option>

                            <option value="tahunan"
                                <?= $periode === 'tahunan' ? 'selected' : '' ?>>
                                Laporan Tahunan
                            </option>

                            <option value="semua"
                                <?= $periode === 'semua' ? 'selected' : '' ?>>
                                Semua Periode
                            </option>

                        </select>

                    </div>


                    <div
                        class="col-md-5 mb-3"
                        id="kolomTanggal"
                    >

                        <label class="form-label">
                            Tanggal Acuan
                        </label>

                        <input
                            type="date"
                            name="tanggal"
                            id="tanggalAcuan"
                            class="form-control"
                            value="<?= htmlspecialchars($tanggalInput) ?>"
                        >

                    </div>


                    <div class="col-md-2 mb-3">

                        <button
                            type="submit"
                            class="btn-filter w-100"
                        >
                            Tampilkan Laporan
                        </button>

                    </div>

                </div>

            </form>


            <!-- INFORMASI PERIODE -->

            <div class="period-info">

                <div class="period-icon">
                    <i class="fas fa-calendar-alt"></i>
                </div>

                <div>

                    <div class="period-name">
                        Laporan <?= htmlspecialchars($judulPeriode) ?>
                    </div>

                    <div class="period-date">
                        Periode:
                        <?= htmlspecialchars($keteranganPeriode) ?>

                        <?php if ($periode === 'mingguan') { ?>
                            | Senin sampai Minggu
                        <?php } ?>

                    </div>

                </div>

            </div>

        </div>

    </div>


    <!-- KARTU RINGKASAN -->

    <div class="summary-grid no-print">

        <div class="summary-card">

            <div class="summary-label">
                Jumlah Transaksi
            </div>

            <h3 class="summary-value" id="jumlahTransaksi">
                <?= $totalTransaksi ?>
            </h3>

        </div>


        <div class="summary-card">

            <div class="summary-label">
                Total Tiket Terjual
            </div>

            <h3 class="summary-value" id="ringkasanTiket">
                <?= $totalTiketTerjual ?>
            </h3>

        </div>


        <div class="summary-card">

            <div class="summary-label">
                Total Diskon
            </div>

            <h3 class="summary-value" id="ringkasanDiskon">
                <?= formatRupiahLaporan($totalDiskon) ?>
            </h3>

        </div>


        <div class="summary-card revenue">

            <div class="summary-label">
                Total Pendapatan
            </div>

            <h3 class="summary-value" id="ringkasanPendapatan">
                <?= formatRupiahLaporan($totalPendapatan) ?>
            </h3>

        </div>

    </div>


    <!-- PANEL DAFTAR LAPORAN -->

    <div class="panel">

        <div class="panel-header">

            <h3 class="panel-title">Rincian Penjualan</h3>

            <p class="panel-subtitle">
                Daftar seluruh transaksi sesuai periode yang dipilih.
            </p>

        </div>


        <div class="panel-body">


            <!-- PENCARIAN -->

            <div class="mb-3 no-print">

                <input
                    type="text"
                    id="cariLaporan"
                    class="search-box"
                    placeholder="Cari ID transaksi, tanggal, wisatawan, metode pembayaran..."
                    autocomplete="off"
                >

                <div class="search-info" id="infoPencarian">
                    Masukkan kata kunci untuk mencari data laporan penjualan.
                </div>

            </div>


            <!-- AREA CETAK -->

            <div id="areaCetakLaporan">


                <!-- JUDUL CETAK -->

                <div class="judul-cetak">

                    <h2>KASIR WISATA</h2>

                    <h4>
                        LAPORAN PENJUALAN
                        <?= strtoupper(htmlspecialchars($judulPeriode)) ?>
                    </h4>

                    <p>
                        Periode:
                        <?= htmlspecialchars($keteranganPeriode) ?>
                    </p>

                </div>


                <!-- RINGKASAN CETAK -->

                <div class="info-cetak">

                    <div>
                        <strong>Jumlah Transaksi:</strong>
                        <span id="printJumlahTransaksi">
                            <?= $totalTransaksi ?>
                        </span>
                        Transaksi
                    </div>

                    <div>
                        <strong>Total Tiket Terjual:</strong>
                        <span id="printTotalTiket">
                            <?= $totalTiketTerjual ?>
                        </span>
                        Tiket
                    </div>

                    <div>
                        <strong>Total Diskon:</strong>
                        <span id="printTotalDiskon">
                            <?= formatRupiahLaporan($totalDiskon) ?>
                        </span>
                    </div>

                    <div>
                        <strong>Total Pendapatan:</strong>
                        <span id="printTotalPendapatan">
                            <?= formatRupiahLaporan($totalPendapatan) ?>
                        </span>
                    </div>

                </div>


                <div class="judul-tabel-cetak">
                    Rincian Data Penjualan
                </div>


                <!-- TABEL LAPORAN -->

                <div class="table-wrap">

                    <table id="tabelLaporan">

                        <thead>

                            <tr>
                                <th>No.</th>
                                <th>ID Transaksi</th>
                                <th>Tanggal Penjualan</th>
                                <th>ID Wisatawan</th>
                                <th>Nama Wisatawan</th>
                                <th>Metode Pembayaran</th>
                                <th>Subtotal</th>
                                <th>Diskon Member</th>
                                <th>Diskon Target</th>
                                <th>Total Bayar</th>
                            </tr>

                        </thead>


                        <tbody>

                        <?php

                        $no = 1;

                        if (count($dataLaporan) > 0) {

                            foreach ($dataLaporan as $row) {

                        ?>

                            <tr
                                data-subtotal="<?= (float)$row['Subtotal'] ?>"
                                data-diskon-member="<?= (float)$row['DiskonMember'] ?>"
                                data-diskon-target="<?= (float)$row['DiskonTarget'] ?>"
                                data-total-diskon="<?= (float)$row['TotalDiskon'] ?>"
                                data-total="<?= (float)$row['TotalHarga'] ?>"
                                data-tiket="<?= (int)$row['TotalTiket'] ?>"
                            >

                                <td>
                                    <?= $no++ ?>
                                </td>

                                <td>
                                    <span class="transaction-id">
                                        #<?= (int)$row['PenjualanID'] ?>
                                    </span>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $row['TanggalPenjualan'] ?? '-'
                                    ) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars(
                                        $row['PelangganID'] !== null
                                            ? (string)$row['PelangganID']
                                            : '-'
                                    ) ?>
                                </td>

                                <td>
                                    <span class="customer-name">
                                        <?= htmlspecialchars(
                                            $row['NamaPelanggan'] ?? 'Wisatawan tidak tercatat'
                                        ) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="payment-label">
                                        <?= htmlspecialchars(
                                            $row['MetodePembayaran'] ?? '-'
                                        ) ?>
                                    </span>
                                </td>

                                <td class="money">
                                    <?= formatRupiahLaporan($row['Subtotal']) ?>
                                </td>

                                <td class="money">
                                    <?= formatRupiahLaporan($row['DiskonMember']) ?>
                                </td>

                                <td class="money">
                                    <?= formatRupiahLaporan($row['DiskonTarget']) ?>
                                </td>

                                <td class="money total-money">
                                    <?= formatRupiahLaporan($row['TotalHarga']) ?>
                                </td>

                            </tr>

                        <?php

                            }

                        } else {

                        ?>

                            <tr id="barisKosong">
                                <td colspan="10" class="empty-row">
                                    Tidak ada transaksi pada periode ini.
                                </td>
                            </tr>

                        <?php } ?>

                        </tbody>


                        <!-- TOTAL KESELURUHAN -->

                        <tfoot>

                            <tr>

                                <th colspan="6" style="text-align:right;">
                                    TOTAL
                                </th>

                                <th id="totalSubtotal">
                                    <?= formatRupiahLaporan($totalSubtotal) ?>
                                </th>

                                <th id="totalDiskonMember">
                                    <?= formatRupiahLaporan($totalDiskonMember) ?>
                                </th>

                                <th id="totalDiskonTarget">
                                    <?= formatRupiahLaporan($totalDiskonTarget) ?>
                                </th>

                                <th id="totalPendapatan">
                                    <?= formatRupiahLaporan($totalPendapatan) ?>
                                </th>

                            </tr>

                            <tr>

                                <th colspan="9" style="text-align:right;">
                                    TOTAL TIKET TERJUAL
                                </th>

                                <th id="totalTiket">
                                    <?= $totalTiketTerjual ?>
                                </th>

                            </tr>

                        </tfoot>

                    </table>

                </div>


                <!-- FOOTER CETAK -->

                <div class="footer-cetak">

                    Dokumen Laporan Penjualan - Kasir Wisata

                    <br>

                    Dicetak pada:
                    <?= date('d-m-Y H:i:s') ?>

                </div>

            </div>


            <!-- FOOTER HALAMAN -->

            <div class="table-footer no-print">

                <small class="data-count" id="jumlahData">
                    Menampilkan <?= $totalTransaksi ?> transaksi.
                </small>

                <button
                    type="button"
                    class="btn-cetak"
                    onclick="window.print()"
                >
                    <i class="fas fa-print me-1"></i>
                    Cetak Laporan
                </button>

            </div>

        </div>

    </div>

</div>


<!-- =========================================================
     JAVASCRIPT
========================================================= -->

<script>

// =====================================================
// 1. MENAMPILKAN ATAU MENYEMBUNYIKAN TANGGAL
// =====================================================

const pilihPeriode =
    document.getElementById("pilihPeriode");

const kolomTanggal =
    document.getElementById("kolomTanggal");


function aturTanggal() {

    if (pilihPeriode.value === "semua") {

        kolomTanggal.style.display = "none";

    } else {

        kolomTanggal.style.display = "";

    }

}

aturTanggal();

pilihPeriode.addEventListener("change", aturTanggal);


// =====================================================
// 2. MENGAMBIL ELEMEN HALAMAN
// =====================================================

const inputCariLaporan =
    document.getElementById("cariLaporan");

const tabelLaporan =
    document.getElementById("tabelLaporan");

const infoPencarian =
    document.getElementById("infoPencarian");

const jumlahData =
    document.getElementById("jumlahData");

const jumlahTransaksi =
    document.getElementById("jumlahTransaksi");

const ringkasanTiket =
    document.getElementById("ringkasanTiket");

const ringkasanDiskon =
    document.getElementById("ringkasanDiskon");

const ringkasanPendapatan =
    document.getElementById("ringkasanPendapatan");

const totalSubtotal =
    document.getElementById("totalSubtotal");

const totalDiskonMember =
    document.getElementById("totalDiskonMember");

const totalDiskonTarget =
    document.getElementById("totalDiskonTarget");

const totalPendapatan =
    document.getElementById("totalPendapatan");

const totalTiket =
    document.getElementById("totalTiket");

const printJumlahTransaksi =
    document.getElementById("printJumlahTransaksi");

const printTotalTiket =
    document.getElementById("printTotalTiket");

const printTotalDiskon =
    document.getElementById("printTotalDiskon");

const printTotalPendapatan =
    document.getElementById("printTotalPendapatan");


// Mengambil seluruh baris transaksi.
const semuaBarisLaporan = Array.from(
    tabelLaporan.querySelectorAll("tbody tr")
).filter(baris => baris.id !== "barisKosong");


// =====================================================
// 3. FORMAT RUPIAH
// =====================================================

function formatRupiah(angka) {

    return "Rp " + Number(angka).toLocaleString("id-ID");

}


// =====================================================
// 4. PENCARIAN DAN PERHITUNGAN ULANG
// =====================================================

function cariLaporanPenjualan() {

    const kataKunci = inputCariLaporan.value
        .toLowerCase()
        .trim()
        .split(/\s+/)
        .filter(kata => kata !== "");


    let jumlahDitemukan = 0;
    let tiketDitemukan = 0;

    let subtotalDitemukan = 0;

    let diskonMemberDitemukan = 0;
    let diskonTargetDitemukan = 0;
    let totalDiskonDitemukan = 0;

    let pendapatanDitemukan = 0;


    semuaBarisLaporan.forEach(baris => {

        const isiBaris = baris.textContent.toLowerCase();

        const cocok = kataKunci.every(kata =>
            isiBaris.includes(kata)
        );

        baris.style.display = cocok ? "" : "none";


        if (cocok) {

            jumlahDitemukan++;

            tiketDitemukan +=
                Number(baris.dataset.tiket);

            subtotalDitemukan +=
                Number(baris.dataset.subtotal);

            diskonMemberDitemukan +=
                Number(baris.dataset.diskonMember);

            diskonTargetDitemukan +=
                Number(baris.dataset.diskonTarget);

            totalDiskonDitemukan +=
                Number(baris.dataset.totalDiskon);

            pendapatanDitemukan +=
                Number(baris.dataset.total);

        }

    });


    // Memperbarui ringkasan halaman.
    jumlahTransaksi.textContent =
        jumlahDitemukan;

    ringkasanTiket.textContent =
        tiketDitemukan;

    ringkasanDiskon.textContent =
        formatRupiah(totalDiskonDitemukan);

    ringkasanPendapatan.textContent =
        formatRupiah(pendapatanDitemukan);


    // Memperbarui total tabel.
    totalSubtotal.textContent =
        formatRupiah(subtotalDitemukan);

    totalDiskonMember.textContent =
        formatRupiah(diskonMemberDitemukan);

    totalDiskonTarget.textContent =
        formatRupiah(diskonTargetDitemukan);

    totalPendapatan.textContent =
        formatRupiah(pendapatanDitemukan);

    totalTiket.textContent =
        tiketDitemukan;


    // Memperbarui ringkasan cetak.
    printJumlahTransaksi.textContent =
        jumlahDitemukan;

    printTotalTiket.textContent =
        tiketDitemukan;

    printTotalDiskon.textContent =
        formatRupiah(totalDiskonDitemukan);

    printTotalPendapatan.textContent =
        formatRupiah(pendapatanDitemukan);


    // Memperbarui informasi jumlah data.
    jumlahData.textContent =
        "Menampilkan " +
        jumlahDitemukan +
        " dari " +
        semuaBarisLaporan.length +
        " transaksi.";


    if (kataKunci.length === 0) {

        infoPencarian.textContent =
            "Menampilkan seluruh transaksi pada periode laporan yang dipilih.";

    } else {

        infoPencarian.textContent =
            jumlahDitemukan +
            " transaksi ditemukan pada periode laporan ini.";

    }


    // Menampilkan pesan jika data tidak ditemukan.
    let barisKosong =
        document.getElementById("barisKosong");


    if (jumlahDitemukan === 0) {

        if (!barisKosong) {

            barisKosong =
                document.createElement("tr");

            barisKosong.id = "barisKosong";

            barisKosong.innerHTML = `
                <td colspan="10" class="empty-row">
                    Tidak ada transaksi yang ditemukan.
                </td>
            `;

            tabelLaporan
                .querySelector("tbody")
                .appendChild(barisKosong);

        }

        barisKosong.style.display = "";

    } else if (barisKosong) {

        barisKosong.style.display = "none";

    }

}


// =====================================================
// 5. MENJALANKAN PENCARIAN
// =====================================================

inputCariLaporan.addEventListener(
    "input",
    cariLaporanPenjualan
);

</script>
