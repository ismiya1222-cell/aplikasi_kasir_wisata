
<?php
/* =========================================================
   DETAIL TIKET - KASIR WISATA
   Katalog destinasi, pemilihan tiket, stok, dan transaksi.
========================================================= */

include "koneksi.php";

date_default_timezone_set('Asia/Jakarta');


// ================= FUNGSI FORMAT RUPIAH =================

if (!function_exists('formatRupiah')) {
    function formatRupiah($angka) {
        return 'Rp ' . number_format((float)$angka, 0, ',', '.');
    }
}


// ================= FUNGSI FOTO DESTINASI =================

function ambilFotoDestinasi($id) {

    $folder = "assets/img/destinasi/";
    $format = ['jpg', 'jpeg', 'png', 'webp'];

    foreach ($format as $ext) {

        $file = $folder . $id . "." . $ext;

        if (file_exists(__DIR__ . "/" . $file)) {
            return $file;
        }
    }

    return null;
}


// ================= HITUNG TOTAL TRANSAKSI =================


function hitungTotalTransaksi($koneksi, $penjualanID) {

    // 1. Mengambil status member pelanggan.
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT c.StatusMember
         FROM penjualan p
         LEFT JOIN pelanggan c
            ON p.PelangganID = c.PelangganID
         WHERE p.PenjualanID = ?"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "i", $penjualanID);
    mysqli_stmt_execute($stmt);

    $pelanggan = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$pelanggan) {
        throw new Exception("Transaksi tidak ditemukan.");
    }


    // 2. Menghitung subtotal seluruh tiket.
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT COALESCE(SUM(Subtotal), 0) AS SubtotalTransaksi
         FROM detailpenjualan
         WHERE PenjualanID = ?"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param($stmt, "i", $penjualanID);
    mysqli_stmt_execute($stmt);

    $hasil = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    $subtotal = (float)$hasil['SubtotalTransaksi'];


    // 3. Mengambil pengaturan diskon target.
    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT MinimalPembelian, PersentaseDiskon
         FROM pengaturan_diskon_target
         WHERE ID = 1"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($koneksi));
    }

    mysqli_stmt_execute($stmt);

    $target = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
    mysqli_stmt_close($stmt);

    if (!$target) {
        throw new Exception("Pengaturan diskon target tidak ditemukan.");
    }

    $minimalPembelian = (float)$target['MinimalPembelian'];
    $persentaseDiskon = (float)$target['PersentaseDiskon'];


    // 4. Menghitung diskon member sebesar 10%.
    $diskonMember = 0;

    if (strtolower(trim($pelanggan['StatusMember'] ?? '')) === 'member') {
        $diskonMember = round($subtotal * 0.10, 2);
    }


    // 5. Menghitung diskon target.
    $diskonTarget = 0;

    if ($subtotal >= $minimalPembelian && $minimalPembelian > 0) {

        $subtotalSetelahMember = $subtotal - $diskonMember;

        $diskonTarget = round(
            $subtotalSetelahMember * ($persentaseDiskon / 100),
            2
        );
    }


    // 6. Menghitung total setelah diskon.
    $totalHarga = max(
        0,
        $subtotal - $diskonMember - $diskonTarget
    );


    // 7. Menyimpan seluruh hasil ke tabel penjualan.
    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE penjualan
         SET
            Subtotal = ?,
            DiskonMember = ?,
            DiskonTarget = ?,
            TotalHarga = ?
         WHERE PenjualanID = ?"
    );

    if (!$stmt) {
        throw new Exception(mysqli_error($koneksi));
    }

    mysqli_stmt_bind_param(
        $stmt,
        "ddddi",
        $subtotal,
        $diskonMember,
        $diskonTarget,
        $totalHarga,
        $penjualanID
    );

    if (!mysqli_stmt_execute($stmt)) {
        $pesan = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new Exception($pesan);
    }

    mysqli_stmt_close($stmt);
}

// ================= TAMBAH DETAIL TIKET =================

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $penjualanID = (int)($_POST['PenjualanID'] ?? 0);
    $produkID = (int)($_POST['ProdukID'] ?? 0);
    $jumlah = (int)($_POST['JumlahProduk'] ?? 0);

    if ($penjualanID < 1 || $produkID < 1 || $jumlah < 1) {
        echo "<script>
            alert('Silakan pilih transaksi, destinasi, dan jumlah tiket.');
            window.location='index.php?page=detailpenjualan';
        </script>";
        exit;
    }

    mysqli_begin_transaction($koneksi);

    try {

        // Memastikan transaksi tersedia.
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT PenjualanID
             FROM penjualan
             WHERE PenjualanID = ?
             FOR UPDATE"
        );

        if (!$stmt) {
            throw new Exception("Gagal memeriksa transaksi.");
        }

        mysqli_stmt_bind_param($stmt, "i", $penjualanID);
        mysqli_stmt_execute($stmt);

        $transaksi = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$transaksi) {
            throw new Exception("Transaksi tidak ditemukan!");
        }


        // Mengambil harga dan stok destinasi.
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT Harga, Stok
             FROM produk
             WHERE ProdukID = ?
             FOR UPDATE"
        );

        if (!$stmt) {
            throw new Exception("Gagal mengambil data destinasi.");
        }

        mysqli_stmt_bind_param($stmt, "i", $produkID);
        mysqli_stmt_execute($stmt);

        $produkData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
        mysqli_stmt_close($stmt);

        if (!$produkData) {
            throw new Exception("Destinasi tidak ditemukan!");
        }

        if ($jumlah > (int)$produkData['Stok']) {
            throw new Exception("Stok tiket tidak mencukupi!");
        }

        $hargaSatuan = (float)$produkData['Harga'];

        if ($hargaSatuan <= 0) {
            throw new Exception("Harga destinasi belum valid!");
        }

        $subtotal = $hargaSatuan * $jumlah;


        // Mengurangi stok tiket.
        $stmtStok = mysqli_prepare(
            $koneksi,
            "UPDATE produk
             SET Stok = Stok - ?
             WHERE ProdukID = ? AND Stok >= ?"
        );

        if (!$stmtStok) {
            throw new Exception("Gagal menyiapkan pengurangan stok.");
        }

        mysqli_stmt_bind_param(
            $stmtStok,
            "iii",
            $jumlah,
            $produkID,
            $jumlah
        );

        if (!mysqli_stmt_execute($stmtStok)) {
            $pesan = mysqli_stmt_error($stmtStok);
            mysqli_stmt_close($stmtStok);
            throw new Exception("Gagal mengurangi stok: " . $pesan);
        }

        if (mysqli_stmt_affected_rows($stmtStok) !== 1) {
            mysqli_stmt_close($stmtStok);
            throw new Exception("Stok tiket tidak mencukupi!");
        }

        mysqli_stmt_close($stmtStok);


        // Menyimpan detail tiket.
        $stmt = mysqli_prepare(
            $koneksi,
            "INSERT INTO detailpenjualan
             (PenjualanID, ProdukID, JumlahProduk, HargaSatuan, Subtotal)
             VALUES (?, ?, ?, ?, ?)"
        );

        if (!$stmt) {
            throw new Exception("Gagal menyiapkan penyimpanan detail tiket.");
        }

        mysqli_stmt_bind_param(
            $stmt,
            "iiidd",
            $penjualanID,
            $produkID,
            $jumlah,
            $hargaSatuan,
            $subtotal
        );

        if (!mysqli_stmt_execute($stmt)) {
            $pesan = mysqli_stmt_error($stmt);
            mysqli_stmt_close($stmt);
            throw new Exception("Gagal menyimpan detail tiket: " . $pesan);
        }

        mysqli_stmt_close($stmt);


        // Memperbarui total transaksi.
        hitungTotalTransaksi($koneksi, $penjualanID);

        mysqli_commit($koneksi);

        echo "<script>
            alert('Detail tiket berhasil ditambahkan!');
            window.location='index.php?page=detailpenjualan';
        </script>";
        exit;

    } catch (Throwable $e) {

        mysqli_rollback($koneksi);

        echo "<script>
            alert(" . json_encode("Gagal menambahkan detail tiket: " . $e->getMessage()) . ");
            window.location='index.php?page=detailpenjualan';
        </script>";
        exit;
    }
}


