<?php

/**
 * Helper Kinerja ECC (Evidence Command Center)
 * Standarisasi perhitungan predikat kinerja, ambang batas resmi, dan rekap komponen.
 */

if (!function_exists('get_predikat_thresholds')) {
    /**
     * Konfigurasi resmi ambang batas predikat kinerja ECC.
     * Standar resmi:
     * - Sangat Baik: > 100% s.d. 150%
     * - Baik: > 90% s.d. 100%
     * - Butuh Perbaikan: > 75% s.d. 90%
     * - Kurang: > 25% s.d. 75%
     * - Sangat Kurang: <= 25%
     * - Belum Dinilai: 0% / belum dinilai / NULL
     *
     * @return array<string, array{min: float, max: float, label: string, badge: string, badge_class: string, text_class: string, color: string}>
     */
    function get_predikat_thresholds(): array
    {
        return [
            'sangat_kurang' => [
                'min'         => 0.0,
                'max'         => 25.0,
                'label'       => 'Sangat Kurang',
                'badge'       => 'danger',
                'badge_class' => 'bg-danger',
                'text_class'  => 'danger',
                'color'       => 'danger',
            ],
            'kurang' => [
                'min'         => 25.0,
                'max'         => 75.0,
                'label'       => 'Kurang',
                'badge'       => 'warning text-dark',
                'badge_class' => 'bg-warning text-dark',
                'text_class'  => 'warning text-dark',
                'color'       => 'warning text-dark',
            ],
            'butuh_perbaikan' => [
                'min'         => 75.0,
                'max'         => 90.0,
                'label'       => 'Butuh Perbaikan',
                'badge'       => 'info text-dark',
                'badge_class' => 'bg-info text-dark',
                'text_class'  => 'info text-dark',
                'color'       => 'info text-dark',
            ],
            'baik' => [
                'min'         => 90.0,
                'max'         => 100.0,
                'label'       => 'Baik',
                'badge'       => 'primary',
                'badge_class' => 'bg-primary',
                'text_class'  => 'primary',
                'color'       => 'primary',
            ],
            'sangat_baik' => [
                'min'         => 100.0,
                'max'         => 150.0,
                'label'       => 'Sangat Baik',
                'badge'       => 'success',
                'badge_class' => 'bg-success',
                'text_class'  => 'success',
                'color'       => 'success',
            ],
        ];
    }
}

if (!function_exists('hitung_predikat_kinerja')) {
    /**
     * Menghitung predikat, label, dan kelas badge kinerja berdasarkan nilai numerik capaian.
     *
     * @param float|int|string|null $nilai Nilai capaian (0.00 s.d. 150.00)
     * @param bool $isTerbit Apakah status penilaian sudah sah / diterbitkan
     * @return array{label: string, predikat: string, badge: string, badge_class: string, text_class: string, color: string}
     */
    function hitung_predikat_kinerja($nilai, bool $isTerbit = true): array
    {
        if ($nilai === null || !$isTerbit || $nilai === '' || !is_numeric($nilai)) {
            return [
                'label'       => 'Belum Dinilai',
                'predikat'    => '-',
                'badge'       => 'secondary',
                'badge_class' => 'bg-secondary',
                'text_class'  => 'secondary',
                'color'       => 'secondary',
            ];
        }

        $n = (float)$nilai;

        if ($n <= 25.0) {
            return [
                'label'       => 'Sangat Kurang',
                'predikat'    => 'Sangat Kurang',
                'badge'       => 'danger',
                'badge_class' => 'bg-danger',
                'text_class'  => 'danger',
                'color'       => 'danger',
            ];
        }

        if ($n <= 75.0) {
            return [
                'label'       => 'Kurang',
                'predikat'    => 'Kurang',
                'badge'       => 'warning text-dark',
                'badge_class' => 'bg-warning text-dark',
                'text_class'  => 'warning text-dark',
                'color'       => 'warning text-dark',
            ];
        }

        if ($n <= 90.0) {
            return [
                'label'       => 'Butuh Perbaikan',
                'predikat'    => 'Butuh Perbaikan',
                'badge'       => 'info text-dark',
                'badge_class' => 'bg-info text-dark',
                'text_class'  => 'info text-dark',
                'color'       => 'info text-dark',
            ];
        }

        if ($n <= 100.0) {
            return [
                'label'       => 'Baik',
                'predikat'    => 'Baik',
                'badge'       => 'primary',
                'badge_class' => 'bg-primary',
                'text_class'  => 'primary',
                'color'       => 'primary',
            ];
        }

        return [
            'label'       => 'Sangat Baik',
            'predikat'    => 'Sangat Baik',
            'badge'       => 'success',
            'badge_class' => 'bg-success',
            'text_class'  => 'success',
            'color'       => 'success',
        ];
    }
}

