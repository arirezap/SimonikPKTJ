<?php

namespace App\Controllers\Kepegawaian;

use App\Controllers\BaseController;
use App\Libraries\RiwayatPenugasanService;
use App\Models\User;
use App\Models\LaporanHarian;
use App\Models\LogTugasTambahan;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use Dompdf\Dompdf;
use Dompdf\Options;

class DashboardKepegawaian extends BaseController
{
    protected $userModel;

    public function __construct()
    {
        $this->userModel = new User();
    }

    public function index()
    {
        // Role yang diizinkan: Kepegawaian, Admin, Direktur, Wadir, Kabag
        if (!hasAnyRole(['kepegawaian', 'admin', 'direktur', 'wadir', 'kabag', 'kabag_aak', 'kabag_kuk'])) {
            return redirect()->to('/dashboard');
        }

        helper(['avatar', 'kinerja']);

        $userModel = new User();

        $bulanTerpilih = $this->request->getGet('bulan') ?? (string)date('n');
        $tahunTerpilih = $this->request->getGet('tahun') ?? (string)date('Y');
        $unitFilter    = $this->request->getGet('unit') ?? '';
        $roleFilter    = $this->request->getGet('role') ?? '';

        // Ambil daftar unit (unit aktif + unit historis riwayat_atasan pada tahun terpilih)
        $riwayatService = new RiwayatPenugasanService(null, $userModel);
        $daftarUnit     = $riwayatService->getSelectableUnitsForYear((int) $tahunTerpilih);

        $dataset = $this->preparePegawaiDataset($bulanTerpilih, $tahunTerpilih, $unitFilter, $roleFilter, false);

        $data = array_merge($dataset, [
            'title'       => 'Rekap Kinerja Kepegawaian',
            'daftar_unit' => $daftarUnit,
        ]);

        return view('kepegawaian/rekap_kinerja', $data);
    }

    /**
     * Mempersiapkan dataset rekap kinerja pegawai secara terpusat untuk Dashboard, Export Excel, dan Export PDF.
     * Mengakomodasi filter unit, filter role (termasuk multi-role pivot user_roles), status pegawai aktif/mutasi/pensiun/nonaktif,
     * serta selective lookup atasan langsung terfokus.
     */
    private function preparePegawaiDataset(string $bulanTerpilih, string $tahunTerpilih, string $unitFilter = '', string $roleFilter = '', bool $includeRincianDetail = false): array
    {
        helper(['avatar', 'kinerja']);

        $userModel = new User();
        $db = \Config\Database::connect();

        $bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $namaBulan = ($bulanTerpilih === 'all') ? 'Sepanjang Tahun' : ($bulanIndo[(int)$bulanTerpilih - 1] ?? '');

        // 1. Ambil semua pegawai (kecuali admin) dengan selective columns untuk efisiensi memori
        $builder = $userModel->select('id, nama_lengkap, nip, unit, jabatan, role, status_pegawai, tmt_selesai, atasan_id, foto');

        // MP-01: Kecualikan role admin (baik primary role maupun pivot user_roles)
        $adminPivotIds = array_column(
            $db->table('user_roles')->select('user_id')->where('role_name', 'admin')->get()->getResultArray(),
            'user_id'
        );
        $builder->where('role !=', 'admin');
        User::excludeSelfServiceFromQuery($builder);
        if (!empty($adminPivotIds)) {
            $builder->whereNotIn('id', $adminPivotIds);
        }

        // MP-02: Filter periode mencakup status aktif serta mutasi_keluar, pensiun, dan nonaktif dengan TMT selesai
        if ($bulanTerpilih !== 'all' && !empty($bulanTerpilih)) {
            $periodMonth = sprintf('%04d-%02d-01', (int)$tahunTerpilih, (int)$bulanTerpilih);
            $builder->groupStart()
                    ->where('status_pegawai', 'aktif')
                    ->orGroupStart()
                        ->whereIn('status_pegawai', ['mutasi_keluar', 'pensiun', 'nonaktif'])
                        ->where('tmt_selesai IS NOT NULL')
                        ->where('tmt_selesai >=', $periodMonth)
                    ->groupEnd()
                    ->groupEnd();
        } else {
            $builder->groupStart()
                    ->where('status_pegawai', 'aktif')
                    ->orGroupStart()
                        ->whereIn('status_pegawai', ['mutasi_keluar', 'pensiun', 'nonaktif'])
                        ->where('tmt_selesai IS NOT NULL')
                        ->where('YEAR(tmt_selesai) >=', (int)$tahunTerpilih)
                    ->groupEnd()
                    ->groupEnd();
        }

        // MP-01: Filter Kategori Jabatan dengan dukungan Multi-Role Pivot (user_roles)
        if (!empty($roleFilter)) {
            if ($roleFilter === 'pimpinan') {
                $targetRoles = ['direktur', 'wadir'];
            } elseif ($roleFilter === 'manajemen' || $roleFilter === 'struktural') {
                $targetRoles = ['kabag', 'kabag_aak', 'kabag_kuk', 'manajemen', 'katim', 'kapus', 'kanit', 'kapokja'];
            } elseif ($roleFilter === 'kepegawaian') {
                $targetRoles = ['kepegawaian'];
            } elseif ($roleFilter === 'tugas_belajar') {
                $targetRoles = ['tugas_belajar'];
            } elseif ($roleFilter === 'user' || $roleFilter === 'staf') {
                $targetRoles = ['user'];
            } else {
                $targetRoles = [$roleFilter];
            }

            $matchedPivotIds = array_column(
                $db->table('user_roles')->select('user_id')->whereIn('role_name', $targetRoles)->get()->getResultArray(),
                'user_id'
            );

            $builder->groupStart()
                    ->whereIn('role', $targetRoles);
            if (!empty($matchedPivotIds)) {
                $builder->orWhereIn('id', $matchedPivotIds);
            }
            $builder->groupEnd();
        }

        $semuaPegawai = $builder->findAll();

        // Selaraskan unit, jabatan, dan atasan efektif pada periode terpilih (riwayat_atasan) lalu terapkan filter unit
        $riwayatService = new RiwayatPenugasanService($db, $userModel);
        $semuaPegawai   = $riwayatService->applyPeriodAssignmentsAndUnitFilter(
            $semuaPegawai,
            $unitFilter,
            $bulanTerpilih,
            (int) $tahunTerpilih
        );
        $semuaPegawai = $this->sortPegawaiByHierarchy($semuaPegawai);

        // MP-03: Mapping atasan untuk lookup cepat (Hanya fetch atasan yang relevan)
        $atasanIds = array_unique(array_filter(array_column($semuaPegawai, 'atasan_id')));
        $userMap = [];
        if (!empty($atasanIds)) {
            $atasanList = $userModel->select('id, nama_lengkap, nip, unit, jabatan')
                                    ->whereIn('id', $atasanIds)
                                    ->findAll();
            foreach ($atasanList as $u) {
                $userMap[$u['id']] = $u;
            }
        }

        // Ambil data rekap secara bulk (Ultra Fast 2-Query Batch Fetching)
        $bulkData = $this->getBulkRekapKinerja($semuaPegawai, $userMap, $bulanTerpilih, $tahunTerpilih, $bulanIndo, $namaBulan, $includeRincianDetail);
        $rekapKinerja = $bulkData['rekapKinerja'];
        $rincianDetail = $bulkData['rincianDetail'] ?? [];

        // Hitung statistik instansi
        $sudahDinilai = 0;
        $belumDinilai = 0;
        $sumRataInstansi = 0;
        foreach ($rekapKinerja as $r) {
            if ($r['rhk_dinilai'] > 0) {
                $sudahDinilai++;
                $sumRataInstansi += $r['rata_rata'];
            } else {
                $belumDinilai++;
            }
        }
        $totalPegawai = count($rekapKinerja);
        $rataRataDinilai = $sudahDinilai > 0 ? round($sumRataInstansi / $sudahDinilai, 2) : 0;
        $rataRataKeseluruhan = $totalPegawai > 0 ? round($sumRataInstansi / $totalPegawai, 2) : 0;

        helper('kinerja');
        $isRemunMode = ($bulanTerpilih !== 'all') && is_remun_tt_mode_for_period((int) $tahunTerpilih, (int) $bulanTerpilih);
        $isRemunModeAny = false;
        if ($bulanTerpilih === 'all') {
            for ($mCheck = 1; $mCheck <= 12; $mCheck++) {
                if (is_remun_tt_mode_for_period((int) $tahunTerpilih, $mCheck)) {
                    $isRemunModeAny = true;
                    break;
                }
            }
        } else {
            $isRemunModeAny = $isRemunMode;
        }

        return [
            'bulan_terpilih'        => $bulanTerpilih,
            'tahun_terpilih'        => $tahunTerpilih,
            'nama_bulan'            => $namaBulan,
            'bulan_indo'            => $bulanIndo,
            'unit_filter'           => $unitFilter,
            'role_filter'           => $roleFilter,
            'semua_pegawai'         => $semuaPegawai,
            'user_map'              => $userMap,
            'rekap_kinerja'         => $rekapKinerja,
            'rincian_detail'        => $rincianDetail,
            'total_pegawai'         => $totalPegawai,
            'sudah_dinilai'         => $sudahDinilai,
            'belum_dinilai'         => $belumDinilai,
            'rata_rata_dinilai'     => $rataRataDinilai,
            'rata_rata_keseluruhan' => $rataRataKeseluruhan,
            'rata_rata_instansi'    => $rataRataDinilai, // Backward compatibility
            'is_remun_mode'         => $isRemunMode,
            'is_remun_mode_any'     => $isRemunModeAny,
        ];
    }