// ================= HAPUS DETAIL TIKET =================

if (isset($_GET['hapus'])) {

    $id = (int)$_GET['hapus'];

    if ($id > 0) {

        mysqli_begin_transaction($koneksi);

        try {

            // Mengambil informasi tiket.
            $stmt = mysqli_prepare(
                $koneksi,
                "SELECT PenjualanID, ProdukID, JumlahProduk
                 FROM detailpenjualan
                 WHERE DetailID = ?
                 FOR UPDATE"
            );

            if (!$stmt) {
                throw new Exception("Gagal mengambil detail tiket.");
            }

            mysqli_stmt_bind_param($stmt, "i", $id);
            mysqli_stmt_execute($stmt);

            $detail = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));
            mysqli_stmt_close($stmt);

            if (!$detail) {
                throw new Exception("Detail tiket tidak ditemukan!");
            }

            $penjualanID = (int)$detail['PenjualanID'];
            $produkID = (int)$detail['ProdukID'];
            $jumlah = (int)$detail['JumlahProduk'];


            // Menghapus detail tiket.
            $stmt = mysqli_prepare(
                $koneksi,
                "DELETE FROM detailpenjualan WHERE DetailID = ?"
            );

            if (!$stmt) {
                throw new Exception("Gagal menyiapkan penghapusan detail.");
            }

            mysqli_stmt_bind_param($stmt, "i", $id);

            if (!mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                throw new Exception("Gagal menghapus detail tiket!");
            }

            mysqli_stmt_close($stmt);


            // Mengembalikan stok.
            $stmtStok = mysqli_prepare(
                $koneksi,
                "UPDATE produk SET Stok = Stok + ? WHERE ProdukID = ?"
            );

            if (!$stmtStok) {
                throw new Exception("Gagal menyiapkan pengembalian stok.");
            }

            mysqli_stmt_bind_param($stmtStok, "ii", $jumlah, $produkID);

            if (!mysqli_stmt_execute($stmtStok)) {
                mysqli_stmt_close($stmtStok);
                throw new Exception("Gagal mengembalikan stok tiket!");
            }

            mysqli_stmt_close($stmtStok);


            // Menghitung ulang transaksi.
            hitungTotalTransaksi($koneksi, $penjualanID);

            mysqli_commit($koneksi);

            echo "<script>
                alert('Detail tiket berhasil dihapus. Stok telah dikembalikan.');
                window.location='index.php?page=detailpenjualan';
            </script>";
            exit;

        } catch (Throwable $e) {

            mysqli_rollback($koneksi);

            echo "<script>
                alert(" . json_encode("Gagal menghapus detail tiket: " . $e->getMessage()) . ");
                window.location='index.php?page=detailpenjualan';
            </script>";
            exit;
        }
    }

    header("Location: index.php?page=detailpenjualan");
    exit;
}


// ================= DATA TRANSAKSI =================

$penjualan = mysqli_query(
    $koneksi,
    "SELECT PenjualanID, TanggalPenjualan
     FROM penjualan
     ORDER BY PenjualanID DESC"
);

if (!$penjualan) {
    die("Gagal mengambil data transaksi: " . mysqli_error($koneksi));
}


// ================= DATA DESTINASI =================

$produk = mysqli_query(
    $koneksi,
    "SELECT ProdukID, NamaProduk, Jenis, Lokasi, Harga, Stok
     FROM produk
     ORDER BY NamaProduk ASC"
);

if (!$produk) {
    die("Gagal mengambil data destinasi: " . mysqli_error($koneksi));
}

$totalDestinasi = mysqli_num_rows($produk);


// ================= KATEGORI DESTINASI =================

$hasilJenis = mysqli_query(
    $koneksi,
    "SELECT DISTINCT Jenis
     FROM produk
     WHERE Jenis IS NOT NULL AND Jenis != ''
     ORDER BY Jenis ASC"
);

$daftarJenis = [];

while ($hasilJenis && $j = mysqli_fetch_assoc($hasilJenis)) {
    $daftarJenis[] = $j['Jenis'];
}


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

if (!$data) {
    die("Gagal mengambil data detail tiket: " . mysqli_error($koneksi));
}

$totalDetail = mysqli_num_rows($data);

?>

<style>

/* =========================================
   DETAIL TIKET - DESAIN KATALOG
========================================= */

.detail-page {
    color: #25344A;
    padding-bottom: 25px;
}

.detail-page * {
    box-sizing: border-box;
}

.detail-heading {
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 23px;
}

.detail-heading h2 {
    color: #172B4D;
    font-size: 27px;
    font-weight: 800;
    margin-bottom: 5px;
}

.detail-heading p {
    color: #778397;
    font-size: 13px;
    margin: 0;
}

.detail-total-badge {
    background: #EAF4FA;
    color: #1D6F9D;
    padding: 9px 14px;
    border-radius: 9px;
    font-size: 12px;
    font-weight: 700;
}
/* TOMBOL RESET PENCARIAN */

#tombolResetDestinasi {
    height: 44px;
    padding: 0 16px;
    border: 1px solid #DEE6EF;
    border-radius: 9px;
    background: #F3F6F9;
    color: #52647A;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
}

#tombolResetDestinasi:hover {
    background: #E5EBF1;
    color: #172B4D;
}

@media (max-width: 576px) {

    .catalog-search {
        flex-wrap: wrap;
    }

    .catalog-search input {
        flex-basis: 100%;
    }

    #tombolCariDestinasi,
    #tombolResetDestinasi {
        flex: 1;
    }

}

/* RINGKASAN JUMLAH */

.detail-summary {
    display: grid;
    grid-template-columns: repeat(3, minmax(0, 1fr));
    gap: 15px;
    margin-bottom: 23px;
}

.detail-summary-item {
    background: white;
    border: 1px solid #E8EDF3;
    border-radius: 12px;
    padding: 17px 19px;
    box-shadow: 0 3px 12px rgba(23,43,77,.035);
}

.detail-summary-item small {
    display: block;
    color: #8290A2;
    font-size: 11px;
    margin-bottom: 7px;
}

.detail-summary-item strong {
    color: #172B4D;
    font-size: 23px;
    font-weight: 800;
}


/* KARTU PANEL */

.detail-panel {
    background: white;
    border: 1px solid #E7ECF2;
    border-radius: 13px;
    box-shadow: 0 4px 16px rgba(23,43,77,.045);
    overflow: hidden;
}

.detail-panel-header {
    padding: 17px 19px;
    border-bottom: 1px solid #EDF0F4;
}

.detail-panel-header h5 {
    color: #172B4D;
    font-size: 15px;
    font-weight: 800;
    margin: 0 0 5px;
}

.detail-panel-header p {
    color: #8793A3;
    font-size: 11px;
    margin: 0;
}

.detail-panel-body {
    padding: 19px;
}


/* PENCARIAN */

.catalog-search {
    display: flex;
    align-items: center;
    gap: 8px;
    margin-bottom: 15px;
    position: relative;
}

.catalog-search i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #91A0B2;
    z-index: 1;
}

.catalog-search input {
    flex: 1;
    min-width: 0;
    height: 44px;
    border: 1px solid #DEE6EF;
    border-radius: 9px;
    padding: 10px 14px 10px 40px;
    outline: none;
    font-size: 12px;
    color: #34445B;
}

.catalog-search input:focus {
    border-color: #2786B9;
    box-shadow: 0 0 0 3px rgba(39,134,185,.09);
}

