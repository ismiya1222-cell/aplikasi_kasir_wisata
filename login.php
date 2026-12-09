

<?php
// Memulai session.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

include "koneksi.php";
include "fungsi_shift.php";
// Mengambil pesan setelah logout.
$pesanLogout = $_SESSION['pesan_logout'] ?? '';
unset($_SESSION['pesan_logout']);

// Jika sudah login, arahkan ke dashboard.
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}

if (isset($_POST['login'])) {

    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = mysqli_prepare(
        $koneksi,
        "SELECT * FROM `user` WHERE Username = ?"
    );

    if ($stmt) {

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $result = mysqli_stmt_get_result($stmt);
        $akun = mysqli_fetch_assoc($result);

        $passwordBenar = false;
        $passwordBaru = null;

        if ($akun) {

            $passwordDatabase = (string) $akun['Password'];

            // Mendukung password MD5 akun lama.
            if (preg_match('/^[a-f0-9]{32}$/i', $passwordDatabase)) {

                $passwordBenar = hash_equals(
                    strtolower($passwordDatabase),
                    md5($password)
                );

                if ($passwordBenar) {
                    $passwordBaru = password_hash(
                        $password,
                        PASSWORD_DEFAULT
                    );
                }

            } else {

                // Mendukung password_hash akun baru.
                $passwordBenar = password_verify(
                    $password,
                    $passwordDatabase
                );
            }
        }

        if ($akun && $passwordBenar) {

            $level = strtolower($akun['Level'] ?? '');

            // Memeriksa jadwal khusus petugas.
            if ($level === 'petugas') {

                $hasilShift = cekJadwalShift($akun['Shift'] ?? '');

                if (!$hasilShift['valid']) {

                    $namaShift = $akun['Shift'] ?? 'belum ditentukan';

                    $error = "Belum waktunya atau batas akses Shift "
                           . $namaShift
                           . " sudah berakhir. Silakan login sesuai jadwal shift.";

                }
            }

            // Login hanya jika jadwal shift masih berlaku.
            if (!isset($error)) {

                // Memperbarui password MD5 menjadi password_hash.
                if ($passwordBaru !== null) {

                    $update = mysqli_prepare(
                        $koneksi,
                        "UPDATE `user` SET Password = ? WHERE UserID = ?"
                    );

                    if ($update) {
                        mysqli_stmt_bind_param(
                            $update,
                            "si",
                            $passwordBaru,
                            $akun['UserID']
                        );

                        mysqli_stmt_execute($update);
                        mysqli_stmt_close($update);

                        $akun['Password'] = $passwordBaru;
                    }
                }

                // Membuat session baru setelah login berhasil.
                session_regenerate_id(true);

                // Tidak menyimpan password di session.
                unset($akun['Password']);

                $_SESSION['user'] = $akun;

                // Menyimpan waktu login untuk informasi dashboard.
                $_SESSION['waktu_login'] = date('Y-m-d H:i:s');

                mysqli_stmt_close($stmt);

                header("Location: index.php");
                exit;
            }

        } else {

            $error = "Username atau password salah.";

        }

        mysqli_stmt_close($stmt);

    } else {

        $error = "Terjadi kesalahan saat memproses login.";

    }
}
?>



