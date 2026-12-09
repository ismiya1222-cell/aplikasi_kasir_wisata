<?php
/* LOGIKA STRUK: menampilkan daftar transaksi atau nota untuk satu transaksi. */
include_once "koneksi.php";

$penjualanID = isset($_GET['id']) ? (int) $_GET['id'] : 0;

// FORMAT RUPIAH: mengubah angka menjadi format mata uang Indonesia.
if (!function_exists('rupiah_struk')) {
    function rupiah_struk($angka) {
        return 'Rp ' . number_format((float) $angka, 0, ',', '.');
    }
}

// JIKA ID TIDAK ADA: tampilkan daftar transaksi yang bisa dipilih untuk dicetak.
if ($penjualanID <= 0) {
    $query = mysqli_query($koneksi, "
        SELECT p.PenjualanID, p.TanggalPenjualan, p.TotalHarga,
               pl.NamaPelanggan
        FROM penjualan p
        LEFT JOIN pelanggan pl ON p.PelangganID = pl.PelangganID
        ORDER BY p.PenjualanID DESC
    ");

    if (!$query) {
        echo '<div class="alert alert-danger">Gagal mengambil data transaksi: ' . htmlspecialchars(mysqli_error($koneksi)) . '</div>';
        return;
    }
    ?>
    <div class="container-fluid px-0">
        <h1 class="h3 mb-1">Struk Tiket</h1>
        <p class="text-secondary mb-4">Pilih transaksi untuk melihat dan mencetak struk.</p>

        <div class="card">
            <div class="card-body">
                <div class="table-responsive">
                    <table class="table table-bordered table-striped align-middle mb-0">
                        <thead class="table-dark">
                            <tr>
                                <th>No.</th>
                                <th>Nomor Transaksi</th>
                                <th>Tanggal</th>
                                <th>Nama Wisatawan</th>
                                <th>Total</th>
                                <th>Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                        <?php if (mysqli_num_rows($query) > 0) { ?>
                            <?php $no = 1; ?>
                            <?php while ($row = mysqli_fetch_assoc($query)) { ?>
                                <tr>
                                    <td><?= $no++; ?></td>
                                    <td>JN-<?= str_pad((string) $row['PenjualanID'], 6, '0', STR_PAD_LEFT); ?></td>
                                    <td><?= htmlspecialchars($row['TanggalPenjualan'] ?? '-'); ?></td>
                                    <td><?= htmlspecialchars($row['NamaPelanggan'] ?? 'Wisatawan'); ?></td>
                                    <td><?= rupiah_struk($row['TotalHarga']); ?></td>
                                    <td>
                                        <a class="btn btn-primary btn-sm" href="index.php?page=struk&amp;id=<?= (int) $row['PenjualanID']; ?>">Lihat Struk</a>
                                    </td>
                                </tr>
                            <?php } ?>
                        <?php } else { ?>
                            <tr><td colspan="6" class="text-center">Belum ada transaksi penjualan.</td></tr>
                        <?php } ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
    <?php
    return;
}

// AMBIL DATA UTAMA: mengambil informasi transaksi dan wisatawan terkait.
$stmt = mysqli_prepare($koneksi, "
    SELECT p.PenjualanID, p.TanggalPenjualan, p.TotalHarga,
           p.PelangganID, p.MetodePembayaran,
           pl.NamaPelanggan, pl.Alamat, pl.NomorTelepon
    FROM penjualan p
    LEFT JOIN pelanggan pl ON p.PelangganID = pl.PelangganID
    WHERE p.PenjualanID = ?
");
mysqli_stmt_bind_param($stmt, "i", $penjualanID);
mysqli_stmt_execute($stmt);
$transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
mysqli_stmt_close($stmt);

if (!$transaksi) {
    echo '<div class="alert alert-warning">Transaksi tidak ditemukan. <a href="index.php?page=struk">Kembali ke daftar struk</a></div>';
    return;
}

// AMBIL DETAIL: mengambil semua destinasi dan jumlah tiket pada transaksi tersebut.
$stmt = mysqli_prepare($koneksi, "
    SELECT d.JumlahProduk, d.HargaSatuan, d.Subtotal,
           pr.NamaProduk, pr.Jenis, pr.Lokasi
    FROM detailpenjualan d
    LEFT JOIN produk pr ON d.ProdukID = pr.ProdukID
    WHERE d.PenjualanID = ?
    ORDER BY d.DetailID ASC
");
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

$tanggal = !empty($transaksi['TanggalPenjualan'])
    ? date('d/m/Y H:i', strtotime($transaksi['TanggalPenjualan']))
    : '-';
$nomorTransaksi = 'JN-' . str_pad((string) $transaksi['PenjualanID'], 6, '0', STR_PAD_LEFT);
?>

<div class="container-fluid px-0">
    <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-3 receipt-actions">
        <div>
            <h1 class="h3 mb-1">Struk Tiket</h1>
            <p class="text-secondary mb-0">Bukti transaksi penjualan tiket wisata.</p>
        </div>
        <div>
            <a href="index.php?page=struk" class="btn btn-primary btn-sm">Kembali</a>
            <button type="button" class="btn btn-primary btn-sm" onclick="window.print()">Cetak Struk</button>
        </div>
    </div>

    <!-- NOTA: lebar dibatasi agar bentuknya vertikal seperti struk kasir biasa. -->
    <style>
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
        }
        .receipt-paper h2 { font-size: 17px; font-weight: bold; margin-bottom: 4px; }
        .receipt-line { border-top: 1px dashed #000; margin: 12px 0; }
        .receipt-row { display: flex; justify-content: space-between; gap: 12px; margin: 5px 0; }
        .receipt-item { padding: 8px 0; border-bottom: 1px dashed #aaa; }
        .receipt-item-name { font-weight: bold; margin-bottom: 3px; }
        .receipt-total { font-size: 13px; font-weight: bold; }
        @media print {
            @page { size: 80mm auto; margin: 5mm; }
            body { background: #fff !important; }
            body * { visibility: hidden !important; }
            .receipt-paper, .receipt-paper * { visibility: visible !important; }
            .receipt-paper {
                position: absolute;
                left: 0;
                top: 0;
                width: 70mm;
                max-width: 70mm;
                margin: 0;
                padding: 0;
                border: 0;
                box-shadow: none;
            }
            .receipt-actions { display: none !important; }
        }
    </style>

    <div class="receipt-paper">
        <div class="text-center">
            <h2>KASIR WISATA</h2>
            <div>BUKTI PEMBELIAN TIKET WISATA</div>
        </div>

        <div class="receipt-line"></div>
        <div class="receipt-row"><span>No. Transaksi</span><strong><?= htmlspecialchars($nomorTransaksi); ?></strong></div>
        <div class="receipt-row"><span>Tanggal</span><span><?= htmlspecialchars($tanggal); ?></span></div>
        <div class="receipt-row"><span>Wisatawan</span><span><?= htmlspecialchars($transaksi['NamaPelanggan'] ?? 'Wisatawan'); ?></span></div>
        <?php if (!empty($transaksi['NomorTelepon'])) { ?>
            <div class="receipt-row"><span>No. HP</span><span><?= htmlspecialchars($transaksi['NomorTelepon']); ?></span></div>
        <?php } ?>
        <div class="receipt-line"></div>

        <strong>RINCIAN TIKET</strong>
        <?php if (count($items) > 0) { ?>
            <?php foreach ($items as $item) { ?>
                <div class="receipt-item">
                    <div class="receipt-item-name"><?= htmlspecialchars($item['NamaProduk'] ?? 'Destinasi Wisata'); ?></div>
                    <div><?= htmlspecialchars($item['Jenis'] ?? 'Wisata'); ?><?php if (!empty($item['Lokasi'])) { ?> - <?= htmlspecialchars($item['Lokasi']); ?><?php } ?></div>
                    <div class="receipt-row">
                        <span><?= (int) $item['JumlahProduk']; ?> x <?= rupiah_struk($item['HargaSatuan']); ?></span>
                        <strong><?= rupiah_struk($item['Subtotal']); ?></strong>
                    </div>
                </div>
            <?php } ?>
        <?php } else { ?>
            <div class="my-2">Belum ada detail tiket.</div>
        <?php } ?>

        <div class="receipt-line"></div>
        <div class="receipt-row"><span>Total Tiket</span><strong><?= $totalTiket; ?></strong></div>
        <div class="receipt-row receipt-total"><span>TOTAL BAYAR</span><span><?= rupiah_struk($transaksi['TotalHarga']); ?></span></div>
        <?php if (!empty($transaksi['MetodePembayaran'])) { ?>
            <div class="receipt-row"><span>Metode Bayar</span><span><?= htmlspecialchars($transaksi['MetodePembayaran']); ?></span></div>
        <?php } ?>
        <div class="receipt-line"></div>
        <div class="text-center">
            <strong>TERIMA KASIH</strong><br>
            Selamat menikmati perjalanan Anda.
        </div>
    </div>
</div>