    /**
     * Helper untuk menentukan predikat kinerja standar ECC (berdasarkan helper kinerja resmi)
     */
    private function getPredikatKinerja($dinilaiCount, $score)
    {
        $isTerbit = ((int)$dinilaiCount > 0);
        $res = hitung_predikat_kinerja($isTerbit ? (float)$score : null, $isTerbit);

        $excelStyles = [
            'Sangat Baik'     => ['fill' => 'D1FAE5', 'color' => '065F46'],
            'Baik'            => ['fill' => 'DBEAFE', 'color' => '1E40AF'],
            'Butuh Perbaikan' => ['fill' => 'E0F2FE', 'color' => '0369A1'],
            'Kurang'          => ['fill' => 'FEF3C7', 'color' => '92400E'],
            'Sangat Kurang'   => ['fill' => 'FEE2E2', 'color' => '991B1B'],
            'Belum Dinilai'   => ['fill' => 'F1F5F9', 'color' => '475569'],
        ];

        $style = $excelStyles[$res['label']] ?? ['fill' => 'F1F5F9', 'color' => '475569'];

        return [
            'text'        => $res['label'],
            'fill'        => $style['fill'],
            'color'       => $style['color'],
            'badge'       => $res['badge'],
            'badge_class' => $res['badge_class'],
        ];
    }

    /**
     * Menghitung bobot hierarki jabatan organisasi (Tier 1 = Direktur s.d. Tier 13 = Staf Terbawah)
     */
    private function getHierarchyWeight($u): int
    {
        $role    = strtolower(trim($u['role'] ?? ''));
        $jabatan = strtolower(trim($u['jabatan'] ?? ''));
        $unit    = strtolower(trim($u['unit'] ?? ''));

        // Tier 1: Direktur
        if ($role === 'direktur' || $jabatan === 'direktur' || (strpos($jabatan, 'direktur') === 0 && strpos($jabatan, 'wakil') === false) || $unit === 'direktur') {
            return 100;
        }

        // Tier 2: Wakil Direktur 1
        if (strpos($jabatan, 'wakil direktur 1') !== false || strpos($jabatan, 'wadir 1') !== false || strpos($unit, 'wakil direktur 1') !== false) {
            return 200;
        }

        // Tier 3: Wakil Direktur 2
        if (strpos($jabatan, 'wakil direktur 2') !== false || strpos($jabatan, 'wadir 2') !== false || strpos($unit, 'wakil direktur 2') !== false) {
            return 300;
        }

        // Tier 4: Wakil Direktur 3
        if (strpos($jabatan, 'wakil direktur 3') !== false || strpos($jabatan, 'wadir 3') !== false || strpos($unit, 'wakil direktur 3') !== false) {
            return 400;
        }

        // Generic Wadir
        if ($role === 'wadir' || strpos($jabatan, 'wakil direktur') !== false || strpos($jabatan, 'wadir') !== false) {
            return 450;
        }

        // Tier 5: Kepala Bagian (Kabag AAK / KUK)
        if (in_array($role, ['kabag', 'kabag_aak', 'kabag_kuk']) || strpos($jabatan, 'kepala bagian') !== false || strpos($jabatan, 'kabag') !== false || (strpos($unit, 'bagian ') === 0 && $role === 'manajemen')) {
            return 500;
        }

        // Tier 6: Ketua Tim (Katim) & Kepala Satuan (SPI / SPM) / Koordinator
        if ($role === 'katim' || strpos($jabatan, 'katim') !== false || strpos($jabatan, 'ketua tim') !== false || strpos($jabatan, 'koordinator') !== false || (strpos($unit, 'tim substansi') !== false && $role === 'manajemen') || (strpos($unit, 'satuan') !== false && $role === 'manajemen')) {
            return 600;
        }

        // Tier 7: Kepala Pusat (Kapus P3M / Karakter)
        if ($role === 'kapus' || strpos($jabatan, 'kapus') !== false || strpos($jabatan, 'kepala pusat') !== false || (strpos($unit, 'pusat') !== false && $role === 'manajemen')) {
            return 700;
        }

        // Tier 8: Kepala Unit (Kanit TI / Lab / Usaha / Kesehatan / Perpus / Bahasa / Asrama)
        if ($role === 'kanit' || strpos($jabatan, 'kanit') !== false || strpos($jabatan, 'kepala unit') !== false || (strpos($unit, 'unit ') === 0 && $role === 'manajemen')) {
            return 800;
        }

        // Tier 9: Ketua / Sekretaris Program Studi (Kaprodi / Sekprodi)
        if (strpos($jabatan, 'kaprodi') !== false || strpos($jabatan, 'ketua prodi') !== false || strpos($jabatan, 'sekretaris prodi') !== false || strpos($jabatan, 'sekprodi') !== false || (strpos($unit, 'prodi') !== false && $role === 'manajemen')) {
            return 900;
        }

        // Tier 10: Ketua Pokja (Kapokja Diklat / Humas / Sarpras)
        if ($role === 'kapokja' || strpos($jabatan, 'kapokja') !== false || strpos($jabatan, 'ketua pokja') !== false || (strpos($unit, 'pokja') !== false && $role === 'manajemen') || $role === 'manajemen') {
            return 1000;
        }

        // Tier 11: Tenaga Pendidik / Dosen / Lektor / Instruktur
        if (strpos($jabatan, 'dosen') !== false || strpos($jabatan, 'lektor') !== false || strpos($jabatan, 'instruktur') !== false || strpos($jabatan, 'asisten ahli') !== false || strpos($jabatan, 'guru') !== false) {
            return 1100;
        }

        // Tier 12: Jabatan Fungsional Tertentu (JFT: Pranata, Arsiparis, Analis, Auditor, Medis, dll.)
        if (strpos($jabatan, 'ahli') !== false || strpos($jabatan, 'pranata') !== false || strpos($jabatan, 'arsiparis') !== false || strpos($jabatan, 'analis') !== false || strpos($jabatan, 'auditor') !== false || strpos($jabatan, 'pustakawan') !== false || strpos($jabatan, 'terampil') !== false || strpos($jabatan, 'penelaah') !== false || strpos($jabatan, 'perekam') !== false) {
            return 1200;
        }

        // Tier 13: Pegawai Tugas Belajar
        if ($role === 'tugas_belajar' || strpos($jabatan, 'tugas belajar') !== false || strpos($unit, 'tugas belajar') !== false) {
            return 1400;
        }

        // Tier 14: Staf Pelaksana & Fungsional Umum
        return 1300;
    }

    /**
     * Mengurutkan daftar pegawai berdasarkan hierarki jabatan resmi (Direktur s.d. Staf)
     */
    private function sortPegawaiByHierarchy(array $pegawaiList): array
    {
        usort($pegawaiList, function($a, $b) {
            $wA = $this->getHierarchyWeight($a);
            $wB = $this->getHierarchyWeight($b);
            if ($wA !== $wB) {
                return $wA <=> $wB;
            }
            return strcasecmp($a['nama_lengkap'] ?? '', $b['nama_lengkap'] ?? '');
        });
        return $pegawaiList;
    }