if (!function_exists('is_remun_tt_mode_for_period')) {
    /**
     * Menentukan apakah periode (tahun, bulan) memakai perhitungan Model 1A
     * (RHK maks 100% + Bonus Bobot Tugas Tambahan Remunerasi Disetujui).
     * Periode sebelum remun_tt_effective_ym atau saat fitur nonaktif tetap memakai rumus historis.
     */
    function is_remun_tt_mode_for_period(int $tahun, int $bulan): bool
    {
        if ($tahun < 2020 || $bulan < 1 || $bulan > 12) {
            return false;
        }

        static $cfgCache = null;
        if ($cfgCache === null) {
            $enabled = false;
            $effectiveYm = '';
            try {
                $settingModel = new \App\Models\SettingModel();
                $enabled = $settingModel->getValue('remun_tt_enabled', '0') === '1';
                $effectiveYm = trim((string) $settingModel->getValue('remun_tt_effective_ym', ''));
            } catch (\Throwable $e) {
                $enabled = false;
                $effectiveYm = '';
            }
            $cfgCache = [
                'enabled'      => $enabled,
                'effective_ym' => preg_match('/^\d{4}-\d{2}$/', $effectiveYm) ? $effectiveYm : date('Y-m'),
            ];
        }

        if (!$cfgCache['enabled']) {
            return false;
        }

        $targetYm = sprintf('%04d-%02d', $tahun, $bulan);
        return $targetYm >= $cfgCache['effective_ym'];
    }
}

if (!function_exists('get_remun_tt_approved_bonus_map')) {
    /**
     * Mengambil peta akumulasi bobot Tugas Tambahan Remunerasi (Jenis 3, APPROVED) secara batch.
     *
     * @param int $tahun
     * @param int|null $bulan null = semua bulan 1..12
     * @param array<int>|null $userIds null = semua pegawai
     * @return array<int, array<int, array{total_bobot: float, bobot_bruto: float, total_dokumen: int}>>
     */
    function get_remun_tt_approved_bonus_map(int $tahun, ?int $bulan = null, ?array $userIds = null): array
    {
        if ($userIds !== null && empty($userIds)) {
            return [];
        }

        $result = [];
        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('tugas_tambahan_remunerasi')) {
                return [];
            }

            $maxBulanan = 0.0;
            try {
                $settingModel = new \App\Models\SettingModel();
                $maxBulanan = max(0.0, (float) str_replace(',', '.', (string) $settingModel->getValue('remun_tt_max_bobot_bulanan', '0')));
            } catch (\Throwable $e) {
                $maxBulanan = 0.0;
            }

            $builder = $db->table('tugas_tambahan_remunerasi')
                ->select('user_id, periode_bulan, SUM(bobot_final) AS total_bobot, COUNT(id) AS total_dokumen')
                ->where('periode_tahun', $tahun)
                ->where('klasifikasi', 'JENIS_3')
                ->where('status_approval', 'APPROVED');

            if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
                $builder->where('periode_bulan', $bulan);
            }
            if ($userIds !== null) {
                $builder->whereIn('user_id', array_map('intval', $userIds));
            }

            $rows = $builder->groupBy('user_id, periode_bulan')->get()->getResultArray();
            foreach ($rows as $row) {
                $uid = (int) ($row['user_id'] ?? 0);
                $m = (int) ($row['periode_bulan'] ?? 0);
                if ($uid <= 0 || $m < 1 || $m > 12) {
                    continue;
                }
                $bruto = round((float) ($row['total_bobot'] ?? 0), 2);
                $dibayar = ($maxBulanan > 0.0) ? min($maxBulanan, $bruto) : $bruto;
                $result[$uid][$m] = [
                    'total_bobot'   => round($dibayar, 2),
                    'bobot_bruto'   => $bruto,
                    'total_dokumen' => (int) ($row['total_dokumen'] ?? 0),
                ];
            }
        } catch (\Throwable $e) {
            return [];
        }

        return $result;
    }
}

