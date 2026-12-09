<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
include "koneksi.php";

// ================= FUNGSI FORMAT RUPIAH =================
function formatRupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

// ================= HITUNG ULANG TOTAL TRANSAKSI =================
function hitungTotalTransaksi($koneksi, $penjualanID) {
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE penjualan
         SET TotalHarga = (
             SELECT COALESCE(SUM(Subtotal), 0)
             FROM detailpenjualan
             WHERE PenjualanID = ?
         )
         WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "ii",
        $penjualanID,
        $penjualanID
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
}


// ================= TAMBAH DETAIL TIKET =================
if (isset($_POST['tambah'])) {

    $penjualanID = (int)($_POST['PenjualanID'] ?? 0);
    $produkID = (int)($_POST['ProdukID'] ?? 0);
    $jumlah = (int)($_POST['JumlahProduk'] ?? 0);

    if ($penjualanID < 1 || $produkID < 1 || $jumlah < 1) {
        echo "<script>alert('Data tidak valid!');window.location='index.php?page=detailpenjualan';</script>";
        exit;
    }

    mysqli_begin_transaction($koneksi);

    try {

        // Pastikan transaksi tersedia
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT PenjualanID
             FROM penjualan
             WHERE PenjualanID = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "i", $penjualanID);
        mysqli_stmt_execute($stmt);

        $transaksi = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$transaksi) {
            throw new Exception("Transaksi tidak ditemukan!");
        }


        // Ambil harga dan stok destinasi
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT Harga, Stok
             FROM produk
             WHERE ProdukID = ?
             FOR UPDATE"
        );

        mysqli_stmt_bind_param($stmt, "i", $produkID);
        mysqli_stmt_execute($stmt);

        $produkData = mysqli_fetch_assoc(
            mysqli_stmt_get_result($stmt)
        );

        mysqli_stmt_close($stmt);

        if (!$produkData) {
            throw new Exception("Destinasi tidak ditemukan!");
        }

        if ($jumlah > (int)$produkData['Stok']) {
            throw new Exception("Stok tiket tidak mencukupi!");
        }


        // Ambil harga penuh dari database
        $hargaSatuan = (float)$produkData['Harga'];

        // Hitung subtotal
        $subtotal = $hargaSatuan * $jumlah;


        // Pastikan harga tidak kosong atau nol
        if ($hargaSatuan <= 0) {
            throw new Exception("Harga destinasi belum valid!");
        }


        // Kurangi stok tiket
        $stmtStok = mysqli_prepare(
            $koneksi,
            "UPDATE produk
             SET Stok = Stok - ?
             WHERE ProdukID = ? AND Stok >= ?"
        );

        mysqli_stmt_bind_param(
            $stmtStok,
            "iii",
            $jumlah,
            $produkID,
            $jumlah
        );

        mysqli_stmt_execute($stmtStok);

        if (mysqli_stmt_affected_rows($stmtStok) !== 1) {
            mysqli_stmt_close($stmtStok);
            throw new Exception("Stok tiket tidak mencukupi!");
        }

        mysqli_stmt_close($stmtStok);


        // Simpan detail tiket
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO detailpenjualan
             (PenjualanID, ProdukID, JumlahProduk, HargaSatuan, Subtotal)
             VALUES (?, ?, ?, ?, ?)"
        );

        mysqli_stmt_bind_param(
            $stmt,
            "iiidd",
            $penjualanID,
            $produkID,
            $jumlah,
            $hargaSatuan,
            $subtotal
        );

        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);


        // Perbarui total penjualan
        hitungTotalTransaksi($koneksi, $penjualanID);

        mysqli_commit($koneksi);

        echo "<script>
            alert('Detail tiket berhasil ditambahkan!');
            window.location='index.php?page=detailpenjualan';
        </script>";
        exit;

    } catch (Throwable $e) {

        mysqli_rollback($koneksi);

        echo "<script>alert(" .
            json_encode("Gagal menambahkan detail tiket: " . $e->getMessage()) .
            ");window.location='index.php?page=detailpenjualan';</script>";
        exit;
    }
}


// ================= HAPUS DETAIL TIKET =================
if (isset($_GET['hapus'])) {

    $id = (int)$_GET['hapus'];

    if ($id > 0) {

        mysqli_begin_transaction($koneksi);

        try {

            // Ambil detail tiket
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT PenjualanID, ProdukID, JumlahProduk
                 FROM detailpenjualan
                 WHERE DetailID = ?
                 FOR UPDATE"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $detail = mysqli_fetch_assoc(
                mysqli_stmt_get_result($stmt)
            );

            mysqli_stmt_close($stmt);

            if (!$detail) {
                throw new Exception("Detail tiket tidak ditemukan!");
            }

            $penjualanID = (int)$detail['PenjualanID'];
            $produkID = (int)$detail['ProdukID'];
            $jumlah = (int)$detail['JumlahProduk'];


            // Hapus detail tiket
            $stmt = mysqli_prepare(
                $koneksi,
                "DELETE FROM detailpenjualan
                 WHERE DetailID = ?"
            );

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);
            mysqli_stmt_close($stmt);


            // Kembalikan stok tiket
            $stmtStok = mysqli_prepare(
                $koneksi,
                "UPDATE produk
                 SET Stok = Stok + ?
                 WHERE ProdukID = ?"
            );

            mysqli_stmt_bind_param(
                $stmtStok,
                "ii",
                $jumlah,
                $produkID
            );

            mysqli_stmt_execute($stmtStok);
            mysqli_stmt_close($stmtStok);


            // Perbarui total penjualan
            hitungTotalTransaksi($koneksi, $penjualanID);

            mysqli_commit($koneksi);

            echo "<script>
                alert('Detail tiket berhasil dihapus! Stok telah dikembalikan.');
                window.location='index.php?page=detailpenjualan';
            </script>";
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($koneksi);

            echo "<script>alert(" .
                json_encode("Gagal menghapus detail tiket: " . $e->getMessage()) .
                ");window.location='index.php?page=detailpenjualan';</script>";
            exit;
        }
    }

    header("Location: index.php?page=detailpenjualan");
    exit;
}


