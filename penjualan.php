<?php
/* ==========================================
   HALAMAN PENJUALAN TIKET
   Mengelola transaksi, diskon member,
   diskon target, dan laporan penjualan.
========================================== */

include "koneksi.php";

date_default_timezone_set('Asia/Jakarta');

if (!$koneksi) {
    die("Koneksi database gagal!");
}


// ==========================================
// FUNGSI BANTU
// ==========================================

function aman($teks) {
    return htmlspecialchars((string)$teks, ENT_QUOTES, 'UTF-8');
}

function rupiah($angka) {
    return 'Rp ' . number_format((float)$angka, 0, ',', '.');
}

function waktuTransaksi($tanggal) {

    $tanggal = trim($tanggal);
    $tanggalValid = DateTime::createFromFormat('!Y-m-d', $tanggal);

    if (!$tanggalValid || $tanggalValid->format('Y-m-d') !== $tanggal) {
        die("Format tanggal tidak valid.");
    }

    return $tanggal . ' ' . date('H:i:s');
}


// ==========================================
// MEMASTIKAN PENGATURAN DISKON TERSEDIA
// ==========================================

$buatTabelPengaturan = "
    CREATE TABLE IF NOT EXISTS pengaturan_diskon_target (
        ID INT NOT NULL PRIMARY KEY,
        MinimalPembelian DECIMAL(15,2) NOT NULL DEFAULT 300000,
        PersentaseDiskon DECIMAL(5,2) NOT NULL DEFAULT 5,
        UpdatedAt TIMESTAMP DEFAULT CURRENT_TIMESTAMP
            ON UPDATE CURRENT_TIMESTAMP
    )
";

if (!mysqli_query($koneksi, $buatTabelPengaturan)) {
    die("Gagal membuat pengaturan diskon: " . mysqli_error($koneksi));
}

mysqli_query(
    $koneksi,
    "INSERT IGNORE INTO pengaturan_diskon_target
     (ID, MinimalPembelian, PersentaseDiskon)
     VALUES (1, 300000, 5)"
);


// ==========================================
// SIMPAN PENGATURAN DISKON TARGET
// ==========================================

if (isset($_POST['simpanDiskonTarget'])) {

    $minimalPembelian = (float)($_POST['MinimalPembelian'] ?? 0);
    $persentaseDiskon = (float)($_POST['PersentaseDiskon'] ?? 0);

    if ($minimalPembelian <= 0) {
        die("Minimal pembelian harus lebih dari Rp0.");
    }

    if ($persentaseDiskon < 0 || $persentaseDiskon > 100) {
        die("Persentase diskon harus antara 0 sampai 100.");
    }

    $stmt = mysqli_prepare(
        $koneksi,
        "UPDATE pengaturan_diskon_target
         SET MinimalPembelian = ?,
             PersentaseDiskon = ?
         WHERE ID = 1"
    );

    mysqli_stmt_bind_param(
        $stmt,
        "dd",
        $minimalPembelian,
        $persentaseDiskon
    );

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal menyimpan pengaturan diskon: " . mysqli_stmt_error($stmt));
    }

    mysqli_stmt_close($stmt);

    header("Location: index.php?page=penjualan");
    exit;
}


// ==========================================
// MENGAMBIL PENGATURAN DISKON TARGET
// ==========================================

$hasilPengaturan = mysqli_query(
    $koneksi,
    "SELECT MinimalPembelian, PersentaseDiskon
     FROM pengaturan_diskon_target
     WHERE ID = 1"
);

$pengaturanDiskon = mysqli_fetch_assoc($hasilPengaturan);

$minimalTarget = (float)$pengaturanDiskon['MinimalPembelian'];
$persentaseTarget = (float)$pengaturanDiskon['PersentaseDiskon'];


// ==========================================
// TAMBAH DATA PENJUALAN
// ==========================================

