
<?php
/* ==========================================
   1. KONEKSI DAN PEMERIKSAAN LOGIN
========================================== */

include "koneksi.php";

// Jika sudah login, langsung masuk halaman utama.
if (isset($_SESSION['user'])) {
    header("Location: index.php");
    exit;
}


/* ========================================== 
   2. PROSES REGISTER
========================================== */

if (isset($_POST['register'])) {
                                
    $nama = trim($_POST['nama'] ?? '');
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';
    $level = $_POST['level'] ?? '';
    $shift = $_POST['shift'] ?? '';

    // Memeriksa pilihan level.
    if (!in_array($level, ['admin', 'petugas'], true)) {

        $error = "Level yang dipilih tidak valid.";

    } elseif ($nama === '' || $username === '' || $password === '') {

        $error = "Semua data wajib diisi.";

    } elseif ($level === 'petugas' &&
        !in_array($shift, ['Pagi', 'Siang', 'Malam'], true)) {

        $error = "Petugas wajib memilih shift.";

    } else {

        // Admin tidak memiliki shift.
        if ($level === 'admin') {
            $shift = null;
        }

        // Memeriksa username yang sudah digunakan.
        $stmt = mysqli_prepare(
            $koneksi,
            "SELECT UserID FROM `user` WHERE Username = ?"
        );

        mysqli_stmt_bind_param($stmt, "s", $username);
        mysqli_stmt_execute($stmt);

        $cek = mysqli_stmt_get_result($stmt);
        $usernameAda = mysqli_num_rows($cek) > 0;

        mysqli_stmt_close($stmt);

        if ($usernameAda) {

            $error = "Username sudah digunakan.";

        } else {

            // Mengamankan password.
           $passwordHash = password_hash($password, PASSWORD_DEFAULT);

            // Menyimpan akun beserta shift.
            $stmt = mysqli_prepare(
                $koneksi,
                "INSERT INTO `user`
                (NamaUser, Username, Password, Level, `Shift`)
                VALUES (?, ?, ?, ?, ?)"
            );

            mysqli_stmt_bind_param(
                $stmt,
                "sssss",
                $nama,
                $username,
                $passwordHash,
                $level,
                $shift
            );

            if (mysqli_stmt_execute($stmt)) {

                mysqli_stmt_close($stmt);

                echo "<script>
                    alert('Registrasi berhasil!');
                    location='login.php';
                </script>";

                exit;

            } else {

                $error = "Registrasi gagal: " .
                    mysqli_stmt_error($stmt);

                mysqli_stmt_close($stmt);

            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">

<head>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title>Register - Kasir Wisata</title>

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

        .register-wrapper {
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 35px 15px;
            position: relative;
            overflow: hidden;
            background:
                radial-gradient(circle at 15% 20%, rgba(39,134,185,0.25), transparent 30%),
                radial-gradient(circle at 85% 80%, rgba(242,140,91,0.15), transparent 30%),
                #172B4D;
        }

        .register-card {
            width: 100%;
            max-width: 430px;
            background: #FFFFFF;
            border-radius: 18px;
            overflow: hidden;
            box-shadow: 0 20px 60px rgba(0,0,0,0.25);
            position: relative;
            z-index: 1;
        }

        .register-header {
            padding: 35px 30px 22px;
            text-align: center;
        }

        .register-logo {
            width: 65px;
            height: 65px;
            margin: 0 auto 17px;
            border-radius: 18px;
            background: #EAF4FA;
            color: #2786B9;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 27px;
        }

        .register-header h2 {
            color: #172B4D;
            font-size: 25px;
            font-weight: 700;
            margin-bottom: 8px;
        }

        .register-header p {
            color: #778397;
            font-size: 14px;
            margin: 0;
        }

        .register-body {
            padding: 8px 35px 30px;
        }

        .form-label {
            color: #25344A;
            font-size: 14px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .form-control,
        .form-select {
            min-height: 47px;
            border: 1px solid #E5EAF1;
            border-radius: 9px;
            padding: 11px 13px;
            font-size: 14px;
        }

        .form-control:focus,
        .form-select:focus {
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

        .btn-register {
            width: 100%;
            min-height: 49px;
            border: none;
            border-radius: 9px;
            background: #2786B9;
            color: white;
            font-weight: 600;
            transition: 0.2s;
        }

        .btn-register:hover {
            background: #1D6F9D;
            color: white;
            transform: translateY(-1px);
        }

        .register-footer {
            padding: 18px 20px;
            background: #F3F6FA;
            text-align: center;
            font-size: 13px;
            color: #778397;
        }

        .register-footer a {
            color: #1D6F9D;
            font-weight: 600;
            text-decoration: none;
        }

        .register-footer a:hover {
            text-decoration: underline;
        }

        .register-copyright {
            position: absolute;
            bottom: 15px;
            left: 0;
            width: 100%;
            text-align: center;
            color: rgba(255,255,255,0.6);
            font-size: 12px;
        }

        #pilihanShift {
            display: none;
        }

        @media (max-width: 480px) {

            .register-card {
                max-width: 100%;
            }

            .register-body {
                padding: 8px 24px 25px;
            }

            .register-header {
                padding-top: 28px;
            }

        }

    </style>

</head>

<body>

    <main class="register-wrapper">

        <div class="register-card">

            <!-- JUDUL REGISTER -->
            <div class="register-header">

                <div class="register-logo">
                    <i class="fas fa-user-plus"></i>
                </div>

                <h2>Buat Akun Baru</h2>

                <p>Daftarkan akun untuk menggunakan Kasir Wisata.</p>

            </div>


            <!-- FORM REGISTER -->
            <div class="register-body">

                <?php if (isset($error)) { ?>

                    <div class="alert alert-danger py-2 small">

                        <i class="fas fa-circle-exclamation me-1"></i>

                        <?= htmlspecialchars($error); ?>

                    </div>

                <?php } ?>


                <form method="POST">

                    <!-- NAMA -->
                    <div class="mb-3">

                        <label class="form-label">
                            Nama Lengkap
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="fas fa-user"></i>
                            </span>

                            <input type="text"
                                   name="nama"
                                   class="form-control"
                                   placeholder="Masukkan nama lengkap"
                                   value="<?= htmlspecialchars($_POST['nama'] ?? ''); ?>"
                                   required>

                        </div>

                    </div>


                    <!-- USERNAME -->
                    <div class="mb-3">

                        <label class="form-label">
                            Username
                        </label>

                        <div class="input-group">

                            <span class="input-group-text">
                                <i class="fas fa-at"></i>
                            </span>

                            <input type="text"
                                   name="username"
                                   class="form-control"
                                   placeholder="Buat username"
                                   autocomplete="username"
                                   value="<?= htmlspecialchars($_POST['username'] ?? ''); ?>"
                                   required>

                        </div>

                    </div>


                    <!-- PASSWORD -->
                    <div class="mb-3">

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
                                   placeholder="Buat password"
                                   autocomplete="new-password"
                                   required>

                        </div>

                    </div>


                    <!-- LEVEL -->
                    <div class="mb-3">

                        <label class="form-label">
                            Level Pengguna
                        </label>

                        <select name="level"
                                id="level"
                                class="form-select"
                                required>

                            <option value="" disabled
                                <?= empty($_POST['level']) ? 'selected' : ''; ?>>
                                Pilih Level Pengguna
                            </option>

                            <option value="admin"
                                <?= (($_POST['level'] ?? '') === 'admin') ? 'selected' : ''; ?>>
                                Admin
                            </option>

                            <option value="petugas"
                                <?= (($_POST['level'] ?? '') === 'petugas') ? 'selected' : ''; ?>>
                                Petugas
                            </option>

                        </select>

                    </div>


                    <!-- SHIFT -->
                    <div class="mb-4" id="pilihanShift">

                        <label class="form-label">
                            Shift Kerja Petugas
                        </label>

                        <select name="shift"
                                id="shift"
                                class="form-select">

                            <option value="">
                                Pilih Shift Kerja
                            </option>

                            <option value="Pagi"
                                <?= (($_POST['shift'] ?? '') === 'Pagi') ? 'selected' : ''; ?>>
                                Pagi
                            </option>

                            <option value="Siang"
                                <?= (($_POST['shift'] ?? '') === 'Siang') ? 'selected' : ''; ?>>
                                Siang
                            </option>

                            <option value="Malam"
                                <?= (($_POST['shift'] ?? '') === 'Malam') ? 'selected' : ''; ?>>
                                Malam
                            </option>

                        </select>

                        <small class="text-muted">
                            Pilih jadwal kerja petugas.
                        </small>

                    </div>


                    <!-- TOMBOL DAFTAR -->
                    <button type="submit"
                            name="register"
                            class="btn btn-register">

                        Daftar Sekarang
                        <i class="fas fa-arrow-right ms-2"></i>

                    </button>

                </form>

            </div>


            <!-- FOOTER -->
            <div class="register-footer">

                Sudah punya akun?

                <a href="login.php">
                    Login sekarang
                </a>

            </div>

        </div>


        <!-- COPYRIGHT -->
        <div class="register-copyright">

            &copy; 2026 Kasir Wisata

        </div>

    </main>


    <!-- JAVASCRIPT PILIHAN SHIFT -->
    <script>

        const level = document.getElementById('level');
        const pilihanShift = document.getElementById('pilihanShift');
        const shift = document.getElementById('shift');

        function aturPilihanShift() {

            if (level.value === 'petugas') {

                pilihanShift.style.display = 'block';
                shift.required = true;

            } else {

                pilihanShift.style.display = 'none';
                shift.required = false;
                shift.value = '';

            }

        }

        level.addEventListener('change', aturPilihanShift);

        // Mempertahankan tampilan setelah validasi gagal.
        aturPilihanShift();

    </script>

</body>

</html>
