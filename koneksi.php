<?php

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$koneksi = mysqli_connect(
    "localhost",
    "root",
    "",
    "kasir_wisata_aura"
);

if (!$koneksi) {
    die("Koneksi database gagal: " . mysqli_connect_error());
}

?>
