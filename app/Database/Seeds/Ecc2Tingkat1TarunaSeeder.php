<?php

namespace App\Database\Seeds;

use CodeIgniter\Database\Seeder;

/**
 * Seeder non-destruktif & idempoten untuk menambahkan data taruna RSTJ Tingkat 1
 * dari direktori data taruna/rstj 1 (Kelas 1A–1F) tanpa mengganggu Tingkat 2–4.
 */
class Ecc2Tingkat1TarunaSeeder extends Seeder
{
    use RealTarunaLevelImportTrait;

    public function run(): void
    {
        $this->seedRealLevelDirectory(
            'rstj 1',
            1,
            2026,
            ['A', 'B', 'C', 'D', 'E', 'F'],
            'IMPOR/SIM-PKTJ/2026-T1',
            'REAL_SIM_PKTJ_T1_IMPORT',
            'Data taruna aktif RSTJ Tingkat 1, 2, 3, & 4 bersumber dari sim.pktj.ac.id.'
        );
    }
}