if (!function_exists('hitung_rekap_komponen_kinerja')) {
    /**
     * Kontrak terpadu untuk menghitung ringkasan rekap komponen kinerja bulanan (RHK + Tugas Tambahan).
     * Mendukung Mode Historis (rata-rata RHK + nilai gabungan tugas tambahan 0-150%) dan
     * Mode Remunerasi Model 1A (rata-rata RHK maks 100% + bonus bobot Tugas Tambahan Remunerasi Disetujui).
     *
     * @param array<int, array<string, mixed>> $targetRows Daftar target RHK bulanan
     * @param array<int, array<string, mixed>> $tambahanRows Daftar kegiatan tugas tambahan bulanan
     * @param bool $onlyTerbit Jika true, hanya memperhitungkan baris yang berstatus 'terbit'
     * @param array{is_remun_mode?: bool, bonus_bobot?: float, bonus_dokumen?: int}|null $remunOptions
     * @return array{
     *     total_rhk: int,
     *     total_tambahan: int,
     *     has_tambahan: bool,
     *     score_tambahan: ?float,
     *     total_komponen: int,
     *     jml_dinilai: int,
     *     total_nilai: float,
     *     rata_rata_rhk: float,
     *     bonus_remunerasi: float,
     *     bonus_dokumen: int,
     *     is_remun_mode: bool,
     *     rata_rata: float,
     *     rata_rata_nullable: ?float,
     *     is_lengkap: bool,
     *     predikat: string,
     *     predikat_label: string,
     *     badge_color: string,
     *     badge_class: string,
     *     warna_score: string,
     *     text_class: string
     * }
     */
    function hitung_rekap_komponen_kinerja(array $targetRows, array $tambahanRows, bool $onlyTerbit = true, ?array $remunOptions = null): array
    {
        $isRemunMode = !empty($remunOptions['is_remun_mode']);
        $bonusRemun  = $isRemunMode ? max(0.0, round((float) ($remunOptions['bonus_bobot'] ?? 0.0), 2)) : 0.0;
        $bonusDocs   = $isRemunMode ? max(0, (int) ($remunOptions['bonus_dokumen'] ?? 0)) : 0;

        $totalRhk = count($targetRows);
        $totalNilaiRhk = 0.0;
        $jmlRhkDinilai = 0;

        foreach ($targetRows as $rd) {
            $isEval = $onlyTerbit
                ? (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && trim((string)$rd['nilai_capaian']) !== '')
                : ($rd['nilai_capaian'] !== null && trim((string)$rd['nilai_capaian']) !== '');

            if ($isEval) {
                $jmlRhkDinilai++;
                $totalNilaiRhk += (float)$rd['nilai_capaian'];
            }
        }

        $totalTambahanKegiatan = count($tambahanRows);
        $hasTambahan = $totalTambahanKegiatan > 0;
        $scoreTambahan = null;

        if ($isRemunMode) {
            $totalKomponen = $totalRhk;
            $jmlDinilai = $jmlRhkDinilai;
            $totalNilai = $totalNilaiRhk;
            $rataRataRhk = $jmlRhkDinilai > 0 ? round($totalNilaiRhk / $jmlRhkDinilai, 2) : 0.0;
            $rataRata = $jmlRhkDinilai > 0 ? min(150.0, round($rataRataRhk + $bonusRemun, 2)) : 0.0;
            $rataRataNullable = $jmlRhkDinilai > 0 ? $rataRata : null;
            $isLengkap = ($totalKomponen > 0 && $jmlDinilai >= $totalKomponen);
        } else {
            $totalNilai = $totalNilaiRhk;
            $jmlDinilai = $jmlRhkDinilai;

            if ($hasTambahan) {
                foreach ($tambahanRows as $tmb) {
                    $isTmbEval = $onlyTerbit
                        ? (($tmb['status_penilaian'] ?? '') === 'terbit' && $tmb['nilai_capaian'] !== null && trim((string)$tmb['nilai_capaian']) !== '')
                        : ($tmb['nilai_capaian'] !== null && trim((string)$tmb['nilai_capaian']) !== '');

                    if ($isTmbEval) {
                        $scoreTambahan = (float)$tmb['nilai_capaian'];
                        break;
                    }
                }

                if ($scoreTambahan !== null) {
                    $jmlDinilai++;
                    $totalNilai += $scoreTambahan;
                }
            }

            $totalKomponen = $totalRhk + ($hasTambahan ? 1 : 0);
            $rataRataRhk = $jmlRhkDinilai > 0 ? round($totalNilaiRhk / $jmlRhkDinilai, 2) : 0.0;
            $rataRata = $jmlDinilai > 0 ? round($totalNilai / $jmlDinilai, 2) : 0.0;
            $rataRataNullable = $jmlDinilai > 0 ? round($totalNilai / $jmlDinilai, 2) : null;
            $isLengkap = ($totalKomponen > 0 && $jmlDinilai >= $totalKomponen);
        }

        $predikatInfo = hitung_predikat_kinerja($rataRataNullable, $jmlDinilai > 0);

        return [
            'total_rhk'          => $totalRhk,
            'total_tambahan'     => $totalTambahanKegiatan,
            'has_tambahan'       => $hasTambahan,
            'score_tambahan'     => $scoreTambahan,
            'total_komponen'     => $totalKomponen,
            'jml_dinilai'        => $jmlDinilai,
            'total_nilai'        => $totalNilai,
            'rata_rata_rhk'      => $rataRataRhk,
            'bonus_remunerasi'   => $bonusRemun,
            'bonus_dokumen'      => $bonusDocs,
            'is_remun_mode'      => $isRemunMode,
            'rata_rata'          => $rataRata,
            'rata_rata_nullable' => $rataRataNullable,
            'is_lengkap'         => $isLengkap,
            'predikat'           => $predikatInfo['predikat'],
            'predikat_label'     => $predikatInfo['label'],
            'badge_color'        => $predikatInfo['badge'],
            'badge_class'        => $predikatInfo['badge_class'],
            'warna_score'        => $predikatInfo['color'],
            'text_class'         => $predikatInfo['text_class'],
        ];
    }
}
