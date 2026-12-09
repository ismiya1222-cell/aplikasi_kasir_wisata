<?php
/* LOGIKA REGISTER: memeriksa username lalu menyimpan akun petugas baru. */
include "koneksi.php";

if (isset($_POST['register'])) {
    $nama = mysqli_real_escape_string($koneksi, $_POST['nama']);
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);

    // CEK USERNAME: mencegah dua akun memakai username yang sama.
    $cek = mysqli_query(
        $koneksi,
        "SELECT * FROM `user` WHERE Username='$username'"
    );

    if (mysqli_num_rows($cek) > 0) {
        $error = "Username sudah digunakan.";
    } else {
        // INSERT DATA: menyimpan akun baru dengan level petugas.
        mysqli_query(
            $koneksi,
            "INSERT INTO `user` (NamaUser, Username, Password, Level)
             VALUES ('$nama', '$username', '$password', 'petugas')"
        );

        echo "<script>
                alert('Registrasi berhasil!');
                location='login.php';
              </script>";
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Register - Aplikasi Kasir Wisata</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-primary">
    <!-- BAGIAN UTAMA: card register menggunakan susunan Bootstrap yang sama dengan login. -->
    <main class="min-vh-100 d-flex flex-column">
        <div class="container flex-grow-1">
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-5">
                    <div class="card border-0 shadow mt-5">
                        <div class="card-header bg-light text-center py-4">
                            <h2 class="mb-0">Register Aplikasi Kasir</h2>
                        </div>

                        <div class="card-body p-3">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>

                            <!-- FORM REGISTER: mengirim nama, username, dan password ke PHP. -->
                            <form method="post">
                                <div class="mb-3">
                                    <input
                                        type="text"
                                        name="nama"
                                        class="form-control form-control-lg"
                                        placeholder="Nama Lengkap"
                                        required>
                                </div>

                                <div class="mb-3">
                                    <input
                                        type="text"
                                        name="username"
                                        class="form-control form-control-lg"
                                        placeholder="Username"
                                        required>
                                </div>

                                <div class="mb-4">
                                    <input
                                        type="password"
                                        name="password"
                                        class="form-control form-control-lg"
                                        placeholder="Password"
                                        required>
                                </div>

                                <button type="submit" name="register" class="btn btn-primary w-100 text-center">
                                    Register
                                </button>
                            </form>
                        </div>

                        <div class="card-footer bg-light text-center py-3">
                            <a href="login.php">Sudah punya akun? Login</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER: bagian bawah halaman register. -->
        <footer class="bg-light text-secondary py-4">
            <div class="container d-flex justify-content-between flex-wrap gap-2">
                <span>Copyright &copy; Kasir Wisata 2026</span>
                <span>
                    <a href="#" class="me-2">Privacy Policy</a>
                    <a href="#">Terms &amp; Conditions</a>
                </span>
            </div>
        </footer>
    </main>
</body>
</html>
