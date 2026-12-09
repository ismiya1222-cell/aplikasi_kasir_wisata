
<?php
// Mengatur zona waktu aplikasi ke WIB.
date_default_timezone_set('Asia/Jakarta');

/**
 * Mengambil jadwal dan status akses petugas.
 * Toleransi pergantian shift adalah 5 menit.
 */
function cekJadwalShift($shift)
{
    $zonaWaktu = new DateTimeZone('Asia/Jakarta');
    $sekarang = new DateTimeImmutable('now', $zonaWaktu);
    $hariIni = $sekarang->setTime(0, 0, 0);

    $shift = strtolower(trim((string) $shift));

    if ($shift === 'pagi') {
        $mulai = $hariIni->setTime(6, 0);
        $batas = $hariIni->setTime(14, 5);

    } elseif ($shift === 'siang') {
        $mulai = $hariIni->setTime(14, 0);
        $batas = $hariIni->setTime(22, 5);

    } elseif ($shift === 'malam') {

        // Shift malam dimulai pukul 22.00.
        if ((int) $sekarang->format('H') >= 22) {
            $mulai = $hariIni->setTime(22, 0);
            $batas = $hariIni->modify('+1 day')->setTime(6, 5);
        } else {
            // Setelah tengah malam, masih termasuk shift malam kemarin.
            $mulai = $hariIni->modify('-1 day')->setTime(22, 0);
            $batas = $hariIni->setTime(6, 5);
        }

    } else {
        return [
            'valid' => false,
            'mulai' => null,
            'batas' => null
        ];
    }

    return [
        'valid' => ($sekarang >= $mulai && $sekarang <= $batas),
        'mulai' => $mulai,
        'batas' => $batas
    ];
}