    /**
     * Helper Bulk Fetching Data Kinerja Pegawai (Ultra Fast Batch Query)
     * Menggantikan N+1 query loop menjadi 2 query efisien dalam satu roundtrip.
     */
    private function getBulkRekapKinerja($semuaPegawai, $userMap, $bulanTerpilih, $tahunTerpilih, $bulanIndo, $namaBulan, $includeRincianDetail = false)
    {
        $userIds = array_column($semuaPegawai, 'id');
        if (empty($userIds)) {
            return ['rekapKinerja' => [], 'rincianDetail' => []];
        }

        $laporanModel = new LaporanHarian();
        $logTambahanModel = new LogTugasTambahan();
        $userModel = $this->userModel ?? new User();
        $db = \Config\Database::connect();

        // 1. Batch Query Target Kinerja + Total Realisasi
        $targetBuilder = $laporanModel->select('target_kinerja_bulanan.*, IFNULL(SUM(log_kegiatan_harian.jumlah_capaian), 0) as total_realisasi')
            ->join('log_kegiatan_harian', "log_kegiatan_harian.target_id = target_kinerja_bulanan.id AND log_kegiatan_harian.status = 'terkirim'", 'left')
            ->whereIn('target_kinerja_bulanan.user_id', $userIds)
            ->where('target_kinerja_bulanan.tahun', $tahunTerpilih)
            ->where('target_kinerja_bulanan.status', 'terkirim');

        if ($bulanTerpilih !== 'all' && $bulanTerpilih !== '') {
            $targetBuilder->where('target_kinerja_bulanan.bulan', $bulanTerpilih);
        }
        $allTargets = $targetBuilder->groupBy('target_kinerja_bulanan.id')->findAll();

        $targetsByUser = [];
        foreach ($allTargets as $tr) {
            $targetsByUser[$tr['user_id']][] = $tr;
        }

        // 2. Batch Query Tugas Tambahan
        $tmbBuilder = $logTambahanModel->select('id, user_id, tanggal_kegiatan, deskripsi_kegiatan, jumlah_capaian, satuan, link_bukti, status_approval, nilai_capaian, status_penilaian')
            ->whereIn('user_id', $userIds)
            ->where('status', 'terkirim');

        if ($bulanTerpilih !== 'all' && $bulanTerpilih !== '') {
            $startDate = sprintf('%04d-%02d-01', (int)$tahunTerpilih, (int)$bulanTerpilih);
            $endDate   = date('Y-m-t', strtotime($startDate));
        } else {
            $startDate = sprintf('%04d-01-01', (int)$tahunTerpilih);
            $endDate   = sprintf('%04d-12-31', (int)$tahunTerpilih);
        }
        $tmbBuilder->where('tanggal_kegiatan >=', $startDate)
                   ->where('tanggal_kegiatan <=', $endDate);

        $allTmb = $tmbBuilder->findAll();

        $tmbByUser = [];
        foreach ($allTmb as $tmb) {
            $m = (int)date('n', strtotime($tmb['tanggal_kegiatan']));
            $tmbByUser[$tmb['user_id']][$m][] = $tmb;
        }

        helper('kinerja');
        $remunBonusMap = get_remun_tt_approved_bonus_map(
            (int) $tahunTerpilih,
            $bulanTerpilih === 'all' ? null : (int) $bulanTerpilih
        );

        // Jika meminta rincian detail (Excel Sheet 2), ambil pula item Tugas Tambahan Remunerasi yang disetujui
        $remunApprovedItemsByUser = [];
        if ($includeRincianDetail) {
            try {
                if ($db->tableExists('tugas_tambahan_remunerasi')) {
                    $rBuilder = $db->table('tugas_tambahan_remunerasi AS t')
                        ->select('t.user_id, t.periode_bulan, t.kode_pengajuan, t.judul_kegiatan, t.nomor_surat_tugas, t.bobot_final, t.persentase_capaian, t.bukti_output_url, rb.nama_level')
                        ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = t.kode_level_bobot', 'left')
                        ->where('t.periode_tahun', (int) $tahunTerpilih)
                        ->where('t.klasifikasi', 'JENIS_3')
                        ->where('t.status_approval', 'APPROVED');
                    if ($bulanTerpilih !== 'all') {
                        $rBuilder->where('t.periode_bulan', (int) $bulanTerpilih);
                    }
                    foreach ($rBuilder->orderBy('t.periode_bulan', 'ASC')->orderBy('t.tanggal_mulai', 'ASC')->get()->getResultArray() as $rItem) {
                        $uidR = (int) ($rItem['user_id'] ?? 0);
                        $mR   = (int) ($rItem['periode_bulan'] ?? 0);
                        if ($uidR > 0 && $mR >= 1 && $mR <= 12 && is_remun_tt_mode_for_period((int) $tahunTerpilih, $mR)) {
                            $remunApprovedItemsByUser[$uidR][$mR][] = $rItem;
                        }
                    }
                }
            } catch (\Throwable $e) {
                $remunApprovedItemsByUser = [];
            }
        }

        // 3. Proses Agregasi Kinerja di Memori (O(N) Execution)
        $rekapKinerja = [];
        $rincianDetail = [];

        foreach ($semuaPegawai as $pegawai) {
            $uId = $pegawai['id'];
            $atasanNama = '-';

            // Unit, jabatan, dan atasan_id efektif periode telah diselaraskan batch via RiwayatPenugasanService
            if (!empty($pegawai['atasan_id']) && isset($userMap[$pegawai['atasan_id']])) {
                $atasanNama = $userMap[$pegawai['atasan_id']]['nama_lengkap'];
            }
            $pegawai['atasan_nama'] = $atasanNama;

            $userTargets = $targetsByUser[$uId] ?? [];
            $jmlDinilai = 0;
            $totalNilai = 0;
            $jmlPokok = count($userTargets);
            $jmlTugasTambahan = 0;
            $hasTugasTambahan = false;
            $scoreTambahan = null;
            $rataRataPerBulan = array_fill(1, 12, null);
            $rataRataRhk = 0.0;
            $bonusRemunerasi = 0.0;
            $isRemunModeRow = false;

            if ($bulanTerpilih === 'all') {
                $targetsPerBulan = array_fill(1, 12, 0);
                $dinilaiPerBulan = array_fill(1, 12, 0);
                $nilaiPerBulan   = array_fill(1, 12, 0);
                $rataRataRhkPerBulan = array_fill(1, 12, null);

                foreach ($userTargets as $rd) {
                    $b = (int)$rd['bulan'];
                    $targetsPerBulan[$b]++;
                    
                    if (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && $rd['nilai_capaian'] !== '') {
                        $dinilaiPerBulan[$b]++;
                        $nilaiPerBulan[$b] += (float)$rd['nilai_capaian'];
                        $jmlDinilai++;
                        $totalNilai += (float)$rd['nilai_capaian'];
                    }

                    if ($includeRincianDetail) {
                        $targetVal = round((float)$rd['target_bulanan'], 4);
                        $realVal = round((float)$rd['total_realisasi'], 4);
                        $gapVal = round($realVal - $targetVal, 4);
                        $nilaiRhk = (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && $rd['nilai_capaian'] !== '') ? (float)$rd['nilai_capaian'] : null;

                        $rincianDetail[] = [
                            'nama'       => $pegawai['nama_lengkap'],
                            'nip'        => $pegawai['nip'] ?? '-',
                            'unit'       => $pegawai['unit'] ?? '-',
                            'bulan'      => $bulanIndo[$b - 1] ?? "Bulan {$b}",
                            'tipe'       => 'RHK Pokok',
                            'sasaran'    => $rd['sasaran_program'] ?? '-',
                            'indikator'  => $rd['indikator_kinerja'] ?? '-',
                            'target'     => $targetVal,
                            'realisasi'  => $realVal,
                            'satuan'     => $rd['satuan'] ?? '-',
                            'gap'        => $gapVal,
                            'nilai'      => $nilaiRhk,
                            'predikat'   => $this->getPredikatKinerja($nilaiRhk !== null ? 1 : 0, $nilaiRhk ?? 0)['text'],
                            'bukti'      => $rd['link_bukti'] ?? '-',
                            'status_app' => $rd['status_penilaian'] ?? 'menunggu'
                        ];
                    }
                }

                // Cek Tugas Tambahan per bulan
                for ($m = 1; $m <= 12; $m++) {
                    $isRemunModeM = is_remun_tt_mode_for_period((int) $tahunTerpilih, $m);
                    $tmbBulan = $tmbByUser[$uId][$m] ?? [];
                    if (!empty($tmbBulan)) {
                        $jmlTugasTambahan += count($tmbBulan);
                        $hasTugasTambahan = true;
                        if (!$isRemunModeM) {
                            $targetsPerBulan[$m]++;
                            $scoreM = null;
                            foreach ($tmbBulan as $tmb) {
                                if (($tmb['status_penilaian'] ?? '') === 'terbit' && $tmb['nilai_capaian'] !== null && trim((string)$tmb['nilai_capaian']) !== '') {
                                    $scoreM = (float)$tmb['nilai_capaian'];
                                    break;
                                }
                            }
                            if ($scoreM !== null) {
                                $dinilaiPerBulan[$m]++;
                                $nilaiPerBulan[$m] += $scoreM;
                                $jmlDinilai++;
                                $totalNilai += $scoreM;
                            }
                        }

                        if ($includeRincianDetail) {
                            foreach ($tmbBulan as $tmbItem) {
                                $tmbNilai = (!$isRemunModeM && ($tmbItem['status_penilaian'] ?? '') === 'terbit' && $tmbItem['nilai_capaian'] !== null) ? (float)$tmbItem['nilai_capaian'] : null;
                                $rincianDetail[] = [
                                    'nama'       => $pegawai['nama_lengkap'],
                                    'nip'        => $pegawai['nip'] ?? '-',
                                    'unit'       => $pegawai['unit'] ?? '-',
                                    'bulan'      => $bulanIndo[$m - 1] ?? "Bulan {$m}",
                                    'tipe'       => 'Tugas Tambahan',
                                    'sasaran'    => 'Penugasan Tambahan Institusi',
                                    'indikator'  => $tmbItem['deskripsi_kegiatan'] ?? ($tmbItem['uraian_tugas'] ?? '-'),
                                    'target'     => 1,
                                    'realisasi'  => 1,
                                    'satuan'     => 'Kegiatan',
                                    'gap'        => 0,
                                    'nilai'      => $tmbNilai,
                                    'predikat'   => $isRemunModeM ? 'Log Harian' : $this->getPredikatKinerja($tmbNilai !== null ? 1 : 0, $tmbNilai ?? 0)['text'],
                                    'bukti'      => $tmbItem['link_bukti'] ?? '-',
                                    'status_app' => $tmbItem['status_approval'] ?? 'disetujui'
                                ];
                            }
                        }
                    }
                }

                for ($i = 1; $i <= 12; $i++) {
                    $isRemunI = is_remun_tt_mode_for_period((int) $tahunTerpilih, $i);
                    if ($isRemunI) {
                        $isRemunModeRow = true;
                        $bonusI = (float) ($remunBonusMap[$uId][$i]['total_bobot'] ?? 0.0);
                        $bonusRemunerasi = round($bonusRemunerasi + $bonusI, 2);

                        if ($includeRincianDetail && !empty($remunApprovedItemsByUser[$uId][$i])) {
                            foreach ($remunApprovedItemsByUser[$uId][$i] as $remIt) {
                                $rincianDetail[] = [
                                    'nama'       => $pegawai['nama_lengkap'],
                                    'nip'        => $pegawai['nip'] ?? '-',
                                    'unit'       => $pegawai['unit'] ?? '-',
                                    'bulan'      => $bulanIndo[$i - 1] ?? "Bulan {$i}",
                                    'tipe'       => 'Remunerasi Tugas Tambahan',
                                    'sasaran'    => (string) ($remIt['nama_level'] ?? 'Tugas Tambahan'),
                                    'indikator'  => trim((string) ($remIt['judul_kegiatan'] ?? '-')) . (!empty($remIt['nomor_surat_tugas']) ? ' (No. ' . $remIt['nomor_surat_tugas'] . ')' : ''),
                                    'target'     => 100,
                                    'realisasi'  => round((float) ($remIt['persentase_capaian'] ?? 100), 2),
                                    'satuan'     => '%',
                                    'gap'        => 0,
                                    'nilai'      => round((float) ($remIt['bobot_final'] ?? 0), 2),
                                    'predikat'   => 'Tambahan (+%)',
                                    'bukti'      => !empty($remIt['bukti_output_url']) ? $remIt['bukti_output_url'] : '-',
                                    'status_app' => 'APPROVED',
                                ];
                            }
                        }
                    }

                    if ($targetsPerBulan[$i] > 0) {
                        if ($dinilaiPerBulan[$i] > 0) {
                            $avgI = round($nilaiPerBulan[$i] / $dinilaiPerBulan[$i], 2);
                            $rataRataRhkPerBulan[$i] = $avgI;
                            if ($isRemunI) {
                                $bonusI = (float) ($remunBonusMap[$uId][$i]['total_bobot'] ?? 0.0);
                                $rataRataPerBulan[$i] = min(150.0, round($avgI + $bonusI, 2));
                            } else {
                                $rataRataPerBulan[$i] = $avgI;
                            }
                        } else {
                            $rataRataPerBulan[$i] = 0;
                        }
                    }
                }
                $validMonths = array_filter($rataRataPerBulan, fn($v) => $v !== null && $v > 0);
                $rataRata = count($validMonths) > 0 ? round(array_sum($validMonths) / count($validMonths), 2) : 0;
                $validRhkMonths = array_filter($rataRataRhkPerBulan, fn($v) => $v !== null && $v > 0);
                $rataRataRhk = count($validRhkMonths) > 0 ? round(array_sum($validRhkMonths) / count($validRhkMonths), 2) : 0.0;
                $jmlTotalKomponen = array_sum($targetsPerBulan);
            } else {
                $mSel = (int) $bulanTerpilih;
                $isRemunModeSel = is_remun_tt_mode_for_period((int) $tahunTerpilih, $mSel);
                $isRemunModeRow = $isRemunModeSel;

                foreach ($userTargets as $rd) {
                    if (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && $rd['nilai_capaian'] !== '') {
                        $jmlDinilai++;
                        $totalNilai += (float)$rd['nilai_capaian'];
                    }

                    if ($includeRincianDetail) {
                        $targetVal = round((float)$rd['target_bulanan'], 4);
                        $realVal = round((float)$rd['total_realisasi'], 4);
                        $gapVal = round($realVal - $targetVal, 4);
                        $nilaiRhk = (($rd['status_penilaian'] ?? '') === 'terbit' && $rd['nilai_capaian'] !== null && $rd['nilai_capaian'] !== '') ? (float)$rd['nilai_capaian'] : null;

                        $rincianDetail[] = [
                            'nama'       => $pegawai['nama_lengkap'],
                            'nip'        => $pegawai['nip'] ?? '-',
                            'unit'       => $pegawai['unit'] ?? '-',
                            'bulan'      => $namaBulan,
                            'tipe'       => 'RHK Pokok',
                            'sasaran'    => $rd['sasaran_program'] ?? '-',
                            'indikator'  => $rd['indikator_kinerja'] ?? '-',
                            'target'     => $targetVal,
                            'realisasi'  => $realVal,
                            'satuan'     => $rd['satuan'] ?? '-',
                            'gap'        => $gapVal,
                            'nilai'      => $nilaiRhk,
                            'predikat'   => $this->getPredikatKinerja($nilaiRhk !== null ? 1 : 0, $nilaiRhk ?? 0)['text'],
                            'bukti'      => $rd['link_bukti'] ?? '-',
                            'status_app' => $rd['status_penilaian'] ?? 'menunggu'
                        ];
                    }
                }

                // Cek Tugas Tambahan
                $tugasTambahan = $tmbByUser[$uId][$mSel] ?? [];
                if (!empty($tugasTambahan)) {
                    $hasTugasTambahan = true;
                    $jmlTugasTambahan = count($tugasTambahan);
                    foreach ($tugasTambahan as $tmb) {
                        if (!$isRemunModeSel && ($tmb['status_penilaian'] ?? '') === 'terbit' && $tmb['nilai_capaian'] !== null && $scoreTambahan === null) {
                            $scoreTambahan = (float)$tmb['nilai_capaian'];
                        }

                        if ($includeRincianDetail) {
                            $tmbNilai = (!$isRemunModeSel && ($tmb['status_penilaian'] ?? '') === 'terbit' && $tmb['nilai_capaian'] !== null) ? (float)$tmb['nilai_capaian'] : null;
                            $rincianDetail[] = [
                                'nama'       => $pegawai['nama_lengkap'],
                                'nip'        => $pegawai['nip'] ?? '-',
                                'unit'       => $pegawai['unit'] ?? '-',
                                'bulan'      => $namaBulan,
                                'tipe'       => 'Tugas Tambahan',
                                'sasaran'    => 'Penugasan Tambahan Institusi',
                                'indikator'  => $tmb['deskripsi_kegiatan'] ?? ($tmb['uraian_tugas'] ?? '-'),
                                'target'     => 1,
                                'realisasi'  => 1,
                                'satuan'     => 'Kegiatan',
                                'gap'        => 0,
                                'nilai'      => $tmbNilai,
                                'predikat'   => $isRemunModeSel ? 'Log Harian' : $this->getPredikatKinerja($tmbNilai !== null ? 1 : 0, $tmbNilai ?? 0)['text'],
                                'bukti'      => $tmb['link_bukti'] ?? '-',
                                'status_app' => $tmb['status_approval'] ?? 'disetujui'
                            ];
                        }
                    }
                    if (!$isRemunModeSel && $scoreTambahan !== null) {
                        $jmlDinilai++;
                        $totalNilai += $scoreTambahan;
                    }
                }

                if ($isRemunModeSel) {
                    $bonusRemunSel = (float) ($remunBonusMap[$uId][$mSel]['total_bobot'] ?? 0.0);
                    $jmlTotalKomponen = $jmlPokok;
                    $avgRhkSel = $jmlDinilai > 0 ? round($totalNilai / $jmlDinilai, 2) : 0.0;
                    $rataRataRhk = $avgRhkSel;
                    $bonusRemunerasi = $bonusRemunSel;
                    $rataRata = $jmlDinilai > 0 ? min(150.0, round($avgRhkSel + $bonusRemunSel, 2)) : 0;

                    if ($includeRincianDetail && !empty($remunApprovedItemsByUser[$uId][$mSel])) {
                        foreach ($remunApprovedItemsByUser[$uId][$mSel] as $remIt) {
                            $rincianDetail[] = [
                                'nama'       => $pegawai['nama_lengkap'],
                                'nip'        => $pegawai['nip'] ?? '-',
                                'unit'       => $pegawai['unit'] ?? '-',
                                'bulan'      => $namaBulan,
                                'tipe'       => 'Remunerasi Tugas Tambahan',
                                'sasaran'    => (string) ($remIt['nama_level'] ?? 'Tugas Tambahan'),
                                'indikator'  => trim((string) ($remIt['judul_kegiatan'] ?? '-')) . (!empty($remIt['nomor_surat_tugas']) ? ' (No. ' . $remIt['nomor_surat_tugas'] . ')' : ''),
                                'target'     => 100,
                                'realisasi'  => round((float) ($remIt['persentase_capaian'] ?? 100), 2),
                                'satuan'     => '%',
                                'gap'        => 0,
                                'nilai'      => round((float) ($remIt['bobot_final'] ?? 0), 2),
                                'predikat'   => 'Tambahan (+%)',
                                'bukti'      => !empty($remIt['bukti_output_url']) ? $remIt['bukti_output_url'] : '-',
                                'status_app' => 'APPROVED',
                            ];
                        }
                    }
                } else {
                    $jmlTotalKomponen = $jmlPokok + ($hasTugasTambahan ? 1 : 0);
                    $rataRata = $jmlDinilai > 0 ? round($totalNilai / $jmlDinilai, 2) : 0;
                    $rataRataRhk = $rataRata;
                }
            }

            $rekapKinerja[] = [
                'pegawai'             => $pegawai,
                'jumlah_rhk'          => $jmlPokok,
                'jumlah_pokok'        => $jmlPokok,
                'jumlah_tambahan'     => $jmlTugasTambahan,
                'jumlah_komponen'     => $jmlTotalKomponen,
                'rhk_dinilai'         => $jmlDinilai,
                'has_tugas_tambahan'  => $hasTugasTambahan,
                'score_tambahan'      => $scoreTambahan,
                'is_remun_mode'       => $isRemunModeRow,
                'rata_rata_rhk'       => $rataRataRhk,
                'bonus_remunerasi'    => $bonusRemunerasi,
                'rata_rata'           => $rataRata,
                'rata_rata_per_bulan' => $rataRataPerBulan
            ];
        }

        // Urutkan rekap berdasarkan hierarki jabatan resmi (Direktur s.d. Staf Terbawah)
        usort($rekapKinerja, function($a, $b) {
            $wA = $this->getHierarchyWeight($a['pegawai']);
            $wB = $this->getHierarchyWeight($b['pegawai']);
            if ($wA !== $wB) {
                return $wA <=> $wB;
            }
            return strcasecmp($a['pegawai']['nama_lengkap'] ?? '', $b['pegawai']['nama_lengkap'] ?? '');
        });

        return [
            'rekapKinerja'  => $rekapKinerja,
            'rincianDetail' => $rincianDetail
        ];
    }

