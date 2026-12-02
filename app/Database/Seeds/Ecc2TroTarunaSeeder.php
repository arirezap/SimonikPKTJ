<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder non-destruktif & idempoten untuk menyinkronkan data taruna riil Prodi TRO
 * dari direktori data taruna/tro (11 kelas: 1A–1D, 2A–2C, 3A–3B, 4A–4B).
 */
class Ecc2TroTarunaSeeder extends Seeder
{
    use RealTarunaProdiSyncTrait;

    public function run(): void
    {
        $this->syncProdiFromDirectory(
            'tro',
            'TRO',
            [
                2026 => ['tingkat' => 1, 'kelas' => ['A', 'B', 'C', 'D']],
                2025 => ['tingkat' => 2, 'kelas' => ['A', 'B', 'C']],
                2024 => ['tingkat' => 3, 'kelas' => ['A', 'B']],
                2023 => ['tingkat' => 4, 'kelas' => ['A', 'B']],
            ],
            ['24023001', '25022076'],
            ['26022001', '26023001', '26023002', '26023003'],
            'IMPOR/SIM-PKTJ/2026-TRO',
            'SYNC/SIM-PKTJ/2026-TRO-NONAKTIF',
            'REAL_SIM_PKTJ_TRO_SYNC'
        );
    }
}
