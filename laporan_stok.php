
<?php
/* LOGIKA FILE: mengambil data destinasi untuk laporan stok tiket. */
include "koneksi.php";

// AMBIL DATA DESTINASI WISATA.
$query = mysqli_query($koneksi, "
    SELECT ProdukID, NamaProduk, Jenis, Harga, Stok, Lokasi
    FROM produk
    ORDER BY ProdukID ASC
");

if (!$query) {
    die("Gagal mengambil data stok: " . mysqli_error($koneksi));
}

// SIMPAN DATA KE DALAM ARRAY.
$dataStok = [];

$totalDestinasi = 0;
$totalStok = 0;
$totalHabis = 0;
$totalMenipis = 0;
$totalTersedia = 0;

while ($row = mysqli_fetch_assoc($query)) {
    $stok = (int) $row['Stok'];

    if ($stok <= 0) {
        $status = 'Habis';
    } elseif ($stok <= 10) {
        $status = 'Menipis';
    } else {
        $status = 'Tersedia';
    }

    $row['Stok'] = $stok;
    $row['StatusStok'] = $status;

    $dataStok[] = $row;

    $totalDestinasi++;
    $totalStok += $stok;

    if ($status === 'Habis') {
        $totalHabis++;
    } elseif ($status === 'Menipis') {
        $totalMenipis++;
    } else {
        $totalTersedia++;
    }
}
?>

<style>
/* ===============================
   HALAMAN LAPORAN STOK
================================ */

.laporan-stok-page {
    color: #172b4d;
    padding-bottom: 25px;
}

.laporan-stok-page * {
    box-sizing: border-box;
}

.laporan-stok-page .page-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 25px;
}

.laporan-stok-page .heading-label {
    color: #1684c7;
    font-size: 11px;
    font-weight: 800;
    letter-spacing: 2px;
    text-transform: uppercase;
    margin-bottom: 7px;
}

.laporan-stok-page .page-title {
    color: #142b4a;
    font-size: 27px;
    font-weight: 800;
    margin: 0 0 7px;
}

.laporan-stok-page .page-description {
    color: #718096;
    font-size: 13px;
    margin: 0;
}

.laporan-stok-page .heading-icon {
    width: 55px;
    height: 55px;
    border-radius: 16px;
    background: #e8f4ff;
    color: #1684c7;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 23px;
}

/* KARTU RINGKASAN */

.laporan-stok-page .summary-grid {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 22px;
}

.laporan-stok-page .summary-card {
    background: #fff;
    border: 1px solid #e8edf4;
    border-radius: 13px;
    padding: 19px;
    box-shadow: 0 4px 15px rgba(25, 55, 90, 0.04);
    min-height: 115px;
}

.laporan-stok-page .summary-top {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 8px;
    margin-bottom: 12px;
}

.laporan-stok-page .summary-title {
    color: #718096;
    font-size: 12px;
    font-weight: 600;
}

.laporan-stok-page .summary-icon {
    width: 32px;
    height: 32px;
    border-radius: 9px;
    display: flex;
    align-items: center;
    justify-content: center;
    font-size: 14px;
}

.laporan-stok-page .summary-number {
    color: #172b4d;
    font-size: 25px;
    font-weight: 800;
    line-height: 1.2;
}

.laporan-stok-page .icon-blue {
    background: #e8f4ff;
    color: #1684c7;
}

.laporan-stok-page .icon-coral {
    background: #fff0ed;
    color: #e56b5d;
}

.laporan-stok-page .icon-orange {
    background: #fff5e6;
    color: #d99022;
}

.laporan-stok-page .icon-navy {
    background: #e9eef8;
    color: #344d78;
}

/* AREA TABEL */

.laporan-stok-page .report-panel {
    background: #fff;
    border: 1px solid #e8edf4;
    border-radius: 14px;
    box-shadow: 0 4px 18px rgba(25, 55, 90, 0.045);
    overflow: hidden;
}

.laporan-stok-page .panel-header {
    padding: 21px 22px;
    border-bottom: 1px solid #edf1f6;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
}

.laporan-stok-page .panel-title {
    color: #172b4d;
    font-size: 16px;
    font-weight: 800;
    margin: 0 0 5px;
}

.laporan-stok-page .panel-subtitle {
    color: #8492a6;
    font-size: 12px;
    margin: 0;
}

.laporan-stok-page .search-area {
    padding: 20px 22px 10px;
}

.laporan-stok-page .search-box {
    position: relative;
}

.laporan-stok-page .search-box i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #8b9bb0;
    font-size: 14px;
}