if (isset($_POST['tambah'])) {

    $tanggal = waktuTransaksi($_POST['TanggalPenjualan']);
    $pelanggan = (int)$_POST['PelangganID'];
    $user = (int)$_POST['UserID'];
    $metode = $_POST['MetodePembayaran'];

    // Memastikan pelanggan terdaftar.
    $cekPelanggan = mysqli_prepare(
        $koneksi,
        "SELECT PelangganID FROM pelanggan WHERE PelangganID = ?"
    );

    mysqli_stmt_bind_param($cekPelanggan, "i", $pelanggan);
    mysqli_stmt_execute($cekPelanggan);

    $hasilPelanggan = mysqli_stmt_get_result($cekPelanggan);

    if (mysqli_num_rows($hasilPelanggan) === 0) {
        die("Pelanggan tidak ditemukan.");
    }

    mysqli_stmt_close($cekPelanggan);

    // Menyimpan transaksi awal.
    // Nilai subtotal dan diskon dihitung dari detail tiket.
    $stmt = mysqli_prepare(
        $koneksi,
        "INSERT INTO penjualan
        (TanggalPenjualan, Subtotal, DiskonMember, DiskonTarget,
         TotalHarga, PelangganID, UserID, MetodePembayaran)
        VALUES (?, 0, 0, 0, 0, ?, ?, ?)"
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


// ==========================================
// HAPUS DATA PENJUALAN
// ==========================================

if (isset($_GET['hapus'])) {

    $id = (int)$_GET['hapus'];

    mysqli_begin_transaction($koneksi);

    // Mengembalikan stok destinasi.
    $stmtStok = mysqli_prepare(
        $koneksi,
        "UPDATE produk p
         INNER JOIN (
             SELECT ProdukID, SUM(JumlahProduk) AS TotalJumlah
             FROM detailpenjualan
             WHERE PenjualanID = ?
             GROUP BY ProdukID
         ) d ON p.ProdukID = d.ProdukID
         SET p.Stok = p.Stok + d.TotalJumlah"
    );

    mysqli_stmt_bind_param($stmtStok, "i", $id);
    $berhasilStok = mysqli_stmt_execute($stmtStok);
    mysqli_stmt_close($stmtStok);

    // Menghapus detail tiket terlebih dahulu.
    $stmtDetail = mysqli_prepare(
        $koneksi,
        "DELETE FROM detailpenjualan WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param($stmtDetail, "i", $id);
    $berhasilDetail = mysqli_stmt_execute($stmtDetail);
    mysqli_stmt_close($stmtDetail);

    // Menghapus transaksi utama.
    $stmt = mysqli_prepare(
        $koneksi,
        "DELETE FROM penjualan WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    $berhasilPenjualan = mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);

    if ($berhasilStok && $berhasilDetail && $berhasilPenjualan) {
        mysqli_commit($koneksi);
    } else {
        mysqli_rollback($koneksi);
        die("Gagal menghapus transaksi: " . mysqli_error($koneksi));
    }

    header("Location: index.php?page=penjualan");
    exit;
}


// ==========================================
// EDIT DATA PENJUALAN
// ==========================================

if (isset($_POST['edit'])) {

    $id = (int)$_POST['PenjualanID'];
    $tanggal = waktuTransaksi($_POST['TanggalPenjualan']);
    $pelanggan = (int)$_POST['PelangganID'];
    $user = (int)$_POST['UserID'];
    $metode = $_POST['MetodePembayaran'];

    $stmt = mysqli_prepare(
        $koneksi,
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


// ==========================================
// PERHITUNGAN SUBTOTAL DAN DUA DISKON
// ==========================================

// Subtotal diambil dari seluruh detail tiket.
// Member mendapatkan diskon 10%.
// Umum tidak mendapatkan diskon member.
// Diskon target berlaku untuk Member dan Umum
// apabila subtotal mencapai minimal pembelian.
//
// Diskon target dihitung setelah diskon member.

$sqlHitung = "
    UPDATE penjualan p

    LEFT JOIN (
        SELECT
            PenjualanID,
            COALESCE(SUM(Subtotal), 0) AS SubtotalTransaksi
        FROM detailpenjualan
        GROUP BY PenjualanID
    ) d ON p.PenjualanID = d.PenjualanID

    LEFT JOIN pelanggan c
        ON p.PelangganID = c.PelangganID

    CROSS JOIN pengaturan_diskon_target t

    SET
        p.Subtotal = COALESCE(d.SubtotalTransaksi, 0),

        p.DiskonMember = CASE
            WHEN c.StatusMember = 'Member'
            THEN ROUND(COALESCE(d.SubtotalTransaksi, 0) * 0.10)
            ELSE 0
        END,

        p.DiskonTarget = CASE
            WHEN COALESCE(d.SubtotalTransaksi, 0) >= t.MinimalPembelian
            THEN ROUND(
                (
                    COALESCE(d.SubtotalTransaksi, 0)
                    -
                    CASE
                        WHEN c.StatusMember = 'Member'
                        THEN ROUND(COALESCE(d.SubtotalTransaksi, 0) * 0.10)
                        ELSE 0
                    END
                ) * t.PersentaseDiskon / 100
            )
            ELSE 0
        END,

        p.TotalHarga = GREATEST(
            0,
            COALESCE(d.SubtotalTransaksi, 0)
            -
            CASE
                WHEN c.StatusMember = 'Member'
                THEN ROUND(COALESCE(d.SubtotalTransaksi, 0) * 0.10)
                ELSE 0
            END
            -
            CASE
                WHEN COALESCE(d.SubtotalTransaksi, 0) >= t.MinimalPembelian
                THEN ROUND(
                    (
                        COALESCE(d.SubtotalTransaksi, 0)
                        -
                        CASE
                            WHEN c.StatusMember = 'Member'
                            THEN ROUND(COALESCE(d.SubtotalTransaksi, 0) * 0.10)
                            ELSE 0
                        END
                    ) * t.PersentaseDiskon / 100
                )
                ELSE 0
            END
        )
";

if (!mysqli_query($koneksi, $sqlHitung)) {
    die("Gagal menghitung total penjualan: " . mysqli_error($koneksi));
}


// ==========================================
// DATA UNTUK EDIT
// ==========================================

$editData = null;

if (isset($_GET['edit'])) {

    $id = (int)$_GET['edit'];

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM penjualan WHERE PenjualanID = ?"
    );

    mysqli_stmt_bind_param($stmt, "i", $id);
    mysqli_stmt_execute($stmt);

    $editData = mysqli_fetch_assoc(mysqli_stmt_get_result($stmt));

    mysqli_stmt_close($stmt);
}


// ==========================================
// DATA WISATAWAN
// ==========================================

$wisatawan = mysqli_query(
    $koneksi,
    "SELECT PelangganID, NamaPelanggan, StatusMember
     FROM pelanggan
     ORDER BY NamaPelanggan"
);


// ==========================================
// DATA PETUGAS
// ==========================================

$petugas = mysqli_query(
    $koneksi,
    "SELECT UserID, NamaUser
     FROM `user`
     WHERE Level = 'petugas'
     ORDER BY NamaUser"
);

if (!$petugas) {
    die("Gagal mengambil data petugas: " . mysqli_error($koneksi));
}


// ==========================================
// STATISTIK PENJUALAN
// ==========================================

$statistik = mysqli_query(
    $koneksi,
    "SELECT
        COUNT(*) AS JumlahTransaksi,
        COALESCE(SUM(TotalHarga), 0) AS TotalPendapatan,
        COALESCE(SUM(DiskonMember + DiskonTarget), 0) AS TotalDiskon
     FROM penjualan"
);

$stat = mysqli_fetch_assoc($statistik);


// ==========================================
// PENCARIAN DATA PENJUALAN
// ==========================================

$cari = isset($_GET['cari']) ? trim($_GET['cari']) : '';

if ($cari !== '') {

    $cariNormal = preg_replace('/\s*-\s*/', '-', $cari);

    $kataKunci = preg_split(
        '/\s+/',
        $cariNormal,
        -1,
        PREG_SPLIT_NO_EMPTY
    );

    $kondisi = [];
    $parameter = [];

    foreach ($kataKunci as $kata) {

        $keyword = "%" . $kata . "%";
        $angkaBersih = preg_replace('/[^0-9]/', '', $kata);

        if (preg_match('/^([0-9.,]+)-([0-9.,]+)$/', $kata, $cocok)) {

            $hargaAwal = (int)preg_replace('/[^0-9]/', '', $cocok[1]);
            $hargaAkhir = (int)preg_replace('/[^0-9]/', '', $cocok[2]);

            if ($hargaAwal > $hargaAkhir) {
                $sementara = $hargaAwal;
                $hargaAwal = $hargaAkhir;
                $hargaAkhir = $sementara;
            }

            $kondisi[] = "(
                p.Subtotal BETWEEN ? AND ?
                OR p.DiskonMember BETWEEN ? AND ?
                OR p.DiskonTarget BETWEEN ? AND ?
                OR p.TotalHarga BETWEEN ? AND ?
            )";

            for ($i = 0; $i < 4; $i++) {
                $parameter[] = $hargaAwal;
                $parameter[] = $hargaAkhir;
            }

        } else {

            $keywordAngka = ($angkaBersih !== '')
                ? "%" . $angkaBersih . "%"
                : "###TIDAK_ADA_ANGKA###";

            $kondisi[] = "(
                CAST(p.PenjualanID AS CHAR) LIKE ?
                OR CAST(p.PelangganID AS CHAR) LIKE ?
                OR CAST(p.UserID AS CHAR) LIKE ?

                OR DATE_FORMAT(p.TanggalPenjualan, '%d-%m-%Y') LIKE ?
                OR DATE_FORMAT(p.TanggalPenjualan, '%Y-%m-%d') LIKE ?
                OR DATE_FORMAT(p.TanggalPenjualan, '%H:%i:%s') LIKE ?

                OR LOWER(c.NamaPelanggan) LIKE LOWER(?)

                OR (
                    LOWER(?) = 'member'
                    AND LOWER(c.StatusMember) = 'member'
                )

                OR (
                    LOWER(?) = 'umum'
                    AND LOWER(c.StatusMember) = 'umum'
                )

                OR LOWER(u.NamaUser) LIKE LOWER(?)

                OR CAST(p.Subtotal AS CHAR) LIKE ?
                OR CAST(p.DiskonMember AS CHAR) LIKE ?
                OR CAST(p.DiskonTarget AS CHAR) LIKE ?
                OR CAST(p.TotalHarga AS CHAR) LIKE ?

                OR REPLACE(FORMAT(p.Subtotal, 0), ',', '.') LIKE ?
                OR REPLACE(FORMAT(p.DiskonMember, 0), ',', '.') LIKE ?
                OR REPLACE(FORMAT(p.DiskonTarget, 0), ',', '.') LIKE ?
                OR REPLACE(FORMAT(p.TotalHarga, 0), ',', '.') LIKE ?

                OR LOWER(p.MetodePembayaran) LIKE LOWER(?)
            )";

            $parameter[] = $keyword;
            $parameter[] = $keyword;
            $parameter[] = $keyword;

            $parameter[] = $keyword;
            $parameter[] = $keyword;
            $parameter[] = $keyword;

            $parameter[] = $keyword;

            $parameter[] = strtolower($kata);
            $parameter[] = strtolower($kata);

            $parameter[] = $keyword;

            $parameter[] = $keywordAngka;
            $parameter[] = $keywordAngka;
            $parameter[] = $keywordAngka;
            $parameter[] = $keywordAngka;

            $parameter[] = $keyword;
            $parameter[] = $keyword;
            $parameter[] = $keyword;
            $parameter[] = $keyword;

            $parameter[] = $keyword;
        }
    }

    $sql = "SELECT
                p.*,
                c.NamaPelanggan,
                c.StatusMember,
                u.NamaUser
            FROM penjualan p
            LEFT JOIN pelanggan c
                ON p.PelangganID = c.PelangganID
            LEFT JOIN `user` u
                ON p.UserID = u.UserID
            WHERE " . implode(" AND ", $kondisi) . "
            ORDER BY p.PenjualanID ASC";

    $stmt = mysqli_prepare($koneksi, $sql);

    if (!$stmt) {
        die("Gagal menyiapkan pencarian: " . mysqli_error($koneksi));
    }

    $tipeParameter = str_repeat("s", count($parameter));
    $referensiParameter = [];

    foreach ($parameter as $key => $value) {
        $referensiParameter[$key] = &$parameter[$key];
    }

    array_unshift($referensiParameter, $tipeParameter);
    array_unshift($referensiParameter, $stmt);

    call_user_func_array("mysqli_stmt_bind_param", $referensiParameter);

    if (!mysqli_stmt_execute($stmt)) {
        die("Gagal menjalankan pencarian: " . mysqli_stmt_error($stmt));
    }

    $data = mysqli_stmt_get_result($stmt);

} else {

    $data = mysqli_query(
        $koneksi,
        "SELECT
            p.*,
            c.NamaPelanggan,
            c.StatusMember,
            u.NamaUser
         FROM penjualan p
         LEFT JOIN pelanggan c
            ON p.PelangganID = c.PelangganID
         LEFT JOIN `user` u
            ON p.UserID = u.UserID
         ORDER BY p.PenjualanID ASC"
    );
}
?>


<style>
/* ========================================
   TEMA NAVY - TEAL KASIR WISATA
======================================== */

.penjualan-page {
    padding: 24px;
    color: #24364b;
}

.penjualan-page * {
    box-sizing: border-box;
}

.penjualan-page .page-heading {
    background: linear-gradient(115deg, #102a43 0%, #176b87 58%, #2296a6 100%);
    border-radius: 16px;
    padding: 25px 28px;
    margin-bottom: 22px;
    color: #fff;
    box-shadow: 0 9px 22px rgba(16,42,67,.13);
    display: flex;
    justify-content: space-between;
    align-items: center;
    flex-wrap: wrap;
    gap: 18px;
}

.penjualan-page .page-title {
    color: #fff;
    font-size: 26px;
    font-weight: 800;
    margin: 0 0 7px;
}

.penjualan-page .page-description {
    color: rgba(255,255,255,.82);
    font-size: 12px;
    margin: 0;
}

.penjualan-page .btn-blue {
    background: linear-gradient(120deg, #176b87, #2296a6);
    color: #fff;
    border: 0;
    border-radius: 9px;
    padding: 11px 18px;
    font-size: 13px;
    font-weight: 700;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 8px;
    transition: .2s;
}

.penjualan-page .btn-blue:hover {
    background: #145a70;
    color: #fff;
    transform: translateY(-1px);
}

.penjualan-page .page-heading .btn-blue {
    background: rgba(255,255,255,.16);
    border: 1px solid rgba(255,255,255,.28);
}

.penjualan-page .btn-light-custom {
    background: #f1f5f8;
    color: #587084;
    border: 1px solid #dce7ed;
    border-radius: 9px;
    padding: 10px 16px;
    font-size: 13px;
    font-weight: 600;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    justify-content: center;
    gap: 7px;
}

.penjualan-page .btn-edit-custom {
    background: #e8f4f7;
    color: #176b87;
    border: 1px solid #d5e9ee;
    padding: 8px 11px;
    border-radius: 7px;
}

.penjualan-page .btn-delete-custom {
    background: #fff0ef;
    color: #df625b;
    border: 1px solid #ffe0dd;
    padding: 8px 11px;
    border-radius: 7px;
}

.penjualan-page .stats-grid {
    display: grid;
    grid-template-columns: repeat(3,minmax(0,1fr));
    gap: 14px;
    margin-bottom: 22px;
}

.penjualan-page .stat-card {
    background: #fff;
    border: 1px solid #e1eaf0;
    border-top: 3px solid #2396a6;
    border-radius: 14px;
    padding: 19px 20px;
    box-shadow: 0 5px 16px rgba(31,71,91,.055);
}

.penjualan-page .stat-card:nth-child(2) {
    border-top-color: #3977bd;
}

.penjualan-page .stat-card:nth-child(3) {
    border-top-color: #25a58b;
}

.penjualan-page .stat-label {
    color: #71849a;
    font-size: 12px;
    font-weight: 600;
    margin-bottom: 9px;
}

.penjualan-page .stat-number {
    color: #183b56;
    font-size: 25px;
    font-weight: 800;
    overflow-wrap: anywhere;
}

.penjualan-page .stat-note {
    color: #91a0b1;
    font-size: 11px;
    margin-top: 6px;
}

.penjualan-page .content-card {
    background: #fff;
    border: 1px solid #e1eaf0;
    border-radius: 14px;
    box-shadow: 0 6px 20px rgba(26,65,85,.055);
    margin-bottom: 22px;
    overflow: hidden;
}

.penjualan-page .content-header {
    background: #f7fbfc;
    border-bottom: 1px solid #e7eff2;
    padding: 17px 20px;
    display: flex;
    justify-content: space-between;
    align-items: center;
    gap: 12px;
}

.penjualan-page .content-title {
    color: #17445a;
    font-size: 15px;
    font-weight: 750;
    margin: 0;
}

.penjualan-page .content-subtitle {
    color: #8b9bad;
    font-size: 11px;
    margin-top: 4px;
}

.penjualan-page .content-body {
    padding: 20px;
}

.penjualan-page .form-label {
    color: #40596d;
    font-size: 12px;
    font-weight: 700;
    margin-bottom: 7px;
}

.penjualan-page .form-control,
.penjualan-page .form-select {
    border: 1px solid #dbe6ec;
    border-radius: 8px;
    padding: 11px 13px;
    color: #334e62;
    font-size: 13px;
    box-shadow: none;
}

.penjualan-page .form-control:focus,
.penjualan-page .form-select:focus {
    border-color: #2396a6;
    box-shadow: 0 0 0 3px rgba(35,150,166,.12);
}

.penjualan-page .form-control[readonly] {
    background: #f5f8fc;
    color: #718096;
}

.penjualan-page .form-footer {
    display: flex;
    flex-wrap: wrap;
    gap: 9px;
    margin-top: 20px;
}

.penjualan-page .info-member {
    font-size: 12px;
    margin-top: 8px;
    padding: 10px 12px;
    border-radius: 9px;
    background: #fff6ed;
    border: 1px solid #ffe5d1;
    color: #a9663f;
}

.penjualan-page .info-member.umum {
    background: #edf8f9;
    border-color: #cce7eb;
    color: #176b87;
}

.penjualan-page .info-member.member {
    background: #fff6ed;
    color: #a9663f;
}

.penjualan-page .search-area {
    display: flex;
    gap: 9px;
    flex-wrap: wrap;
    margin-bottom: 18px;
}

.penjualan-page .search-input {
    flex: 1;
    min-width: 200px;
}

.penjualan-page .search-hint {
    color: #8b9bad;
    font-size: 11px;
    margin-bottom: 17px;
}

.penjualan-page .table-responsive {
    border: 1px solid #e2ebef;
    border-radius: 10px;
}

.penjualan-page .table {
    margin: 0;
    min-width: 1450px;
}

.penjualan-page .table thead th {
    background: #eaf3f6;
    color: #31566a;
    font-size: 11px;
    font-weight: 700;
    text-transform: uppercase;
    letter-spacing: .3px;
    padding: 14px 13px;
    border-bottom: 1px solid #dce9ee;
    white-space: nowrap;
}

.penjualan-page .table tbody td {
    color: #52677a;
    font-size: 12px;
    padding: 14px 13px;
    border-bottom: 1px solid #edf2f5;
    vertical-align: middle;
}

.penjualan-page .table tbody tr:hover {
    background: #f5fafb;
}

.penjualan-page .transaction-id {
    color: #176b87;
    font-weight: 750;
}

.penjualan-page .transaction-date {
    color: #233d5e;
    font-weight: 650;
    white-space: nowrap;
}

.penjualan-page .transaction-time {
    color: #91a0b1;
    font-size: 10px;
    margin-top: 4px;
}

.penjualan-page .nama-pelanggan {
    color: #183b56;
    font-weight: 700;
}

.penjualan-page .member-badge,
.penjualan-page .umum-badge {
    border-radius: 20px;
    padding: 6px 9px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.penjualan-page .member-badge {
    background: #fff1e8;
    color: #bd6b3c;
    border: 1px solid #ffe1d0;
}

.penjualan-page .umum-badge {
    background: #eaf3f6;
    color: #426477;
    border: 1px solid #dce9ee;
}

.penjualan-page .diskon-harga {
    color: #269477;
    font-weight: 700;
    white-space: nowrap;
}

.penjualan-page .total-harga {
    color: #176b87;
    font-weight: 800;
    white-space: nowrap;
}

.penjualan-page .action-buttons {
    display: flex;
    justify-content: center;
    gap: 6px;
}

.penjualan-page .data-count {
    background: #eaf3f6;
    color: #176b87;
    border: 1px solid #dce9ee;
    border-radius: 20px;
    padding: 6px 11px;
    font-size: 10px;
    font-weight: 700;
    white-space: nowrap;
}

.penjualan-page .empty-state {
    text-align: center;
    padding: 45px 15px !important;
    color: #9aa6b6 !important;
}

.penjualan-page .wisatawan-picker {
    position: relative;
    width: 100%;
}

.penjualan-page .wisatawan-search {
    position: relative;
}

.penjualan-page .wisatawan-search i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #91a0b2;
}

.penjualan-page .wisatawan-search input {
    width: 100%;
    padding: 12px 14px 12px 40px;
    border: 1px solid #dbe6ec;
    border-radius: 9px;
    font-size: 13px;
    outline: none;
}

.penjualan-page .wisatawan-results {
    display: none;
    position: absolute;
    top: calc(100% + 7px);
    left: 0;
    right: 0;
    background: white;
    border: 1px solid #e2e8f0;
    border-radius: 10px;
    box-shadow: 0 8px 25px rgba(23,43,77,.12);
    max-height: 230px;
    overflow-y: auto;
    z-index: 100;
    padding: 5px;
}

.penjualan-page .wisatawan-results.show {
    display: block;
}

.penjualan-page .wisatawan-option {
    width: 100%;
    display: flex;
    align-items: center;
    justify-content: space-between;
    gap: 10px;
    padding: 11px 12px;
    border: none;
    background: white;
    border-radius: 7px;
    text-align: left;
    cursor: pointer;
    color: #334155;
    font-size: 12px;
}

.penjualan-page .wisatawan-option:hover {
    background: #eef7f9;
}

.penjualan-page .wisatawan-option .status {
    font-size: 10px;
    padding: 5px 9px;
    border-radius: 20px;
    background: #eaf3f6;
    color: #426477;
}

.penjualan-page .wisatawan-option .status.member {
    background: #fff0e8;
    color: #c96b3c;
}

.penjualan-page .wisatawan-empty {
    display: none;
    padding: 17px;
    text-align: center;
    color: #94a3b8;
    font-size: 12px;
}

.penjualan-page .wisatawan-selected {
    display: none;
    margin-top: 9px;
    padding: 10px 12px;
    border: 1px solid #cce7eb;
    background: #edf8f9;
    border-radius: 9px;
    font-size: 12px;
    color: #176b87;
}

.penjualan-page .diskon-setting-card {
    background: linear-gradient(120deg,#f3fafb,#f8fcfd);
    border: 1px solid #dcebef;
    border-radius: 12px;
    padding: 18px;
}

.penjualan-page .diskon-setting-card .setting-title {
    color: #17445a;
    font-size: 14px;
    font-weight: 750;
    margin-bottom: 5px;
}

.penjualan-page .setting-description {
    color: #8295a5;
    font-size: 11px;
    margin-bottom: 15px;
}

.penjualan-page .setting-info {
    background: #fff;
    border: 1px solid #e2edf0;
    border-radius: 9px;
    padding: 12px;
    height: 100%;
}

.penjualan-page .setting-info small {
    display: block;
    color: #8496a5;
    font-size: 11px;
    margin-bottom: 5px;
}

.penjualan-page .setting-info strong {
    color: #176b87;
    font-size: 20px;
    font-weight: 800;
}

@media (max-width: 768px) {
    .penjualan-page { padding: 15px; }
    .penjualan-page .page-heading { padding: 20px; }
    .penjualan-page .page-title { font-size: 23px; }
    .penjualan-page .stats-grid { grid-template-columns: 1fr; }
    .penjualan-page .content-body { padding: 15px; }
}
</style>


<div class="penjualan-page">

    <!-- JUDUL HALAMAN -->
    <div class="page-heading">
        <div>
            <h2 class="page-title">Penjualan Tiket</h2>
            <p class="page-description">
                Kelola transaksi pembelian tiket destinasi wisata.
            </p>
        </div>

        <?php if (!$editData) { ?>
            <button type="button"
                    class="btn-blue"
                    onclick="tampilkanFormPenjualan()">
                <i class="fas fa-plus"></i>
                Tambah Penjualan
            </button>
        <?php } ?>
    </div>


    <!-- STATISTIK PENJUALAN -->
    <div class="stats-grid">

        <div class="stat-card">
            <div class="stat-label">Total Transaksi</div>
            <div class="stat-number">
                <?= number_format((int)$stat['JumlahTransaksi'], 0, ',', '.') ?>
            </div>
            <div class="stat-note">Seluruh transaksi yang tercatat</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Pendapatan</div>
            <div class="stat-number">
                <?= rupiah($stat['TotalPendapatan']) ?>
            </div>
            <div class="stat-note">Pendapatan setelah diskon</div>
        </div>

        <div class="stat-card">
            <div class="stat-label">Total Diskon Keseluruhan</div>
            <div class="stat-number">
                <?= rupiah($stat['TotalDiskon']) ?>
            </div>
            <div class="stat-note">Akumulasi diskon member dan target</div>
        </div>

    </div>


    <!-- FORM TAMBAH / EDIT -->
    <div class="content-card"
         id="formPenjualan"
         style="<?= $editData ? '' : 'display:none;' ?>">

        <div class="content-header">
            <div>
                <h5 class="content-title">
                    <?= $editData ? 'Edit Data Penjualan' : 'Tambah Penjualan Baru' ?>
                </h5>
                <div class="content-subtitle">
                    Lengkapi informasi transaksi penjualan tiket.
                </div>
            </div>

            <?php if (!$editData) { ?>
                <button type="button"
                        class="btn-light-custom"
                        onclick="tutupFormPenjualan()">
                    <i class="fas fa-times"></i> Tutup
                </button>
            <?php } ?>
        </div>

        <div class="content-body">

            <form method="POST"
                  action="index.php?page=penjualan<?= $editData ? '&edit=' . (int)$editData['PenjualanID'] : '' ?>">

                <?php if ($editData) { ?>
                    <input type="hidden"
                           name="PenjualanID"
                           value="<?= (int)$editData['PenjualanID'] ?>">
                <?php } ?>

                <div class="row g-3">

                    <!-- TANGGAL -->
                    <div class="col-md-6">
                        <label class="form-label">Tanggal Penjualan</label>
                        <input type="date"
                               name="TanggalPenjualan"
                               class="form-control"
                               required
                               value="<?= aman(
                                   isset($editData['TanggalPenjualan'])
                                   ? date('Y-m-d', strtotime($editData['TanggalPenjualan']))
                                   : date('Y-m-d')
                               ) ?>">
                        <small class="text-muted">
                            <i class="far fa-clock"></i>
                            Waktu transaksi tercatat otomatis.
                        </small>
                    </div>


                    <!-- WISATAWAN -->
                    <div class="col-md-6">
                        <label class="form-label">Wisatawan</label>

                        <div class="wisatawan-picker">

                            <input type="hidden"
                                   name="PelangganID"
                                   id="PelangganID"
                                   value="<?= aman($editData['PelangganID'] ?? '') ?>">

                            <div class="wisatawan-search">
                                <i class="fas fa-search"></i>
                                <input type="text"
                                       id="cariWisatawan"
                                       placeholder="Cari nama wisatawan..."
                                       autocomplete="off">
                            </div>

                            <div class="wisatawan-results" id="hasilWisatawan">

                                <?php while ($w = mysqli_fetch_assoc($wisatawan)) { ?>

                                    <button type="button"
                                            class="wisatawan-option"
                                            data-id="<?= (int)$w['PelangganID'] ?>"
                                            data-nama="<?= aman($w['NamaPelanggan']) ?>"
                                            data-status="<?= aman($w['StatusMember']) ?>">

                                        <span><?= aman($w['NamaPelanggan']) ?></span>

                                        <span class="status <?= $w['StatusMember'] === 'Member' ? 'member' : '' ?>">
                                            <?= aman($w['StatusMember']) ?>
                                        </span>

                                    </button>

                                <?php } ?>

                                <div class="wisatawan-empty" id="wisatawanKosong">
                                    Wisatawan tidak ditemukan.
                                </div>

                            </div>
                        </div>

                        <div class="wisatawan-selected" id="wisatawanTerpilih"></div>

                        <div id="infoMember" class="info-member">
                            Pilih wisatawan untuk melihat informasi diskon.
                        </div>
                    </div>


                    <!-- PETUGAS -->
                    <div class="col-md-6">
                        <label class="form-label">Petugas</label>

                        <select name="UserID" class="form-select" required>
                            <option value="">-- Pilih Petugas --</option>

                            <?php while ($u = mysqli_fetch_assoc($petugas)) { ?>
                                <option value="<?= (int)$u['UserID'] ?>"
                                    <?= (
                                        isset($editData['UserID']) &&
                                        $editData['UserID'] == $u['UserID']
                                    ) ? 'selected' : '' ?>>
                                    <?= aman($u['NamaUser']) ?>
                                </option>
                            <?php } ?>

                        </select>
                    </div>


                    <!-- METODE PEMBAYARAN -->
                    <div class="col-md-6">
                        <label class="form-label">Metode Pembayaran</label>

                        <select name="MetodePembayaran" class="form-select" required>

                            <?php
                            $metodeTerpilih = $editData['MetodePembayaran'] ?? 'Tunai';

                            foreach (['Tunai', 'Transfer Bank', 'QRIS', 'Kartu Debit'] as $m) {
                                $selected = ($metodeTerpilih === $m) ? 'selected' : '';
                                echo '<option value="' . aman($m) . '" ' . $selected . '>' . aman($m) . '</option>';
                            }
                            ?>

                        </select>
                    </div>


                    <!-- SUBTOTAL -->
                    <div class="col-md-3">
                        <label class="form-label">Subtotal</label>
                        <input type="text"
                               class="form-control"
                               readonly
                               value="<?= $editData ? rupiah($editData['Subtotal']) : 'Rp 0' ?>">
                    </div>


                    <!-- DISKON MEMBER -->
                    <div class="col-md-3">
                        <label class="form-label">Diskon Member</label>
                        <input type="text"
                               class="form-control"
                               readonly
                               value="<?= $editData ? rupiah($editData['DiskonMember']) : 'Rp 0' ?>">
                    </div>


                    <!-- DISKON TARGET -->
                    <div class="col-md-3">
                        <label class="form-label">Diskon Target</label>
                        <input type="text"
                               class="form-control"
                               readonly
                               value="<?= $editData ? rupiah($editData['DiskonTarget']) : 'Rp 0' ?>">
                    </div>


                    <!-- TOTAL HARGA -->
                    <div class="col-md-3">
                        <label class="form-label">Total Harga</label>
                        <input type="text"
                               class="form-control"
                               readonly
                               value="<?= $editData ? rupiah($editData['TotalHarga']) : 'Rp 0' ?>">
                    </div>

                </div>


                <div class="info-member mt-3">
                    <i class="fas fa-info-circle me-1"></i>
                    Subtotal, diskon member, diskon target, dan total harga
                    diperbarui otomatis berdasarkan tiket pada halaman Detail Tiket.
                </div>


                <div class="form-footer">

                    <?php if ($editData) { ?>

                        <button type="submit" name="edit" class="btn-blue">
                            <i class="fas fa-save"></i>
                            Simpan Perubahan
                        </button>

                        <a href="index.php?page=penjualan" class="btn-light-custom">
                            Batal
                        </a>

                    <?php } else { ?>

                        <button type="submit" name="tambah" class="btn-blue">
                            <i class="fas fa-plus"></i>
                            Simpan Penjualan
                        </button>

                        <button type="button"
                                class="btn-light-custom"
                                onclick="tutupFormPenjualan()">
                            Batal
                        </button>

                    <?php } ?>

                </div>

            </form>

        </div>
    </div>


    <!-- PENGATURAN DISKON TARGET -->
    <div class="content-card">

        <div class="content-header">
            <div>
                <h5 class="content-title">Pengaturan Diskon Target</h5>
                <div class="content-subtitle">
                    Atur minimal pembelian dan persentase diskon promosi.
                </div>
            </div>
        </div>

        <div class="content-body">

            <div class="diskon-setting-card">

                <div class="setting-title">
                    <i class="fas fa-tags me-1"></i>
                    Diskon Berdasarkan Total Pembelian
                </div>

                <div class="setting-description">
                    Diskon ini berlaku untuk wisatawan Member maupun Umum
                    apabila subtotal mencapai minimal pembelian.
                </div>

                <div class="row g-3 mb-3">

                    <div class="col-md-6">
                        <div class="setting-info">
                            <small>Minimal Pembelian Saat Ini</small>
                            <strong><?= rupiah($minimalTarget) ?></strong>
                        </div>
                    </div>

                    <div class="col-md-6">
                        <div class="setting-info">
                            <small>Persentase Diskon Saat Ini</small>
                            <strong><?= number_format($persentaseTarget, 2, ',', '.') ?>%</strong>
                        </div>
                    </div>

                </div>

                <form method="POST" action="index.php?page=penjualan">

                    <div class="row g-3">

                        <div class="col-md-6">
                            <label class="form-label">Minimal Pembelian (Rp)</label>
                            <input type="number"
                                   name="MinimalPembelian"
                                   class="form-control"
                                   min="1"
                                   step="1000"
                                   value="<?= aman($minimalTarget) ?>"
                                   required>
                        </div>

                        <div class="col-md-6">
                            <label class="form-label">Persentase Diskon (%)</label>
                            <input type="number"
                                   name="PersentaseDiskon"
                                   class="form-control"
                                   min="0"
                                   max="100"
                                   step="0.01"
                                   value="<?= aman($persentaseTarget) ?>"
                                   required>
                        </div>

                    </div>

                    <div class="form-footer">
                        <button type="submit"
                                name="simpanDiskonTarget"
                                class="btn-blue">
                            <i class="fas fa-save"></i>
                            Simpan Pengaturan Diskon
                        </button>
                    </div>

                </form>

            </div>

        </div>
    </div>


    <!-- DAFTAR PENJUALAN -->
    <div class="content-card">

        <div class="content-header">

            <div>
                <h5 class="content-title">Daftar Penjualan Tiket</h5>
                <div class="content-subtitle">
                    Informasi transaksi dan pembayaran tiket wisata.
                </div>
            </div>

            <span class="data-count">
                <?= number_format((int)$stat['JumlahTransaksi'], 0, ',', '.') ?>
                Transaksi
            </span>

        </div>


        <div class="content-body">

            <!-- PENCARIAN -->
            <form method="GET" action="index.php" class="search-area">

                <input type="hidden" name="page" value="penjualan">

                <div class="search-input">
                    <input type="text"
                           name="cari"
                           class="form-control"
                           placeholder="Cari ID, tanggal, wisatawan, petugas, harga, atau pembayaran..."
                           value="<?= aman($cari) ?>">
                </div>

                <button type="submit" class="btn-blue">
                    <i class="fas fa-search"></i>
                    Cari
                </button>

                <?php if ($cari !== '') { ?>
                    <a href="index.php?page=penjualan" class="btn-light-custom">
                        <i class="fas fa-redo"></i>
                        Reset
                    </a>
                <?php } ?>

            </form>

            <div class="search-hint">
                Contoh pencarian: 17-11-2026, nama wisatawan, QRIS, atau 50.000.
            </div>


            <!-- TABEL TRANSAKSI -->
            <div class="table-responsive">

                <table class="table table-hover align-middle">

                    <thead>
                        <tr>
                            <th>ID Transaksi</th>
                            <th>Tanggal dan Waktu</th>
                            <th>Wisatawan</th>
                            <th>Status</th>
                            <th>Petugas</th>
                            <th>Subtotal</th>
                            <th>Diskon Member</th>
                            <th>Diskon Target</th>
                            <th>Total Harga</th>
                            <th>Pembayaran</th>
                            <th class="text-center">Aksi</th>
                        </tr>
                    </thead>

                    <tbody>

                    <?php if ($data && mysqli_num_rows($data) > 0) { ?>

                        <?php while ($row = mysqli_fetch_assoc($data)) { ?>

                            <tr>

                                <td>
                                    <span class="transaction-id">
                                        #<?= (int)$row['PenjualanID'] ?>
                                    </span>
                                </td>

                                <td>
                                    <div class="transaction-date">
                                        <?= date('d-m-Y', strtotime($row['TanggalPenjualan'])) ?>
                                    </div>
                                    <div class="transaction-time">
                                        <i class="far fa-clock"></i>
                                        <?= date('H:i:s', strtotime($row['TanggalPenjualan'])) ?>
                                    </div>
                                </td>

                                <td>
                                    <span class="nama-pelanggan">
                                        <?= aman($row['NamaPelanggan'] ?? '-') ?>
                                    </span>
                                </td>

                                <td>
                                    <?php if (($row['StatusMember'] ?? '') === 'Member') { ?>
                                        <span class="member-badge">
                                            <i class="fas fa-crown"></i> Member
                                        </span>
                                    <?php } else { ?>
                                        <span class="umum-badge">Umum</span>
                                    <?php } ?>
                                </td>

                                <td><?= aman($row['NamaUser'] ?? '-') ?></td>

                                <td><?= rupiah($row['Subtotal']) ?></td>

                                <td>
                                    <span class="diskon-harga">
                                        <?= rupiah($row['DiskonMember']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="diskon-harga">
                                        <?= rupiah($row['DiskonTarget']) ?>
                                    </span>
                                </td>

                                <td>
                                    <span class="total-harga">
                                        <?= rupiah($row['TotalHarga']) ?>
                                    </span>
                                </td>

                                <td><?= aman($row['MetodePembayaran'] ?? '-') ?></td>

                                <td>
                                    <div class="action-buttons">

                                        <a class="btn-edit-custom"
                                           href="index.php?page=penjualan&edit=<?= (int)$row['PenjualanID'] ?>"
                                           title="Edit transaksi">
                                            <i class="fas fa-pen"></i>
                                        </a>

                                        <a class="btn-delete-custom"
                                           href="index.php?page=penjualan&hapus=<?= (int)$row['PenjualanID'] ?>"
                                           title="Hapus transaksi"
                                           onclick="return confirm('Yakin ingin menghapus transaksi ini beserta detail tiketnya? Stok destinasi akan dikembalikan.')">
                                            <i class="fas fa-trash"></i>
                                        </a>

                                    </div>
                                </td>

                            </tr>

                        <?php } ?>

                    <?php } else { ?>

                        <tr>
                            <td colspan="11" class="empty-state">
                                <i class="fas fa-receipt"></i>

                                <?php if ($cari !== '') { ?>
                                    Transaksi dengan kata kunci
                                    <strong><?= aman($cari) ?></strong>
                                    tidak ditemukan.
                                <?php } else { ?>
                                    Belum ada transaksi penjualan.
                                <?php } ?>
                            </td>
                        </tr>

                    <?php } ?>

                    </tbody>

                </table>

            </div>

        </div>
    </div>

</div>


<script>
// ==========================================
// TAMPILKAN DAN TUTUP FORM PENJUALAN
// ==========================================

function tampilkanFormPenjualan() {

    const form = document.getElementById('formPenjualan');

    form.style.display = 'block';

    form.scrollIntoView({
        behavior: 'smooth',
        block: 'start'
    });

}

function tutupFormPenjualan() {

    const form = document.getElementById('formPenjualan');

    form.style.display = 'none';

}


// ==========================================
// PENCARIAN DAN PEMILIHAN WISATAWAN
// ==========================================

document.addEventListener('DOMContentLoaded', function () {

    const inputCari = document.getElementById('cariWisatawan');
    const hasil = document.getElementById('hasilWisatawan');
    const pilihan = document.querySelectorAll('.wisatawan-option');

    const inputID = document.getElementById('PelangganID');
    const infoMember = document.getElementById('infoMember');
    const terpilih = document.getElementById('wisatawanTerpilih');
    const kosong = document.getElementById('wisatawanKosong');

    if (!inputCari || !hasil) return;

    inputCari.addEventListener('focus', function () {
        hasil.classList.add('show');
        filterWisatawan();
    });

    function filterWisatawan() {

        const keyword = inputCari.value.toLowerCase().trim();
        let jumlah = 0;

        pilihan.forEach(function (item) {

            const nama = item.dataset.nama.toLowerCase();
            const cocok = nama.includes(keyword);

            item.style.display = cocok ? 'flex' : 'none';

            if (cocok) jumlah++;

        });

        kosong.style.display = jumlah === 0 ? 'block' : 'none';

        hasil.classList.add('show');
    }

    inputCari.addEventListener('input', filterWisatawan);

    pilihan.forEach(function (item) {

        item.addEventListener('click', function () {

            const id = this.dataset.id;
            const nama = this.dataset.nama;
            const status = this.dataset.status;

            inputID.value = id;
            inputCari.value = nama;

            terpilih.style.display = 'block';

            // Menggunakan textContent agar nama aman ditampilkan.
            terpilih.textContent = 'Wisatawan dipilih: ' + nama;

            hasil.classList.remove('show');

            if (status === 'Member') {

                infoMember.className = 'info-member member';

                infoMember.textContent =
                    'Wisatawan Member mendapatkan diskon khusus 10%. ' +
                    'Diskon target juga berlaku jika memenuhi minimal pembelian.';

            } else {

                infoMember.className = 'info-member umum';

                infoMember.textContent =
                    'Wisatawan Umum tidak mendapatkan diskon member, ' +
                    'tetapi tetap bisa mendapatkan diskon target.';

            }

        });

    });

    document.addEventListener('click', function (event) {

        if (!event.target.closest('.wisatawan-picker')) {
            hasil.classList.remove('show');
        }

    });

    inputCari.addEventListener('input', function () {

        if (this.value.trim() === '') {

            inputID.value = '';
            terpilih.style.display = 'none';

            infoMember.className = 'info-member';
            infoMember.textContent =
                'Pilih wisatawan untuk melihat informasi diskon.';

        }

    });

});

</script>