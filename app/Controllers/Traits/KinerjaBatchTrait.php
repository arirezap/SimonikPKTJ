<?php

namespace App\Controllers\Traits;

trait KinerjaBatchTrait
{
    /** @var array<int, array<int, array<int, array{total_bobot: float, bobot_bruto: float, total_dokumen: int}>>> */
    protected array $batchRemunBonusCache = [];

    /**
     * Memuat cache batch bonus Tugas Tambahan Remunerasi (Jenis 3 Disetujui) per tahun.
     */
    protected function loadBatchRemunBonus(int $tahun, ?array $userIds = null): array
    {
        if (isset($this->batchRemunBonusCache[$tahun])) {
            return $this->batchRemunBonusCache[$tahun];
        }

        helper('kinerja');
        $map = get_remun_tt_approved_bonus_map($tahun, null, $userIds);
        if ($userIds === null) {
            $this->batchRemunBonusCache[$tahun] = $map;
        }

        return $map;
    }

    /**
     * Memuat seluruh target kinerja dan tugas tambahan tahun bersangkutan dalam 2 query efisien (Batch Fetching)
     * Mencegah N+1 query dan Memory Exhaustion pada CodeIgniter Debug Toolbar.
     *
     * @param int $tahun
     * @param array|null $userIds Opsional: Batasi hanya ke daftar user ID tertentu (optimasi query staf biasa)
     * @return array [$batchTargets, $batchTambahan]
     */
    protected function loadBatchKinerjaData($tahun, ?array $userIds = null)
    {
        // Jika $userIds diberikan array kosong ([]), berarti tidak ada pengguna yang cocok (misal staf kosong)
        // Langsung kembalikan hasil kosong tanpa mengeksekusi query database
        if ($userIds !== null && empty($userIds)) {
            return [[], []];
        }

        $tahunInt = (int) $tahun;
        helper('kinerja');
        $this->batchRemunBonusCache[$tahunInt] = get_remun_tt_approved_bonus_map($tahunInt, null, $userIds);

        $db = \Config\Database::connect();
        
        $targetBuilder = $db->table('target_kinerja_bulanan')
            ->select('id, user_id, bulan, nilai_capaian, status_penilaian')
            ->where('tahun', (int)$tahun)
            ->where('status', 'terkirim');

        if ($userIds !== null) {
            $targetBuilder->whereIn('user_id', array_map('intval', $userIds));
        }

        $targets = $targetBuilder->get()->getResultArray();

        $batchTargets = [];
        foreach ($targets as $t) {
            $uid = (int)$t['user_id'];
            $b = (int)$t['bulan'];
            $batchTargets[$uid][$b][] = $t;
        }

        $tahunInt = (int)$tahun;
        $tambahanBuilder = $db->table('log_tugas_tambahan')
            ->select('id, user_id, MONTH(tanggal_kegiatan) as bulan, nilai_capaian, status_penilaian')
            ->where('tanggal_kegiatan >=', "{$tahunInt}-01-01")
            ->where('tanggal_kegiatan <=', "{$tahunInt}-12-31")
            ->where('status', 'terkirim');

        if ($userIds !== null) {
            $tambahanBuilder->whereIn('user_id', array_map('intval', $userIds));
        }

        $tambahan = $tambahanBuilder->get()->getResultArray();

        $batchTambahan = [];
        foreach ($tambahan as $tmb) {
            $uid = (int)$tmb['user_id'];
            $b = (int)$tmb['bulan'];
            $batchTambahan[$uid][$b][] = $tmb;
        }

        return [$batchTargets, $batchTambahan];
    }

