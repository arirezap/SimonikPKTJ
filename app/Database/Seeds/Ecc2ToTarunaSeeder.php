<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder non-destruktif & idempoten untuk menyinkronkan data taruna riil Prodi TO
 * dari direktori data taruna/to (7 kelas: 1A–1C, 2A–2B, 3A–3B).
 */
class Ecc2ToTarunaSeeder extends Seeder
{
    use RealTarunaProdiSyncTrait;

    public function run(): void
    {
        $this->syncProdiFromDirectory(
            'to',
            'TO',
            [
                2026 => ['tingkat' => 1, 'kelas' => ['A', 'B', 'C']],
                2025 => ['tingkat' => 2, 'kelas' => ['A', 'B']],
                2024 => ['tingkat' => 3, 'kelas' => ['A', 'B']],
            ],
            ['24033048', '25032016', '25032023', '25032031'],
            ['26032013'],
            'IMPOR/SIM-PKTJ/2026-TO',
            'SYNC/SIM-PKTJ/2026-TO-NONAKTIF',
            'REAL_SIM_PKTJ_TO_SYNC'
        );
    }
}
