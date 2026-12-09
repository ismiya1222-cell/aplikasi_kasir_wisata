<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
include 'koneksi.php';

// Mengambil koneksi database
$db = isset($koneksi) ? $koneksi : (isset($conn) ? $conn : null);

if (!$db) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php");
}

// Mengambil data detail tiket
$query = mysqli_query($db, "
    SELECT
        d.DetailID,
        d.PenjualanID,
        d.ProdukID,
        d.JumlahProduk,
        d.HargaSatuan,
        d.Subtotal,
        p.TanggalPenjualan,
        p.TotalHarga,
        pl.NamaPelanggan,
        pr.NamaProduk,
        pr.Jenis,
        pr.Lokasi
    FROM detailpenjualan d
    JOIN penjualan p ON d.PenjualanID = p.PenjualanID
    JOIN pelanggan pl ON p.PelangganID = pl.PelangganID
    JOIN produk pr ON d.ProdukID = pr.ProdukID
    ORDER BY d.DetailID DESC
");

if (!$query) {
    die("Gagal mengambil data: " . mysqli_error($db));
}

function rupiah($angka) {
    return "Rp " . number_format($angka, 0, ',', '.');
}
?>

<div class="container-fluid px-4">

    <!-- Judul Halaman -->
    <h1 class="mt-4 font-weight-bold" style="color:#276749;">
        <i class="fas fa-ticket-alt"></i> Detail Tiket Wisata
    </h1>

    <p class="text-muted">
        Informasi lengkap tiket yang telah dibeli oleh wisatawan.
    </p>

    <!-- Card Tabel -->
    <div class="card shadow mb-4" style="border-radius:12px;">

        <div class="card-header py-3"
             style="background:#276749; color:white;">
            <h6 class="m-0 font-weight-bold">
                <i class="fas fa-list"></i> Data Detail Pembelian Tiket
            </h6>
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover"
                       width="100%" cellspacing="0">

                    <thead style="background:#e5f3e8; color:#245b36;">
                        <tr>
                            <th>No</th>
                            <th>ID Penjualan</th>
                            <th>Nama Wisatawan</th>
                            <th>Destinasi Wisata</th>
                            <th>Jenis</th>
                            <th>Lokasi</th>
                            <th>Jumlah Tiket</th>
                            <th>Harga Tiket</th>
                            <th>Subtotal</th>
                            <th>Tanggal</th>
                            <th>Struk</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    if (mysqli_num_rows($query) > 0) {

                        while ($data = mysqli_fetch_assoc($query)) {
                    ?>

                        <tr>
                            <td><?= $no++; ?></td>

                            <td>
                                <span class="badge badge-success">
                                    <?= htmlspecialchars($data['PenjualanID']); ?>
                                </span>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['NamaPelanggan']); ?>
                            </td>

                            <td>
                                <strong>
                                    <?= htmlspecialchars($data['NamaProduk']); ?>
                                </strong>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['Jenis']); ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($data['Lokasi']); ?>
                            </td>

                            <td class="text-center">
                                <?= htmlspecialchars($data['JumlahProduk']); ?>
                            </td>

                            <td>
                                <?= rupiah($data['HargaSatuan']); ?>
                            </td>

                            <td class="font-weight-bold"
                                style="color:#276749;">
                                <?= rupiah($data['Subtotal']); ?>
                            </td>

                            <td>
                                <?= date('d-m-Y', strtotime($data['TanggalPenjualan'])); ?>
                            </td>

                            <td class="text-center">
                                <a href="struk.php?id=<?= urlencode($data['PenjualanID']); ?>"
                                   class="btn btn-sm btn-success"
                                   target="_blank">
                                    <i class="fas fa-receipt"></i>
                                    Lihat Struk
                                </a>
                            </td>
                        </tr>

                    <?php
                        }

                    } else {
                    ?>

                        <tr>
                            <td colspan="11" class="text-center text-muted py-4">
                                <i class="fas fa-ticket-alt fa-2x mb-2"></i>
                                <br>
                                Belum ada data detail tiket.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>
</div>
