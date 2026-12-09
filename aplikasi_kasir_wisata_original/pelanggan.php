<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
include "koneksi.php";

// TAMBAH DATA
if (isset($_POST['tambah'])) {
    $nama = $_POST['NamaPelanggan'];
    $alamat = $_POST['Alamat'];
    $telepon = $_POST['NomorTelepon'];
    $email = $_POST['Email'];

    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO pelanggan
        (NamaPelanggan, Alamat, NomorTelepon, Email)
        VALUES (?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param($stmt, "ssss",
        $nama, $alamat, $telepon, $email
    );
    mysqli_stmt_execute($stmt);

    header("Location: index.php?page=pelanggan");
    exit;
}

// HAPUS DATA
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare($koneksi,
        "DELETE FROM pelanggan WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    header("Location: index.php?page=pelanggan");
    exit;
}

// EDIT DATA
if (isset($_POST['edit'])) {
    $id = (int) $_POST['PelangganID'];
    $nama = $_POST['NamaPelanggan'];
    $alamat = $_POST['Alamat'];
    $telepon = $_POST['NomorTelepon'];
    $email = $_POST['Email'];

    $stmt = mysqli_prepare($koneksi,
        "UPDATE pelanggan
         SET NamaPelanggan = ?, Alamat = ?,
             NomorTelepon = ?, Email = ?
         WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param($stmt, "ssssi",
        $nama, $alamat, $telepon, $email, $id
    );
    mysqli_stmt_execute($stmt);

    header("Location: index.php?page=pelanggan");
    exit;
}

// AMBIL DATA UNTUK EDIT
$editData = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM pelanggan WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasilEdit = mysqli_stmt_get_result($stmt);
    $editData = mysqli_fetch_assoc($hasilEdit);
}

// TAMPILKAN SEMUA DATA
$data = mysqli_query($koneksi,
    "SELECT * FROM pelanggan ORDER BY PelangganID DESC"
);
?>

<div class="container-fluid px-4">

    <h1 class="mt-4">Data Wisatawan</h1>
    <p>Kelola data pengunjung wisata dengan mudah.</p>

    <!-- FORM TAMBAH / EDIT -->
    <div class="card mb-4">

        <div class="card-header">
            <?= $editData ? "Edit Wisatawan" : "Tambah Wisatawan" ?>
        </div>

        <div class="card-body">

            <form method="post">

                <?php if ($editData) { ?>
                    <input type="hidden" name="PelangganID"
                        value="<?= $editData['PelangganID'] ?>">
                <?php } ?>

                <div class="mb-3">
                    <label class="form-label">Nama Wisatawan</label>
                    <input type="text"
                        name="NamaPelanggan"
                        class="form-control"
                        required
                        value="<?= htmlspecialchars($editData['NamaPelanggan'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Alamat</label>
                    <textarea name="Alamat"
                        class="form-control"
                        rows="2"><?= htmlspecialchars($editData['Alamat'] ?? '') ?></textarea>
                </div>

                <div class="mb-3">
                    <label class="form-label">Nomor Telepon</label>
                    <input type="text"
                        name="NomorTelepon"
                        class="form-control"
                        value="<?= htmlspecialchars($editData['NomorTelepon'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email"
                        name="Email"
                        class="form-control"
                        value="<?= htmlspecialchars($editData['Email'] ?? '') ?>">
                </div>

                <?php if ($editData) { ?>

                    <button type="submit" name="edit"
                        class="btn btn-warning">
                        Simpan Perubahan
                    </button>

                    <a href="index.php?page=pelanggan"
                        class="btn btn-secondary">
                        Batal
                    </a>

                <?php } else { ?>

                    <button type="submit" name="tambah"
                        class="btn btn-primary">
                        + Tambah Wisatawan
                    </button>

                <?php } ?>

            </form>

        </div>
    </div>

    <!-- TABEL DATA WISATAWAN -->
    <div class="card mb-4">

        <div class="card-header">
            Daftar Wisatawan
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>No.</th>
                            <th>Nama Wisatawan</th>
                            <th>Alamat</th>
                            <th>Telepon</th>
                            <th>Email</th>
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
                                    <?= htmlspecialchars($row['NamaPelanggan']) ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['Alamat'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['NomorTelepon'] ?? '') ?>
                                </td>

                                <td>
                                    <?= htmlspecialchars($row['Email'] ?? '') ?>
                                </td>

                                <td>
                                    <a class="btn btn-warning btn-sm"
                                        href="index.php?page=pelanggan&edit=<?= $row['PelangganID'] ?>">
                                        Edit
                                    </a>

                                    <a class="btn btn-danger btn-sm"
                                        href="index.php?page=pelanggan&hapus=<?= $row['PelangganID'] ?>"
                                        onclick="return confirm('Yakin ingin menghapus wisatawan ini?')">
                                        Hapus
                                    </a>
                                </td>
                            </tr>

                        <?php
                            }
                        } else {
                        ?>

                            <tr>
                                <td colspan="6" class="text-center">
                                    Belum ada data wisatawan.
                                </td>
                            </tr>

                        <?php } ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</div>