#tombolCariDestinasi {
    height: 44px;
    padding: 0 20px;
    border: none;
    border-radius: 9px;
    background: #176F9E;
    color: white;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
}

#tombolCariDestinasi:hover {
    background: #145E88;
}

/* FILTER KATEGORI */

.category-list {
    display: flex;
    flex-wrap: wrap;
    gap: 8px;
    margin-bottom: 19px;
}

.category-button {
    border: 1px solid #E0E7EF;
    background: white;
    color: #66758A;
    border-radius: 20px;
    padding: 7px 13px;
    font-size: 11px;
    font-weight: 700;
    cursor: pointer;
    transition: .2s;
}

.category-button:hover,
.category-button.active {
    background: #EAF4FA;
    border-color: #B8D9EB;
    color: #176F9E;
}


/* KARTU DESTINASI */

.catalog-grid {
    display: grid;
    grid-template-columns: repeat(2, minmax(0, 1fr));
    gap: 15px;
}

.catalog-card {
    border: 1px solid #E5EAF0;
    border-radius: 12px;
    overflow: hidden;
    background: white;
    transition: .2s ease;
    position: relative;
}

.catalog-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 8px 22px rgba(23,43,77,.09);
}

.catalog-card.selected {
    border: 2px solid #2786B9;
    box-shadow: 0 0 0 3px rgba(39,134,185,.09);
}

.catalog-image {
    width: 100%;
    height: 145px;
    background: linear-gradient(135deg,#172B4D,#2786B9);
    position: relative;
    overflow: hidden;
}

.catalog-image img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.catalog-image-placeholder {
    height: 100%;
    display: flex;
    justify-content: center;
    align-items: center;
    color: rgba(255,255,255,.9);
    font-size: 12px;
    font-weight: 700;
    letter-spacing: 1px;
}

.catalog-stock {
    position: absolute;
    top: 10px;
    right: 10px;
    background: rgba(255,255,255,.95);
    color: #087F65;
    padding: 5px 8px;
    border-radius: 6px;
    font-size: 10px;
    font-weight: 800;
}

.catalog-stock.empty {
    color: #C94D4D;
}

.catalog-body {
    padding: 14px;
}

.catalog-type {
    display: inline-block;
    padding: 5px 9px;
    border-radius: 20px;
    background: #EAF4FA;
    color: #1D6F9D;
    font-size: 10px;
    font-weight: 800;
    margin-bottom: 9px;
}

.catalog-body h6 {
    color: #172B4D;
    font-size: 14px;
    font-weight: 800;
    line-height: 1.4;
    margin-bottom: 8px;
}

.catalog-location {
    color: #8491A2;
    font-size: 11px;
    margin-bottom: 10px;
}

.catalog-location i {
    color: #2786B9;
    margin-right: 4px;
}

.catalog-price {
    color: #087F8C;
    font-size: 17px;
    font-weight: 800;
    margin-bottom: 12px;
}

.catalog-select {
    width: 100%;
    border: none;
    border-radius: 8px;
    background: #EAF4FA;
    color: #176F9E;
    padding: 9px 10px;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
    transition: .2s;
}

.catalog-select:hover {
    background: #D6EAF5;
}

.catalog-card.selected .catalog-select {
    background: #176F9E;
    color: white;
}

.catalog-card.unavailable {
    opacity: .65;
}

.catalog-card.unavailable .catalog-select {
    background: #F0F2F5;
    color: #A1A9B5;
    cursor: not-allowed;
}

.catalog-empty {
    display: none;
    text-align: center;
    padding: 35px 15px;
    color: #8491A2;
    border: 1px dashed #D7E0E9;
    border-radius: 11px;
}

.catalog-empty i {
    font-size: 27px;
    margin-bottom: 10px;
}


/* PANEL RINGKASAN TRANSAKSI */

.transaction-panel {
    position: sticky;
    top: 18px;
}

.transaction-form {
    margin-bottom: 15px;
}

.transaction-label {
    display: block;
    color: #34445B;
    font-size: 11px;
    font-weight: 800;
    margin-bottom: 8px;
}

.transaction-select {
    width: 100%;
    height: 43px;
    border: 1px solid #DEE6EF;
    border-radius: 8px;
    padding: 8px 10px;
    font-size: 12px;
    color: #34445B;
    outline: none;
    background: white;
}

.transaction-select:focus {
    border-color: #2786B9;
}

.selected-product {
    border: 1px solid #E5EAF0;
    background: #F8FAFC;
    border-radius: 10px;
    padding: 13px;
    margin-bottom: 17px;
}

.selected-product-title {
    color: #8793A3;
    font-size: 10px;
    font-weight: 700;
    margin-bottom: 6px;
}

.selected-product-name {
    color: #172B4D;
    font-size: 14px;
    font-weight: 800;
    margin-bottom: 5px;
}

.selected-product-info {
    color: #8491A2;
    font-size: 11px;
}

.quantity-control {
    display: flex;
    align-items: center;
    gap: 10px;
    margin-top: 17px;
}

.quantity-control button {
    width: 34px;
    height: 34px;
    border: 1px solid #DCE5EE;
    border-radius: 8px;
    background: white;
    color: #176F9E;
    font-size: 17px;
    font-weight: 800;
    cursor: pointer;
}

.quantity-control button:hover {
    background: #EAF4FA;
}

.quantity-control input {
    width: 65px;
    height: 34px;
    text-align: center;
    border: 1px solid #DCE5EE;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 800;
    color: #172B4D;
}

.quantity-help {
    font-size: 10px;
    color: #8793A3;
    margin-top: 8px;
}

.transaction-line {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 10px 0;
    border-bottom: 1px solid #EDF0F4;
    font-size: 11px;
    color: #778397;
}

.transaction-line strong {
    color: #34445B;
    font-size: 12px;
}

.transaction-total {
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 10px;
    padding: 17px 0;
}

.transaction-total span {
    color: #52647A;
    font-size: 12px;
    font-weight: 800;
}

.transaction-total strong {
    color: #087F8C;
    font-size: 20px;
    font-weight: 900;
}

.btn-save-ticket {
    width: 100%;
    border: none;
    border-radius: 9px;
    padding: 12px;
    background: linear-gradient(135deg,#176F9E,#2786B9);
    color: white;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
    transition: .2s;
}

.btn-save-ticket:hover {
    background: #145E88;
}

.btn-save-ticket:disabled {
    background: #C5D0DB;
    cursor: not-allowed;
}

.selection-placeholder {
    padding: 20px 10px;
    text-align: center;
    color: #98A4B3;
    font-size: 11px;
}

.selection-placeholder i {
    display: block;
    font-size: 27px;
    margin-bottom: 9px;
}


/* DAFTAR DETAIL */

.detail-list-panel {
    margin-top: 24px;
}

.detail-search {
    width: 100%;
    max-width: 320px;
    height: 39px;
    border: 1px solid #DEE6EF;
    border-radius: 8px;
    padding: 8px 11px;
    font-size: 11px;
    outline: none;
}

.detail-search:focus {
    border-color: #2786B9;
}

.detail-table-wrap {
    width: 100%;
    overflow-x: auto;
}

.detail-table {
    width: 100%;
    min-width: 800px;
    border-collapse: collapse;
    font-size: 11px;
}

.detail-table thead th {
    background: #F3F6F9;
    color: #52647A;
    font-weight: 800;
    padding: 13px 12px;
    text-align: left;
    white-space: nowrap;
}

.detail-table tbody td {
    padding: 13px 12px;
    border-bottom: 1px solid #EDF0F4;
    color: #52647A;
    vertical-align: middle;
}

.detail-table tbody tr:hover {
    background: #F8FBFD;
}

.detail-id {
    color: #176F9E;
    font-weight: 800;
}

.detail-name {
    color: #263F5B;
    font-weight: 800;
}

.detail-quantity {
    display: inline-block;
    background: #EAF4FA;
    color: #176F9E;
    padding: 5px 9px;
    border-radius: 6px;
    font-weight: 800;
}

.btn-detail-delete {
    display: inline-block;
    background: #FFF0EF;
    color: #D65B52;
    padding: 7px 10px;
    border-radius: 7px;
    text-decoration: none;
    font-size: 10px;
    font-weight: 800;
}

.btn-detail-delete:hover {
    background: #FCE0DE;
    color: #B63D35;
}

.table-empty {
    text-align: center;
    padding: 30px !important;
    color: #8793A3 !important;
}

/* TOMBOL TAMBAH DETAIL TIKET */

.detail-action {
    display: flex;
    justify-content: flex-end;
    margin-bottom: 18px;
}

.btn-tambah-detail {
    border: none;
    border-radius: 9px;
    padding: 11px 17px;
    background: #176F9E;
    color: white;
    font-size: 12px;
    font-weight: 800;
    cursor: pointer;
}

.btn-tambah-detail:hover {
    background: #145E88;
}

/* AREA FORM TAMBAH DETAIL */

#areaTambahDetail {
    display: none;
    margin-top: 20px;
}

#areaTambahDetail.tampil {
    display: block;
}

