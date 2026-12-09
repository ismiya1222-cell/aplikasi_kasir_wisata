<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);
include "koneksi.php";

// AMBIL DATA LAPORAN PENJUALAN
$query = mysqli_query($koneksi, "
    SELECT
        p.PenjualanID,
        p.TanggalPenjualan,
        p.TotalHarga,
        p.PelangganID,
        pl.NamaPelanggan
    FROM penjualan p
    LEFT JOIN pelanggan pl
        ON p.PelangganID = pl.PelangganID
    ORDER BY p.PenjualanID DESC
");

if (!$query) {
    die("Gagal mengambil laporan penjualan: " . mysqli_error($koneksi));
}

// HITUNG RINGKASAN LAPORAN
$totalTransaksi = mysqli_num_rows($query);
$totalPendapatan = 0;
$totalTiket = 0;

while ($r = mysqli_fetch_assoc($query)) {
    $totalPendapatan += (float)$r['TotalHarga'];
}

mysqli_data_seek($query, 0);

// HITUNG JUMLAH TIKET TERJUAL
$qTiket = mysqli_query($koneksi, "
    SELECT COALESCE(SUM(JumlahProduk), 0) AS TotalTiket
    FROM detailpenjualan
");

if ($qTiket) {
    $hasilTiket = mysqli_fetch_assoc($qTiket);
    $totalTiket = (int)$hasilTiket['TotalTiket'];
}
?>

<div class="container-fluid px-0">

    <h1 class="mt-4">Laporan Penjualan</h1>
    <p>Ringkasan transaksi dan pendapatan tiket wisata Kasir Wisata.</p>

    <!-- TABEL LAPORAN -->
    <div class="card mb-4">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>No.</th>
                            <th>ID Transaksi</th>
                            <th>Tanggal Penjualan</th>
                            <th>ID Wisatawan</th>
                            <th>Nama Wisatawan</th>
                            <th>Total Harga</th>
                        </tr>
                    </thead>

                    <tbody>
                    <?php
                    $no = 1;

                    if (mysqli_num_rows($query) > 0) {
                        while ($row = mysqli_fetch_assoc($query)) {
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td>
                                #<?= (int)$row['PenjualanID'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['TanggalPenjualan'] ?? '-') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['PelangganID'] !== null
                                        ? (string)$row['PelangganID']
                                        : '-'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['NamaPelanggan'] ?? 'Wisatawan tidak tercatat') ?>
                            </td>

                            <td>
                                Rp <?= number_format(
                                    (float)$row['TotalHarga'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>
                        </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="6" class="text-center">
                                Belum ada transaksi penjualan.
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>

                    <tfoot>
                        <tr>
                            <th colspan="5" class="text-end">
                                TOTAL PENDAPATAN
                            </th>
                            <th>
                                Rp <?= number_format(
                                    $totalPendapatan,
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </th>
                        </tr>
                    </tfoot>

                </table>
            </div>

            <button type="button"
                    class="btn btn-primary"
                    onclick="window.print()">
                <i class="fa-solid fa-print me-1"></i>
                Cetak Laporan
            </button>

        </div>
    </div>

</div>


