APLIKASI KASIR WISATA ORIGINAL

CARA MEMASANG:
1. Extract aplikasi_kasir_wisata_original.zip.
2. Di dalam ZIP terdapat satu folder bernama aplikasi_kasir_wisata_original.
3. Salin folder tersebut langsung ke C:\xampp\htdocs\ (jangan membuat folder project kedua di dalamnya).
4. Pastikan index.php, login.php, register.php, dan koneksi.php berada langsung di dalam folder aplikasi_kasir_wisata_original.
5. Jalankan Apache dan MySQL dari XAMPP.
6. Pastikan database kasir_wisata sudah tersedia di phpMyAdmin.
7. Buka http://localhost/aplikasi_kasir_wisata_original

HALAMAN AWAL:
- index.php otomatis mengarahkan pengguna yang belum login ke login.php.
- Setelah login berhasil, pengguna masuk ke Dashboard.
- Register tetap tersedia melalui tautan di halaman Login, bukan sebagai pilihan halaman awal.

TOMBOL LOGIN DAN REGISTER:
- Tombol berwarna biru Bootstrap.
- Tombol memenuhi lebar form dan tulisan berada di tengah.

STRUK:
- Buka menu Struk Tiket, lalu pilih transaksi.
- Nota berwarna putih, tulisan hitam, berukuran sedang dan vertikal.
- Klik Cetak Struk untuk mencetak nota.

DATABASE:
- Nama database: kasir_wisata.
- Koneksi default XAMPP: localhost, user root, password kosong.
- Jangan import database.sql lagi jika database kasir_wisata yang sudah ada masih berisi data dan struktur tabelnya benar.
