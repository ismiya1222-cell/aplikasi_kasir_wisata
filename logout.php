
<?php
// Memulai session.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Menentukan pesan sesuai alasan logout.
$alasan = $_GET['alasan'] ?? '';

if ($alasan === 'shift') {
    $pesan = "Saatnya pergantian shift! Terima kasih atas kerja keras dan pelayanan Anda. Silakan login kembali sesuai jadwal kerja Anda.";
} else {
    $pesan = "Anda berhasil keluar dari aplikasi Kasir Wisata.";
}

// Menghapus session pengguna.
$_SESSION = [];
session_destroy();

// Membuat session baru untuk menyimpan pesan logout.
session_start();
session_regenerate_id(true);

$_SESSION['pesan_logout'] = $pesan;

// Kembali ke halaman login.
header("Location: login.php");
exit;
?>
