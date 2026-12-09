<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
include "koneksi.php";

date_default_timezone_set('Asia/Jakarta');

if (!$koneksi) {
    die("Koneksi database gagal!");
}

// ========================================
// FUNGSI WAKTU TRANSAKSI OTOMATIS
// ========================================

function waktuTransaksi($tanggal) {
    $tanggal = trim($tanggal);
    $tanggalValid = DateTime::createFromFormat('!Y-m-d', $tanggal);

    if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $tanggal) {
        die("Format tanggal tidak valid.");
    }

    return $tanggal . ' ' . date('H:i:s');
}


// ========================================
// PERBARUI TOTAL DARI DETAIL TIKET
// ========================================

mysqli_query($koneksi,
    "UPDATE penjualan p
     SET p.TotalHarga = (
         SELECT COALESCE(SUM(d.Subtotal), 0)
         FROM detailpenjualan d
         WHERE d.PenjualanID = p.PenjualanID
     )"
);


// ========================================
// TAMBAH DATA PENJUALAN
// Total awal otomatis 0
// ========================================

if (isset($_POST['tambah'])) {

    $tanggal = waktuTransaksi($_POST['TanggalPenjualan']);
    $pelanggan = (int) $_POST['PelangganID'];
    $user = (int) $_POST['UserID'];
    $metode = $_POST['MetodePembayaran'];

    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO penjualan
        (TanggalPenjualan, TotalHarga, PelangganID, UserID, MetodePembayaran)
        VALUES (?, 0, ?, ?, ?)"
    );

    if (!$stmt) {
        die("Gagal menyiapkan query: " . mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "siis",
        $tanggal,
        $pelanggan,
        $user,
        $metode
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal menyimpan transaksi: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=penjualan");
    exit;
}


// ========================================
// HAPUS DATA PENJUALAN
// ========================================

if (isset($_GET['hapus'])) {

    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare($koneksi,
        "DELETE FROM penjualan WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);

    if (!mysqli_stmt_execute($stmt)) {

        mysqli_stmt_close($stmt);

        echo "<script>
            alert('Transaksi tidak dapat dihapus karena masih memiliki detail tiket.');
            window.location='index.php?page=penjualan';
        </script>";

        exit;
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=penjualan");
    exit;
}


// ========================================
// EDIT DATA PENJUALAN
// TotalHarga tidak diedit manual
// ========================================

if (isset($_POST['edit'])) {

    $id = (int) $_POST['PenjualanID'];
    $tanggal = waktuTransaksi($_POST['TanggalPenjualan']);
    $pelanggan = (int) $_POST['PelangganID'];
    $user = (int) $_POST['UserID'];
    $metode = $_POST['MetodePembayaran'];

    $stmt = mysqli_prepare($koneksi,
        "UPDATE penjualan
         SET TanggalPenjualan = ?,
             PelangganID = ?,
             UserID = ?,
             MetodePembayaran = ?
         WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "siisi",
        $tanggal,
        $pelanggan,
        $user,
        $metode,
        $id
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal mengubah transaksi: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=penjualan");
    exit;
}


// ========================================
// DATA UNTUK EDIT
// ========================================

$editData = null;

if (isset($_GET['edit'])) {

    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM penjualan WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(
        mysqli_stmt_get_result($stmt)
    );

    mysqli_stmt_close($stmt);
}


// ========================================
// DATA WISATAWAN
// ========================================

$wisatawan = mysqli_query($koneksi,
    "SELECT PelangganID, NamaPelanggan
     FROM pelanggan
     ORDER BY NamaPelanggan"
);


// ========================================
// DATA PETUGAS
// ========================================

$petugas = mysqli_query($koneksi,
    "SELECT UserID, NamaUser
     FROM `user`
     WHERE Level = 'petugas'
     ORDER BY NamaUser"
);

if (!$petugas) {
    die("Gagal mengambil data petugas: " . mysqli_error($koneksi));
}


// ========================================
// DATA PENJUALAN
// ========================================

$data = mysqli_query($koneksi,
    "SELECT
        p.*,
        c.NamaPelanggan,
        u.NamaUser
     FROM penjualan p
     LEFT JOIN pelanggan c
        ON p.PelangganID = c.PelangganID
     LEFT JOIN `user` u
        ON p.UserID = u.UserID
     ORDER BY p.PenjualanID DESC"
);

?>

<div class="container-fluid px-4">

    <h1 class="mt-4">Penjualan Tiket</h1>

    <p class="text-muted">
        Kelola transaksi pembelian tiket destinasi wisata.
    </p>


    <!-- FORM PENJUALAN -->

    <div class="card mb-4">

        <div class="card-header">

            <?= $editData ? "Edit Data Penjualan" : "Form Penjualan Tiket" ?>

        </div>

        <div class="card-body">

            <form method="post">

                <?php if ($editData) { ?>

                    <input type="hidden"
                           name="PenjualanID"
                           value="<?= (int)$editData['PenjualanID'] ?>">

                <?php } ?>


                <!-- TANGGAL -->

                <div class="mb-3">

                    <label class="form-label">Tanggal Penjualan</label>

                    <input
                        type="date"
                        name="TanggalPenjualan"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars(
                            isset($editData['TanggalPenjualan'])
                            ? date('Y-m-d', strtotime($editData['TanggalPenjualan']))
                            : date('Y-m-d')
                        ) ?>"
                    >

                    <small class="text-muted">
                        <i class="far fa-clock"></i>
                        Jam, menit, dan detik tercatat otomatis.
                    </small>

                </div>


                <!-- WISATAWAN -->

                <div class="mb-3">

                    <label class="form-label">Wisatawan</label>

                    <select name="PelangganID"
                            class="form-control"
                            required>

                        <option value="">-- Pilih Wisatawan --</option>

                        <?php while ($w = mysqli_fetch_assoc($wisatawan)) { ?>

                            <option
                                value="<?= (int)$w['PelangganID'] ?>"
                                <?= (
                                    isset($editData['PelangganID']) &&
                                    $editData['PelangganID'] == $w['PelangganID']
                                ) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($w['NamaPelanggan']) ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>


                <!-- PETUGAS -->

                <div class="mb-3">

                    <label class="form-label">Petugas</label>

                    <select name="UserID"
                            class="form-control"
                            required>

                        <option value="">-- Pilih Petugas --</option>

                        <?php while ($u = mysqli_fetch_assoc($petugas)) { ?>

                            <option
                                value="<?= (int)$u['UserID'] ?>"
                                <?= (
                                    isset($editData['UserID']) &&
                                    $editData['UserID'] == $u['UserID']
                                ) ? 'selected' : '' ?>
                            >
                                <?= htmlspecialchars($u['NamaUser']) ?>
                            </option>

                        <?php } ?>

                    </select>

                </div>


                <!-- TOTAL HARGA OTOMATIS -->

                <div class="mb-3">

                    <label class="form-label">Total Harga</label>

                    <input
                        type="text"
                        class="form-control"
                        readonly
                        value="<?= $editData
                            ? 'Rp ' . number_format((float)$editData['TotalHarga'], 0, ',', '.')
                            : 'Dihitung otomatis dari detail tiket' ?>"
                    >

                    <small class="text-muted">
                        Total harga mengikuti harga tiket dan jumlah tiket
                        pada menu Detail Tiket.
                    </small>

                </div>


                <!-- METODE PEMBAYARAN -->

                <div class="mb-3">

                    <label class="form-label">Metode Pembayaran</label>

                    <select name="MetodePembayaran"
                            class="form-control"
                            required>

                        <?php

                        $metodeTerpilih =
                            $editData['MetodePembayaran'] ?? 'Tunai';

                        foreach (
                            ['Tunai', 'Transfer Bank', 'QRIS', 'Kartu Debit']
                            as $m
                        ) {

                            $selected =
                                ($metodeTerpilih === $m)
                                ? 'selected'
                                : '';

                            echo '<option value="' .
                                htmlspecialchars($m) .
                                '" ' . $selected . '>' .
                                htmlspecialchars($m) .
                                '</option>';
                        }

                        ?>

                    </select>

                </div>


                <!-- TOMBOL -->

                <?php if ($editData) { ?>

                    <button type="submit"
                            name="edit"
                            class="btn btn-primary">

                        <i class="fas fa-save"></i>
                        Simpan Perubahan

                    </button>

                    <a href="index.php?page=penjualan"
                       class="btn btn-secondary">
                        Batal
                    </a>

                <?php } else { ?>

                    <button type="submit"
                            name="tambah"
                            class="btn btn-primary">

                        <i class="fas fa-plus"></i>
                        Tambah Penjualan

                    </button>

                <?php } ?>

            </form>

        </div>

    </div>


    <!-- DAFTAR PENJUALAN -->

    <div class="card mb-4">

        

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-hover">

                    <thead class="table-dark">

                        <tr>
                            <th>No.</th>
                            <th>Tanggal dan Waktu</th>
                            <th>Wisatawan</th>
                            <th>Petugas</th>
                            <th>Total Harga</th>
                            <th>Pembayaran</th>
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

                            <td>
                                <strong>
                                    <?= date(
                                        'd-m-Y',
                                        strtotime($row['TanggalPenjualan'])
                                    ) ?>
                                </strong>

                                <br>

                                <small class="text-muted">
                                    <i class="far fa-clock"></i>
                                    <?= date(
                                        'H:i:s',
                                        strtotime($row['TanggalPenjualan'])
                                    ) ?>
                                </small>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['NamaPelanggan'] ?? '-'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['NamaUser'] ?? '-'
                                ) ?>
                            </td>

                            <td class="font-weight-bold">
                                Rp <?= number_format(
                                    (float)$row['TotalHarga'],
                                    0,
                                    ',',
                                    '.'
                                ) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars(
                                    $row['MetodePembayaran'] ?? '-'
                                ) ?>
                            </td>

                            <td>

                                <a
                                    class="btn btn-primary btn-sm"
                                    href="index.php?page=penjualan&edit=<?= (int)$row['PenjualanID'] ?>"
                                >
                                    <i class="fas fa-edit"></i>
                                    Edit
                                </a>

                                <a
                                    class="btn btn-danger btn-sm"
                                    href="index.php?page=penjualan&hapus=<?= (int)$row['PenjualanID'] ?>"
                                    onclick="return confirm('Hapus transaksi ini?')"
                                >
                                    <i class="fas fa-trash"></i>
                                    Hapus
                                </a>

                            </td>

                        </tr>

                    <?php

                        }

                    } else {

                    ?>

                        <tr>
                            <td colspan="7"
                                class="text-center text-muted py-4">

                                <i class="fas fa-ticket-alt fa-2x"></i>
                                <br>
                                Belum ada transaksi penjualan.

                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>

    </div>

</div>
