<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
include "koneksi.php";

// AMBIL DATA DESTINASI WISATA
$query = mysqli_query($koneksi, "
    SELECT ProdukID, NamaProduk, Jenis, Harga, Stok, Lokasi
    FROM produk
    ORDER BY ProdukID DESC
");

if (!$query) {
    die("Gagal mengambil data stok: " . mysqli_error($koneksi));
}
?>

<div class="container-fluid px-0">

    <h1 class="mt-4">Laporan Stok Tiket</h1>
    <p>Pantau ketersediaan tiket seluruh destinasi wisata.</p>

    <div class="card mb-4">
        <div class="card-body">

            <div class="table-responsive">
                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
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
                    <?php
                    $no = 1;

                    if (mysqli_num_rows($query) > 0) {
                        while ($row = mysqli_fetch_assoc($query)) {
                            $stok = (int)$row['Stok'];

                            if ($stok <= 0) {
                                $status = '<span class="badge bg-danger">Habis</span>';
                            } elseif ($stok <= 10) {
                                $status = '<span class="badge bg-warning text-dark">Menipis</span>';
                            } else {
                                $status = '<span class="badge bg-success">Tersedia</span>';
                            }
                    ?>
                        <tr>
                            <td><?= $no++ ?></td>

                            <td><?= (int)$row['ProdukID'] ?></td>

                            <td>
                                <?= htmlspecialchars($row['NamaProduk']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['Jenis']) ?>
                            </td>

                            <td>
                                Rp <?= number_format(
                                    (float)$row['Harga'], 0, ',', '.'
                                ) ?>
                            </td>

                            <td><?= $stok ?></td>

                            <td>
                                <?= htmlspecialchars($row['Lokasi'] ?? '') ?>
                            </td>

                            <td><?= $status ?></td>
                        </tr>
                    <?php
                        }
                    } else {
                    ?>
                        <tr>
                            <td colspan="8" class="text-center">
                                Belum ada data destinasi wisata.
                            </td>
                        </tr>
                    <?php } ?>
                    </tbody>

                </table>
            </div>

            <button type="button" class="btn btn-primary"
                    onclick="window.print()">
                Cetak Laporan
            </button>

        </div>
    </div>

</div>