/* PENCARIAN DAFTAR DETAIL TIKET */

.detail-search-area {
    display: flex;
    align-items: center;
    gap: 8px;
    flex-wrap: wrap;
}

.detail-search {
    flex: 1;
    min-width: 180px;
    max-width: 350px;
    height: 39px;
    border: 1px solid #DEE6EF;
    border-radius: 8px;
    padding: 8px 11px;
    font-size: 11px;
    outline: none;
}

.detail-search:focus {
    border-color: #2786B9;
}

.btn-cari-detail,
.btn-reset-detail {
    height: 39px;
    padding: 0 15px;
    border: none;
    border-radius: 8px;
    font-size: 11px;
    font-weight: 800;
    cursor: pointer;
}

.btn-cari-detail {
    background: #176F9E;
    color: white;
}

.btn-cari-detail:hover {
    background: #145E88;
}

.btn-reset-detail {
    background: #F0F3F7;
    color: #52647A;
    border: 1px solid #DEE6EF;
}

.btn-reset-detail:hover {
    background: #E3EAF1;
}

/* RESPONSIVE */

@media (max-width: 991px) {

    .transaction-panel {
        position: static;
    }

}

@media (max-width: 650px) {

    .detail-summary {
        grid-template-columns: 1fr;
        gap: 10px;
    }

    .catalog-grid {
        grid-template-columns: 1fr;
    }

    .detail-heading h2 {
        font-size: 21px;
    }

    .detail-panel-body {
        padding: 14px;
    }

}



