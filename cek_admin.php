
<?php
// Memulai session jika belum aktif.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Memeriksa apakah pengguna sudah login.
if (!isset($_SESSION['user'])) {
    header("Location: login.php");
    exit;
}

// Memeriksa apakah pengguna adalah admin.
if ($_SESSION['user']['Level'] !== 'admin') {
    http_response_code(403);
    exit("Akses ditolak! Halaman ini hanya dapat diakses oleh Admin.");
}
?>
