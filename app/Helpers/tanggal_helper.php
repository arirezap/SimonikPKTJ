<?php

/**
 * Mengambil nama bulan dalam Bahasa Indonesia.
 *
 * @param int $nomorBulan Nomor bulan dari 1 (Januari) hingga 12 (Desember).
 * @param bool $singkat Apakah akan mengembalikan nama singkat (e.g., Jan).
 * @return string Nama bulan.
 */
function bulan_indo(int $nomorBulan, bool $singkat = false): string
{
    $daftarBulan = [
        1 => 'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
        'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
    ];

    if ($singkat) {
        return substr($daftarBulan[$nomorBulan] ?? '', 0, 3);
    }

    return $daftarBulan[$nomorBulan] ?? '';
}

if (!function_exists('hari_indo')) {
    /**
     * Mengambil nama hari dalam Bahasa Indonesia dari string tanggal.
     */
    function hari_indo(string $tanggal): string
    {
        $ts = strtotime($tanggal);
        if ($ts === false) {
            return '-';
        }
        $daftarHari = [
            'Sunday'    => 'Minggu',
            'Monday'    => 'Senin',
            'Tuesday'   => 'Selasa',
            'Wednesday' => 'Rabu',
            'Thursday'  => 'Kamis',
            'Friday'    => 'Jumat',
            'Saturday'  => 'Sabtu',
        ];

        return $daftarHari[date('l', $ts)] ?? '-';
    }
}

if (!function_exists('tanggal_indo')) {
    /**
     * Memformat tanggal (YYYY-MM-DD) menjadi format Bahasa Indonesia (contoh: 01 Januari 2027).
     */
    function tanggal_indo(string $tanggal, bool $singkat = false): string
    {
        $ts = strtotime($tanggal);
        if ($ts === false) {
            return $tanggal;
        }
        $hari  = date('d', $ts);
        $bulan = bulan_indo((int) date('n', $ts), $singkat);
        $tahun = date('Y', $ts);

        return "{$hari} {$bulan} {$tahun}";
    }
}

if (!function_exists('format_nama_gelar')) {
    /**
     * Format nama menjadi huruf kapital dan mempertahankan gelar di belakang koma.
     *
     * @param string|null $text
     * @return string
     */
    function format_nama_gelar(?string $text): string
    {
        if (empty($text)) return '-';
        $parts = explode(',', $text, 2);
        $nama = strtoupper(trim($parts[0]));
        $gelar = isset($parts[1]) ? ',' . $parts[1] : '';
        return $nama . $gelar;
    }
}
