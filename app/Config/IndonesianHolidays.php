<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

/**
 * Katalog Resmi Hari Libur Nasional & Cuti Bersama Indonesia
 * berdasarkan Surat Keputusan Bersama (SKB) 3 Menteri.
 *
 * Digunakan sebagai sumber prioritas saat memperbarui Master Hari Libur
 * pada tahun yang SKB resminya sudah terbit agar tanggal dan cuti bersama
 * selalu akurat 100%.
 */
class IndonesianHolidays extends BaseConfig
{
    /**
     * Daftar hari libur resmi per tahun.
     * Format tiap item: ['date' => 'YYYY-MM-DD', 'name' => '...', 'is_national' => 1|0]
     *
     * @var array<int, array<int, array{date: string, name: string, is_national: int}>>
     */
    public array $catalog = [
        // SKB 3 Menteri Tahun 2026 (17 Libur Nasional + 8 Cuti Bersama = 25 Hari)
        2026 => [
            ['date' => '2026-01-01', 'name' => 'Tahun Baru 2026 Masehi', 'is_national' => 1],
            ['date' => '2026-01-16', 'name' => "Isra Mi'raj Nabi Muhammad SAW", 'is_national' => 1],
            ['date' => '2026-02-16', 'name' => 'Cuti Bersama Tahun Baru Imlek 2577 Kongzili', 'is_national' => 0],
            ['date' => '2026-02-17', 'name' => 'Tahun Baru Imlek 2577 Kongzili', 'is_national' => 1],
            ['date' => '2026-03-18', 'name' => 'Cuti Bersama Hari Suci Nyepi Tahun Baru Saka 1948', 'is_national' => 0],
            ['date' => '2026-03-19', 'name' => 'Hari Suci Nyepi Tahun Baru Saka 1948', 'is_national' => 1],
            ['date' => '2026-03-20', 'name' => 'Cuti Bersama Hari Raya Idul Fitri 1447 Hijriyah', 'is_national' => 0],
            ['date' => '2026-03-21', 'name' => 'Hari Raya Idul Fitri 1447 Hijriyah', 'is_national' => 1],
            ['date' => '2026-03-22', 'name' => 'Hari Raya Idul Fitri 1447 Hijriyah', 'is_national' => 1],
            ['date' => '2026-03-23', 'name' => 'Cuti Bersama Hari Raya Idul Fitri 1447 Hijriyah', 'is_national' => 0],
            ['date' => '2026-03-24', 'name' => 'Cuti Bersama Hari Raya Idul Fitri 1447 Hijriyah', 'is_national' => 0],
            ['date' => '2026-04-03', 'name' => 'Wafat Yesus Kristus / Jumat Agung', 'is_national' => 1],
            ['date' => '2026-04-05', 'name' => 'Kebangkitan Yesus Kristus (Paskah)', 'is_national' => 1],
            ['date' => '2026-05-01', 'name' => 'Hari Buruh Internasional', 'is_national' => 1],
            ['date' => '2026-05-14', 'name' => 'Kenaikan Yesus Kristus', 'is_national' => 1],
            ['date' => '2026-05-15', 'name' => 'Cuti Bersama Kenaikan Yesus Kristus', 'is_national' => 0],
            ['date' => '2026-05-27', 'name' => 'Hari Raya Idul Adha 1447 Hijriyah', 'is_national' => 1],
            ['date' => '2026-05-28', 'name' => 'Cuti Bersama Hari Raya Idul Adha 1447 Hijriyah', 'is_national' => 0],
            ['date' => '2026-05-31', 'name' => 'Hari Raya Waisak 2570 BE', 'is_national' => 1],
            ['date' => '2026-06-01', 'name' => 'Hari Lahir Pancasila', 'is_national' => 1],
            ['date' => '2026-06-16', 'name' => 'Tahun Baru Islam 1448 Hijriyah', 'is_national' => 1],
            ['date' => '2026-08-17', 'name' => 'Hari Kemerdekaan Republik Indonesia', 'is_national' => 1],
            ['date' => '2026-08-25', 'name' => 'Maulid Nabi Muhammad SAW', 'is_national' => 1],
            ['date' => '2026-12-24', 'name' => 'Cuti Bersama Hari Raya Natal', 'is_national' => 0],
            ['date' => '2026-12-25', 'name' => 'Hari Raya Natal', 'is_national' => 1],
        ],

        // SKB 3 Menteri No. 1205/2026, No. 3/2026, dan No. 2/2026 (18 Libur Nasional + 8 Cuti Bersama = 26 Hari)
        2027 => [
            ['date' => '2027-01-01', 'name' => 'Tahun Baru 2027 Masehi', 'is_national' => 1],
            ['date' => '2027-01-05', 'name' => 'Isra Mikraj Nabi Muhammad SAW 1448 Hijriah', 'is_national' => 1],
            ['date' => '2027-02-05', 'name' => 'Cuti Bersama Tahun Baru Imlek 2578 Kongzili', 'is_national' => 0],
            ['date' => '2027-02-06', 'name' => 'Tahun Baru Imlek 2578 Kongzili', 'is_national' => 1],
            ['date' => '2027-03-08', 'name' => 'Hari Suci Nyepi (Tahun Baru Saka 1949)', 'is_national' => 1],
            ['date' => '2027-03-09', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'is_national' => 0],
            ['date' => '2027-03-10', 'name' => 'Hari Raya Idulfitri 1448 Hijriah', 'is_national' => 1],
            ['date' => '2027-03-11', 'name' => 'Hari Raya Idulfitri 1448 Hijriah', 'is_national' => 1],
            ['date' => '2027-03-12', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'is_national' => 0],
            ['date' => '2027-03-15', 'name' => 'Cuti Bersama Hari Raya Idulfitri 1448 Hijriah', 'is_national' => 0],
            ['date' => '2027-03-25', 'name' => 'Cuti Bersama Wafat Yesus Kristus', 'is_national' => 0],
            ['date' => '2027-03-26', 'name' => 'Wafat Yesus Kristus', 'is_national' => 1],
            ['date' => '2027-03-28', 'name' => 'Kebangkitan Yesus Kristus (Paskah)', 'is_national' => 1],
            ['date' => '2027-05-01', 'name' => 'Hari Buruh Internasional', 'is_national' => 1],
            ['date' => '2027-05-06', 'name' => 'Kenaikan Yesus Kristus', 'is_national' => 1],
            ['date' => '2027-05-17', 'name' => 'Hari Raya Iduladha 1448 Hijriah', 'is_national' => 1],
            ['date' => '2027-05-18', 'name' => 'Cuti Bersama Hari Raya Iduladha 1448 Hijriah', 'is_national' => 0],
            ['date' => '2027-05-19', 'name' => 'Cuti Bersama Hari Raya Waisak 2571 BE', 'is_national' => 0],
            ['date' => '2027-05-20', 'name' => 'Hari Raya Waisak 2571 BE', 'is_national' => 1],
            ['date' => '2027-06-01', 'name' => 'Hari Lahir Pancasila', 'is_national' => 1],
            ['date' => '2027-06-06', 'name' => '1 Muharam Tahun Baru Islam 1449 Hijriah', 'is_national' => 1],
            ['date' => '2027-08-15', 'name' => 'Maulid Nabi Muhammad SAW 1449 Hijriah', 'is_national' => 1],
            ['date' => '2027-08-17', 'name' => 'Proklamasi Kemerdekaan Republik Indonesia', 'is_national' => 1],
            ['date' => '2027-12-24', 'name' => 'Cuti Bersama Kelahiran Yesus Kristus (Natal)', 'is_national' => 0],
            ['date' => '2027-12-25', 'name' => 'Kelahiran Yesus Kristus (Natal)', 'is_national' => 1],
            ['date' => '2027-12-26', 'name' => 'Isra Mikraj Nabi Muhammad SAW 1449 Hijriah', 'is_national' => 1],
        ],
    ];

    /**
     * Mengambil daftar hari libur resmi untuk tahun tertentu, atau null jika belum tersedia di katalog.
     *
     * @return array<int, array{date: string, name: string, is_national: int}>|null
     */
    public function getByYear(int $year): ?array
    {
        return $this->catalog[$year] ?? null;
    }

    /**
     * Memeriksa apakah tahun tertentu sudah memiliki katalog resmi SKB 3 Menteri.
     */
    public function hasYear(int $year): bool
    {
        return isset($this->catalog[$year]);
    }
}