.laporan-stok-page .search-input {
    width: 100%;
    height: 43px;
    padding: 10px 14px 10px 40px;
    border: 1px solid #dfe6ef;
    border-radius: 9px;
    outline: none;
    color: #263b59;
    font-size: 13px;
    background: #fbfcfe;
    transition: .2s;
}

.laporan-stok-page .search-input:focus {
    border-color: #1684c7;
    box-shadow: 0 0 0 3px rgba(22, 132, 199, .10);
    background: #fff;
}

.laporan-stok-page .search-info {
    display: flex;
    justify-content: space-between;
    flex-wrap: wrap;
    gap: 8px;
    margin-top: 10px;
    color: #8492a6;
    font-size: 11px;
}

.laporan-stok-page .table-wrap {
    padding: 10px 22px 22px;
    overflow-x: auto;
}

.laporan-stok-page .stock-table {
    width: 100%;
    border-collapse: separate;
    border-spacing: 0;
    min-width: 850px;
    font-size: 12px;
}

.laporan-stok-page .stock-table thead th {
    background: #f1f6fb;
    color: #526681;
    font-weight: 800;
    font-size: 11px;
    padding: 14px 12px;
    border-top: 1px solid #e5edf5;
    border-bottom: 1px solid #e5edf5;
    text-align: left;
    white-space: nowrap;
}

.laporan-stok-page .stock-table thead th:first-child {
    border-radius: 8px 0 0 0;
}

.laporan-stok-page .stock-table thead th:last-child {
    border-radius: 0 8px 0 0;
}

.laporan-stok-page .stock-table tbody td {
    padding: 14px 12px;
    border-bottom: 1px solid #edf1f6;
    color: #52627a;
    vertical-align: middle;
}

.laporan-stok-page .stock-table tbody tr:hover {
    background: #f8fbff;
}

.laporan-stok-page .stock-table .id-cell {
    color: #1684c7;
    font-weight: 800;
}

.laporan-stok-page .stock-table .name-cell {
    color: #263b59;
    font-weight: 700;
}

.laporan-stok-page .stock-table .price-cell {
    color: #263b59;
    font-weight: 700;
    white-space: nowrap;
}

.laporan-stok-page .stock-table .stock-cell {
    color: #263b59;
    font-weight: 800;
}

.laporan-stok-page .status-badge {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 6px 10px;
    border-radius: 20px;
    font-size: 10px;
    font-weight: 800;
    white-space: nowrap;
}

.laporan-stok-page .status-habis {
    background: #fff0ed;
    color: #d85d50;
}

.laporan-stok-page .status-menipis {
    background: #fff5e6;
    color: #b87916;
}

.laporan-stok-page .status-tersedia {
    background: #e8f4ff;
    color: #1879b4;
}

.laporan-stok-page .empty-row {
    text-align: center;
    padding: 30px !important;
    color: #8492a6 !important;
}

.laporan-stok-page .panel-footer {
    border-top: 1px solid #edf1f6;
    padding: 17px 22px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 12px;
}

.laporan-stok-page .footer-note {
    color: #8492a6;
    font-size: 11px;
}

