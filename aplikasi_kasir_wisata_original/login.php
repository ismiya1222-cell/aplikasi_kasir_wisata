<?php
/* LOGIKA LOGIN: memeriksa akun petugas di database dan membuat session jika benar. */
include "koneksi.php";

if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['login'])) {
    $username = mysqli_real_escape_string($koneksi, $_POST['username']);
    $password = mysqli_real_escape_string($koneksi, $_POST['password']);

    $query = mysqli_query(
        $koneksi,
        "SELECT * FROM `user`
         WHERE Username='$username'
         AND Password='$password'"
    );

    if (mysqli_num_rows($query) > 0) {
        $_SESSION['user'] = mysqli_fetch_assoc($query);
        header("Location: index.php");
        exit;
    } else {
        $error = "Username atau password salah.";
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Login - Aplikasi Kasir Wisata</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-primary">
    <!-- BAGIAN UTAMA: latar biru dan card login seperti contoh Bootstrap. -->
    <main class="min-vh-100 d-flex flex-column">
        <div class="container flex-grow-1">
            <div class="row justify-content-center">
                <div class="col-12 col-md-8 col-lg-5">
                    <div class="card border-0 shadow mt-5">
                        <div class="card-header bg-light text-center py-4">
                            <h2 class="mb-0">Login Aplikasi Kasir</h2>
                        </div>

                        <div class="card-body p-3">
                            <?php if (isset($error)): ?>
                                <div class="alert alert-danger" role="alert">
                                    <?= htmlspecialchars($error); ?>
                                </div>
                            <?php endif; ?>

                            <!-- FORM LOGIN: data dikirim dengan POST untuk diperiksa oleh PHP. -->
                            <form method="post">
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

                                <button type="submit" name="login" class="btn btn-primary w-100 text-center">
                                    Login
                                </button>
                            </form>
                        </div>

                        <div class="card-footer bg-light text-center py-3">
                            <a href="register.php">Belum punya akun? Register</a>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- FOOTER: bagian bawah halaman seperti contoh Bootstrap. -->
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