    /**
     * Menghitung capaian kinerja resmi pegawai (Target RHK + Tugas Tambahan)
     * Hanya menghitung nilai yang sudah resmi diterbitkan (status_penilaian = 'terbit').
     * Nilai yang masih draf / simpan sementara tidak dimunculkan di dashboard.
     *
     * @param int $userId
     * @param string|int $bulan 'all' atau 1..12
     * @param int $tahun
     * @param array|null $batchTargets
     * @param array|null $batchTambahan
     * @return array ['rata_rata' => float, 'total_laporan' => int, 'dinilai' => int, 'monthly_averages' => array|null]
     */
    protected function hitungKinerjaPegawai($userId, $bulan, $tahun, $batchTargets = null, $batchTambahan = null)
    {
        $userId = (int)$userId;
        $tahunInt = (int)$tahun;
        helper('kinerja');

        if ($batchTargets === null || $batchTambahan === null) {
            [$batchTargets, $batchTambahan] = $this->loadBatchKinerjaData($tahunInt, [$userId]);
        }

        $remunBonusYearMap = $this->loadBatchRemunBonus($tahunInt, isset($this->batchRemunBonusCache[$tahunInt]) ? null : [$userId]);

        if ($bulan === 'all' || $bulan === '' || $bulan === null) {
            $rataRataPerBulan = array_fill(1, 12, null);
            $targetsPerBulan = array_fill(1, 12, 0);
            $pokokPerBulan = array_fill(1, 12, 0);
            $tambahanPerBulan = array_fill(1, 12, 0);
            $dinilaiPerBulan = array_fill(1, 12, 0);
            $nilaiPerBulan = array_fill(1, 12, 0);

            for ($m = 1; $m <= 12; $m++) {
                $isRemunModeM = is_remun_tt_mode_for_period($tahunInt, $m);
                $userRhkMonth = $batchTargets[$userId][$m] ?? [];
                foreach ($userRhkMonth as $rd) {
                    $pokokPerBulan[$m]++;
                    $targetsPerBulan[$m]++;
                    if (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && trim((string)$rd['nilai_capaian']) !== '') {
                        $dinilaiPerBulan[$m]++;
                        $nilaiPerBulan[$m] += (float)$rd['nilai_capaian'];
                    }
                }

                $userTmbMonth = $batchTambahan[$userId][$m] ?? [];
                if (!empty($userTmbMonth)) {
                    $tambahanPerBulan[$m] += count($userTmbMonth);
                }

                if ($isRemunModeM) {
                    if ($targetsPerBulan[$m] > 0 && $dinilaiPerBulan[$m] > 0) {
                        $avgRhkM = round($nilaiPerBulan[$m] / $dinilaiPerBulan[$m], 2);
                        $bonusM = (float) ($remunBonusYearMap[$userId][$m]['total_bobot'] ?? 0.0);
                        $rataRataPerBulan[$m] = min(150.0, round($avgRhkM + $bonusM, 2));
                    } else {
                        $rataRataPerBulan[$m] = null;
                    }
                } else {
                    if (!empty($userTmbMonth)) {
                        $targetsPerBulan[$m]++;
                        $scoreM = null;
                        foreach ($userTmbMonth as $tmb) {
                            if (($tmb['status_penilaian'] ?? '') === 'terbit' && $tmb['nilai_capaian'] !== null && trim((string)$tmb['nilai_capaian']) !== '') {
                                $scoreM = (float)$tmb['nilai_capaian'];
                                break;
                            }
                        }
                        if ($scoreM !== null) {
                            $dinilaiPerBulan[$m]++;
                            $nilaiPerBulan[$m] += $scoreM;
                        }
                    }

                    if ($targetsPerBulan[$m] > 0 && $dinilaiPerBulan[$m] > 0) {
                        $rataRataPerBulan[$m] = round($nilaiPerBulan[$m] / $dinilaiPerBulan[$m], 2);
                    } else {
                        $rataRataPerBulan[$m] = null;
                    }
                }
            }

            $validMonths = array_filter($rataRataPerBulan, fn($v) => $v !== null);
            $rataRata = count($validMonths) > 0 ? round(array_sum($validMonths) / count($validMonths), 2) : 0;
            $totalLaporan = array_sum($targetsPerBulan);
            $totalPokok = array_sum($pokokPerBulan);
            $totalTambahan = array_sum($tambahanPerBulan);
            $totalDinilai = array_sum($dinilaiPerBulan);

            return [
                'rata_rata' => $rataRata,
                'total_pokok' => $totalPokok,
                'total_tambahan' => $totalTambahan,
                'total_laporan' => $totalLaporan,
                'dinilai' => $totalDinilai,
                'monthly_averages' => $rataRataPerBulan
            ];
        } else {
            $m = (int)$bulan;
            $isRemunModeM = is_remun_tt_mode_for_period($tahunInt, $m);
            $userRhkMonth = $batchTargets[$userId][$m] ?? [];
            $totalRhk = count($userRhkMonth);
            $dinilai = 0;
            $totalNilai = 0;

            foreach ($userRhkMonth as $rd) {
                // Hanya nilai yang sudah terbit / dipublish
                if (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && trim((string)$rd['nilai_capaian']) !== '') {
                    $dinilai++;
                    $totalNilai += (float)$rd['nilai_capaian'];
                }
            }

            $userTmbMonth = $batchTambahan[$userId][$m] ?? [];
            $hasTambahan = !empty($userTmbMonth);
            $totalTambahan = count($userTmbMonth);

            if ($isRemunModeM) {
                $bonusM = (float) ($remunBonusYearMap[$userId][$m]['total_bobot'] ?? 0.0);
                $totalKomponen = $totalRhk;
                $rataRataRhk = $dinilai > 0 ? round($totalNilai / $dinilai, 2) : 0.0;
                $rataRata = $dinilai > 0 ? min(150.0, round($rataRataRhk + $bonusM, 2)) : 0;

                return [
                    'rata_rata'        => $rataRata,
                    'rata_rata_rhk'    => $rataRataRhk,
                    'bonus_remunerasi' => $bonusM,
                    'is_remun_mode'    => true,
                    'total_pokok'      => $totalRhk,
                    'total_tambahan'   => $totalTambahan,
                    'total_laporan'    => $totalKomponen,
                    'dinilai'          => $dinilai
                ];
            }

            $scoreTambahan = null;
            if ($hasTambahan) {
                foreach ($userTmbMonth as $tmb) {
                    // Hanya nilai tugas tambahan yang sudah terbit / dipublish
                    if (($tmb['status_penilaian'] ?? '') === 'terbit' && $tmb['nilai_capaian'] !== null && trim((string)$tmb['nilai_capaian']) !== '') {
                        $scoreTambahan = (float)$tmb['nilai_capaian'];
                        break;
                    }
                }
                if ($scoreTambahan !== null) {
                    $dinilai++;
                    $totalNilai += $scoreTambahan;
                }
            }

            $totalKomponen = $totalRhk + ($hasTambahan ? 1 : 0);
            $rataRata = $dinilai > 0 ? round($totalNilai / $dinilai, 2) : 0;

            return [
                'rata_rata' => $rataRata,
                'total_pokok' => $totalRhk,
                'total_tambahan' => $totalTambahan,
                'total_laporan' => $totalKomponen,
                'dinilai' => $dinilai
            ];
        }
    }
}