/* PENYERAGAMAN DESAIN DENGAN HALAMAN PENJUALAN TIKET */
.detail-panel {
    background: #fff;
    border: 1px solid #e8edf4;
    border-radius: 13px;
    box-shadow: 0 3px 12px rgba(23, 43, 77, .035);
    margin-bottom: 25px;
    overflow: hidden;
}
.detail-panel-header {
    padding: 18px 22px;
    border-bottom: 1px solid #edf1f6;
    background: #fff;
}
.detail-panel-header h5 {
    color: #1b3455;
    font-size: 15px;
    font-weight: 700;
    margin: 0;
}
.detail-panel-header p {
    color: #9aa6b6;
    font-size: 11px;
    margin: 4px 0 0;
}
.detail-panel-body { padding: 22px; }
.detail-action { margin: 0 0 18px; }
.btn-tambah-detail,
.btn-cari-detail {
    background: linear-gradient(135deg, #1769aa, #258bd0);
    color: #fff;
    border: 0;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 650;
    padding: 10px 16px;
}
.btn-tambah-detail:hover,
.btn-cari-detail:hover { background: #1769aa; color: #fff; }
.btn-reset-detail {
    background: #f1f5f9;
    color: #64748b;
    border: 1px solid #e2e8f0;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
}
.detail-table { font-size: 12px; }
.detail-table thead th {
    background: #f3f6fa;
    color: #52647a;
    font-size: 11px;
    font-weight: 700;
    padding: 13px 12px;
}
.detail-table tbody td {
    color: #52647a;
    font-size: 12px;
    padding: 13px 12px;
    border-bottom: 1px solid #edf1f6;
}
.detail-id { color: #1769aa; }
.detail-name { color: #1b3455; }
#areaTambahDetail { margin-top: 0; }
#areaTambahDetail .detail-panel { margin-bottom: 22px; }


/* ===== DESAIN BARU DETAIL TIKET ===== */
.detail-page {
    color: #24364b;
    padding-bottom: 30px;
}
.detail-heading {
    background: linear-gradient(120deg, #102a43 0%, #176b87 58%, #2296a6 100%);
    border-radius: 16px;
    padding: 25px 28px;
    margin-bottom: 22px;
    color: #fff;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 16px;
    box-shadow: 0 10px 24px rgba(16, 42, 67, .13);
}
.detail-heading h2,
.detail-heading p { color: #fff; }
.detail-heading h2 { font-size: 25px; font-weight: 800; margin: 0 0 6px; }
.detail-heading p { opacity: .82; margin: 0; font-size: 12px; }
.detail-total-badge {
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.25);
    color: #fff;
    border-radius: 30px;
    padding: 10px 16px;
    white-space: nowrap;
    font-size: 12px;
    font-weight: 700;
}
.detail-summary { gap: 14px; margin-bottom: 22px; }
.detail-summary-item {
    border: 1px solid #e4edf2;
    border-radius: 14px;
    padding: 18px 20px;
    box-shadow: 0 5px 16px rgba(31, 71, 91, .055);
    position: relative;
}
.detail-summary-item:first-child { border-top: 3px solid #2396a6; }
.detail-summary-item:nth-child(2) { border-top: 3px solid #3977bd; }
.detail-summary-item:nth-child(3) { border-top: 3px solid #25a58b; }
.detail-summary-item strong { font-size: 25px; color: #183b56; }
.detail-action { justify-content: flex-start; margin: 0 0 18px; }
.btn-tambah-detail {
    background: linear-gradient(120deg, #176b87, #2296a6);
    border-radius: 10px;
    padding: 12px 19px;
    box-shadow: 0 5px 13px rgba(34,150,166,.18);
}
.btn-tambah-detail:hover { background: #145a70; }
#areaTambahDetail { margin-top: 0; }
#areaTambahDetail > .d-flex {
    background: #eaf4f7;
    border: 1px solid #d8e9ee;
    border-radius: 13px;
    padding: 15px 18px;
    margin-bottom: 17px !important;
}
#areaTambahDetail > .d-flex h5 { color: #17445a !important; }
.detail-panel {
    border: 1px solid #e1eaf0;
    border-radius: 14px;
    box-shadow: 0 6px 20px rgba(26, 65, 85, .055);
}
.detail-panel-header {
    background: #f7fbfc;
    padding: 17px 20px;
}
.detail-panel-header h5 { color: #17445a; font-size: 15px; }
.detail-panel-body { padding: 20px; }
#tombolCariDestinasi, .btn-cari-detail {
    background: #176b87;
    border-radius: 9px;
}
#tombolCariDestinasi:hover, .btn-cari-detail:hover { background: #124f66; }
#tombolResetDestinasi, .btn-reset-detail {
    border-radius: 9px;
    padding: 10px 15px;
}
.category-button {
    border-radius: 20px;
}
.catalog-card {
    border-radius: 13px;
    border-color: #e2ebef;
    overflow: hidden;
    transition: transform .18s ease, box-shadow .18s ease;
}
.catalog-card:hover {
    transform: translateY(-3px);
    box-shadow: 0 9px 20px rgba(23, 77, 99, .11);
}
.catalog-select {
    border-radius: 8px;
    background: #e8f4f6;
    color: #176b87;
}
.catalog-select:hover { background: #176b87; color: #fff; }
.transaction-panel { border-top: 3px solid #2396a6; }
.detail-list-panel { margin-top: 22px; }
.detail-table thead th { background: #eaf3f6; color: #31566a; }
.detail-table tbody tr:hover { background: #f7fbfc; }
@media (max-width: 650px) {
    .detail-heading { align-items: flex-start; flex-direction: column; padding: 20px; }
    .detail-total-badge { align-self: flex-start; }
}

/* Tombol Tambah Detail dipindahkan ke sisi kanan header */
.detail-heading .btn-tambah-detail {
    display: inline-flex;
    align-items: center;
    justify-content: center;
    white-space: nowrap;
    background: rgba(255,255,255,.17);
    color: #fff;
    border: 1px solid rgba(255,255,255,.32);
    border-radius: 30px;
    padding: 12px 19px;
    font-size: 12px;
    font-weight: 800;
    box-shadow: none;
}
.detail-heading .btn-tambah-detail:hover {
    background: rgba(255,255,255,.28);
    color: #fff;
}
@media (max-width: 650px) {
    .detail-heading .btn-tambah-detail {
        align-self: flex-start;
    }
}



/* Penyempurnaan jarak setelah tombol Tambah Detail dipindahkan ke header */
.detail-summary {
    margin-bottom: 12px !important;
}
.detail-list-panel {
    margin-top: 0 !important;
}
#areaTambahDetail:not(.tampil) {
    display: none !important;
    margin: 0 !important;
    padding: 0 !important;
}
</style>


<div class="container-fluid px-0 detail-page">


    <!-- ================= JUDUL ================= -->

    <div class="detail-heading">

        <div>
            <h2>Detail Tiket</h2>
            <p>Pilih destinasi wisata dan kelola tiket dalam transaksi.</p>
        </div>

        <button type="button"
                class="btn-tambah-detail"
                id="tombolTambahDetail">
            <i class="fas fa-plus-circle me-2"></i>
            Tambah Detail Tiket
        </button>

    </div>


    <!-- ================= RINGKASAN ================= -->

    <div class="detail-summary">

        <div class="detail-summary-item">
            <small>Total Destinasi</small>
            <strong><?= number_format($totalDestinasi, 0, ',', '.'); ?></strong>
        </div>

        <div class="detail-summary-item">
            <small>Total Detail Tiket</small>
            <strong><?= number_format($totalDetail, 0, ',', '.'); ?></strong>
        </div>

        <div class="detail-summary-item">
            <small>Status Katalog</small>
            <strong style="color:#087F8C;font-size:17px;">Aktif</strong>
        </div>

    </div>


    <!-- ================= KATALOG DAN RINGKASAN ================= -->

    <!-- ================= TOMBOL TAMBAH DETAIL ================= -->

<!-- ================= AREA TAMBAH DETAIL TIKET ================= -->

<div id="areaTambahDetail">

    <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">

        <div>
            <h5 style="color:#172B4D;font-weight:800;margin:0;">
                Tambah Detail Tiket
            </h5>

            <small class="text-muted">
                Pilih destinasi dan masukkan tiket ke transaksi.
            </small>
        </div>

        <button type="button"
                class="btn-reset-detail"
                id="tombolTutupTambah">

            <i class="fas fa-times me-1"></i>
            Tutup

        </button>

    </div>


    <!-- KATALOG DAN RINGKASAN PEMILIHAN -->

    <div class="row g-4">

        <!-- KATALOG DESTINASI -->

        <div class="col-lg-8">

            <div class="detail-panel">

                <div class="detail-panel-header">

                    <h5>
                        <i class="fas fa-map-marked-alt me-2" style="color:#2786B9;"></i>
                        Katalog Destinasi Wisata
                    </h5>

                    <p>Pilih destinasi yang akan ditambahkan ke transaksi.</p>

                </div>

                <div class="detail-panel-body">

                    <!-- PENCARIAN KATALOG -->

                    <div class="catalog-search">

                        <i class="fas fa-search"></i>

                        <input
                            type="text"
                            id="cariDestinasi"
                            placeholder="Cari nama, ID, jenis, lokasi, stok, atau harga..."
                            autocomplete="off"
                        >

                        <button type="button" id="tombolCariDestinasi">
                            <i class="fas fa-search me-1"></i>
                            Cari
                        </button>

                        <button type="button" id="tombolResetDestinasi">
                            <i class="fas fa-undo me-1"></i>
                            Reset
                        </button>

                    </div>


                    <!-- FILTER KATEGORI -->

                    <div class="category-list">

                        <button type="button"
                                class="category-button active"
                                data-category="semua">
                            Semua Destinasi
                        </button>

                        <?php foreach ($daftarJenis as $jenis): ?>

                            <button type="button"
                                    class="category-button"
                                    data-category="<?= htmlspecialchars(strtolower($jenis), ENT_QUOTES, 'UTF-8'); ?>">

                                <?= htmlspecialchars($jenis); ?>

                            </button>

                        <?php endforeach; ?>

                    </div>


                    <div class="d-flex justify-content-between align-items-center mb-3">

                        <small id="jumlahHasil" class="text-muted">
                            Menampilkan <?= $totalDestinasi; ?> destinasi.
                        </small>

                    </div>


                    <!-- KARTU DESTINASI -->

                    <div class="catalog-grid" id="catalogGrid">

                        <?php
                        mysqli_data_seek($produk, 0);

                        while ($p = mysqli_fetch_assoc($produk)):
                        ?>

                            <?php
                            $idProduk = (int)$p['ProdukID'];
                            $stokProduk = (int)$p['Stok'];
                            $foto = ambilFotoDestinasi($idProduk);
                            ?>

                            <div class="catalog-card <?= $stokProduk < 1 ? 'unavailable' : ''; ?>"
                                 data-id="<?= $idProduk; ?>"
                                 data-nama="<?= htmlspecialchars($p['NamaProduk'], ENT_QUOTES, 'UTF-8'); ?>"
                                 data-jenis="<?= htmlspecialchars($p['Jenis'], ENT_QUOTES, 'UTF-8'); ?>"
                                 data-lokasi="<?= htmlspecialchars($p['Lokasi'], ENT_QUOTES, 'UTF-8'); ?>"
                                 data-harga="<?= (float)$p['Harga']; ?>"
                                 data-stok="<?= $stokProduk; ?>">

                                <div class="catalog-image">

                                    <?php if ($foto): ?>

                                        <img
                                            src="<?= htmlspecialchars($foto); ?>"
                                            alt="<?= htmlspecialchars($p['NamaProduk']); ?>"
                                            loading="lazy"
                                        >

                                    <?php else: ?>

                                        <div class="catalog-image-placeholder">
                                            KASIR WISATA
                                        </div>

                                    <?php endif; ?>

                                    <span class="catalog-stock <?= $stokProduk < 1 ? 'empty' : ''; ?>">
                                        <?= $stokProduk > 0
                                            ? 'Stok ' . number_format($stokProduk, 0, ',', '.')
                                            : 'Stok Habis'; ?>
                                    </span>

                                </div>


                                <div class="catalog-body">

                                    <span class="catalog-type">
                                        <?= htmlspecialchars($p['Jenis']); ?>
                                    </span>

                                    <h6>
                                        <?= htmlspecialchars($p['NamaProduk']); ?>
                                    </h6>

                                    <div class="catalog-location">
                                        <i class="fas fa-location-dot"></i>
                                        <?= htmlspecialchars($p['Lokasi']); ?>
                                    </div>

                                    <div class="catalog-price">
                                        <?= formatRupiah($p['Harga']); ?>
                                    </div>

                                    <button
                                        type="button"
                                        class="catalog-select"
                                        <?= $stokProduk < 1 ? 'disabled' : ''; ?>
                                    >
                                        <?= $stokProduk > 0
                                            ? '<i class="fas fa-plus me-1"></i> Pilih Destinasi'
                                            : 'Stok Tidak Tersedia'; ?>
                                    </button>

                                </div>

                            </div>

                        <?php endwhile; ?>

                    </div>


                    <div class="catalog-empty" id="catalogEmpty">

                        <i class="fas fa-map-location-dot d-block"></i>

                        <strong>Destinasi Tidak Ditemukan</strong>

                        <div class="mt-1">
                            Coba kata kunci atau kategori lainnya.
                        </div>

                    </div>

                </div>

            </div>

        </div>


        <!-- RINGKASAN TIKET -->

        <div class="col-lg-4">

            <div class="detail-panel transaction-panel">

                <div class="detail-panel-header">

                    <h5>
                        <i class="fas fa-receipt me-2" style="color:#2786B9;"></i>
                        Ringkasan Tiket
                    </h5>

                    <p>Lengkapi transaksi dan jumlah tiket.</p>

                </div>

                <div class="detail-panel-body">

                    <form method="POST"
                          action="index.php?page=detailpenjualan"
                          id="formDetailTiket">

                        <div class="transaction-form">

                            <label class="transaction-label">
                                Transaksi Penjualan
                            </label>

                            <select
                                name="PenjualanID"
                                class="transaction-select"
                                id="pilihTransaksi"
                                required
                            >

                                <option value="">-- Pilih Transaksi --</option>

                                <?php
                                mysqli_data_seek($penjualan, 0);

                                while ($j = mysqli_fetch_assoc($penjualan)):
                                ?>

                                    <option value="<?= (int)$j['PenjualanID']; ?>">
                                        Transaksi #<?= (int)$j['PenjualanID']; ?>
                                        - <?= htmlspecialchars($j['TanggalPenjualan'] ?? ''); ?>
                                    </option>

                                <?php endwhile; ?>

                            </select>

                        </div>


                        <input
                            type="hidden"
                            name="ProdukID"
                            id="produkID"
                            value=""
                        >

                        <div class="selected-product" id="selectedProduct">

                            <div class="selection-placeholder" id="selectionPlaceholder">

                                <i class="fas fa-ticket-alt"></i>

                                Belum ada destinasi dipilih.
                                <br>
                                Silakan pilih salah satu card destinasi.

                            </div>

                            <div id="selectedProductInfo" style="display:none;">

                                <div class="selected-product-title">
                                    DESTINASI TERPILIH
                                </div>

                                <div class="selected-product-name" id="selectedName">-</div>

                                <div class="selected-product-info" id="selectedLocation">-</div>

                                <div class="selected-product-info mt-1" id="selectedStock">-</div>

                                <div class="quantity-control">

                                    <button type="button" id="kurangiJumlah">−</button>

                                    <input
                                        type="number"
                                        name="JumlahProduk"
                                        id="jumlahTiket"
                                        value="1"
                                        min="1"
                                        max="1"
                                        required
                                    >

                                    <button type="button" id="tambahJumlah">+</button>

                                </div>

                                <div class="quantity-help">
                                    Jumlah tiket tidak boleh melebihi stok tersedia.
                                </div>

                            </div>

                        </div>


                        <div class="transaction-line">
                            <span>Harga satuan</span>
                            <strong id="hargaSatuan">Rp 0</strong>
                        </div>

                        <div class="transaction-line">
                            <span>Jumlah tiket</span>
                            <strong id="jumlahRingkasan">0 tiket</strong>
                        </div>

                        <div class="transaction-total">
                            <span>Subtotal</span>
                            <strong id="subtotalTiket">Rp 0</strong>
                        </div>


                        <button
                            type="submit"
                            name="tambah"
                            class="btn-save-ticket"
                            id="btnSimpanTiket"
                            disabled
                        >
                            <i class="fas fa-plus-circle me-2"></i>
                            Tambahkan ke Transaksi
                        </button>

                    </form>

                </div>

            </div>

        </div>

    </div>

</div>


    </div>




<!-- ================= DAFTAR DETAIL TIKET ================= -->

<div class="detail-panel detail-list-panel">

    <div class="detail-panel-header">

        <div class="d-flex justify-content-between align-items-center flex-wrap gap-3">

            <div>
                <h5>Daftar Detail Tiket</h5>
                <p>Data tiket yang sudah ditambahkan ke transaksi.</p>
            </div>

            <div class="detail-search-area">

                <input
                    type="text"
                    class="detail-search"
                    id="cariDetailTiket"
                    placeholder="Cari ID, destinasi, harga, jumlah, subtotal..."
                    autocomplete="off"
                >

                <button type="button"
                        class="btn-cari-detail"
                        id="tombolCariDetail">
                    <i class="fas fa-search me-1"></i>
                    Cari
                </button>

                <button type="button"
                        class="btn-reset-detail"
                        id="tombolResetDetail">
                    <i class="fas fa-undo me-1"></i>
                    Reset
                </button>

            </div>

        </div>

    </div>


    <div class="detail-panel-body">

        <small class="text-muted d-block mb-3" id="infoPencarian">
            Menampilkan <?= $totalDetail; ?> dari <?= $totalDetail; ?> data detail tiket.
        </small>

        <div class="detail-table-wrap">

            <table class="detail-table" id="tabelDetailTiket">

                <thead>
                    <tr>
                        <th>ID Detail</th>
                        <th>ID Transaksi</th>
                        <th>Destinasi Wisata</th>
                        <th>Harga Satuan</th>
                        <th>Jumlah Tiket</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>

                <tbody>

                    <?php if ($totalDetail > 0): ?>

                        <?php while ($row = mysqli_fetch_assoc($data)): ?>

                            <tr>

                                <td>
                                    <span class="detail-id">
                                        #<?= (int)$row['DetailID']; ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="detail-id">
                                        #<?= (int)$row['PenjualanID']; ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="detail-name">
                                        <?= htmlspecialchars($row['NamaProduk'] ?? '-'); ?>
                                    </span>
                                </td>

                                <td>
                                    <?= formatRupiah($row['HargaSatuan']); ?>
                                </td>

                                <td>
                                    <span class="detail-quantity">
                                        <?= (int)$row['JumlahProduk']; ?> tiket
                                    </span>
                                </td>

                                <td>
                                    <strong>
                                        <?= formatRupiah($row['Subtotal']); ?>
                                    </strong>
                                </td>

                                <td>
                                    <a
                                        href="index.php?page=detailpenjualan&hapus=<?= (int)$row['DetailID']; ?>"
                                        class="btn-detail-delete"
                                        onclick="return confirm('Hapus detail tiket ini? Stok akan dikembalikan.')"
                                    >
                                        <i class="fas fa-trash me-1"></i>
                                        Hapus
                                    </a>
                                </td>

                            </tr>

                        <?php endwhile; ?>

                    <?php else: ?>

                        <tr>
                            <td colspan="7" class="table-empty">
                                Belum ada data detail tiket.
                            </td>
                        </tr>

                    <?php endif; ?>

                </tbody>

            </table>

        </div>

    </div>

</div>




<!-- =====================================================
     JAVASCRIPT DETAIL TIKET
===================================================== -->

<script>



// ==========================================
// 1. PENCARIAN DAN FILTER KATALOG
// ==========================================

const kartuDestinasi = Array.from(
    document.querySelectorAll('.catalog-card')
);

const inputCariDestinasi = document.getElementById('cariDestinasi');

const tombolCariDestinasi = document.getElementById('tombolCariDestinasi');

const tombolResetDestinasi = document.getElementById('tombolResetDestinasi');

const tombolKategori = document.querySelectorAll('.category-button');

const jumlahHasil = document.getElementById('jumlahHasil');

const katalogKosong = document.getElementById('catalogEmpty');

let kategoriAktif = 'semua';
let kataKunciAktif = '';


// ==========================================
// FUNGSI MEMERIKSA KATA KUNCI
// ==========================================

function cocokDenganKataKunci(kartu, kataKunci) {

    const nama = kartu.dataset.nama.toLowerCase();

    const jenis = kartu.dataset.jenis.toLowerCase();

    const lokasi = kartu.dataset.lokasi.toLowerCase();

    const id = String(kartu.dataset.id);

    const harga = Number(kartu.dataset.harga) || 0;

    const stok = Number(kartu.dataset.stok) || 0;


    // Memeriksa rentang harga.
    // Contoh: 50000-100000.

    const cocokRentang = kataKunci.match(
        /^([0-9][0-9.,]*)-([0-9][0-9.,]*)$/
    );

    if (cocokRentang) {

        const hargaMinimum = Number(
            cocokRentang[1].replace(/[^0-9]/g, '')
        );

        const hargaMaksimum = Number(
            cocokRentang[2].replace(/[^0-9]/g, '')
        );

        const minimum = Math.min(hargaMinimum, hargaMaksimum);

        const maksimum = Math.max(hargaMinimum, hargaMaksimum);

        return harga >= minimum && harga <= maksimum;
    }


    // Memeriksa pencarian angka.
    // Angka dapat dicocokkan dengan ID, harga, atau stok.

    if (/^[0-9.,]+$/.test(kataKunci)) {

        const angka = kataKunci.replace(/[^0-9]/g, '');

        const idAngka = String(id);

        const hargaAngka = String(Math.round(harga));

        const stokAngka = String(stok);

        return (
            idAngka.includes(angka) ||
            hargaAngka.includes(angka) ||
            stokAngka.includes(angka)
        );
    }


    // Memeriksa nama, jenis, atau lokasi.

    return (
        nama.includes(kataKunci) ||
        jenis.includes(kataKunci) ||
        lokasi.includes(kataKunci)
    );

}


// ==========================================
// FUNGSI MENJALANKAN PENCARIAN
// ==========================================

function filterDestinasi() {

    // Gunakan kata kunci terakhir yang sudah dikirim lewat tombol Cari.
    const daftarKata = kataKunciAktif.split(/\s+/).filter(Boolean);

    let jumlahTampil = 0;


    kartuDestinasi.forEach(kartu => {

        const jenis = kartu.dataset.jenis.toLowerCase();

        // Memeriksa kategori yang dipilih.
        const cocokKategori =
            kategoriAktif === 'semua' ||
            jenis === kategoriAktif;


        // Semua kata kunci harus cocok.
        const cocokPencarian = daftarKata.every(kata =>
            cocokDenganKataKunci(kartu, kata)
        );


        // Menggabungkan pencarian dan kategori.
        const tampil = cocokKategori && cocokPencarian;

        kartu.style.display = tampil ? '' : 'none';

        if (tampil) {
            jumlahTampil++;
        }

    });


    // Memperbarui jumlah hasil.
    jumlahHasil.textContent =
        'Menampilkan ' + jumlahTampil +
        ' dari ' + kartuDestinasi.length + ' destinasi.';


    // Menampilkan pesan jika hasil kosong.
    katalogKosong.style.display =
        jumlahTampil === 0 ? 'block' : 'none';

}


// ==========================================
// TOMBOL CARI
// ==========================================

// Pencarian hanya berjalan ketika tombol diklik.
tombolCariDestinasi.addEventListener('click', function () {

    kataKunciAktif = inputCariDestinasi.value.toLowerCase().trim();
    filterDestinasi();

});


// Pencarian juga berjalan ketika Enter ditekan.
inputCariDestinasi.addEventListener('keydown', function(event) {

    if (event.key === 'Enter') {

        event.preventDefault();

        kataKunciAktif = inputCariDestinasi.value.toLowerCase().trim();
        filterDestinasi();

    }

});


// ==========================================
// TOMBOL RESET
// ==========================================

tombolResetDestinasi.addEventListener('click', function() {

    // Mengosongkan input pencarian.
    inputCariDestinasi.value = '';
    kataKunciAktif = '';

    // Mengembalikan kategori ke Semua Destinasi.
    kategoriAktif = 'semua';

    tombolKategori.forEach(tombol => {

        tombol.classList.remove('active');

        if (tombol.dataset.category === 'semua') {
            tombol.classList.add('active');
        }

    });

    // Menampilkan kembali seluruh destinasi.
    filterDestinasi();

});


// ==========================================
// FILTER KATEGORI
// ==========================================

tombolKategori.forEach(tombol => {

    tombol.addEventListener('click', function() {

        tombolKategori.forEach(item => {
            item.classList.remove('active');
        });

        this.classList.add('active');

        kategoriAktif = this.dataset.category;

        // Tetap menggunakan kata kunci terakhir yang sudah dikirim lewat Cari.
        filterDestinasi();

    });

});


// ==========================================
// AKHIR PENCARIAN KATALOG
// ==========================================





// ==========================================
// 2. PEMILIHAN DESTINASI
// ==========================================

const inputProdukID = document.getElementById('produkID');

const placeholderPilihan = document.getElementById('selectionPlaceholder');

const informasiPilihan = document.getElementById('selectedProductInfo');

const namaTerpilih = document.getElementById('selectedName');

const lokasiTerpilih = document.getElementById('selectedLocation');

const stokTerpilih = document.getElementById('selectedStock');

const hargaSatuan = document.getElementById('hargaSatuan');

const jumlahTiket = document.getElementById('jumlahTiket');

const jumlahRingkasan = document.getElementById('jumlahRingkasan');

const subtotalTiket = document.getElementById('subtotalTiket');

const tombolSimpan = document.getElementById('btnSimpanTiket');

const tombolKurang = document.getElementById('kurangiJumlah');

const tombolTambahJumlah = document.getElementById('tambahJumlah');

let produkTerpilih = null;


// Format angka menjadi Rupiah.
function formatRupiahJS(angka) {

    return 'Rp ' + Number(angka).toLocaleString('id-ID');

}


// Memperbarui ringkasan harga.
function perbaruiRingkasan() {

    if (!produkTerpilih) {
        return;
    }

    let jumlah = parseInt(jumlahTiket.value) || 1;

    const stok = produkTerpilih.stok;

    if (jumlah < 1) {
        jumlah = 1;
    }

    if (jumlah > stok) {
        jumlah = stok;
    }

    jumlahTiket.value = jumlah;

    const harga = produkTerpilih.harga;
    const subtotal = harga * jumlah;

    hargaSatuan.textContent = formatRupiahJS(harga);

    jumlahRingkasan.textContent = jumlah + ' tiket';

    subtotalTiket.textContent = formatRupiahJS(subtotal);

    tombolSimpan.disabled = !document.getElementById('pilihTransaksi').value;

}


// Memilih destinasi dari card.
function pilihDestinasi(kartu) {

    const stok = parseInt(kartu.dataset.stok) || 0;

    if (stok < 1) {
        return;
    }

    produkTerpilih = {
        id: kartu.dataset.id,
        nama: kartu.dataset.nama,
        jenis: kartu.dataset.jenis,
        lokasi: kartu.dataset.lokasi,
        harga: parseFloat(kartu.dataset.harga) || 0,
        stok: stok
    };


    // Menandai card yang dipilih.
    kartuDestinasi.forEach(item => {
        item.classList.remove('selected');

        const tombol = item.querySelector('.catalog-select');

        if (!item.classList.contains('unavailable')) {
            tombol.innerHTML =
                '<i class="fas fa-plus me-1"></i> Pilih Destinasi';
        }
    });

    kartu.classList.add('selected');

    kartu.querySelector('.catalog-select').innerHTML =
        '<i class="fas fa-check me-1"></i> Dipilih';


    // Menampilkan informasi destinasi.
    inputProdukID.value = produkTerpilih.id;

    placeholderPilihan.style.display = 'none';

    informasiPilihan.style.display = 'block';

    namaTerpilih.textContent = produkTerpilih.nama;

    lokasiTerpilih.textContent =
        produkTerpilih.jenis + ' • ' + produkTerpilih.lokasi;

    stokTerpilih.textContent =
        'Stok tersedia: ' + produkTerpilih.stok + ' tiket';


    // Mengatur jumlah tiket.
    jumlahTiket.value = 1;
    jumlahTiket.min = 1;
    jumlahTiket.max = produkTerpilih.stok;

    perbaruiRingkasan();

}


// Event tombol pilih pada setiap card.
kartuDestinasi.forEach(kartu => {

    const tombol = kartu.querySelector('.catalog-select');

    tombol.addEventListener('click', function () {

        pilihDestinasi(kartu);

    });

});


// ==========================================
// 3. PENGATUR JUMLAH TIKET
// ==========================================

tombolKurang.addEventListener('click', function () {

    if (!produkTerpilih) return;

    let jumlah = parseInt(jumlahTiket.value) || 1;

    if (jumlah > 1) {
        jumlah--;
    }

    jumlahTiket.value = jumlah;

    perbaruiRingkasan();

});


tombolTambahJumlah.addEventListener('click', function () {

    if (!produkTerpilih) return;

    let jumlah = parseInt(jumlahTiket.value) || 1;

    if (jumlah < produkTerpilih.stok) {
        jumlah++;
    }

    jumlahTiket.value = jumlah;

    perbaruiRingkasan();

});


jumlahTiket.addEventListener('input', function () {

    perbaruiRingkasan();

});


// ==========================================
// 4. PILIH TRANSAKSI
// ==========================================

const pilihTransaksi = document.getElementById('pilihTransaksi');

pilihTransaksi.addEventListener('change', function () {

    tombolSimpan.disabled =
        !this.value || !produkTerpilih;

});


// ==========================================
// 5. VALIDASI SEBELUM SIMPAN
// ==========================================

document.getElementById('formDetailTiket').addEventListener('submit', function (event) {

    if (!pilihTransaksi.value) {

        event.preventDefault();

        alert('Silakan pilih transaksi penjualan.');

        return;
    }

    if (!produkTerpilih || !inputProdukID.value) {

        event.preventDefault();

        alert('Silakan pilih destinasi wisata terlebih dahulu.');

        return;
    }

    const jumlah = parseInt(jumlahTiket.value) || 0;

    if (jumlah < 1 || jumlah > produkTerpilih.stok) {

        event.preventDefault();

        alert('Jumlah tiket tidak valid atau melebihi stok.');

        return;
    }

    tombolSimpan.disabled = true;

    tombolSimpan.innerHTML =
        '<i class="fas fa-spinner fa-spin me-2"></i> Menyimpan...';

});


// ==========================================
// 6. PENCARIAN DAFTAR DETAIL TIKET
// ==========================================

// ==========================================
// 6. PENCARIAN DAFTAR DETAIL TIKET
// ==========================================

const inputCariDetail = document.getElementById('cariDetailTiket');

const tombolCariDetail = document.getElementById('tombolCariDetail');

const tombolResetDetail = document.getElementById('tombolResetDetail');

const tabelDetail = document.getElementById('tabelDetailTiket');

const infoPencarian = document.getElementById('infoPencarian');

const semuaBaris = Array.from(
    tabelDetail.querySelectorAll('tbody tr')
).filter(baris => !baris.querySelector('.table-empty'));


// Mengubah teks harga menjadi angka.
// Contoh: Rp 35.000 menjadi 35000.
function angkaDariHarga(teks) {

    return Number(teks.replace(/[^0-9]/g, '')) || 0;

}


// Memeriksa apakah isi satu baris cocok dengan kata kunci.
function cocokDetailTiket(baris, kataKunci) {

    const sel = baris.querySelectorAll('td');

    const idDetail = sel[0]?.textContent.trim().replace('#', '') || '';

    const idTransaksi = sel[1]?.textContent.trim().replace('#', '') || '';

    const destinasi = sel[2]?.textContent.toLowerCase() || '';

    const hargaTeks = sel[3]?.textContent || '';

    const jumlahTeks = sel[4]?.textContent || '';

    const subtotalTeks = sel[5]?.textContent || '';

    const harga = angkaDariHarga(hargaTeks);

    const subtotal = angkaDariHarga(subtotalTeks);

    const jumlah = Number(jumlahTeks.replace(/[^0-9]/g, '')) || 0;


    // Pencarian rentang harga.
    // Contoh: 30000-70000.
    const rentang = kataKunci.match(
        /^([0-9][0-9.,]*)-([0-9][0-9.,]*)$/
    );

    if (rentang) {

        const angka1 = Number(rentang[1].replace(/[^0-9]/g, ''));

        const angka2 = Number(rentang[2].replace(/[^0-9]/g, ''));

        const minimum = Math.min(angka1, angka2);

        const maksimum = Math.max(angka1, angka2);

        return (
            (harga >= minimum && harga <= maksimum) ||
            (subtotal >= minimum && subtotal <= maksimum)
        );

    }


    // Pencarian angka untuk ID, harga, jumlah, dan subtotal.
    if (/^[0-9.,]+$/.test(kataKunci)) {

        const angka = kataKunci.replace(/[^0-9]/g, '');

        return (
            idDetail.includes(angka) ||
            idTransaksi.includes(angka) ||
            String(harga).includes(angka) ||
            String(jumlah).includes(angka) ||
            String(subtotal).includes(angka)
        );

    }


    // Pencarian teks untuk nama destinasi dan isi baris lainnya.
    return baris.textContent.toLowerCase().includes(kataKunci);

}


// Menjalankan pencarian setelah tombol Cari ditekan.
function jalankanPencarianDetail() {

    const kataKunci = inputCariDetail.value.toLowerCase().trim();

    const daftarKata = kataKunci.split(/\s+/).filter(Boolean);

    let jumlahDitemukan = 0;

    semuaBaris.forEach(baris => {

        // Setiap kata harus ditemukan pada data baris yang sama.
        const cocok = daftarKata.every(kata =>
            cocokDetailTiket(baris, kata)
        );

        baris.style.display = cocok ? '' : 'none';

        if (cocok) {
            jumlahDitemukan++;
        }

    });


    infoPencarian.textContent =
        'Menampilkan ' + jumlahDitemukan +
        ' dari ' + semuaBaris.length + ' data detail tiket.';

}


// Tombol Cari.
tombolCariDetail.addEventListener('click', function() {

    jalankanPencarianDetail();

});


// Enter juga menjalankan pencarian.
inputCariDetail.addEventListener('keydown', function(event) {

    if (event.key === 'Enter') {

        event.preventDefault();

        jalankanPencarianDetail();

    }

});


// Tombol Reset.
tombolResetDetail.addEventListener('click', function() {

    inputCariDetail.value = '';

    semuaBaris.forEach(baris => {
        baris.style.display = '';
    });

    infoPencarian.textContent =
        'Menampilkan ' + semuaBaris.length +
        ' dari ' + semuaBaris.length + ' data detail tiket.';

});


// ==========================================
// 7. TAMPILKAN / TUTUP FORM TAMBAH DETAIL
// ==========================================

const tombolTambahDetail = document.getElementById('tombolTambahDetail');

const tombolTutupTambah = document.getElementById('tombolTutupTambah');

const areaTambahDetail = document.getElementById('areaTambahDetail');


// Menampilkan katalog dan ringkasan tiket.
tombolTambahDetail.addEventListener('click', function() {

    areaTambahDetail.classList.add('tampil');

    tombolTambahDetail.style.display = 'none';

    areaTambahDetail.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });

});


// Menutup area tambah detail.
tombolTutupTambah.addEventListener('click', function() {

    areaTambahDetail.classList.remove('tampil');

    tombolTambahDetail.style.display = 'inline-block';

    tombolTambahDetail.scrollIntoView({
        behavior: 'smooth',
        block: 'center'
    });

});
</script>
