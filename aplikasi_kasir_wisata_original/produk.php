<?php
/* LOGIKA FILE: bagian PHP di bawah mengatur proses data halaman ini. */
include "koneksi.php";

// ==================== FUNGSI FORMAT HARGA ====================
function ubahHargaKeAngka($harga) {
    return (float) preg_replace('/[^0-9]/', '', (string)$harga);
}

function formatHarga($harga) {
    return number_format((float)$harga, 0, ',', '.');
}

// ==================== TAMBAH DATA ====================
if (isset($_POST['tambah'])) {
    $nama   = trim($_POST['NamaProduk']);
    $jenis  = $_POST['Jenis'];
    $harga  = ubahHargaKeAngka($_POST['Harga']);
    $stok   = (int) $_POST['Stok'];
    $lokasi = trim($_POST['Lokasi']);

    $stmt = mysqli_prepare($koneksi,
        "INSERT INTO produk
        (NamaProduk, Jenis, Harga, Stok, Lokasi)
        VALUES (?, ?, ?, ?, ?)"
    );

    mysqli_stmt_bind_param(
        $stmt, "ssdis",
        $nama, $jenis, $harga, $stok, $lokasi
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.php?page=produk");
    exit;
}

// ==================== HAPUS DATA ====================
if (isset($_GET['hapus'])) {
    $id = (int) $_GET['hapus'];

    $stmt = mysqli_prepare($koneksi,
        "DELETE FROM produk WHERE ProdukID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.php?page=produk");
    exit;
}

// ==================== EDIT DATA ====================
if (isset($_POST['edit'])) {
    $id     = (int) $_POST['ProdukID'];
    $nama   = trim($_POST['NamaProduk']);
    $jenis  = $_POST['Jenis'];
    $harga  = ubahHargaKeAngka($_POST['Harga']);
    $stok   = (int) $_POST['Stok'];
    $lokasi = trim($_POST['Lokasi']);

    $stmt = mysqli_prepare($koneksi,
        "UPDATE produk
         SET NamaProduk = ?,
             Jenis = ?,
             Harga = ?,
             Stok = ?,
             Lokasi = ?
         WHERE ProdukID = ?"
    );

    mysqli_stmt_bind_param(
        $stmt, "ssdisi",
        $nama, $jenis, $harga, $stok, $lokasi, $id
    );

    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    header("Location: index.php?page=produk");
    exit;
}

// ==================== AMBIL DATA UNTUK EDIT ====================
$editData = null;

if (isset($_GET['edit'])) {
    $id = (int) $_GET['edit'];

    $stmt = mysqli_prepare($koneksi,
        "SELECT * FROM produk WHERE ProdukID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $hasilEdit = mysqli_stmt_get_result($stmt);
    $editData = mysqli_fetch_assoc($hasilEdit);

    mysqli_stmt_close($stmt);
}

// ==================== TAMPILKAN SEMUA DATA ====================
$data = mysqli_query($koneksi,
    "SELECT ProdukID, NamaProduk, Jenis, Harga, Stok, Lokasi
     FROM produk
     ORDER BY ProdukID DESC"
);
?>

<div class="container-fluid px-4">

    <h1 class="mt-4">Destinasi Wisata</h1>
    <p>Kelola daftar destinasi dan tiket wisata Nusantara.</p>

    <!-- FORM TAMBAH / EDIT -->
    <div class="card mb-4">

        <div class="card-header">
            <?= $editData ? "Edit Destinasi" : "Tambah Destinasi" ?>
        </div>

        <div class="card-body">

            <form method="post"
                  action="index.php?page=produk<?= $editData ? '&edit=' . (int)$editData['ProdukID'] : '' ?>">

                <?php if ($editData) { ?>
                    <input type="hidden" name="ProdukID"
                           value="<?= (int)$editData['ProdukID'] ?>">
                <?php } ?>

                <div class="mb-3">
                    <label class="form-label">Nama Destinasi</label>
                    <input type="text"
                           name="NamaProduk"
                           class="form-control"
                           required
                           value="<?= htmlspecialchars($editData['NamaProduk'] ?? '') ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Jenis Wisata</label>

                    <select name="Jenis" class="form-control" required>
                        <?php
                        $daftarJenis = [
                            'Gunung', 'Pantai', 'Candi',
                            'Danau', 'Taman Wisata',
                            'Air Terjun', 'Lainnya'
                        ];

                        $jenisTerpilih = $editData['Jenis'] ?? 'Gunung';

                        foreach ($daftarJenis as $j) {
                            $selected = ($jenisTerpilih === $j)
                                ? 'selected' : '';

                            echo '<option value="' .
                                htmlspecialchars($j) . '" ' .
                                $selected . '>' .
                                htmlspecialchars($j) .
                                '</option>';
                        }
                        ?>
                    </select>
                </div>

                <div class="mb-3">
                    <label class="form-label">Harga Tiket (Rp)</label>

                    <input type="text"
                           name="Harga"
                           id="Harga"
                           class="form-control"
                           inputmode="numeric"
                           placeholder="Contoh: 50.000"
                           required
                           value="<?= $editData ? formatHarga($editData['Harga']) : '' ?>">

                    <small class="text-muted">
                        Masukkan harga tanpa mengetik Rp. Contoh: 50.000
                    </small>
                </div>

                <div class="mb-3">
                    <label class="form-label">Stok Tiket</label>

                    <input type="number"
                           name="Stok"
                           class="form-control"
                           min="0"
                           required
                           value="<?= htmlspecialchars((string)($editData['Stok'] ?? '0')) ?>">
                </div>

                <div class="mb-3">
                    <label class="form-label">Lokasi</label>

                    <input type="text"
                           name="Lokasi"
                           class="form-control"
                           required
                           value="<?= htmlspecialchars($editData['Lokasi'] ?? '') ?>">
                </div>

                <?php if ($editData) { ?>

                    <button type="submit"
                            name="edit"
                            class="btn btn-warning">
                        Simpan Perubahan
                    </button>

                    <a href="index.php?page=produk"
                       class="btn btn-secondary">
                        Batal
                    </a>

                <?php } else { ?>

                    <button type="submit"
                            name="tambah"
                            class="btn btn-primary">
                        + Tambah Destinasi
                    </button>

                <?php } ?>

            </form>

        </div>
    </div>

    <!-- TABEL DESTINASI -->
    <div class="card mb-4">

        <div class="card-header">
            Daftar Destinasi Wisata
        </div>

        <div class="card-body">

            <div class="table-responsive">

                <table class="table table-bordered table-striped">

                    <thead class="table-dark">
                        <tr>
                            <th>No.</th>
                            <th>Nama Destinasi</th>
                            <th>Jenis</th>
                            <th>Harga Tiket</th>
                            <th>Stok</th>
                            <th>Lokasi</th>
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
                                <?= htmlspecialchars($row['NamaProduk']) ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['Jenis']) ?>
                            </td>

                            <td>
                                Rp <?= formatHarga($row['Harga']) ?>
                            </td>

                            <td>
                                <?= (int)$row['Stok'] ?>
                            </td>

                            <td>
                                <?= htmlspecialchars($row['Lokasi'] ?? '') ?>
                            </td>

                            <td>
                                <a class="btn btn-warning btn-sm"
                                   href="index.php?page=produk&edit=<?= (int)$row['ProdukID'] ?>">
                                    Edit
                                </a>

                                <a class="btn btn-danger btn-sm"
                                   href="index.php?page=produk&hapus=<?= (int)$row['ProdukID'] ?>"
                                   onclick="return confirm('Yakin ingin menghapus destinasi ini?')">
                                    Hapus
                                </a>
                            </td>
                        </tr>

                    <?php
                        }
                    } else {
                    ?>

                        <tr>
                            <td colspan="7" class="text-center">
                                Belum ada data destinasi wisata.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>

</div>

<!-- FORMAT OTOMATIS TITIK RIBUAN -->
<script>
document.getElementById('Harga').addEventListener('input', function () {
    let angka = this.value.replace(/[^0-9]/g, '');

    if (angka !== '') {
        this.value = angka.replace(/\B(?=(\d{3})+(?!\d))/g, '.');
    } else {
        this.value = '';
    }
});
</script>
