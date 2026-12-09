
<?php
/* LOGIKA FILE: mengatur pencarian dan menampilkan data detail tiket. */

include 'koneksi.php';

// Mengambil koneksi database.
$db = isset($koneksi) ? $koneksi : (isset($conn) ? $conn : null);

if (!$db) {
    die("Koneksi database tidak ditemukan. Periksa koneksi.php");
}

// ========================================
// PENCARIAN DATA DETAIL TIKET
// ========================================

$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

if ($cari !== '') {

    $kataKunci = preg_split('/\s+/', $cari, -1, PREG_SPLIT_NO_EMPTY);

    $kondisi = [];
    $parameter = [];

    foreach ($kataKunci as $kata) {

        $keyword = "%" . $kata . "%";

        // Mengambil angka saja dari kata kunci harga.
        $angkaBersih = preg_replace('/[^0-9]/', '', $kata);

        // Mencegah pencarian angka kosong mencocokkan semua data.
        $keywordAngka = ($angkaBersih !== '')
            ? "%" . $angkaBersih . "%"
            : "###TIDAK_ADA_ANGKA###";

        $kondisi[] = "(
            CAST(d.DetailID AS CHAR) LIKE ?
            OR CAST(d.PenjualanID AS CHAR) LIKE ?
            OR CAST(d.ProdukID AS CHAR) LIKE ?
            OR LOWER(pl.NamaPelanggan) LIKE LOWER(?)
            OR LOWER(pr.NamaProduk) LIKE LOWER(?)
            OR LOWER(pr.Jenis) LIKE LOWER(?)
            OR LOWER(pr.Lokasi) LIKE LOWER(?)
            OR CAST(d.JumlahProduk AS CHAR) LIKE ?
            OR CAST(d.HargaSatuan AS CHAR) LIKE ?
OR CAST(ROUND(d.HargaSatuan, 0) AS CHAR) LIKE ?
OR REPLACE(FORMAT(d.HargaSatuan, 0), ',', '.') LIKE ?
            OR CAST(d.Subtotal AS CHAR) LIKE ?
            OR REPLACE(FORMAT(d.Subtotal, 0), ',', '.') LIKE ?
        )";

        // 12 parameter sesuai urutan tanda tanya pada SQL.
        $parameter[] = $keyword;       // DetailID
        $parameter[] = $keyword;       // PenjualanID
        $parameter[] = $keyword;       // ProdukID
        $parameter[] = $keyword;       // Nama Wisatawan
        $parameter[] = $keyword;       // Nama Destinasi
        $parameter[] = $keyword;       // Jenis
        $parameter[] = $keyword;       // Lokasi
        $parameter[] = $keyword;       // Jumlah Tiket
       // Kata kunci harga dalam bentuk angka biasa.
$parameter[] = $keyword;

// Kata kunci harga tanpa angka desimal.
$parameter[] = $keywordAngka;

// Kata kunci harga dalam format rupiah.
$parameter[] = $keyword;
        $parameter[] = $keywordAngka;  // Subtotal
        $parameter[] = $keyword;       // Format Subtotal
    }

    $sql = "
        SELECT
            d.DetailID,
            d.PenjualanID,
            d.ProdukID,
            d.JumlahProduk,
            d.HargaSatuan,
            d.Subtotal,
            p.TotalHarga,
            pl.NamaPelanggan,
            pr.NamaProduk,
            pr.Jenis,
            pr.Lokasi
        FROM detailpenjualan d
        JOIN penjualan p ON d.PenjualanID = p.PenjualanID
        JOIN pelanggan pl ON p.PelangganID = pl.PelangganID
        JOIN produk pr ON d.ProdukID = pr.ProdukID
        WHERE " . implode(" AND ", $kondisi) . "
        ORDER BY d.DetailID DESC
    ";

    $stmt = mysqli_prepare($db, $sql);

    if (!$stmt) {
        die("Gagal menyiapkan pencarian: " . mysqli_error($db));
    }

    $tipeParameter = str_repeat("s", count($parameter));

    $referensiParameter = [];
    foreach ($parameter as $key => $value) {
        $referensiParameter[$key] = &$parameter[$key];
    }

    array_unshift($referensiParameter, $tipeParameter);

    call_user_func_array(
        'mysqli_stmt_bind_param',
        array_merge([$stmt], $referensiParameter)
    );

    mysqli_stmt_execute($stmt);
    $query = mysqli_stmt_get_result($stmt);

} else {

    // Menampilkan seluruh data jika kolom pencarian kosong.
    $query = mysqli_query($db, "
        SELECT
            d.DetailID,
            d.PenjualanID,
            d.ProdukID,
            d.JumlahProduk,
            d.HargaSatuan,
            d.Subtotal,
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
}

if (!$query) {
    die("Gagal mengambil data: " . mysqli_error($db));
}

// Fungsi format rupiah.
function rupiah($angka) {
    return "Rp " . number_format((float)$angka, 0, ',', '.');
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

            <!-- Form Pencarian -->
            <form method="GET"
                  action="index.php"
                  class="mb-4">

                <input type="hidden" name="page" value="detailtiket">

                <div class="input-group">

                    <input
                        type="text"
                        name="cari"
                        class="form-control"
                        placeholder="Cari ID, wisatawan, destinasi, harga tiket, subtotal..."
                        value="<?= htmlspecialchars($cari); ?>"
                    >

                    <div class="input-group-append">

                        <button type="submit"
                                class="btn btn-success">
                            <i class="fas fa-search"></i> Cari
                        </button>

                        <a href="index.php?page=detailtiket"
                           class="btn btn-secondary">
                            Reset
                        </a>

                    </div>
                </div>
            </form>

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
                            <td colspan="10"
                                class="text-center text-muted py-4">
                                <i class="fas fa-ticket-alt fa-2x mb-2"></i>
                                <br>
                                Data detail tiket tidak ditemukan.
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>
        </div>
    </div>
</div>