<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Login - Kasir Wisata</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css"
          rel="stylesheet">

    <link rel="stylesheet"
          href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">

    <style>

        * {
            box-sizing: border-box;
        }

        body {
            margin: 0;
            min-height: 100vh;
            font-family: Arial, sans-serif;
            background: #172B4D;
        }

        .login-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 30px 15px;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 15% 20%, rgba(39,134,185,0.25), transparent 30%),
                radial-gradient(circle at 85% 80%, rgba(242,140,91,0.15), transparent 30%),
                #172B4D;
        }

        .login-card {
            width: 100%;
            max-width: 430px;
            background: #FFFFFF;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
            position: relative;
            z-index: 1;
        }

        .login-header {
            padding: 38px 30px 25px;
            text-align: center;
        }

        .login-logo {
            width: 65px;
            height: 65px;
            margin: 0 auto 18px;
            border-radius: 18px;
            background: #EAF4FA;
            color: #2786B9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
        }

        .login-header h2 {
            color: #172B4D;
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .login-header p {
            color: #778397;
            font-size: 14px;
            margin: 0;
        }

        .login-body {
            padding: 10px 35px 35px;

            
            <?php if (!empty($pesanLogout)): ?>

    <div class="alert alert-info py-3 small" role="alert">
        <i class="fas fa-clock me-2"></i>
        <?= htmlspecialchars($pesanLogout); ?>
    </div>

<?php endif; ?>


        }

        .form-label {
            color: #25344A;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control {
            min-height: 48px;
            border: 1px solid #E5EAF1;
            border-radius: 9px;
            padding: 12px 14px;
            font-size: 14px;
        }

        .form-control:focus {
            border-color: #2786B9;
            box-shadow: 0 0 0 3px rgba(39,134,185,0.12);
        }

        .input-group-text {
            background: #F3F6FA;
            border-color: #E5EAF1;
            color: #778397;
            border-radius: 9px 0 0 9px;
        }

        .input-group .form-control {
            border-radius: 0 9px 9px 0;
        }

        .btn-login {
            width: 100%;
            min-height: 49px;
            border: none;
            border-radius: 9px;
            background: #2786B9;
            color: white;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-login:hover {
            background: #1D6F9D;
            color: white;
            transform: translateY(-1px);
        }

        .login-footer {
            padding: 18px 20px;
            background: #F3F6FA;
            text-align: center;
            font-size: 13px;
            color: #778397;
        }

        .login-footer a {
            color: #1D6F9D;
            font-weight: 600;
            text-decoration: none;
        }

        .login-footer a:hover {
            text-decoration: underline;
        }

        .login-copyright {
            position: absolute;
            bottom: 15px;
            left: 0;
            width: 100%;
            text-align: center;
            color: rgba(255,255,255,0.6);
            font-size: 12px;
        }

        @media (max-width: 480px) {

            .login-card {
                max-width: 100%;
            }

            .login-body {
                padding: 10px 24px 28px;
            }

            .login-header {
                padding-top: 30px;
            }

        }

    </style>

</head>

<body>

    <main class="login-wrapper">

        <div class="login-card">

            <!-- BAGIAN JUDUL -->
            <div class="login-header">

                <div class="login-logo">
                    <i class="fas fa-ticket-alt"></i>
                </div>

                <h2>Kasir Wisata</h2>

                <p>Silakan masuk untuk mengelola transaksi wisata.</p>

            </div>

            <!-- FORM LOGIN -->
            <div class="login-body">

                <?php if (isset($error)) { ?>

                    <div class="alert alert-danger py-2 small"
                         role="alert">

                        <i class="fas fa-circle-exclamation me-1"></i>
                        <?= htmlspecialchars($error); ?>

                    </div>

                <?php } ?>

                <form method="POST">

                    <div class="mb-3">

                        <label class="form-label">
                            Username
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>

                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   placeholder="Masukkan username"
                                   autocomplete="username"
                                   required>

                        </div>

                    </div>

                    <div class="mb-4">

                        <label class="form-label">
                            Password
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="fas fa-lock"></i>
                            </span>

                            <input type="password"
                                   name="password"
                                   class="form-control"
                                   placeholder="Masukkan password"
                                   autocomplete="current-password"
                                   required>

                        </div>

                    </div>

                    <button type="submit"
                            name="login"
                            class="btn btn-login">

                        Login
                        <i class="fas fa-arrow-right ms-2"></i>

                    </button>

                </form>

            </div>

            <!-- LINK REGISTER -->
            <div class="login-footer">

                Belum punya akun?

                <a href="register.php">
                    Daftar sekarang
                </a>

            </div>

        </div>

        <!-- COPYRIGHT -->
        <div class="login-copyright">

            &copy; 2026 Kasir Wisata

        </div>

    </main>

</body>

</html>