    /**
     * Export data rekap kinerja ke Excel (.xlsx Multi-Sheet Data Sangat Lengkap - Optimized)
     */
    public function exportExcel()
    {
        if (!hasAnyRole(['kepegawaian', 'admin', 'direktur', 'wadir', 'kabag', 'kabag_aak', 'kabag_kuk'])) {
            return redirect()->to('/dashboard');
        }

        // Proteksi Throttling: Batasi frekuensi unduhan dokumen berat (Maks 5x / menit)
        if (!$this->checkExportRateLimit('EXPORT_EXCEL_REKAP_KINERJA')) {
            $this->session->setFlashdata('error', 'Pengunduhan dokumen dibatasi. Silakan tunggu beberapa saat sebelum mengunduh kembali.');
            $referer = $this->request->getServer('HTTP_REFERER');
            return !empty($referer) ? redirect()->back() : redirect()->to(site_url('kepegawaian/monitoring-penilaian'));
        }

        $bulanTerpilih = $this->request->getGet('bulan') ?? (string)date('n');
        $tahunTerpilih = $this->request->getGet('tahun') ?? (string)date('Y');
        $unitFilter    = $this->request->getGet('unit') ?? '';
        $roleFilter    = $this->request->getGet('role') ?? '';

        $dataset = $this->preparePegawaiDataset($bulanTerpilih, $tahunTerpilih, $unitFilter, $roleFilter, true);

        $namaBulan           = $dataset['nama_bulan'];
        $bulanIndo           = $dataset['bulan_indo'];
        $rekapKinerja        = $dataset['rekap_kinerja'];
        $rincianDetail       = $dataset['rincian_detail'];
        $totalPegawai        = $dataset['total_pegawai'];
        $sudahDinilai        = $dataset['sudah_dinilai'];
        $belumDinilai        = $dataset['belum_dinilai'];
        $rataRataDinilai     = $dataset['rata_rata_dinilai'];
        $rataRataKeseluruhan = $dataset['rata_rata_keseluruhan'];
        $isRemunMode         = !empty($dataset['is_remun_mode']);
        $isRemunModeAny      = !empty($dataset['is_remun_mode_any']);

        // INSIALISASI SPREADSHEET
        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Evidence Command Center (ECC) - PKTJ')
            ->setTitle("Rekap Kinerja {$namaBulan} {$tahunTerpilih}")
            ->setSubject('Laporan Rekapitulasi Capaian Kinerja Pegawai');

        // ==========================================
        // SHEET 1: REKAP EKSEKUTIF PEGAWAI
        // ==========================================
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekap Kinerja Pegawai');

        $roleLabels = [
            'pimpinan'      => 'Pimpinan (Direktur & Wadir)',
            'manajemen'     => 'Manajemen / Struktural',
            'kepegawaian'   => 'Pengelola Kepegawaian',
            'tugas_belajar' => 'Tugas Belajar',
            'user'          => 'Staf Pelaksana'
        ];
        $roleLabelText = !empty($roleFilter) ? ($roleLabels[$roleFilter] ?? ucfirst($roleFilter)) : 'Semua Role';

        // Header Title
        $sheet1->setCellValue('A1', 'EVIDENCE COMMAND CENTER (ECC) - POLITEKNIK KESELAMATAN TRANSPORTASI JALAN');
        $sheet1->setCellValue('A2', 'LAPORAN REKAPITULASI CAPAIAN KINERJA PEGAWAI');
        $sheet1->setCellValue('A3', "Periode: {$namaBulan} {$tahunTerpilih} | Unit: " . (!empty($unitFilter) ? $unitFilter : 'Semua Unit') . " | Kategori: {$roleLabelText}");
        $sheet1->setCellValue('A4', 'Diekspor pada: ' . date('d/m/Y H:i:s') . ' WIB | Status Dokumen: Resmi');

        $sheet1->getStyle('A1')->getFont()->setSize(14)->setBold(true)->getColor()->setRGB('1E3A8A');
        $sheet1->getStyle('A2')->getFont()->setSize(12)->setBold(true)->getColor()->setRGB('0F172A');
        $sheet1->getStyle('A3:A4')->getFont()->setSize(10)->getColor()->setRGB('475569');

        // KPI Summary Box (Row 6 - 7)
        $kpiItems = [
            ['Total Pegawai', $totalPegawai . ' Pegawai', 'F1F5F9', '0F172A'],
            ['Sudah Dinilai', $sudahDinilai . ' (' . ($totalPegawai > 0 ? round(($sudahDinilai / $totalPegawai) * 100) : 0) . '%)', 'D1FAE5', '065F46'],
            ['Belum Dinilai', $belumDinilai . ' (' . ($totalPegawai > 0 ? round(($belumDinilai / $totalPegawai) * 100) : 0) . '%)', 'FEE2E2', '991B1B'],
            ['Rata Dinilai', number_format($rataRataDinilai, 2, ',', '.') . '%', 'DBEAFE', '1E40AF'],
            ['Rata Total', number_format($rataRataKeseluruhan, 2, ',', '.') . '%', 'F8FAFC', '334155'],
        ];

        $colChar = 'B';
        foreach ($kpiItems as $kpi) {
            $nextCol = chr(ord($colChar) + 1);
            $cellRangeTitle = "{$colChar}6:{$nextCol}6";
            $cellRangeVal   = "{$colChar}7:{$nextCol}7";
            
            $sheet1->mergeCells($cellRangeTitle);
            $sheet1->mergeCells($cellRangeVal);
            
            $sheet1->setCellValue("{$colChar}6", $kpi[0]);
            $sheet1->setCellValue("{$colChar}7", $kpi[1]);

            $sheet1->getStyle("{$colChar}6:{$nextCol}7")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($kpi[2]);
            $sheet1->getStyle("{$colChar}6")->getFont()->setSize(9)->setBold(true)->getColor()->setRGB('475569');
            $sheet1->getStyle("{$colChar}7")->getFont()->setSize(12)->setBold(true)->getColor()->setRGB($kpi[3]);
            $sheet1->getStyle("{$colChar}6:{$nextCol}7")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
            $sheet1->getStyle("{$colChar}6:{$nextCol}7")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('CBD5E1');

            $colChar = chr(ord($nextCol) + 1);
        }

        // Table Headers (Row 9)
        $headerRow = 9;
        if ($bulanTerpilih === 'all') {
            $headers = [
                'No', 'Nama Lengkap Pegawai', 'NIP', 'Jabatan', 'Unit Kerja', 'Nama Atasan Penilai',
                'Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des',
                'Total Tugas Pokok', 'Total Tugas Tambahan', 'Total Komponen', 'Komponen Dinilai',
            ];
            if ($isRemunModeAny) {
                $headers[] = 'Akumulasi Bonus Remun (%)';
            }
            $headers[] = 'Nilai Akhir Tahunan (%)';
            $headers[] = 'Predikat Kinerja';
        } else {
            $headers = [
                'No', 'Nama Lengkap Pegawai', 'NIP', 'Jabatan', 'Unit Kerja', 'Nama Atasan Penilai',
                'Jumlah Tugas Pokok (RHK)', 'Jumlah Tugas Tambahan', 'Komponen Dinilai',
            ];
            if ($isRemunMode) {
                $headers[] = 'Rata-rata RHK (%)';
                $headers[] = 'Tambahan Remunerasi (+%)';
            }
            $headers[] = 'Nilai Kinerja (%)';
            $headers[] = 'Predikat Kinerja';
            $headers[] = 'Status Evaluasi';
        }

        $colIdx = 1;
        foreach ($headers as $h) {
            $colLetter = Coordinate::stringFromColumnIndex($colIdx);
            $sheet1->setCellValue("{$colLetter}{$headerRow}", $h);
            $colIdx++;
        }

        // Merge Header Title across columns
        $lastHeaderCol = Coordinate::stringFromColumnIndex(count($headers));
        $sheet1->mergeCells("A1:{$lastHeaderCol}1");
        $sheet1->mergeCells("A2:{$lastHeaderCol}2");
        $sheet1->mergeCells("A3:{$lastHeaderCol}3");
        $sheet1->mergeCells("A4:{$lastHeaderCol}4");

        $headerRange = "A{$headerRow}:{$lastHeaderCol}{$headerRow}";
        $sheet1->getStyle($headerRange)->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('1E3A8A');
        $sheet1->getStyle($headerRange)->getFont()->setSize(10)->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet1->getStyle($headerRange)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER)->setWrapText(true);
        $sheet1->getRowDimension($headerRow)->setRowHeight(28);

