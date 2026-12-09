
<?php
/* ==========================================
   HALAMAN STRUK KASIR WISATA
   Menampilkan daftar transaksi dan detail nota.
========================================== */

include_once "koneksi.php";
date_default_timezone_set('Asia/Jakarta');

$penjualanID = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// Format Rupiah.
if (!function_exists('rupiah_struk')) {
    function rupiah_struk($angka) {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

// Mengamankan teks sebelum ditampilkan.
if (!function_exists('aman_struk')) {
    function aman_struk($teks) {
        return htmlspecialchars((string) ($teks ?? '-'), ENT_QUOTES, 'UTF-8');
    }
}


/* ==========================================
   1. DAFTAR TRANSAKSI
========================================== */

if ($penjualanID <= 0) {

    $query = mysqli_query($koneksi, "
        SELECT
            p.PenjualanID,
            p.TanggalPenjualan,
            p.TotalHarga,
            pl.NamaPelanggan,
            u.Username AS NamaPetugas
        FROM penjualan p
        LEFT JOIN pelanggan pl
            ON p.PelangganID = pl.PelangganID
        LEFT JOIN `user` u
            ON p.UserID = u.UserID
        ORDER BY p.PenjualanID DESC
    ");

    if (!$query) {
        echo '<div class="alert alert-danger">
            Gagal mengambil data transaksi:
            ' . aman_struk(mysqli_error($koneksi)) . '
        </div>';
        return;
    }

    $dataTransaksi = [];

    while ($row = mysqli_fetch_assoc($query)) {
        $dataTransaksi[] = $row;
    }

    $jumlahTransaksi = count($dataTransaksi);
?>

<style>
.struk-page {
    color: #172b4d;
    padding-bottom: 25px;
}
.struk-page * {
    box-sizing: border-box;
}
.struk-page .page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 15px;
    margin-bottom: 24px;
    padding: 25px 28px;
    border-radius: 16px;
    background: linear-gradient(115deg, #102a43, #176b87 58%, #2296a6);
    box-shadow: 0 8px 22px rgba(16,42,67,.14);
}
.struk-page .page-title {
    color: #fff;
    font-size: 27px;
    font-weight: 800;
    margin: 0 0 7px;
}
.struk-page .page-description {
    color: rgba(255,255,255,.82);
    font-size: 13px;
    margin: 0;
}
.struk-page .heading-label {
    color: #bcecf0;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 7px;
}
.struk-page .heading-icon {
    width: 55px;
    height: 55px;
    border-radius: 16px;
    background: rgba(255,255,255,.14);
    border: 1px solid rgba(255,255,255,.25);
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}
.struk-page .summary-card,
.struk-page .report-panel {
    background: #fff;
    border: 1px solid #dce8ef;
    border-radius: 14px;
    box-shadow: 0 7px 20px rgba(16,42,67,.06);
}
.struk-page .summary-card {
    border-top: 3px solid #18a0ad;
    padding: 18px 20px;
    margin-bottom: 20px;
}
.struk-page .summary-label {
    color: #718096;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 8px;
}
.struk-page .summary-number {
    color: #172b4d;
    font-size: 25px;
    font-weight: 800;
}
.struk-page .summary-icon {
    width: 38px;
    height: 38px;
    border-radius: 10px;
    background: #e2f5f6;
    color: #087f88;
    display: flex;
    align-items: center;
    justify-content: center;
}
.struk-page .report-panel {
    overflow: hidden;
}
.struk-page .panel-header {
    padding: 21px 22px;
    border-bottom: 1px solid #dce8ef;
    border-left: 4px solid #168b9a;
    background: linear-gradient(90deg, #f0f7fa, #fff);
}
.struk-page .panel-title {
    color: #102f4b;
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 5px;
}
.struk-page .panel-subtitle {
    color: #8492a6;
    font-size: 12px;
    margin: 0;
}
.struk-page .search-area {
    padding: 20px 22px 10px;
}
.struk-page .search-box {
    position: relative;
}
.struk-page .search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #8b9bb0;
}
.struk-page .search-input {
    width: 100%;
    height: 43px;
    padding: 10px 14px 10px 40px;
    border: 1px solid #dfe6ef;
    border-radius: 9px;
    outline: none;
    color: #263b59;
    font-size: 13px;
    background: #fbfcfe;
}
.struk-page .search-input:focus {
    border-color: #168b9a;
    box-shadow: 0 0 0 3px rgba(22,139,154,.12);
    background: #fff;
}
.struk-page .search-info {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
    color: #8492a6;
    font-size: 11px;
}
.struk-page .table-wrap {
    padding: 10px 22px 22px;
    overflow-x: auto;
}
.struk-page .struk-table {
    width: 100%;
    min-width: 850px;
    border-collapse: separate;
    border-spacing: 0;
    font-size: 12px;
}
.struk-page .struk-table thead th {
    background: #eaf3f7;
    color: #244b65;
    font-size: 11px;
    font-weight: 800;
    padding: 14px 12px;
    border-top: 1px solid #d8e6ed;
    border-bottom: 1px solid #d8e6ed;
    text-align: left;
    white-space: nowrap;
}
.struk-page .struk-table tbody td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf1f6;
    color: #52627a;
    vertical-align: middle;
}
.struk-page .struk-table tbody tr:hover {
    background: #f8fbff;
}
.struk-page .transaction-id {
    color: #087f88;
    font-weight: 800;
}
.struk-page .customer-name {
    color: #263b59;
    font-weight: 700;
}
.struk-page .total-price {
    color: #263b59;
    font-weight: 800;
    white-space: nowrap;
}
.struk-page .view-button {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
    padding: 8px 12px;
    border-radius: 8px;
    background: linear-gradient(110deg, #176b87, #2296a6);
    color: #fff;
    text-decoration: none;
    font-size: 11px;
    font-weight: 700;
    white-space: nowrap;
}
.struk-page .view-button:hover {
    background: #12566d;
    color: #fff;
}
.struk-page .empty-row {
    text-align: center;
    padding: 30px !important;
    color: #8492a6 !important;
}
.struk-page .panel-footer {
    border-top: 1px solid #edf1f6;
    padding: 16px 22px;
    background: #f6fafc;
    color: #607b8d;
    font-size: 11px;
}
@media (max-width: 520px) {
    .struk-page .page-heading {
        padding: 20px 17px;
    }
    .struk-page .page-title {
        font-size: 22px;
    }
    .struk-page .search-area,
    .struk-page .table-wrap,
    .struk-page .panel-header {
        padding-left: 13px;
        padding-right: 13px;
    }
}
</style>

<div class="struk-page">

    <div class="page-heading">
        <div>
            <div class="heading-label">DATA TRANSAKSI</div>
            <h1 class="page-title">Data Struk Tiket</h1>
            <p class="page-description">
                Pilih transaksi untuk melihat dan mencetak bukti pembelian tiket.
            </p>
        </div>

        <div class="heading-icon">
            <i class="fa-solid fa-receipt"></i>
        </div>
    </div>

    <div class="summary-card">
        <div class="d-flex justify-content-between align-items-center">
            <div>
                <div class="summary-label">Total Transaksi</div>
                <div class="summary-number">
                    <?= number_format($jumlahTransaksi, 0, ',', '.') ?>
                </div>
            </div>
            <div class="summary-icon">
                <i class="fa-solid fa-file-invoice"></i>
            </div>
        </div>
    </div>

    <div class="report-panel">

        <div class="panel-header">
            <h3 class="panel-title">Riwayat Struk Transaksi</h3>
            <p class="panel-subtitle">
                Daftar seluruh transaksi yang dapat dilihat kembali.
            </p>
        </div>

        <div class="search-area">
            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>
                <input
                    type="text"
                    id="cariStruk"
                    class="search-input"
                    placeholder="Cari nomor transaksi, tanggal, wisatawan, petugas, atau total..."
                    autocomplete="off"
                >
            </div>

            <div class="search-info">
                <span id="infoCariStruk">
                    Masukkan kata kunci untuk mencari transaksi.
                </span>
                <span id="jumlahStruk">
                    Menampilkan seluruh <?= $jumlahTransaksi ?> transaksi.
                </span>
            </div>
        </div>

        <div class="table-wrap">
            <table class="struk-table" id="tabelStruk">
                <thead>
                    <tr>
                        <th>No.</th>
                        <th>Nomor Transaksi</th>
                        <th>Tanggal</th>
                        <th>Nama Wisatawan</th>
                        <th>Petugas Kasir</th>
                        <th>Total</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>
                <?php if ($jumlahTransaksi > 0): ?>
                    <?php $no = 1; ?>

                    <?php foreach ($dataTransaksi as $row): ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td class="transaction-id">
                                JN-<?= str_pad(
                                    (string) $row['PenjualanID'],
                                    6,
                                    '0',
                                    STR_PAD_LEFT
                                ) ?>
                            </td>

                            <td>
                                <?= aman_struk($row['TanggalPenjualan']) ?>
                            </td>

                            <td class="customer-name">
                                <?= aman_struk($row['NamaPelanggan'] ?? 'Wisatawan') ?>
                            </td>

                            <td>
                                <?= aman_struk($row['NamaPetugas'] ?? 'Tidak tersedia') ?>
                            </td>

                            <td class="total-price">
                                <?= rupiah_struk($row['TotalHarga']) ?>
                            </td>

                            <td>
                                <a
                                    class="view-button"
                                    href="index.php?page=struk&amp;id=<?= (int) $row['PenjualanID'] ?>"
                                >
                                    <i class="fa-solid fa-eye"></i>
                                    Lihat Struk
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>

                <?php else: ?>
                    <tr>
                        <td colspan="7" class="empty-row">
                            <i class="fa-solid fa-receipt mb-2"></i>
                            <br>
                            Belum ada transaksi penjualan.
                        </td>
                    </tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>

        <div class="panel-footer">
            <i class="fa-solid fa-circle-info"></i>
            Pilih tombol Lihat Struk untuk membuka detail nota transaksi.
        </div>

    </div>
</div>

<script>
(function () {
    const cariStruk = document.getElementById("cariStruk");
    const tabelStruk = document.getElementById("tabelStruk");
    const infoCariStruk = document.getElementById("infoCariStruk");
    const jumlahStruk = document.getElementById("jumlahStruk");

    if (!cariStruk || !tabelStruk) return;

    const semuaStruk = Array.from(
        tabelStruk.querySelectorAll("tbody tr")
    ).filter(baris => baris.cells.length === 7);

    function cariDataStruk() {
        const kataKunci = cariStruk.value
            .toLowerCase()
            .trim()
            .split(/\s+/)
            .filter(kata => kata !== "");

        let ditemukan = 0;

        semuaStruk.forEach(baris => {
            const isiBaris = baris.textContent.toLowerCase();

            const cocok = kataKunci.every(kata =>
                isiBaris.includes(kata)
            );

            baris.style.display = cocok ? "" : "none";

            if (cocok) ditemukan++;
        });

        if (kataKunci.length === 0) {
            infoCariStruk.textContent =
                "Masukkan kata kunci untuk mencari transaksi.";

            jumlahStruk.textContent =
                "Menampilkan seluruh " + semuaStruk.length + " transaksi.";
        } else {
            infoCariStruk.textContent =
                ditemukan + " transaksi ditemukan.";

            jumlahStruk.textContent =
                "Menampilkan " + ditemukan +
                " dari " + semuaStruk.length + " transaksi.";
        }
    }

    cariStruk.addEventListener("input", cariDataStruk);
})();
</script>

<?php
    return;
}


/* ==========================================
   2. AMBIL DATA TRANSAKSI DAN PETUGAS
========================================== */

$stmt = mysqli_prepare($koneksi, "
    SELECT
        p.PenjualanID,
        p.TanggalPenjualan,
        p.Subtotal,
        p.DiskonMember,
        p.DiskonTarget,
        p.TotalHarga,
        p.PelangganID,
        p.MetodePembayaran,
        p.UserID,

        pl.NamaPelanggan,
        pl.Alamat,
        pl.NomorTelepon,
        pl.StatusMember,

        u.NamaUser AS ShiftPetugas,
        u.Username AS NamaPetugas

    FROM penjualan p

    LEFT JOIN pelanggan pl
        ON p.PelangganID = pl.PelangganID

    LEFT JOIN `user` u
        ON p.UserID = u.UserID

    WHERE p.PenjualanID = ?
");

if (!$stmt) {
    echo '<div class="alert alert-danger">
        Gagal menyiapkan data transaksi:
        ' . aman_struk(mysqli_error($koneksi)) . '
    </div>';
    return;
}

mysqli_stmt_bind_param($stmt, "i", $penjualanID);
mysqli_stmt_execute($stmt);

$hasilTransaksi = mysqli_stmt_get_result($stmt);
$transaksi = mysqli_fetch_assoc($hasilTransaksi);

mysqli_stmt_close($stmt);


// Periksa apakah transaksi ditemukan.
if (!$transaksi) {
    echo '<div class="alert alert-warning">
        Transaksi tidak ditemukan.
        <a href="index.php?page=struk">Kembali ke daftar struk</a>
    </div>';
    return;
}


/* ==========================================
   3. STATUS MEMBER DAN NAMA PETUGAS
========================================== */

$statusMember = $transaksi['StatusMember'] ?? 'Umum';
$isMember = (strtolower($statusMember) === 'member');

// Nama asli petugas diambil dari Username.
$namaPetugas = !empty($transaksi['NamaPetugas'])
    ? $transaksi['NamaPetugas']
    : 'Tidak tersedia';

// NamaUser berisi nama shift petugas.
$shiftPetugas = !empty($transaksi['ShiftPetugas'])
    ? $transaksi['ShiftPetugas']
    : 'Tidak tersedia';


/* ==========================================
   4. AMBIL DETAIL TIKET
========================================== */

$stmt = mysqli_prepare($koneksi, "
    SELECT
        d.JumlahProduk,
        d.HargaSatuan,
        d.Subtotal,
        pr.NamaProduk,
        pr.Jenis,
        pr.Lokasi

    FROM detailpenjualan d

    LEFT JOIN produk pr
        ON d.ProdukID = pr.ProdukID

    WHERE d.PenjualanID = ?

    ORDER BY d.DetailID ASC
");

if (!$stmt) {
    echo '<div class="alert alert-danger">
        Gagal mengambil detail tiket:
        ' . aman_struk(mysqli_error($koneksi)) . '
    </div>';
    return;
}

mysqli_stmt_bind_param($stmt, "i", $penjualanID);
mysqli_stmt_execute($stmt);

$detail = mysqli_stmt_get_result($stmt);

$totalTiket = 0;
$items = [];

while ($item = mysqli_fetch_assoc($detail)) {
    $totalTiket += (int) $item['JumlahProduk'];
    $items[] = $item;
}

mysqli_stmt_close($stmt);


/* ==========================================
   5. FORMAT TANGGAL DAN NOMOR TRANSAKSI
========================================== */

$tanggal = !empty($transaksi['TanggalPenjualan'])
    ? date('d/m/Y H:i', strtotime($transaksi['TanggalPenjualan']))
    : '-';

$nomorTransaksi = 'JN-' . str_pad(
    (string) $transaksi['PenjualanID'],
    6,
    '0',
    STR_PAD_LEFT
);

// Ambil nominal diskon dari database.
$subtotal = (float) $transaksi['Subtotal'];
$diskonMember = (float) $transaksi['DiskonMember'];
$diskonTarget = (float) $transaksi['DiskonTarget'];
$totalHarga = (float) $transaksi['TotalHarga'];

?>

<style>
.struk-detail-page {
    color: #172b4d;
    padding-bottom: 25px;
}
.struk-detail-page .detail-heading {
    margin-bottom: 22px;
    padding: 24px 26px;
    border-radius: 16px;
    background: linear-gradient(115deg, #102a43, #176b87 58%, #2296a6);
    box-shadow: 0 8px 22px rgba(16,42,67,.14);
}
.struk-detail-page .heading-label {
    color: #bcecf0;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    margin-bottom: 7px;
}
.struk-detail-page .page-title {
    color: #fff;
    font-size: 25px;
    font-weight: 800;
    margin: 0 0 7px;
}
.struk-detail-page .page-description {
    color: rgba(255,255,255,.82);
    font-size: 13px;
    margin: 0;
}
.struk-detail-page .action-button {
    display: inline-flex;
    align-items: center;
    gap: 7px;
    border: 1px solid rgba(255,255,255,.28);
    border-radius: 8px;
    padding: 10px 15px;
    background: rgba(255,255,255,.15);
    color: #fff;
    font-size: 12px;
    font-weight: 700;
    text-decoration: none;
    cursor: pointer;
}
.struk-detail-page .action-button:hover {
    background: rgba(255,255,255,.25);
    color: #fff;
}
.receipt-paper {
    width: 100%;
    max-width: 340px;
    margin: 0 auto;
    padding: 22px 20px;
    background: #fff;
    color: #000;
    border: 1px solid #dee2e6;
    font-family: Arial, sans-serif;
    font-size: 12px;
    box-shadow: 0 5px 20px rgba(25,55,90,.07);
}
.receipt-paper h2 {
    font-size: 17px;
    font-weight: bold;
    margin-bottom: 4px;
    color: #087f78;
}
.receipt-line {
    border-top: 1px dashed #000;
    margin: 12px 0;
}
.receipt-row {
    display: flex;
    justify-content: space-between;
    gap: 12px;
    margin: 5px 0;
}
.receipt-row span:last-child {
    text-align: right;
}
.receipt-item {
    padding: 8px 0;
    border-bottom: 1px dashed #aaa;
}
.receipt-item-name {
    font-weight: bold;
    margin-bottom: 3px;
}
.receipt-status {
    color: #087f78;
    font-weight: bold;
}
.receipt-discount {
    color: #087f78;
}
.receipt-total {
    font-size: 13px;
    font-weight: bold;
    color: #087f78;
}
.receipt-small {
    font-size: 10px;
    color: #555;
}
@media print {
    @page {
        size: 80mm auto;
        margin: 5mm;
    }
    body {
        background: #fff !important;
    }
    body * {
        visibility: hidden !important;
    }
    .receipt-paper,
    .receipt-paper * {
        visibility: visible !important;
    }
    .receipt-paper {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 70mm !important;
        max-width: 70mm !important;
        margin: 0 !important;
        padding: 0 !important;
        border: 0 !important;
        box-shadow: none !important;
    }
    .receipt-actions {
        display: none !important;
    }
}
@media (max-width: 520px) {
    .struk-detail-page .detail-heading {
        padding: 19px 16px;
    }
}
</style>

<div class="struk-detail-page">

    <!-- JUDUL DAN TOMBOL -->
    <div class="detail-heading receipt-actions">
        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>
                <div class="heading-label">BUKTI PEMBAYARAN</div>
                <h1 class="page-title">Detail Struk Tiket</h1>
                <p class="page-description">
                    Bukti transaksi penjualan tiket wisata.
                </p>
            </div>

            <div class="d-flex gap-2 flex-wrap">
                <a href="index.php?page=struk" class="action-button">
                    <i class="fa-solid fa-arrow-left"></i>
                    Kembali
                </a>

                <button
                    type="button"
                    class="action-button"
                    onclick="window.print()"
                >
                    <i class="fa-solid fa-print"></i>
                    Cetak Struk
                </button>
            </div>

        </div>
    </div>


    <!-- ISI NOTA -->
    <div class="receipt-paper">

        <div class="text-center">
            <h2>KASIR WISATA</h2>
            <div>BUKTI PEMBELIAN TIKET WISATA</div>
        </div>

        <div class="receipt-line"></div>

        <div class="receipt-row">
            <span>No. Transaksi</span>
            <strong><?= aman_struk($nomorTransaksi) ?></strong>
        </div>

        <div class="receipt-row">
            <span>Tanggal</span>
            <span><?= aman_struk($tanggal) ?></span>
        </div>

        <div class="receipt-row">
            <span>Wisatawan</span>
            <span><?= aman_struk($transaksi['NamaPelanggan'] ?? 'Wisatawan') ?></span>
        </div>

        <div class="receipt-row">
            <span>Status</span>
            <strong class="receipt-status">
                <?= aman_struk($statusMember) ?>
            </strong>
        </div>

        <?php if (!empty($transaksi['NomorTelepon'])): ?>
            <div class="receipt-row">
                <span>No. HP</span>
                <span><?= aman_struk($transaksi['NomorTelepon']) ?></span>
            </div>
        <?php endif; ?>

        <div class="receipt-line"></div>

        <strong>RINCIAN TIKET</strong>

        <?php if (count($items) > 0): ?>

            <?php foreach ($items as $item): ?>
                <div class="receipt-item">

                    <div class="receipt-item-name">
                        <?= aman_struk($item['NamaProduk'] ?? 'Destinasi Wisata') ?>
                    </div>

                    <div>
                        <?= aman_struk($item['Jenis'] ?? 'Wisata') ?>

                        <?php if (!empty($item['Lokasi'])): ?>
                            - <?= aman_struk($item['Lokasi']) ?>
                        <?php endif; ?>
                    </div>

                    <div class="receipt-row">
                        <span>
                            <?= (int) $item['JumlahProduk'] ?>
                            x <?= rupiah_struk($item['HargaSatuan']) ?>
                        </span>

                        <strong>
                            <?= rupiah_struk($item['Subtotal']) ?>
                        </strong>
                    </div>

                </div>
            <?php endforeach; ?>

        <?php else: ?>

            <div class="my-2">
                Belum ada detail tiket.
            </div>

        <?php endif; ?>


        <div class="receipt-line"></div>

        <div class="receipt-row">
            <span>Total Tiket</span>
            <strong><?= $totalTiket ?></strong>
        </div>

        <!-- RINCIAN PEMBAYARAN -->
        <div class="receipt-line"></div>

        <div class="receipt-row">
            <span>Subtotal</span>
            <span><?= rupiah_struk($subtotal) ?></span>
        </div>

        <div class="receipt-row receipt-discount">
            <span>Diskon Member (10%)</span>
            <strong>
                - <?= rupiah_struk($diskonMember) ?>
            </strong>
        </div>

        <div class="receipt-row receipt-discount">
            <span>Diskon Target</span>
            <strong>
                - <?= rupiah_struk($diskonTarget) ?>
            </strong>
        </div>

        <div class="receipt-line"></div>

        <div class="receipt-row receipt-total">
            <span>TOTAL HARGA</span>
            <span><?= rupiah_struk($totalHarga) ?></span>
        </div>

        <?php if (!empty($transaksi['MetodePembayaran'])): ?>
            <div class="receipt-row">
                <span>Metode Bayar</span>
                <span><?= aman_struk($transaksi['MetodePembayaran']) ?></span>
            </div>
        <?php endif; ?>

        <!-- PETUGAS KASIR -->
        <div class="receipt-line"></div>

        <div class="receipt-row">
            <span>Petugas Kasir</span>
            <strong><?= aman_struk($namaPetugas) ?></strong>
        </div>

        <div class="receipt-row receipt-small">
            <span>Shift</span>
            <span><?= aman_struk($shiftPetugas) ?></span>
        </div>

        <div class="receipt-line"></div>

        <div class="text-center">
            <strong>TERIMA KASIH</strong>
            <br>
            Selamat menikmati perjalanan Anda.
        </div>

    </div>

</div>