.laporan-stok-page .print-button {
    border: none;
    border-radius: 8px;
    background: #167fbd;
    color: #fff;
    padding: 10px 17px;
    font-size: 12px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.laporan-stok-page .print-button:hover {
    background: #12699e;
    transform: translateY(-1px);
}

/* RESPONSIVE */

@media (max-width: 900px) {
    .laporan-stok-page .summary-grid {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 520px) {
    .laporan-stok-page .page-title {
        font-size: 22px;
    }

    .laporan-stok-page .summary-grid {
        grid-template-columns: 1fr 1fr;
        gap: 9px;
    }

    .laporan-stok-page .summary-card {
        padding: 13px;
    }

    .laporan-stok-page .summary-number {
        font-size: 21px;
    }

    .laporan-stok-page .panel-header,
    .laporan-stok-page .search-area,
    .laporan-stok-page .table-wrap,
    .laporan-stok-page .panel-footer {
        padding-left: 13px;
        padding-right: 13px;
    }
}

/* CETAK LAPORAN */

@media print {
    @page {
        size: A4 landscape;
        margin: 12mm;
    }

    body * {
        visibility: hidden !important;
    }

    #areaCetakStok,
    #areaCetakStok * {
        visibility: visible !important;
    }

    #areaCetakStok {
        position: absolute !important;
        left: 0 !important;
        top: 0 !important;
        width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
        background: #fff !important;
    }

    .laporan-stok-page .no-print {
        display: none !important;
    }

    .laporan-stok-page .report-panel,
    .laporan-stok-page .summary-card {
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }

    .laporan-stok-page .stock-table {
        min-width: 0 !important;
        font-size: 10px !important;
    }

    .laporan-stok-page .stock-table th,
    .laporan-stok-page .stock-table td {
        padding: 8px !important;
    }

    .laporan-stok-page .page-title {
        font-size: 22px !important;
    }

    .laporan-stok-page .summary-grid {
        grid-template-columns: repeat(4, 1fr) !important;
    }

    .laporan-stok-page .summary-card {
        min-height: 0 !important;
        padding: 12px !important;
    }

    .laporan-stok-page .summary-number {
        font-size: 18px !important;
    }

    .laporan-stok-page .stock-table thead th {
        background: #eaf0f7 !important;
        color: #263b59 !important;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }

    .laporan-stok-page .status-badge {
        border: 1px solid #ccc;
        -webkit-print-color-adjust: exact;
        print-color-adjust: exact;
    }
}
</style>

<div class="laporan-stok-page" id="areaCetakStok">

    <!-- JUDUL HALAMAN -->
    <div class="page-heading">
        <div>
           
            <h1 class="page-title">Laporan Stok Tiket</h1>
            <p class="page-description">
                Pantau ketersediaan tiket seluruh destinasi wisata.
            </p>
        </div>

        <div class="heading-icon no-print">
            <i class="fa-solid fa-boxes-stacked"></i>
        </div>
    </div>

    <!-- RINGKASAN STOK -->
    <div class="summary-grid">

        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-title">Total Destinasi</span>
                <span class="summary-icon icon-blue">
                    <i class="fa-solid fa-map-location-dot"></i>
                </span>
            </div>
            <div class="summary-number">
                <?= number_format($totalDestinasi, 0, ',', '.') ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-title">Total Stok Tiket</span>
                <span class="summary-icon icon-navy">
                    <i class="fa-solid fa-ticket"></i>
                </span>
            </div>
            <div class="summary-number">
                <?= number_format($totalStok, 0, ',', '.') ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-title">Stok Menipis</span>
                <span class="summary-icon icon-orange">
                    <i class="fa-solid fa-triangle-exclamation"></i>
                </span>
            </div>
            <div class="summary-number">
                <?= number_format($totalMenipis, 0, ',', '.') ?>
            </div>
        </div>

        <div class="summary-card">
            <div class="summary-top">
                <span class="summary-title">Stok Habis</span>
                <span class="summary-icon icon-coral">
                    <i class="fa-solid fa-circle-xmark"></i>
                </span>
            </div>
            <div class="summary-number">
                <?= number_format($totalHabis, 0, ',', '.') ?>
            </div>
        </div>

    </div>

    <!-- TABEL LAPORAN -->
    <div class="report-panel">

        <div class="panel-header">
            <div>
                <h3 class="panel-title">Daftar Ketersediaan Tiket</h3>
                <p class="panel-subtitle">
                    Informasi stok berdasarkan data destinasi wisata.
                </p>
            </div>

            <div class="no-print">
                <span class="status-badge status-tersedia">
                    <i class="fa-solid fa-circle-check"></i>
                    <?= number_format($totalTersedia, 0, ',', '.') ?> Tersedia
                </span>
            </div>
        </div>

        <!-- PENCARIAN -->
        <div class="search-area no-print">

            <div class="search-box">
                <i class="fa-solid fa-magnifying-glass"></i>

                <input
                    type="text"
                    id="cariStok"
                    class="search-input"
                    placeholder="Cari ID, nama destinasi, jenis, harga, stok, lokasi, atau status..."
                    autocomplete="off"
                >
            </div>

            <div class="search-info">
                <span id="infoPencarianStok">
                    Masukkan kata kunci untuk mencari data stok tiket.
                </span>

                <span id="jumlahDataStok">
                    Menampilkan <?= count($dataStok) ?> data destinasi.
                </span>
            </div>

        </div>

        <!-- AREA TABEL -->
        <div class="table-wrap">

            <table class="stock-table" id="tabelStok">

                <thead>
                    <tr>
                        <th>No.</th>
                        <th>ID Destinasi</th>
                        <th>Nama Destinasi</th>
                        <th>Jenis Wisata</th>
                        <th>Harga Tiket</th>
                        <th>Stok Tiket</th>
                        <th>Lokasi</th>
                        <th>Status Stok</th>
                    </tr>
                </thead>

                <tbody>

                <?php if (count($dataStok) > 0): ?>

                    <?php $no = 1; ?>

                    <?php foreach ($dataStok as $row): ?>

                        <?php
                        $statusClass = 'status-tersedia';
                        $statusIcon = 'fa-circle-check';

                        if ($row['StatusStok'] === 'Habis') {
                            $statusClass = 'status-habis';
                            $statusIcon = 'fa-circle-xmark';
                        } elseif ($row['StatusStok'] === 'Menipis') {
                            $statusClass = 'status-menipis';
                            $statusIcon = 'fa-triangle-exclamation';
                        }
                        ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td class="id-cell">
                                <?= (int) $row['ProdukID'] ?>
                            </td>

                            <td class="name-cell">
                                <?= htmlspecialchars($row['NamaProduk']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['Jenis']) ?>
                            </td>

                            <td class="price-cell">
                                Rp <?= number_format(
                                    (float) $row['Harga'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>

                            <td class="stock-cell">
                                <?= number_format($row['Stok'], 0, ',', '.') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['Lokasi'] ?? '') ?>
                            </td>

                            <td>
                                <span class="status-badge <?= $statusClass ?>">
                                    <i class="fa-solid <?= $statusIcon ?>"></i>
                                    <?= htmlspecialchars($row['StatusStok']) ?>
                                </span>
                            </td>
                        </tr>

                    <?php endforeach; ?>

                <?php else: ?>

                    <tr>
                        <td colspan="8" class="empty-row">
                            Belum ada data destinasi wisata.
                        </td>
                    </tr>

                <?php endif; ?>

                </tbody>

            </table>

        </div>

        <!-- BAGIAN BAWAH -->
        <div class="panel-footer">

            <div class="footer-note">
                <i class="fa-solid fa-circle-info"></i>
                Data stok diambil langsung dari tabel produk.
            </div>

            <button
                type="button"
                class="print-button no-print"
                onclick="window.print()"
            >
                <i class="fa-solid fa-print"></i>
                Cetak Laporan
            </button>

        </div>

    </div>

</div>

<!-- JAVASCRIPT PENCARIAN -->
<script>
(function () {

    // Ambil elemen pencarian dan tabel.
    const inputCariStok = document.getElementById("cariStok");
    const tabelStok = document.getElementById("tabelStok");
    const infoPencarianStok = document.getElementById("infoPencarianStok");
    const jumlahDataStok = document.getElementById("jumlahDataStok");

    if (!inputCariStok || !tabelStok) {
        return;
    }

    // Ambil semua baris data.
    const semuaBarisStok = Array.from(
        tabelStok.querySelectorAll("tbody tr")
    ).filter(baris => baris.cells.length === 8);

    // Fungsi pencarian stok.
    function cariLaporanStok() {

        const kataKunci = inputCariStok.value
            .toLowerCase()
            .trim()
            .split(/\s+/)
            .filter(kata => kata !== "");

        let jumlahDitemukan = 0;

        // Periksa setiap baris tabel.
        semuaBarisStok.forEach(baris => {

            const isiBaris = baris.textContent.toLowerCase();

            // Semua kata pencarian harus ditemukan.
            const cocok = kataKunci.every(kata =>
                isiBaris.includes(kata)
            );

            baris.style.display = cocok ? "" : "none";

            if (cocok) {
                jumlahDitemukan++;
            }
        });

        // Perbarui informasi hasil pencarian.
        if (kataKunci.length === 0) {

            infoPencarianStok.textContent =
                "Masukkan kata kunci untuk mencari data stok tiket.";

            jumlahDataStok.textContent =
                "Menampilkan seluruh " +
                semuaBarisStok.length +
                " data destinasi.";

        } else {

            infoPencarianStok.textContent =
                jumlahDitemukan + " destinasi ditemukan.";

            jumlahDataStok.textContent =
                "Menampilkan " +
                jumlahDitemukan +
                " dari " +
                semuaBarisStok.length +
                " data destinasi.";
        }
    }

    // Jalankan pencarian saat pengguna mengetik.
    inputCariStok.addEventListener("input", cariLaporanStok);

})();
</script>


<style>
/* ==================================================
   DESAIN BARU LAPORAN STOK - NAVY & TEAL
   Perubahan hanya tampilan, logika PHP/JS tetap.
================================================== */
.laporan-stok-page {
    color: #17324d;
    padding: 4px 0 28px;
}
.laporan-stok-page .page-heading {
    background: linear-gradient(110deg, #102a43 0%, #176b87 58%, #2296a6 100%);
    border-radius: 16px;
    padding: 25px 28px;
    min-height: 104px;
    margin-bottom: 22px;
    box-shadow: 0 9px 22px rgba(16, 42, 67, .14);
}
.laporan-stok-page .page-title {
    color: #fff;
    font-size: 25px;
    font-weight: 800;
    margin: 0 0 7px;
    letter-spacing: -.4px;
}
.laporan-stok-page .page-description {
    color: rgba(255,255,255,.82);
    font-size: 12px;
}
.laporan-stok-page .heading-icon {
    width: 52px;
    height: 52px;
    border-radius: 14px;
    color: #fff;
    background: rgba(255,255,255,.15);
    border: 1px solid rgba(255,255,255,.22);
}
.laporan-stok-page .summary-grid {
    gap: 15px;
    margin-bottom: 22px;
}
.laporan-stok-page .summary-card {
    border: 1px solid #e1eaf1;
    border-top: 3px solid #1b9aaa;
    border-radius: 14px;
    padding: 19px 20px;
    min-height: 112px;
    box-shadow: 0 6px 17px rgba(16,42,67,.055);
    transition: transform .2s, box-shadow .2s;
}
.laporan-stok-page .summary-card:nth-child(2) { border-top-color: #3979c9; }
.laporan-stok-page .summary-card:nth-child(3) { border-top-color: #e5a23b; }
.laporan-stok-page .summary-card:nth-child(4) { border-top-color: #dc6b62; }
.laporan-stok-page .summary-title {
    color: #71869c;
    font-size: 11px;
    font-weight: 600;
}
.laporan-stok-page .summary-number {
    color: #153653;
    font-size: 25px;
    font-weight: 800;
}
.laporan-stok-page .summary-icon {
    border-radius: 10px;
}
.laporan-stok-page .icon-blue { background: #e5f5f8; color: #16899a; }
.laporan-stok-page .icon-navy { background: #e8effb; color: #3979c9; }
.laporan-stok-page .icon-orange { background: #fff3df; color: #c98720; }
.laporan-stok-page .icon-coral { background: #fff0ed; color: #d7655b; }
.laporan-stok-page .report-panel {
    border: 1px solid #e1eaf1;
    border-radius: 15px;
    box-shadow: 0 7px 22px rgba(16,42,67,.06);
}
.laporan-stok-page .panel-header {
    padding: 21px 23px;
    background: linear-gradient(180deg, #fff 0%, #f8fbfd 100%);
    border-bottom: 1px solid #e7eef4;
}
.laporan-stok-page .panel-title {
    color: #173b59;
    font-size: 16px;
    font-weight: 800;
}
.laporan-stok-page .panel-subtitle { color: #8294a7; }
.laporan-stok-page .search-area { padding: 19px 23px 10px; }
.laporan-stok-page .search-input {
    border: 1px solid #d8e4ed;
    border-radius: 10px;
    background: #f8fbfd;
}
.laporan-stok-page .search-input:focus {
    border-color: #2296a6;
    box-shadow: 0 0 0 3px rgba(34,150,166,.12);
}
.laporan-stok-page .table-wrap { padding: 10px 23px 22px; }
.laporan-stok-page .stock-table thead th {
    background: #eaf3f8;
    color: #36556f;
    border-color: #dce8ef;
    font-size: 11px;
}
.laporan-stok-page .stock-table tbody td {
    color: #5b6f82;
    border-bottom-color: #edf2f6;
}
.laporan-stok-page .stock-table tbody tr:hover { background: #f3fafb; }
.laporan-stok-page .stock-table .id-cell { color: #16899a; }
.laporan-stok-page .stock-table .name-cell,
.laporan-stok-page .stock-table .price-cell,
.laporan-stok-page .stock-table .stock-cell { color: #25445f; }
.laporan-stok-page .status-tersedia { background: #e4f5f7; color: #117e8c; }
.laporan-stok-page .status-menipis { background: #fff3df; color: #ad741b; }
.laporan-stok-page .status-habis { background: #fff0ed; color: #c9574d; }
.laporan-stok-page .panel-footer {
    background: #f8fbfd;
    border-top: 1px solid #e7eef4;
}
.laporan-stok-page .print-button {
    background: linear-gradient(110deg, #176b87, #2296a6);
    border-radius: 9px;
    padding: 11px 18px;
    box-shadow: 0 4px 10px rgba(23,107,135,.16);
}
.laporan-stok-page .print-button:hover {
    background: #145c75;
    transform: translateY(-1px);
}
@media (max-width: 520px) {
    .laporan-stok-page .page-heading { padding: 20px; }
    .laporan-stok-page .page-title { font-size: 22px; }
}
@media print {
    .laporan-stok-page .page-heading {
        background: #fff !important;
        box-shadow: none !important;
        border: 1px solid #ddd !important;
    }
    .laporan-stok-page .page-title,
    .laporan-stok-page .page-description { color: #222 !important; }
    .laporan-stok-page .heading-icon { display: none !important; }
}
</style>