        // Populate Rows
        $rowNum = 10;
        $no = 1;
        // Kelompokkan baris per kategori predikat untuk batch styling warna (max 5 group)
        $predikatRows = []; // ['text' => [...rowNums], ...]

        foreach ($rekapKinerja as $row) {
            $p = $row['pegawai'];
            $score = (float)$row['rata_rata'];
            $pred = $this->getPredikatKinerja($row['rhk_dinilai'], $score);

            // Simpan info predikat per baris untuk batch styling setelah loop
            $predKey = $pred['text'];
            if (!isset($predikatRows[$predKey])) {
                $predikatRows[$predKey] = ['rows' => [], 'fill' => $pred['fill'], 'color' => $pred['color']];
            }
            $predikatRows[$predKey]['rows'][] = $rowNum;

            if ($bulanTerpilih === 'all') {
                $sheet1->setCellValue("A{$rowNum}", $no++);
                $sheet1->setCellValue("B{$rowNum}", $p['nama_lengkap']);
                $sheet1->setCellValueExplicit("C{$rowNum}", (string)($p['nip'] ?? '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet1->setCellValue("D{$rowNum}", $p['jabatan'] ?? '-');
                $sheet1->setCellValue("E{$rowNum}", $p['unit'] ?? '-');
                $sheet1->setCellValue("F{$rowNum}", $p['atasan_nama'] ?? '-');

                // 12 Bulan (Col G - R)
                for ($m = 1; $m <= 12; $m++) {
                    $mCol = Coordinate::stringFromColumnIndex(7 + ($m - 1));
                    $mVal = $row['rata_rata_per_bulan'][$m];
                    $sheet1->setCellValue("{$mCol}{$rowNum}", $mVal !== null ? (float)$mVal : '-');
                }

                $sheet1->setCellValue("S{$rowNum}", $row['jumlah_pokok'] ?? $row['jumlah_rhk']);
                $sheet1->setCellValue("T{$rowNum}", $row['jumlah_tambahan'] ?? 0);
                $sheet1->setCellValue("U{$rowNum}", $row['jumlah_komponen']);
                $sheet1->setCellValue("V{$rowNum}", $row['rhk_dinilai']);
                if ($isRemunModeAny) {
                    $sheet1->setCellValue("W{$rowNum}", round((float) ($row['bonus_remunerasi'] ?? 0), 2));
                    $sheet1->setCellValue("X{$rowNum}", $score);
                    $sheet1->setCellValue("Y{$rowNum}", $pred['text']);
                } else {
                    $sheet1->setCellValue("W{$rowNum}", $score);
                    $sheet1->setCellValue("X{$rowNum}", $pred['text']);
                }
            } else {
                $statusEval = ($row['rhk_dinilai'] > 0) ? 'Selesai Dinilai' : 'Belum Dinilai';

                $sheet1->setCellValue("A{$rowNum}", $no++);
                $sheet1->setCellValue("B{$rowNum}", $p['nama_lengkap']);
                $sheet1->setCellValueExplicit("C{$rowNum}", (string)($p['nip'] ?? '-'), \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
                $sheet1->setCellValue("D{$rowNum}", $p['jabatan'] ?? '-');
                $sheet1->setCellValue("E{$rowNum}", $p['unit'] ?? '-');
                $sheet1->setCellValue("F{$rowNum}", $p['atasan_nama'] ?? '-');
                $sheet1->setCellValue("G{$rowNum}", $row['jumlah_pokok'] ?? $row['jumlah_rhk']);
                $sheet1->setCellValue("H{$rowNum}", $row['jumlah_tambahan'] ?? 0);
                $sheet1->setCellValue("I{$rowNum}", "{$row['rhk_dinilai']} / {$row['jumlah_komponen']}");
                if ($isRemunMode) {
                    $sheet1->setCellValue("J{$rowNum}", $row['rhk_dinilai'] > 0 ? round((float) ($row['rata_rata_rhk'] ?? 0), 2) : '-');
                    $sheet1->setCellValue("K{$rowNum}", round((float) ($row['bonus_remunerasi'] ?? 0), 2));
                    $sheet1->setCellValue("L{$rowNum}", $score);
                    $sheet1->setCellValue("M{$rowNum}", $pred['text']);
                    $sheet1->setCellValue("N{$rowNum}", $statusEval);
                } else {
                    $sheet1->setCellValue("J{$rowNum}", $score);
                    $sheet1->setCellValue("K{$rowNum}", $pred['text']);
                    $sheet1->setCellValue("L{$rowNum}", $statusEval);
                }
            }

            $rowNum++;
        }

        // Batch Predikat Color Styling: max 5 getStyle() untuk seluruh baris (bukan N kali)
        if ($bulanTerpilih === 'all') {
            $predColorCol = $isRemunModeAny ? 'Y' : 'X';
        } else {
            $predColorCol = $isRemunMode ? 'M' : 'K';
        }
        foreach ($predikatRows as $group) {
            foreach ($group['rows'] as $r) {
                $sheet1->getStyle("{$predColorCol}{$r}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB($group['fill']);
                $sheet1->getStyle("{$predColorCol}{$r}")->getFont()->setBold(true)->getColor()->setRGB($group['color']);
            }
        }
        unset($predikatRows);

        // Bulk Styling Sheet 1 (Super Cepat - 1 Kali Operasi untuk Seluruh Baris)
        $s1LastRow = $rowNum - 1;
        if ($s1LastRow >= 10) {
            $sheet1->getStyle("A10:A{$s1LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet1->getStyle("C10:C{$s1LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);

            if ($bulanTerpilih === 'all') {
                $sheet1->getStyle("G10:{$lastHeaderCol}{$s1LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $sheet1->getStyle("G10:R{$s1LastRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                $scoreRange = $isRemunModeAny ? "W10:X{$s1LastRow}" : "W10:W{$s1LastRow}";
                $sheet1->getStyle($scoreRange)->getNumberFormat()->setFormatCode('#,##0.00');
            } else {
                $sheet1->getStyle("G10:{$lastHeaderCol}{$s1LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
                $scoreRange = $isRemunMode ? "J10:L{$s1LastRow}" : "J10:J{$s1LastRow}";
                $sheet1->getStyle($scoreRange)->getNumberFormat()->setFormatCode('#,##0.00');
            }

            $sheet1->getStyle("A10:{$lastHeaderCol}{$s1LastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
        }

        // Freeze Panes & Auto-filter
        $sheet1->setAutoFilter("A{$headerRow}:{$lastHeaderCol}" . ($rowNum - 1));
        $sheet1->freezePane('C10');

        // Optimasi Lebar Kolom Sheet 1 (Fixed Presets Cepat)
        $sheet1->getColumnDimension('A')->setWidth(6);
        $sheet1->getColumnDimension('B')->setWidth(28);
        $sheet1->getColumnDimension('C')->setWidth(22);
        $sheet1->getColumnDimension('D')->setWidth(24);
        $sheet1->getColumnDimension('E')->setWidth(22);
        $sheet1->getColumnDimension('F')->setWidth(26);
        if ($bulanTerpilih === 'all') {
            for ($m = 1; $m <= 12; $m++) {
                $mCol = Coordinate::stringFromColumnIndex(7 + ($m - 1));
                $sheet1->getColumnDimension($mCol)->setWidth(10);
            }
            $sheet1->getColumnDimension('S')->setWidth(16);
            $sheet1->getColumnDimension('T')->setWidth(16);
            $sheet1->getColumnDimension('U')->setWidth(18);
            $sheet1->getColumnDimension('V')->setWidth(18);
            if ($isRemunModeAny) {
                $sheet1->getColumnDimension('W')->setWidth(20);
                $sheet1->getColumnDimension('X')->setWidth(20);
                $sheet1->getColumnDimension('Y')->setWidth(18);
            }
        } else {
            $sheet1->getColumnDimension('G')->setWidth(16);
            $sheet1->getColumnDimension('H')->setWidth(16);
            $sheet1->getColumnDimension('I')->setWidth(16);
            if ($isRemunMode) {
                $sheet1->getColumnDimension('J')->setWidth(18);
                $sheet1->getColumnDimension('K')->setWidth(20);
                $sheet1->getColumnDimension('L')->setWidth(18);
                $sheet1->getColumnDimension('M')->setWidth(18);
                $sheet1->getColumnDimension('N')->setWidth(18);
            } else {
                $sheet1->getColumnDimension('J')->setWidth(18);
                $sheet1->getColumnDimension('K')->setWidth(18);
                $sheet1->getColumnDimension('L')->setWidth(18);
            }
        }

        // ==========================================
        // SHEET 2: RINCIAN RHK & TUGAS TAMBAHAN
        // ==========================================
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rincian RHK & Tugas');

        // Sheet 2 Title
        $sheet2->setCellValue('A1', 'RINCIAN DETAIL RENCANA HASIL KERJA (RHK) & TUGAS TAMBAHAN SELURUH PEGAWAI');
        $sheet2->setCellValue('A2', "Periode: {$namaBulan} {$tahunTerpilih} | Dokumen Audit Kinerja Pegawai");
        $sheet2->getStyle('A1')->getFont()->setSize(12)->setBold(true)->getColor()->setRGB('1E3A8A');
        $sheet2->getStyle('A2')->getFont()->setSize(10)->getColor()->setRGB('475569');

        $sheet2Headers = [
            'No', 'Nama Pegawai', 'NIP', 'Unit Kerja', 'Bulan', 'Tipe Komponen',
            'Sasaran Program / Rencana Kerja', 'Indikator Kinerja / Uraian Tugas',
            'Target', 'Realisasi', 'Satuan', 'Selisih (Gap)', 'Nilai Capaian (%)',
            'Predikat', 'Tautan Bukti Kegiatan', 'Status Persetujuan'
        ];

        $s2HeaderRow = 4;
        $s2ColIdx = 1;
        foreach ($sheet2Headers as $s2h) {
            $colLetter = Coordinate::stringFromColumnIndex($s2ColIdx);
            $sheet2->setCellValue("{$colLetter}{$s2HeaderRow}", $s2h);
            $s2ColIdx++;
        }

        $s2LastCol = Coordinate::stringFromColumnIndex(count($sheet2Headers));
        $sheet2->mergeCells("A1:{$s2LastCol}1");
        $sheet2->mergeCells("A2:{$s2LastCol}2");

        $sheet2->getStyle("A{$s2HeaderRow}:{$s2LastCol}{$s2HeaderRow}")->getFill()->setFillType(Fill::FILL_SOLID)->getStartColor()->setRGB('334155');
        $sheet2->getStyle("A{$s2HeaderRow}:{$s2LastCol}{$s2HeaderRow}")->getFont()->setSize(10)->setBold(true)->getColor()->setRGB('FFFFFF');
        $sheet2->getStyle("A{$s2HeaderRow}:{$s2LastCol}{$s2HeaderRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
        $sheet2->getRowDimension($s2HeaderRow)->setRowHeight(24);

        // Sheet 2: Bangun array data terlebih dahulu, lalu isi ke sheet sekaligus via fromArray()
        // Teknik ini jauh lebih cepat daripada memanggil setCellValue() satu per satu dalam loop
        $s2Data = [];
        $s2Nips = [];
        $s2No = 1;
        $s2RowOffset = 5; // data mulai dari baris 5

        foreach ($rincianDetail as $rd) {
            $s2Nips[] = (string)$rd['nip'];
            $nilaiVal = ($rd['nilai'] !== null) ? (float)$rd['nilai'] : null;

            $s2Data[] = [
                $s2No++,
                $rd['nama'],
                $rd['nip'],          // akan di-overwrite eksplisit ke TYPE_STRING setelah fromArray
                $rd['unit'],
                $rd['bulan'],
                $rd['tipe'],
                $rd['sasaran'],
                $rd['indikator'],
                $rd['target'],
                $rd['realisasi'],
                $rd['satuan'],
                $rd['gap'],
                $nilaiVal ?? '-',
                $rd['predikat'],
                $rd['bukti'],
                strtoupper((string)$rd['status_app']),
            ];
        }

        // Isi seluruh data Sheet 2 dalam SATU operasi fromArray()
        if (!empty($s2Data)) {
            $sheet2->fromArray($s2Data, null, 'A5');

            // Perbaiki kolom NIP (C): paksa tipe string agar tidak diinterpretasi sebagai angka
            foreach ($s2Nips as $idx => $nip) {
                $r = $s2RowOffset + $idx;
                $sheet2->setCellValueExplicit("C{$r}", $nip, \PhpOffice\PhpSpreadsheet\Cell\DataType::TYPE_STRING);
            }
            unset($s2Nips, $s2Data);
        }

        $s2RowNum = $s2RowOffset + count($rincianDetail);

        // Bulk Styling Sheet 2 (Mengeliminasi ribuan getStyle berulang - Eksekusi Super Cepat <0.5 detik)
        $s2LastRow = $s2RowNum - 1;
        if ($s2LastRow >= 5) {
            $sheet2->getStyle("A5:A{$s2LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("C5:F{$s2LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("I5:N{$s2LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("P5:P{$s2LastRow}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
            $sheet2->getStyle("M5:M{$s2LastRow}")->getNumberFormat()->setFormatCode('#,##0.00');
            $sheet2->getStyle("A5:{$s2LastCol}{$s2LastRow}")->getBorders()->getAllBorders()->setBorderStyle(Border::BORDER_THIN)->getColor()->setRGB('E2E8F0');
        }

        $sheet2->setAutoFilter("A{$s2HeaderRow}:{$s2LastCol}" . ($s2RowNum - 1));
        $sheet2->freezePane('C5');

        // Optimasi Lebar Kolom Sheet 2 (Fixed Presets Cepat)
        $s2Widths = [
            'A' => 6,  'B' => 26, 'C' => 22, 'D' => 20,
            'E' => 14, 'F' => 18, 'G' => 32, 'H' => 32,
            'I' => 12, 'J' => 12, 'K' => 14, 'L' => 14,
            'M' => 16, 'N' => 16, 'O' => 30, 'P' => 18
        ];
        foreach ($s2Widths as $colL => $w) {
            $sheet2->getColumnDimension($colL)->setWidth($w);
        }

        // Set active sheet back to Sheet 1
        $spreadsheet->setActiveSheetIndex(0);

        // STREAM XLSX
        $cleanNamaBulan = str_replace(' ', '_', $namaBulan);
        $fileName = "Rekap_Kinerja_ECC_{$cleanNamaBulan}_{$tahunTerpilih}.xlsx";

        // Catat ke Audit Log
        if (function_exists('log_audit')) {
            $exportUserId = session()->get('id') ?? session()->get('user_id') ?? 0;
            log_audit(
                'EXPORT_EXCEL_REKAP_KINERJA',
                'rekap_kinerja_kepegawaian',
                $exportUserId,
                null,
                [
                    'bulan'         => $bulanTerpilih,
                    'tahun'         => $tahunTerpilih,
                    'unit'          => $unitFilter,
                    'role'          => $roleFilter,
                    'total_pegawai' => $totalPegawai,
                    'file_name'     => $fileName
                ]
            );
        }

        // Bersihkan output buffer sebelum streaming berkas biner
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Access-Control-Expose-Headers: Content-Disposition');
        header('Cache-Control: max-age=0');
        header('Pragma: public');

        $writer = new Xlsx($spreadsheet);
        $writer->setPreCalculateFormulas(false); // Matikan pra-kalkulasi formula yang tidak diperlukan
        $writer->save('php://output');
        exit;
    }

    /**
     * Export data rekap kinerja ke format PDF (A4 Landscape Berstandar Instansi - Optimized)
     */
    public function exportPdf()
    {
        if (!hasAnyRole(['kepegawaian', 'admin', 'direktur', 'wadir', 'kabag', 'kabag_aak', 'kabag_kuk'])) {
            return redirect()->to('/dashboard');
        }

        // Proteksi Throttling: Batasi frekuensi unduhan dokumen berat (Maks 5x / menit)
        if (!$this->checkExportRateLimit('EXPORT_PDF_REKAP_KINERJA')) {
            $this->session->setFlashdata('error', 'Pengunduhan dokumen dibatasi. Silakan tunggu beberapa saat sebelum mengunduh kembali.');
            $referer = $this->request->getServer('HTTP_REFERER');
            return !empty($referer) ? redirect()->back() : redirect()->to(site_url('kepegawaian/monitoring-penilaian'));
        }

        $bulanTerpilih = $this->request->getGet('bulan') ?? (string)date('n');
        $tahunTerpilih = $this->request->getGet('tahun') ?? (string)date('Y');
        $unitFilter    = $this->request->getGet('unit') ?? '';
        $roleFilter    = $this->request->getGet('role') ?? '';

        $dataset = $this->preparePegawaiDataset($bulanTerpilih, $tahunTerpilih, $unitFilter, $roleFilter, false);

        $namaBulan    = $dataset['nama_bulan'];
        $totalPegawai = $dataset['total_pegawai'];

        $data = array_merge($dataset, [
            'title' => "Laporan Rekapitulasi Kinerja {$namaBulan} {$tahunTerpilih}",
        ]);

        $html = view('kepegawaian/rekap_kinerja_pdf', $data);

        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $cleanNamaBulan = str_replace(' ', '_', $namaBulan);
        $fileName = "Laporan_Rekapitulasi_Kinerja_ECC_{$cleanNamaBulan}_{$tahunTerpilih}.pdf";

        // Catat ke Audit Log
        if (function_exists('log_audit')) {
            $exportPdfUserId = session()->get('id') ?? session()->get('user_id') ?? 0;
            log_audit(
                'EXPORT_PDF_REKAP_KINERJA',
                'rekap_kinerja_kepegawaian',
                $exportPdfUserId,
                null,
                [
                    'bulan'         => $bulanTerpilih,
                    'tahun'         => $tahunTerpilih,
                    'unit'          => $unitFilter,
                    'role'          => $roleFilter,
                    'total_pegawai' => $totalPegawai,
                    'file_name'     => $fileName
                ]
            );
        }

        // Bersihkan output buffer sebelum streaming PDF
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Access-Control-Expose-Headers: Content-Disposition');
        $dompdf->stream($fileName, ['Attachment' => true]);
        exit;
    }

    /**
     * AJAX endpoint untuk mendapatkan rincian detail kinerja pegawai (RHK & Tugas Tambahan)
     */
    public function getDetailPegawai()
    {
        if (!hasAnyRole(['kepegawaian', 'admin', 'direktur', 'wadir', 'kabag', 'kabag_aak', 'kabag_kuk'])) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Akses ditolak'])->setStatusCode(403);
        }

        $userId = (int)$this->request->getGet('user_id');
        $bulan = $this->request->getGet('bulan') ?? (string)date('n');
        $tahun = $this->request->getGet('tahun') ?? (string)date('Y');

        if (empty($userId) || $userId <= 0) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Parameter pegawai tidak valid'])->setStatusCode(400);
        }

        $userModel = new User();
        $pegawai = $userModel->select('id, nama_lengkap, nip, unit, jabatan, atasan_id')->find($userId);
        if (!$pegawai) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Pegawai tidak ditemukan']);
        }

        // Penyelarasan Atasan Langsung & Penugasan Berdasarkan Periode
        $atasan = null;
        $bulanCek = ($bulan !== 'all') ? (int)$bulan : (int)date('n');
        $penugasan = $userModel->getPenugasanPeriode($userId, $bulanCek, (int)$tahun);
        if ($penugasan) {
            $pegawai['jabatan'] = $penugasan['jabatan'] ?: $pegawai['jabatan'];
            $pegawai['unit']    = $penugasan['unit'] ?: $pegawai['unit'];
            if (!empty($penugasan['atasan_id'])) {
                $atasan = $userModel->select('id, nama_lengkap, nip, jabatan, unit')->find($penugasan['atasan_id']);
            }
        }
        if (!$atasan && !empty($pegawai['atasan_id'])) {
            $atasan = $userModel->select('id, nama_lengkap, nip, jabatan, unit')->find($pegawai['atasan_id']);
        }

        $laporanModel = new LaporanHarian();
        $logTambahanModel = new LogTugasTambahan();

        $bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
        $namaBulan = ($bulan === 'all') ? 'Sepanjang Tahun' : ($bulanIndo[(int)$bulan - 1] ?? '');

        $rekapRhk = $laporanModel->getTargetWithRealization($userId, $bulan, $tahun, true);
        if ($bulan !== 'all') {
            $tugasTambahan = $logTambahanModel->getLogByMonth($userId, $bulan, $tahun, true);
        } else {
            $startDate = sprintf('%04d-01-01', (int)$tahun);
            $endDate   = sprintf('%04d-12-31', (int)$tahun);
            $tugasTambahan = $logTambahanModel->where('user_id', $userId)
                ->where('tanggal_kegiatan >=', $startDate)
                ->where('tanggal_kegiatan <=', $endDate)
                ->where('status', 'terkirim')
                ->orderBy('tanggal_kegiatan', 'ASC')
                ->findAll();
        }

        // Hitung rata-rata & predikat (Hanya hitung jika status_penilaian = 'terbit')
        $totalNilai = 0;
        $jmlDinilai = 0;
        $formattedRhk = [];
        foreach ($rekapRhk as $rhk) {
            $target = round((float)$rhk['target_bulanan'], 4);
            $realisasi = round((float)$rhk['total_realisasi'], 4);
            $selisih = round($realisasi - $target, 4);
            $isTerbit = ($rhk['status_penilaian'] ?? '') === 'terbit';
            $nilai = ($isTerbit && $rhk['nilai_capaian'] !== null && $rhk['nilai_capaian'] !== '') ? round((float)$rhk['nilai_capaian'], 2) : null;

            if ($nilai !== null) {
                $totalNilai += $nilai;
                $jmlDinilai++;
            }

            $formattedRhk[] = [
                'id' => $rhk['id'],
                'indikator' => $rhk['indikator_kinerja'],
                'target' => $target,
                'realisasi' => $realisasi,
                'selisih' => $selisih,
                'satuan' => $rhk['satuan'],
                'nilai_capaian' => $nilai,
                'status_penilaian' => $rhk['status_penilaian'] ?? null
            ];
        }

        helper(['kinerja']);
        $isRemunModeDetail = ($bulan !== 'all') && is_remun_tt_mode_for_period((int) $tahun, (int) $bulan);
        $bonusRemunDetail = 0.0;
        if ($isRemunModeDetail) {
            $detailBonusMap = get_remun_tt_approved_bonus_map((int) $tahun, (int) $bulan, [(int) $userId]);
            $bonusRemunDetail = (float) ($detailBonusMap[(int) $userId][(int) $bulan]['total_bobot'] ?? 0.0);
        }

        $scoreTambahan = null;
        $formattedTambahan = [];
        if (!empty($tugasTambahan)) {
            foreach ($tugasTambahan as $tmb) {
                $isTmbTerbit = ($tmb['status_penilaian'] ?? '') === 'terbit';
                if (!$isRemunModeDetail && $isTmbTerbit && $tmb['nilai_capaian'] !== null && $scoreTambahan === null) {
                    $scoreTambahan = (float)$tmb['nilai_capaian'];
                }
                $formattedTambahan[] = [
                    'id' => $tmb['id'],
                    'deskripsi' => $tmb['deskripsi_kegiatan'],
                    'tanggal' => $tmb['tanggal_kegiatan'],
                    'capaian' => $tmb['jumlah_capaian'],
                    'satuan' => $tmb['satuan'] ?? '',
                    'link_bukti' => $tmb['link_bukti'] ?? null
                ];
            }
            if (!$isRemunModeDetail && $scoreTambahan !== null) {
                $totalNilai += $scoreTambahan;
                $jmlDinilai++;
            }
        }

        if ($isRemunModeDetail) {
            $totalKomponen = count($rekapRhk);
            $avgRhkDetail = $jmlDinilai > 0 ? round($totalNilai / $jmlDinilai, 2) : 0.0;
            $rataRata = $jmlDinilai > 0 ? min(150.0, round($avgRhkDetail + $bonusRemunDetail, 2)) : 0;
        } else {
            $totalKomponen = count($rekapRhk) + (!empty($tugasTambahan) ? 1 : 0);
            $rataRata = $jmlDinilai > 0 ? round($totalNilai / $jmlDinilai, 2) : 0;
        }

        $predikatData = hitung_predikat_kinerja($jmlDinilai > 0 ? $rataRata : null, $jmlDinilai > 0);
        $predikatLabel = $predikatData['label'];
        $badgeClass    = $predikatData['badge_class'];

        return $this->response->setJSON([
            'status' => 'success',
            'pegawai' => [
                'id' => $pegawai['id'],
                'nama' => $pegawai['nama_lengkap'],
                'nip' => $pegawai['nip'] ?? '-',
                'jabatan' => $pegawai['jabatan'] ?? '-',
                'unit' => $pegawai['unit'] ?? '-',
                'atasan_nama' => $atasan ? $atasan['nama_lengkap'] : '-'
            ],
            'periode' => [
                'bulan' => $bulan,
                'nama_bulan' => $namaBulan,
                'tahun' => $tahun
            ],
            'rekap_rhk' => $formattedRhk,
            'tugas_tambahan' => $formattedTambahan,
            'score_tambahan' => $scoreTambahan,
            'is_remun_mode' => $isRemunModeDetail,
            'bonus_remunerasi' => $bonusRemunDetail,
            'total_rhk' => count($formattedRhk),
            'total_pokok' => count($formattedRhk),
            'total_tambahan' => count($formattedTambahan),
            'jml_dinilai' => $jmlDinilai,
            'total_komponen' => $totalKomponen,
            'rata_rata' => $rataRata,
            'predikat' => $predikatLabel,
            'badge_class' => $badgeClass
        ]);
    }
}