// ================= DATA UNTUK FORM =================
$penjualan = mysqli_query(
    $koneksi,
    "SELECT PenjualanID, TanggalPenjualan
     FROM penjualan
     ORDER BY PenjualanID DESC"
);

$produk = mysqli_query(
    $koneksi,
    "SELECT ProdukID, NamaProduk, Harga, Stok
     FROM produk
     ORDER BY NamaProduk"
);


// ================= DATA DETAIL TIKET =================
$data = mysqli_query(
    $koneksi,
    "SELECT
        d.DetailID,
        d.PenjualanID,
        d.ProdukID,
        d.JumlahProduk,
        d.HargaSatuan,
        d.Subtotal,
        p.NamaProduk,
        j.TanggalPenjualan
     FROM detailpenjualan d
     LEFT JOIN produk p ON d.ProdukID = p.ProdukID
     LEFT JOIN penjualan j ON d.PenjualanID = j.PenjualanID
     ORDER BY d.DetailID DESC"
);
?>

<div class="container-fluid px-4">

    <h1 class="mt-4">Detail Tiket</h1>
    <p>Kelola destinasi dan jumlah tiket pada setiap transaksi.</p>

    <!-- FORM TAMBAH DETAIL -->
    <div class="card mb-4">

        <div class="card-header">
            Tambah Detail Tiket
        </div>

        <div class="card-body">

            <form method="post" action="index.php?page=detailpenjualan">

                <div class="mb-3">
                    <label class="form-label">Transaksi Penjualan</label>

                    <select name="PenjualanID" class="form-control" required>
                        <option value="">-- Pilih Transaksi --</option>

                        <?php if ($penjualan) {
                            while ($j = mysqli_fetch_assoc($penjualan)) { ?>

                                <option value="<?= (int)$j['PenjualanID'] ?>">
                                    Transaksi #<?= (int)$j['PenjualanID'] ?>
                                    - <?= htmlspecialchars($j['TanggalPenjualan'] ?? '') ?>
                                </option>

                        <?php }
                        } ?>

                    </select>
                </div>


                <div class="mb-3">
                    <label class="form-label">Destinasi Wisata</label>

                    <select name="ProdukID" class="form-control" required>
                        <option value="">-- Pilih Destinasi --</option>

                        <?php if ($produk) {
                            while ($p = mysqli_fetch_assoc($produk)) { ?>

                                <option
                                    value="<?= (int)$p['ProdukID'] ?>"
                                    <?= (int)$p['Stok'] < 1 ? 'disabled' : '' ?>
                                >
                                    <?= htmlspecialchars($p['NamaProduk']) ?>
                                    - <?= formatRupiah($p['Harga']) ?>
                                    (Stok: <?= (int)$p['Stok'] ?>)
                                </option>

                        <?php }
                        } ?>

                    </select>
                </div>


                <div class="mb-3">
                    <label class="form-label">Jumlah Tiket</label>

                    <input
                        type="number"
                        name="JumlahProduk"
                        class="form-control"
                        min="1"
                        value="1"
                        required
                    >
                </div>


                <button type="submit" name="tambah" class="btn btn-primary">
                    + Tambah Detail Tiket
                </button>

            </form>

        </div>
    </div>


    <!-- TABEL DETAIL TIKET -->
    <div class="card mb-4">

        <div class="card-header">
            Daftar Detail Tiket
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>No.</th>
                            <th>ID Detail</th>
                            <th>ID Transaksi</th>
                            <th>Tanggal</th>
                            <th>Destinasi</th>
                            <th>Harga Satuan</th>
                            <th>Jumlah Tiket</th>
                            <th>Subtotal</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php
                    $no = 1;

                    if ($data && mysqli_num_rows($data) > 0) {
                        while ($row = mysqli_fetch_assoc($data)) {
                    ?>

                        <tr>
                            <td><?= $no++ ?></td>

                            <td><?= (int)$row['DetailID'] ?></td>

                            <td><?= (int)$row['PenjualanID'] ?></td>

                            <td>
                                <?= htmlspecialchars($row['TanggalPenjualan'] ?? '-') ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['NamaProduk'] ?? '-') ?>
                            </td>

                            <td>
                                <?= formatRupiah($row['HargaSatuan']) ?>
                            </td>

                            <td>
                                <?= (int)$row['JumlahProduk'] ?>
                            </td>

                            <td>
                                <?= formatRupiah($row['Subtotal']) ?>
                            </td>

                            <td>
                                <a
                                    class="btn btn-danger btn-sm"
                                    href="index.php?page=detailpenjualan&hapus=<?= (int)$row['DetailID'] ?>"
                                    onclick="return confirm('Hapus detail tiket ini? Stok akan dikembalikan.')"
                                >
                                    Hapus
                                </a>
                            </td>
                        </tr>

                    <?php
                        }
                    } else {
                    ?>

                        <tr>
                            <td colspan="9" class="text-center">
                                Belum ada detail tiket.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</div>
