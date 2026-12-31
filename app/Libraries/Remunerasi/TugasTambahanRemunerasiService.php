<?php

namespace App\Libraries\Remunerasi;

use App\Libraries\PenilaianKinerjaPolicy;
use App\Models\LogTugasTambahan;
use App\Models\RefBobotTugasTambahanModel;
use App\Models\RemunerasiCutoffPeriodeModel;
use App\Models\SettingModel;
use App\Models\TugasTambahanApprovalLogModel;
use App\Models\TugasTambahanRemunerasiModel;
use App\Models\UnitKerja;
use App\Models\User;

/**
 * TugasTambahanRemunerasiService
 *
 * Mesin aturan bisnis terpusat untuk modul Penilaian Tugas Tambahan Remunerasi BLU
 * sesuai Keputusan Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026 (28 Oktober 2026):
 * - Filter kelayakan 6 tahap (Jenis 1 / Jenis 2 / Jenis 3)
 * - Routing persetujuan 1 tahap (internal unit) & 2 tahap (lintas unit)
 * - Anti-duplikat nomor surat & blokir pengajuan ulang yang ditolak
 * - Penyesuaian Level Bobot & % Capaian oleh Approver
 * - SLA revisi 1 hari kerja (melewati akhir pekan & holidays) + lazy/cron auto-reject
 * - Akumulasi rekap remunerasi bulanan & tutup buku (cut-off)
 */
class TugasTambahanRemunerasiService
{
    private TugasTambahanRemunerasiModel $pengajuanModel;
    private RefBobotTugasTambahanModel $bobotModel;
    private TugasTambahanApprovalLogModel $approvalLogModel;
    private RemunerasiCutoffPeriodeModel $cutoffModel;
    private UnitKerja $unitKerjaModel;
    private User $userModel;
    private LogTugasTambahan $logTambahanModel;
    private SettingModel $settingModel;
    private WorkingDayCalculator $workingDayCalculator;

    public function __construct(
        ?TugasTambahanRemunerasiModel $pengajuanModel = null,
        ?RefBobotTugasTambahanModel $bobotModel = null,
        ?TugasTambahanApprovalLogModel $approvalLogModel = null,
        ?RemunerasiCutoffPeriodeModel $cutoffModel = null,
        ?UnitKerja $unitKerjaModel = null,
        ?User $userModel = null,
        ?LogTugasTambahan $logTambahanModel = null,
        ?SettingModel $settingModel = null,
        ?WorkingDayCalculator $workingDayCalculator = null
    ) {
        $this->pengajuanModel       = $pengajuanModel ?? new TugasTambahanRemunerasiModel();
        $this->bobotModel           = $bobotModel ?? new RefBobotTugasTambahanModel();
        $this->approvalLogModel     = $approvalLogModel ?? new TugasTambahanApprovalLogModel();
        $this->cutoffModel          = $cutoffModel ?? new RemunerasiCutoffPeriodeModel();
        $this->unitKerjaModel       = $unitKerjaModel ?? new UnitKerja();
        $this->userModel            = $userModel ?? new User();
        $this->logTambahanModel     = $logTambahanModel ?? new LogTugasTambahan();
        $this->settingModel         = $settingModel ?? new SettingModel();
        $this->workingDayCalculator = $workingDayCalculator ?? new WorkingDayCalculator();
    }

    /**
     * Mengambil konfigurasi kebijakan aktif dari tabel settings.
     *
     * @return array{
     *   enabled: bool,
     *   cutoff_day: int,
     *   cutoff_time: string,
     *   sla_hari_kerja: int,
     *   max_revisi: int,
     *   max_bobot_item: float,
     *   max_bobot_bulanan: float
     * }
     */
    public function getConfig(): array
    {
        $rawEffectiveYm = trim((string) $this->settingModel->getValue('remun_tt_effective_ym', ''));
        $effectiveYm = preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $rawEffectiveYm) ? $rawEffectiveYm : date('Y-m');

        return [
            'enabled'           => $this->settingModel->getValue('remun_tt_enabled', '0') === '1',
            'effective_ym'      => $effectiveYm,
            'cutoff_day'        => max(0, min(15, (int) $this->settingModel->getValue('remun_tt_cutoff_day', '0'))),
            'cutoff_time'       => (string) $this->settingModel->getValue('remun_tt_cutoff_time', '23:59'),
            'sla_hari_kerja'    => max(1, min(5, (int) $this->settingModel->getValue('remun_tt_sla_hari_kerja', '1'))),
            'max_revisi'        => max(1, min(3, (int) $this->settingModel->getValue('remun_tt_max_revisi', '1'))),
            'max_bobot_item'    => max(0.25, (float) str_replace(',', '.', (string) $this->settingModel->getValue('remun_tt_max_bobot_item', '1.50'))),
            'max_bobot_bulanan' => max(0.0, (float) str_replace(',', '.', (string) $this->settingModel->getValue('remun_tt_max_bobot_bulanan', '0'))),
        ];
    }

    /**
     * Menghitung batas waktu cut-off efektif untuk periode (tahun, bulan).
     */
    public function getEffectiveCutoff(int $tahun, int $bulan): \DateTimeImmutable
    {
        $existing = $this->cutoffModel->findByPeriode($tahun, $bulan);
        if ($existing && !empty($existing['cutoff_at'])) {
            return new \DateTimeImmutable((string) $existing['cutoff_at']);
        }

        $cfg = $this->getConfig();
        return $this->workingDayCalculator->computePeriodCutoff($tahun, $bulan, $cfg['cutoff_day'], $cfg['cutoff_time']);
    }

    /**
     * Filter kelayakan otomatis 6 tahap (SK Direktur Pasal 2 & Pasal 3).
     *
     * @return array{klasifikasi: string, is_remuneratif: bool, alasan: string}
     */
    public function evaluateEligibilityFilter(bool $isLuarTupoksi, bool $isPerjadin, bool $isRewardLain): array
    {
        if (!$isLuarTupoksi) {
            return [
                'klasifikasi'    => 'JENIS_1',
                'is_remuneratif' => false,
                'alasan'         => 'Sesuai tupoksi utama — tercatat sebagai kegiatan harian (bobot 0,00%).',
            ];
        }

        if ($isPerjadin) {
            return [
                'klasifikasi'    => 'JENIS_2',
                'is_remuneratif' => false,
                'alasan'         => 'Menggunakan perjalanan dinas — tercatat sebagai kegiatan harian (bobot 0,00%).',
            ];
        }

        if ($isRewardLain) {
            return [
                'klasifikasi'    => 'JENIS_2',
                'is_remuneratif' => false,
                'alasan'         => 'Dianggarkan honor, lembur, atau tunjangan lain — tercatat sebagai kegiatan harian (bobot 0,00%).',
            ];
        }

        return [
            'klasifikasi'    => 'JENIS_3',
            'is_remuneratif' => true,
            'alasan'         => 'Memenuhi syarat Tugas Tambahan Remuneratif (Jenis 3).',
        ];
    }

    /**
     * Menentukan routing persetujuan (1 tahap vs 2 tahap) dan auto-lock Piket Ketarunaan.
     *
     * @return array{
     *   ok: bool,
     *   message: string,
     *   unit_asal_id: ?int,
     *   unit_tujuan_id: int,
     *   kode_level_bobot: ?string,
     *   bobot_maksimal: float,
     *   butuh_dua_tahap: int,
     *   approver_1_id: ?int,
     *   approver_2_id: ?int,
     *   auto_approve_direktur: bool
     * }
     */
    public function resolveApprovalRouting(
        array $pegawai,
        string $kategoriPenugasan,
        int $requestedUnitTujuanId,
        ?string $requestedKodeLevel,
        int $tahun,
        int $bulan,
        string $klasifikasi
    ): array {
        $userId = (int) ($pegawai['id'] ?? 0);
        $isDirektur = strtolower((string) ($pegawai['role'] ?? '')) === 'direktur';

        // 1. Resolusi unit asal & atasan langsung efektif sesuai periode (riwayat_atasan -> fallback users)
        $penugasan = $this->userModel->getPenugasanPeriode($userId, $bulan, $tahun);
        $unitAsalId = !empty($penugasan['unit_id'])
            ? (int) $penugasan['unit_id']
            : (!empty($pegawai['unit_id']) ? (int) $pegawai['unit_id'] : null);

        $approver2Id = $isDirektur
            ? null
            : PenilaianKinerjaPolicy::resolveAtasanId($pegawai, $bulan, $tahun);
        if ($approver2Id !== null && $approver2Id === $userId) {
            $approver2Id = null;
        }

        // 2. Resolusi Unit Tujuan & Level Bobot (berlaku seragam sesuai SK KP-PKTJ 467 Tahun 2026)
        if ($requestedUnitTujuanId <= 0 && $unitAsalId !== null) {
            $requestedUnitTujuanId = $unitAsalId;
        }
        $unitTujuan = $requestedUnitTujuanId > 0 ? $this->unitKerjaModel->find($requestedUnitTujuanId) : null;
        if (!$unitTujuan) {
            return ['ok' => false, 'message' => 'Unit kerja tujuan belum dipilih atau tidak ditemukan.'];
        }
        $levelRow = !empty($requestedKodeLevel) ? $this->bobotModel->findByKode($requestedKodeLevel) : null;

        $unitTujuanId = (int) $unitTujuan['id'];

        if ($klasifikasi === 'JENIS_3') {
            if (!$levelRow || empty($levelRow['is_aktif'])) {
                return ['ok' => false, 'message' => 'Pilih level peran penugasan yang sesuai.'];
            }
            $kodeLevel = (string) $levelRow['kode_level'];
            $bobotMaks = round((float) $levelRow['bobot_maksimal'], 2);
        } else {
            $kodeLevel = $levelRow ? (string) $levelRow['kode_level'] : null;
            $bobotMaks = 0.00;
        }

        // 3. Tentukan apakah butuh 2 tahap (Lintas Unit)
        $isCrossUnit = ($unitAsalId === null || $unitTujuanId !== $unitAsalId);
        $needsStage1 = ($klasifikasi === 'JENIS_3') && $isCrossUnit;

        $approver1Id = null;
        if ($needsStage1) {
            $kepalaId = !empty($unitTujuan['kepala_unit_id']) ? (int) $unitTujuan['kepala_unit_id'] : null;
            $koordId  = !empty($unitTujuan['koordinator_approver_id']) ? (int) $unitTujuan['koordinator_approver_id'] : null;

            if ($kepalaId !== null && $kepalaId !== $userId) {
                $approver1Id = $kepalaId;
            } elseif ($koordId !== null && $koordId !== $userId) {
                $approver1Id = $koordId;
            }

            // Jika Approver 1 sama dengan Approver 2 (mis. pegawai Pusbangkar mengajukan piket), gabung ke 1 tahap
            if ($approver1Id !== null && $approver2Id !== null && $approver1Id === $approver2Id) {
                $approver1Id = null;
                $needsStage1 = false;
            }

            // Jika lintas unit/piket tetapi kepala unit tujuan belum diatur di Master Unit Kerja
            if ($needsStage1 && $approver1Id === null && $approver2Id === null && !$isDirektur) {
                return ['ok' => false, 'message' => 'Pejabat pemeriksa untuk unit tujuan belum ditetapkan. Hubungi Admin atau Kepegawaian.'];
            }
        }

        $butuhDuaTahap = ($needsStage1 && $approver1Id !== null && $approver2Id !== null) ? 1 : 0;

        // Jika butuh tahap 1 tetapi tidak punya atasan langsung (mis. Direktur mengajukan lintas unit)
        if ($needsStage1 && $approver1Id !== null && $approver2Id === null) {
            $butuhDuaTahap = 0;
        }

        $autoApproveDirektur = ($klasifikasi === 'JENIS_3') && ($isDirektur || ($approver1Id === null && $approver2Id === null));

        return [
            'ok'                    => true,
            'message'               => '',
            'unit_asal_id'          => $unitAsalId,
            'unit_tujuan_id'        => $unitTujuanId,
            'kode_level_bobot'      => $kodeLevel,
            'bobot_maksimal'        => $bobotMaks,
            'butuh_dua_tahap'       => $butuhDuaTahap,
            'approver_1_id'         => ($needsStage1 && $approver1Id !== null) ? $approver1Id : null,
            'approver_2_id'         => $approver2Id,
            'auto_approve_direktur' => $autoApproveDirektur,
        ];
    }

    /**
     * Simpan draf atau ajukan Tugas Tambahan Remunerasi baru / pembaruan draf.
     *
     * @return array{success: bool, message: string, id?: int, data?: array}
     */
    public function saveDraftOrSubmit(array $actor, array $input, bool $isDraft = false, ?int $pengajuanId = null): array
    {
        $this->expireOverdueRevisions();

        if (!TugasTambahanRemunerasiPolicy::canAccessModule($actor)) {
            return ['success' => false, 'message' => 'Anda tidak memiliki akses ke fitur ini.'];
        }

        $userId = (int) $actor['id'];
        $existing = null;

        if ($pengajuanId !== null && $pengajuanId > 0) {
            $existing = $this->pengajuanModel->find($pengajuanId);
            if (!$existing) {
                return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
            }
            if (!TugasTambahanRemunerasiPolicy::canEditOrDeleteDraft($actor, $existing)) {
                return ['success' => false, 'message' => 'Pengajuan ini sudah tidak dapat diubah.'];
            }
        }

        // Validasi tanggal mulai & selesai (mendukung kegiatan 1 hari & multi-hari)
        $tanggalMulai   = trim((string) ($input['tanggal_mulai'] ?? ''));
        $tanggalSelesai = trim((string) ($input['tanggal_selesai'] ?? $tanggalMulai));
        if ($tanggalSelesai === '') {
            $tanggalSelesai = $tanggalMulai;
        }

        if (!$this->isValidDateYmd($tanggalMulai) || !$this->isValidDateYmd($tanggalSelesai)) {
            return ['success' => false, 'message' => 'Format tanggal pelaksanaan tidak sesuai.'];
        }
        if ($tanggalSelesai < $tanggalMulai) {
            return ['success' => false, 'message' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.'];
        }

        // Periode remunerasi mengikuti tanggal selesai agar penugasan lintas bulan masuk bulan selesainya
        $periodeTahun = (int) date('Y', strtotime($tanggalSelesai));
        $periodeBulan = (int) date('n', strtotime($tanggalSelesai));

        // Cek tutup buku periode
        if ($this->cutoffModel->isPeriodeDitutup($periodeTahun, $periodeBulan)) {
            return ['success' => false, 'message' => 'Periode remunerasi bulan ini sudah ditutup.'];
        }

        $judulKegiatan   = trim((string) ($input['judul_kegiatan'] ?? ''));
        $uraianKegiatan  = trim((string) ($input['uraian_kegiatan'] ?? ''));
        $kategori        = 'REGULER';

        $nomorSurat = trim((string) ($input['nomor_surat_tugas'] ?? ''));
        $nomorNorm  = TugasTambahanRemunerasiModel::normalizeNomorSurat($nomorSurat);
        $tglSurat   = trim((string) ($input['tanggal_surat_tugas'] ?? ''));
        $tglSurat   = $this->isValidDateYmd($tglSurat) ? $tglSurat : null;

        $isLuarTupoksi = !empty($input['is_luar_tupoksi']) && (string) $input['is_luar_tupoksi'] !== '0';
        $isPerjadin    = !empty($input['is_perjadin']) && (string) $input['is_perjadin'] !== '0';
        $isRewardLain  = !empty($input['is_reward_lain']) && (string) $input['is_reward_lain'] !== '0';

        $buktiDasarUrl  = $this->normalizeAndValidateUrl($input['bukti_dasar_url'] ?? null);
        $buktiOutputUrl = $this->normalizeAndValidateUrl($input['bukti_output_url'] ?? null);

        if ($judulKegiatan === '') {
            return ['success' => false, 'message' => 'Judul kegiatan wajib diisi.'];
        }

        // Jalankan filter otomatis Tahap 1-3
        $filter = $this->evaluateEligibilityFilter($isLuarTupoksi, $isPerjadin, $isRewardLain);
        $klasifikasi = $filter['klasifikasi'];

        // Validasi ketat saat Ajukan (bukan Draf)
        if (!$isDraft) {
            if ($tanggalMulai > date('Y-m-d')) {
                return ['success' => false, 'message' => 'Kegiatan belum dimulai. Simpan sebagai draf dulu, lalu kirim setelah kegiatan dilaksanakan.'];
            }
            if ($nomorSurat === '' || $nomorNorm === '') {
                return ['success' => false, 'message' => 'Nomor surat tugas wajib diisi.'];
            }
            if ($klasifikasi === 'JENIS_3') {
                $cfgCheck = $this->getConfig();
                $targetYm = sprintf('%04d-%02d', $periodeTahun, $periodeBulan);
                if ($targetYm < $cfgCheck['effective_ym']) {
                    return ['success' => false, 'message' => 'Pengajuan remunerasi tugas tambahan baru berlaku mulai periode ' . $cfgCheck['effective_ym'] . '.'];
                }
                if ($buktiDasarUrl === null) {
                    return ['success' => false, 'message' => 'Tautan dokumen dasar penugasan wajib diisi dengan benar.'];
                }
                if ($buktiOutputUrl === null) {
                    return ['success' => false, 'message' => 'Tautan bukti output kerja wajib diisi dengan benar.'];
                }
            } elseif ($buktiDasarUrl === null && $buktiOutputUrl === null) {
                return ['success' => false, 'message' => 'Isi minimal 1 tautan dokumen dasar atau bukti output.'];
            }

            // Cek batas cut-off bulanan saat ajukan Jenis 3
            $nowDt = new \DateTimeImmutable('now');
            $cutoffDt = $this->getEffectiveCutoff($periodeTahun, $periodeBulan);
            if ($klasifikasi === 'JENIS_3' && $nowDt > $cutoffDt) {
                return ['success' => false, 'message' => 'Batas waktu pengajuan remunerasi periode ini sudah berakhir.'];
            }
        }

        // Cek anti-duplikat & blokir pengajuan ulang nomor surat yang pernah ditolak
        if ($nomorNorm !== '') {
            $dupCheck = $this->checkAntiDuplicateAndRejectedBlock(
                $userId,
                $nomorNorm,
                $kategori,
                $tanggalMulai,
                $existing ? (int) $existing['id'] : null
            );
            if (!$dupCheck['ok']) {
                return ['success' => false, 'message' => $dupCheck['message']];
            }
        }

        // Resolusi routing approval & level bobot
        $requestedUnitTujuanId = (int) ($input['unit_tujuan_id'] ?? 0);
        $requestedKodeLevel    = trim((string) ($input['kode_level_bobot'] ?? ''));

        $routing = $this->resolveApprovalRouting(
            $actor,
            $kategori,
            $requestedUnitTujuanId,
            $requestedKodeLevel !== '' ? $requestedKodeLevel : null,
            $periodeTahun,
            $periodeBulan,
            $isDraft ? 'JENIS_1' : $klasifikasi
        );

        // Pada mode draf, tetap simpan pilihan level bobot jika dipilih pegawai
        if ($isDraft) {
            $draftLevelRow = $requestedKodeLevel !== '' ? $this->bobotModel->findByKode($requestedKodeLevel) : null;
            $routing['kode_level_bobot'] = $draftLevelRow ? (string) $draftLevelRow['kode_level'] : null;
            $routing['bobot_maksimal']   = $draftLevelRow ? round((float) $draftLevelRow['bobot_maksimal'], 2) : 0.00;
        }

        if (!$routing['ok']) {
            return ['success' => false, 'message' => $routing['message']];
        }

        $cfg = $this->getConfig();
        $nowStr = date('Y-m-d H:i:s');

        // Tentukan status & bobot akhir
        $statusBaru = 'DRAFT';
        $bobotFinal = 0.00;
        $approved2By = null;
        $approved2At = null;
        $aksiLog = 'SAVE_DRAFT';

        if (!$isDraft) {
            if ($klasifikasi !== 'JENIS_3') {
                $statusBaru = 'LOG_HARIAN';
                $bobotFinal = 0.00;
                $aksiLog = ($klasifikasi === 'JENIS_1') ? 'AUTO_FILTER_JENIS_1' : 'AUTO_FILTER_JENIS_2';
            } elseif ($routing['auto_approve_direktur']) {
                $statusBaru  = 'APPROVED';
                $bobotFinal  = $this->computeBobotFinal($routing['bobot_maksimal'], 100.00, $cfg['max_bobot_item']);
                $approved2By = $userId;
                $approved2At = $nowStr;
                $aksiLog     = 'SUBMIT_AUTO_APPROVED';
            } elseif ($routing['approver_1_id'] !== null) {
                $statusBaru = 'PENDING_UNIT_TUJUAN';
                $aksiLog    = 'SUBMIT';
            } else {
                $statusBaru = 'PENDING_ATASAN';
                $aksiLog    = 'SUBMIT';
            }
        }

        $record = [
            'user_id'                 => $userId,
            'unit_asal_id'            => $routing['unit_asal_id'],
            'periode_tahun'           => $periodeTahun,
            'periode_bulan'           => $periodeBulan,
            'tanggal_mulai'           => $tanggalMulai,
            'tanggal_selesai'         => $tanggalSelesai,
            'judul_kegiatan'          => $judulKegiatan,
            'uraian_kegiatan'         => $uraianKegiatan !== '' ? $uraianKegiatan : null,
            'kategori_penugasan'      => $kategori,
            'unit_tujuan_id'          => $routing['unit_tujuan_id'],
            'nomor_surat_tugas'       => $nomorSurat,
            'nomor_surat_norm'        => $nomorNorm,
            'tanggal_surat_tugas'     => $tglSurat,
            'is_luar_tupoksi'         => $isLuarTupoksi ? 1 : 0,
            'is_perjadin'             => $isPerjadin ? 1 : 0,
            'is_reward_lain'          => $isRewardLain ? 1 : 0,
            'klasifikasi'             => $klasifikasi,
            'kode_level_bobot_awal'   => $routing['kode_level_bobot'],
            'kode_level_bobot'        => $routing['kode_level_bobot'],
            'bobot_maksimal_snapshot' => ($klasifikasi === 'JENIS_3') ? $routing['bobot_maksimal'] : 0.00,
            'bukti_dasar_url'         => $buktiDasarUrl,
            'bukti_output_url'        => $buktiOutputUrl,
            'persentase_capaian'      => 100.00,
            'bobot_final'             => $bobotFinal,
            'butuh_dua_tahap'         => $routing['butuh_dua_tahap'],
            'approver_1_id'           => $routing['approver_1_id'],
            'approver_2_id'           => $routing['approver_2_id'],
            'approved_2_by'           => $approved2By,
            'approved_2_at'           => $approved2At,
            'status_approval'         => $statusBaru,
            'is_locked'               => 0,
        ];

        $syncLogHarian = !empty($input['sync_log_harian']) && (string) $input['sync_log_harian'] !== '0';

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            if ($existing) {
                $targetId = (int) $existing['id'];
                $this->pengajuanModel->update($targetId, $record);
            } else {
                $record['kode_pengajuan'] = $this->generateKodePengajuan($periodeTahun, $periodeBulan);
                $this->pengajuanModel->insert($record);
                $targetId = (int) $this->pengajuanModel->getInsertID();
            }

            $this->recordApprovalLog(
                $targetId,
                $userId,
                $aksiLog,
                $existing ? (string) $existing['status_approval'] : null,
                $statusBaru,
                $existing ? ($existing['kode_level_bobot'] ?? null) : null,
                $routing['kode_level_bobot'],
                null,
                100.00,
                $isDraft ? 'Draf disimpan.' : $filter['alasan']
            );

            // Catat otomatis 1 baris di log_tugas_tambahan saat pengajuan resmi dikirim (bukan DRAFT):
            // - Status LOG_HARIAN atau APPROVED (auto-approve Direktur) selalu dicatat otomatis
            // - Pengajuan remuneratif 1 hari yang masih menunggu mengikuti pilihan centang sync_log_harian
            $shouldSyncLogHarian = !$isDraft && (
                $statusBaru === 'LOG_HARIAN'
                || $statusBaru === 'APPROVED'
                || ($syncLogHarian && $tanggalMulai === $tanggalSelesai)
            );
            if ($shouldSyncLogHarian) {
                $syncTanggal = ($tanggalMulai === $tanggalSelesai)
                    ? $tanggalMulai
                    : (($statusBaru === 'APPROVED' && $tanggalSelesai <= date('Y-m-d')) ? $tanggalSelesai : $tanggalMulai);
                $statusSyncHarian = $this->resolveDailyLogSyncStatus($userId, $syncTanggal);
                $this->syncSingleDayLogHarian(
                    $targetId,
                    $userId,
                    $syncTanggal,
                    $judulKegiatan,
                    $nomorSurat,
                    $buktiOutputUrl ?? $buktiDasarUrl,
                    $statusSyncHarian,
                    ($statusBaru === 'APPROVED') || strtolower((string) ($actor['role'] ?? '')) === 'direktur',
                    $tanggalMulai,
                    $tanggalSelesai,
                    $uraianKegiatan
                );
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penyimpanan gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::saveDraftOrSubmit] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menyimpan pengajuan. Silakan coba lagi.'];
        }

        $savedRow = $this->pengajuanModel->find($targetId) ?? $record;

        $this->safeAudit(
            $isDraft ? 'DRAFT_TUGAS_TAMBAHAN_REMUN' : 'SUBMIT_TUGAS_TAMBAHAN_REMUN',
            $targetId,
            $existing,
            [
                'kode_pengajuan'  => $savedRow['kode_pengajuan'] ?? '',
                'klasifikasi'     => $klasifikasi,
                'status_approval' => $statusBaru,
                'bobot_final'     => $bobotFinal,
            ]
        );

        // Kirim notifikasi ke Approver tahap aktif (failsafe)
        if (!$isDraft) {
            $namaPengaju = (string) ($actor['nama_lengkap'] ?? 'Pegawai');
            if ($statusBaru === 'PENDING_UNIT_TUJUAN' && !empty($routing['approver_1_id'])) {
                $this->safeNotify(
                    (int) $routing['approver_1_id'],
                    'Verifikasi Tugas Tambahan Unit',
                    "{$namaPengaju} mengajukan tugas tambahan \"{$judulKegiatan}\" untuk verifikasi unit tujuan.",
                    site_url('tugas-tambahan-remunerasi/persetujuan')
                );
            } elseif ($statusBaru === 'PENDING_ATASAN' && !empty($routing['approver_2_id'])) {
                $this->safeNotify(
                    (int) $routing['approver_2_id'],
                    'Persetujuan Tugas Tambahan Staf',
                    "{$namaPengaju} mengajukan tugas tambahan \"{$judulKegiatan}\" untuk persetujuan Anda.",
                    site_url('tugas-tambahan-remunerasi/persetujuan')
                );
            }
        }

        $msg = match ($statusBaru) {
            'DRAFT'               => 'Draf pengajuan berhasil disimpan.',
            'LOG_HARIAN'          => 'Kegiatan dicatat di Lapor Kegiatan Harian (' . date('d/m/Y', strtotime($tanggalMulai)) . '). ' . $filter['alasan'],
            'APPROVED'            => 'Pengajuan tugas tambahan berhasil disetujui.',
            'PENDING_UNIT_TUJUAN' => 'Pengajuan dikirim ke Kepala Unit Tujuan untuk verifikasi tahap 1.',
            default               => 'Pengajuan dikirim ke Atasan Langsung untuk persetujuan.',
        };

        return [
            'success' => true,
            'message' => $msg,
            'id'      => $targetId,
            'data'    => $savedRow,
        ];
    }

    /**
     * Persetujuan oleh Approver Tahap 1 (Unit Tujuan) atau Tahap 2 (Atasan Langsung).
     * Approver diperbolehkan menyesuaikan Level Bobot dan % Capaian Progress (0-100%).
     *
     * @return array{success: bool, message: string, data?: array}
     */
    public function approve(
        array $actor,
        int $pengajuanId,
        ?string $kodeLevelBaru = null,
        ?float $persentaseCapaian = null,
        ?string $catatan = null
    ): array {
        $this->expireOverdueRevisions();

        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if ($this->cutoffModel->isPeriodeDitutup((int) $pengajuan['periode_tahun'], (int) $pengajuan['periode_bulan'])) {
            return ['success' => false, 'message' => 'Periode remunerasi ini sudah ditutup.'];
        }

        $unitTujuan = $this->unitKerjaModel->find((int) $pengajuan['unit_tujuan_id']);
        if (!TugasTambahanRemunerasiPolicy::canActOnCurrentStage($actor, $pengajuan, $unitTujuan)) {
            return ['success' => false, 'message' => 'Anda tidak berwenang memproses pengajuan pada tahap ini.'];
        }

        $statusLama = (string) $pengajuan['status_approval'];
        $actorId    = (int) $actor['id'];
        $catatanClean = trim((string) ($catatan ?? ''));

        // Validasi penyesuaian Level Bobot
        $kodeLevelLama = (string) ($pengajuan['kode_level_bobot'] ?? '');
        $kodeLevelAktif = $kodeLevelLama;
        $bobotMaksAktif = round((float) ($pengajuan['bobot_maksimal_snapshot'] ?? 0), 2);

        if ($kodeLevelBaru !== null && trim($kodeLevelBaru) !== '' && trim($kodeLevelBaru) !== $kodeLevelLama) {
            $levelBaruRow = $this->bobotModel->findByKode(trim($kodeLevelBaru));
            if (!$levelBaruRow || empty($levelBaruRow['is_aktif'])) {
                return ['success' => false, 'message' => 'Level bobot yang dipilih tidak valid.'];
            }
            $kodeLevelAktif = (string) $levelBaruRow['kode_level'];
            $bobotMaksAktif = round((float) $levelBaruRow['bobot_maksimal'], 2);
        }

        // Validasi % Capaian Progress (0 - 100%)
        $persenLama = round((float) ($pengajuan['persentase_capaian'] ?? 100.00), 2);
        $persenAktif = $persentaseCapaian !== null ? round($persentaseCapaian, 2) : $persenLama;
        if ($persenAktif < 0.0 || $persenAktif > 100.0) {
            return ['success' => false, 'message' => 'Persentase capaian harus berada antara 0% sampai 100%.'];
        }

        $cfg = $this->getConfig();
        $nowStr = date('Y-m-d H:i:s');

        $updateData = [
            'kode_level_bobot'        => $kodeLevelAktif,
            'bobot_maksimal_snapshot' => $bobotMaksAktif,
            'persentase_capaian'      => $persenAktif,
        ];

        $statusBaru = 'APPROVED';
        $aksiLog = 'APPROVE_FINAL';

        if ($statusLama === 'PENDING_UNIT_TUJUAN') {
            $updateData['approved_1_by']      = $actorId;
            $updateData['approved_1_at']      = $nowStr;
            $updateData['catatan_approver_1'] = $catatanClean !== '' ? $catatanClean : null;

            if (!empty($pengajuan['butuh_dua_tahap']) && !empty($pengajuan['approver_2_id'])) {
                $statusBaru = 'PENDING_ATASAN';
                $aksiLog    = 'APPROVE_STAGE_1';
                $updateData['status_approval'] = $statusBaru;
            } else {
                $statusBaru = 'APPROVED';
                $aksiLog    = 'APPROVE_FINAL';
                $updateData['status_approval'] = $statusBaru;
                $updateData['bobot_final']     = $this->computeBobotFinal($bobotMaksAktif, $persenAktif, $cfg['max_bobot_item']);
            }
        } else {
            // PENDING_ATASAN -> Persetujuan Akhir
            $statusBaru = 'APPROVED';
            $aksiLog    = 'APPROVE_STAGE_2';
            $updateData['approved_2_by']      = $actorId;
            $updateData['approved_2_at']      = $nowStr;
            $updateData['catatan_approver_2'] = $catatanClean !== '' ? $catatanClean : null;
            $updateData['status_approval']    = $statusBaru;
            $updateData['bobot_final']        = $this->computeBobotFinal($bobotMaksAktif, $persenAktif, $cfg['max_bobot_item']);
        }

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->pengajuanModel->update($pengajuanId, $updateData);
            $this->recordApprovalLog(
                $pengajuanId,
                $actorId,
                $aksiLog,
                $statusLama,
                $statusBaru,
                $kodeLevelLama,
                $kodeLevelAktif,
                $persenLama,
                $persenAktif,
                $catatanClean !== '' ? $catatanClean : null
            );

            // Saat resmi disetujui (APPROVED), catat otomatis ke Bagian B Lapor Kegiatan Harian
            // apabila belum pernah tercatat, agar tanggal yang sudah terlewat tetap masuk laporan harian.
            if ($statusBaru === 'APPROVED') {
                $this->syncApprovedSubmissionToLogHarian($pengajuanId, array_merge($pengajuan, $updateData));
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi persetujuan gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::approve] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menyetujui pengajuan. Silakan coba lagi.'];
        }

        $updated = $this->pengajuanModel->find($pengajuanId) ?? array_merge($pengajuan, $updateData);

        $this->safeAudit('APPROVE_TUGAS_TAMBAHAN_REMUN', $pengajuanId, [
            'status_approval'    => $statusLama,
            'kode_level_bobot'   => $kodeLevelLama,
            'persentase_capaian' => $persenLama,
        ], [
            'status_approval'    => $statusBaru,
            'kode_level_bobot'   => $kodeLevelAktif,
            'persentase_capaian' => $persenAktif,
            'bobot_final'        => $updated['bobot_final'] ?? 0,
        ]);

        // Notifikasi berantai
        $judul = (string) ($pengajuan['judul_kegiatan'] ?? 'Tugas Tambahan');
        if ($statusBaru === 'PENDING_ATASAN' && !empty($pengajuan['approver_2_id'])) {
            $this->safeNotify(
                (int) $pengajuan['approver_2_id'],
                'Persetujuan Akhir Tugas Tambahan',
                "Tugas tambahan \"{$judul}\" telah diverifikasi unit tujuan dan menunggu persetujuan akhir Anda.",
                site_url('tugas-tambahan-remunerasi/persetujuan')
            );
        } elseif ($statusBaru === 'APPROVED') {
            $bobotFormatted = number_format((float) ($updated['bobot_final'] ?? 0), 2, ',', '.');
            $this->safeNotify(
                (int) $pengajuan['user_id'],
                'Tugas Tambahan Disetujui',
                "Pengajuan \"{$judul}\" telah disetujui dengan bobot {$bobotFormatted}%.",
                site_url('tugas-tambahan-remunerasi')
            );
        }

        $msg = ($statusBaru === 'PENDING_ATASAN')
            ? 'Verifikasi tahap 1 berhasil. Berkas diteruskan ke Atasan Langsung.'
            : 'Pengajuan tugas tambahan berhasil disetujui.';

        return ['success' => true, 'message' => $msg, 'data' => $updated];
    }

    /**
     * Mengembalikan berkas untuk revisi bukti (wajib catatan) dengan SLA +1 Hari Kerja (dibatasi cut-off bulanan).
     *
     * @return array{success: bool, message: string, data?: array}
     */
    public function returnForRevision(array $actor, int $pengajuanId, string $catatanWajib): array
    {
        $this->expireOverdueRevisions();

        $catatanClean = trim($catatanWajib);
        if ($catatanClean === '') {
            return ['success' => false, 'message' => 'Catatan perbaikan wajib diisi saat mengembalikan berkas.'];
        }

        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if ($this->cutoffModel->isPeriodeDitutup((int) $pengajuan['periode_tahun'], (int) $pengajuan['periode_bulan'])) {
            return ['success' => false, 'message' => 'Periode remunerasi ini sudah ditutup.'];
        }

        $unitTujuan = $this->unitKerjaModel->find((int) $pengajuan['unit_tujuan_id']);
        if (!TugasTambahanRemunerasiPolicy::canActOnCurrentStage($actor, $pengajuan, $unitTujuan)) {
            return ['success' => false, 'message' => 'Anda tidak berwenang mengembalikan pengajuan pada tahap ini.'];
        }

        $cfg = $this->getConfig();
        $jumlahRevisi = (int) ($pengajuan['jumlah_revisi'] ?? 0);
        if ($jumlahRevisi >= $cfg['max_revisi']) {
            return ['success' => false, 'message' => 'Kesempatan revisi sudah habis. Gunakan tombol Tolak jika bukti tetap tidak sesuai.'];
        }

        $nowDt = new \DateTimeImmutable('now');
        $cutoffDt = $this->getEffectiveCutoff((int) $pengajuan['periode_tahun'], (int) $pengajuan['periode_bulan']);
        if ($nowDt >= $cutoffDt) {
            return ['success' => false, 'message' => 'Waktu cut-off bulan ini sudah terlewati. Berkas tidak dapat dikembalikan untuk revisi.'];
        }

        $deadlineDt = $this->workingDayCalculator->computeRevisionDeadline($nowDt, $cfg['sla_hari_kerja'], $cutoffDt);
        $statusLama = (string) $pengajuan['status_approval'];
        $stage = ($statusLama === 'PENDING_UNIT_TUJUAN') ? 'UNIT_TUJUAN' : 'ATASAN';
        $actorId = (int) $actor['id'];

        $updateData = [
            'status_approval'     => 'RETURNED',
            'returned_from_stage' => $stage,
            'returned_by'         => $actorId,
            'returned_at'         => $nowDt->format('Y-m-d H:i:s'),
            'deadline_revisi'     => $deadlineDt->format('Y-m-d H:i:s'),
        ];

        if ($stage === 'UNIT_TUJUAN') {
            $updateData['catatan_approver_1'] = $catatanClean;
        } else {
            $updateData['catatan_approver_2'] = $catatanClean;
        }

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->pengajuanModel->update($pengajuanId, $updateData);
            $this->recordApprovalLog(
                $pengajuanId,
                $actorId,
                'RETURN_FOR_REVISION',
                $statusLama,
                'RETURNED',
                $pengajuan['kode_level_bobot'] ?? null,
                $pengajuan['kode_level_bobot'] ?? null,
                null,
                null,
                $catatanClean
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pengembalian berkas gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::returnForRevision] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mengembalikan berkas. Silakan coba lagi.'];
        }

        $updated = $this->pengajuanModel->find($pengajuanId) ?? array_merge($pengajuan, $updateData);
        $this->safeAudit('RETURN_TUGAS_TAMBAHAN_REMUN', $pengajuanId, ['status_approval' => $statusLama], [
            'status_approval' => 'RETURNED',
            'deadline_revisi' => $deadlineDt->format('Y-m-d H:i:s'),
        ]);

        $judul = (string) ($pengajuan['judul_kegiatan'] ?? 'Tugas Tambahan');
        $batasText = $deadlineDt->format('d/m/Y H:i') . ' WIB';
        $this->safeNotify(
            (int) $pengajuan['user_id'],
            'Perlu Perbaikan Tugas Tambahan',
            "Pengajuan \"{$judul}\" dikembalikan untuk perbaikan. Unggah ulang bukti sebelum {$batasText}. Catatan: {$catatanClean}",
            site_url('tugas-tambahan-remunerasi')
        );

        return [
            'success' => true,
            'message' => "Berkas dikembalikan untuk perbaikan. Batas unggah ulang hingga {$batasText}.",
            'data'    => $updated,
        ];
    }

    /**
     * Pegawai mengunggah ulang revisi bukti sebelum melewati deadline_revisi.
     * Status otomatis kembali ke antrean Approver terakhir yang mengembalikan.
     *
     * @return array{success: bool, message: string, data?: array}
     */
    public function resubmitRevision(array $actor, int $pengajuanId, array $input): array
    {
        $this->expireOverdueRevisions();

        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if ($this->cutoffModel->isPeriodeDitutup((int) $pengajuan['periode_tahun'], (int) $pengajuan['periode_bulan'])) {
            return ['success' => false, 'message' => 'Periode remunerasi ini sudah ditutup.'];
        }

        if (($pengajuan['status_approval'] ?? '') === 'REJECTED') {
            return ['success' => false, 'message' => 'Batas waktu perbaikan telah terlewati. Pengajuan ditolak otomatis.'];
        }

        if (!TugasTambahanRemunerasiPolicy::canResubmitRevision($actor, $pengajuan)) {
            return ['success' => false, 'message' => 'Pengajuan ini tidak dapat direvisi.'];
        }

        $nowDt = new \DateTimeImmutable('now');
        if (!empty($pengajuan['deadline_revisi']) && $nowDt > new \DateTimeImmutable((string) $pengajuan['deadline_revisi'])) {
            $this->expireOverdueRevisions($nowDt->format('Y-m-d H:i:s'));
            return ['success' => false, 'message' => 'Batas waktu perbaikan telah terlewati. Pengajuan ditolak otomatis.'];
        }

        $buktiDasarUrl  = $this->normalizeAndValidateUrl($input['bukti_dasar_url'] ?? ($pengajuan['bukti_dasar_url'] ?? null));
        $buktiOutputUrl = $this->normalizeAndValidateUrl($input['bukti_output_url'] ?? null);
        $uraianBaru     = isset($input['uraian_kegiatan']) ? trim((string) $input['uraian_kegiatan']) : ($pengajuan['uraian_kegiatan'] ?? null);

        if ($buktiDasarUrl === null || $buktiOutputUrl === null) {
            return ['success' => false, 'message' => 'Tautan dokumen dasar dan bukti output wajib diisi dengan benar.'];
        }

        $stageKembali = (($pengajuan['returned_from_stage'] ?? '') === 'UNIT_TUJUAN')
            ? 'PENDING_UNIT_TUJUAN'
            : 'PENDING_ATASAN';

        $updateData = [
            'bukti_dasar_url'  => $buktiDasarUrl,
            'bukti_output_url' => $buktiOutputUrl,
            'uraian_kegiatan'  => $uraianBaru !== '' ? $uraianBaru : null,
            'status_approval'  => $stageKembali,
            'jumlah_revisi'    => (int) ($pengajuan['jumlah_revisi'] ?? 0) + 1,
            'deadline_revisi'  => null,
        ];

        $actorId = (int) $actor['id'];
        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->pengajuanModel->update($pengajuanId, $updateData);
            $this->recordApprovalLog(
                $pengajuanId,
                $actorId,
                'RESUBMIT_REVISION',
                'RETURNED',
                $stageKembali,
                $pengajuan['kode_level_bobot'] ?? null,
                $pengajuan['kode_level_bobot'] ?? null,
                null,
                null,
                'Pegawai mengunggah ulang perbaikan bukti.'
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi pengajuan ulang gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::resubmitRevision] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal mengirim perbaikan. Silakan coba lagi.'];
        }

        $updated = $this->pengajuanModel->find($pengajuanId) ?? array_merge($pengajuan, $updateData);
        $this->safeAudit('RESUBMIT_TUGAS_TAMBAHAN_REMUN', $pengajuanId, ['status_approval' => 'RETURNED'], [
            'status_approval' => $stageKembali,
            'jumlah_revisi'   => $updateData['jumlah_revisi'],
        ]);

        // Kirim notifikasi ke approver yang terakhir mengembalikan
        $targetApproverId = !empty($pengajuan['returned_by'])
            ? (int) $pengajuan['returned_by']
            : (int) (($stageKembali === 'PENDING_UNIT_TUJUAN') ? ($pengajuan['approver_1_id'] ?? 0) : ($pengajuan['approver_2_id'] ?? 0));

        if ($targetApproverId > 0) {
            $namaPengaju = (string) ($actor['nama_lengkap'] ?? 'Pegawai');
            $judul = (string) ($pengajuan['judul_kegiatan'] ?? 'Tugas Tambahan');
            $this->safeNotify(
                $targetApproverId,
                'Perbaikan Bukti Tugas Tambahan Diunggah',
                "{$namaPengaju} telah mengunggah ulang bukti untuk \"{$judul}\" dan siap diperiksa kembali.",
                site_url('tugas-tambahan-remunerasi/persetujuan')
            );
        }

        return ['success' => true, 'message' => 'Perbaikan bukti berhasil dikirim kembali untuk diperiksa.', 'data' => $updated];
    }

    /**
     * Penolakan permanen oleh Approver (bobot 0%, terkunci, tidak bisa diajukan ulang).
     *
     * @return array{success: bool, message: string, data?: array}
     */
    public function reject(array $actor, int $pengajuanId, string $catatanWajib): array
    {
        $this->expireOverdueRevisions();

        $catatanClean = trim($catatanWajib);
        if ($catatanClean === '') {
            return ['success' => false, 'message' => 'Alasan penolakan wajib diisi.'];
        }

        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if ($this->cutoffModel->isPeriodeDitutup((int) $pengajuan['periode_tahun'], (int) $pengajuan['periode_bulan'])) {
            return ['success' => false, 'message' => 'Periode remunerasi ini sudah ditutup.'];
        }

        $unitTujuan = $this->unitKerjaModel->find((int) $pengajuan['unit_tujuan_id']);
        if (!TugasTambahanRemunerasiPolicy::canActOnCurrentStage($actor, $pengajuan, $unitTujuan)) {
            return ['success' => false, 'message' => 'Anda tidak berwenang menolak pengajuan pada tahap ini.'];
        }

        $statusLama = (string) $pengajuan['status_approval'];
        $actorId    = (int) $actor['id'];
        $nowStr     = date('Y-m-d H:i:s');

        $updateData = [
            'status_approval' => 'REJECTED',
            'rejected_reason' => 'APPROVER_REJECTED',
            'rejected_at'     => $nowStr,
            'bobot_final'     => 0.00,
            'is_locked'       => 1,
        ];

        if ($statusLama === 'PENDING_UNIT_TUJUAN') {
            $updateData['catatan_approver_1'] = $catatanClean;
        } else {
            $updateData['catatan_approver_2'] = $catatanClean;
        }

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->pengajuanModel->update($pengajuanId, $updateData);
            $this->logTambahanModel
                ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
                ->set(['tugas_tambahan_remunerasi_id' => null])
                ->update();
            $this->recordApprovalLog(
                $pengajuanId,
                $actorId,
                'REJECT_PERMANENT',
                $statusLama,
                'REJECTED',
                $pengajuan['kode_level_bobot'] ?? null,
                $pengajuan['kode_level_bobot'] ?? null,
                null,
                0.00,
                $catatanClean
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penolakan gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::reject] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menolak pengajuan. Silakan coba lagi.'];
        }

        $updated = $this->pengajuanModel->find($pengajuanId) ?? array_merge($pengajuan, $updateData);
        $this->safeAudit('REJECT_TUGAS_TAMBAHAN_REMUN', $pengajuanId, ['status_approval' => $statusLama], [
            'status_approval' => 'REJECTED',
            'rejected_reason' => 'APPROVER_REJECTED',
            'bobot_final'     => 0.00,
        ]);

        $judul = (string) ($pengajuan['judul_kegiatan'] ?? 'Tugas Tambahan');
        $this->safeNotify(
            (int) $pengajuan['user_id'],
            'Pengajuan Tugas Tambahan Ditolak',
            "Pengajuan \"{$judul}\" ditolak dengan bobot 0,00%. Catatan: {$catatanClean}",
            site_url('tugas-tambahan-remunerasi')
        );

        return ['success' => true, 'message' => 'Pengajuan telah ditolak dan dikunci (bobot 0,00%).', 'data' => $updated];
    }

    /**
     * Auto-reject pengajuan berstatus RETURNED yang melewati deadline_revisi (Lazy + Cron Job).
     *
     * @return int Jumlah tiket yang ditolak otomatis
     */
    public function expireOverdueRevisions(?string $nowOverride = null): int
    {
        $nowStr = $nowOverride ?? date('Y-m-d H:i:s');

        $overdueRows = $this->pengajuanModel
            ->where('status_approval', 'RETURNED')
            ->where('deadline_revisi IS NOT NULL', null, false)
            ->where('deadline_revisi <', $nowStr)
            ->findAll();

        if (empty($overdueRows)) {
            return 0;
        }

        $expiredCount = 0;
        $db = \Config\Database::connect();

        foreach ($overdueRows as $row) {
            $id = (int) $row['id'];
            $cutoffDt = $this->getEffectiveCutoff((int) $row['periode_tahun'], (int) $row['periode_bulan']);
            $reason = ($nowStr >= $cutoffDt->format('Y-m-d H:i:s')) ? 'AUTO_CUTOFF_EXPIRED' : 'AUTO_SLA_EXPIRED';
            $catatanAuto = ($reason === 'AUTO_CUTOFF_EXPIRED')
                ? 'Ditolak otomatis karena melewati batas cut-off remunerasi bulanan.'
                : 'Ditolak otomatis karena melewati batas perbaikan 1 hari kerja.';

            $db->transStart();
            try {
                $this->pengajuanModel->update($id, [
                    'status_approval' => 'REJECTED',
                    'rejected_reason' => $reason,
                    'rejected_at'     => $nowStr,
                    'bobot_final'     => 0.00,
                    'is_locked'       => 1,
                ]);
                $this->logTambahanModel
                    ->where('tugas_tambahan_remunerasi_id', $id)
                    ->set(['tugas_tambahan_remunerasi_id' => null])
                    ->update();

                $this->recordApprovalLog(
                    $id,
                    null,
                    $reason,
                    'RETURNED',
                    'REJECTED',
                    $row['kode_level_bobot'] ?? null,
                    $row['kode_level_bobot'] ?? null,
                    null,
                    0.00,
                    $catatanAuto
                );

                $db->transComplete();
                if ($db->transStatus() !== false) {
                    $expiredCount++;
                    $judul = (string) ($row['judul_kegiatan'] ?? 'Tugas Tambahan');
                    $this->safeNotify(
                        (int) $row['user_id'],
                        'Pengajuan Ditolak Otomatis',
                        "Pengajuan \"{$judul}\" melewati batas waktu perbaikan sehingga ditolak otomatis (bobot 0,00%).",
                        site_url('tugas-tambahan-remunerasi')
                    );
                }
            } catch (\Throwable $e) {
                try {
                    @$db->transRollback();
                } catch (\Throwable $t) {
                }
                log_message('error', '[TugasTambahanRemunerasiService::expireOverdueRevisions] ID ' . $id . ': ' . $e->getMessage());
            }
        }

        return $expiredCount;
    }

    /**
     * Mengirim notifikasi pengingat H-2 sebelum batas tutup buku (cut-off) bulanan
     * kepada Kepala Unit Tujuan dan Atasan Langsung yang masih memiliki antrean tertunda.
     * Dilengkapi proteksi anti-duplikat 2 lapis agar hanya terkirim 1 kali per periode.
     *
     * @return array{sent: int, skipped: int, periods: array<int, string>}
     */
    public function sendH2CutoffReminders(?string $nowOverride = null): array
    {
        $result = ['sent' => 0, 'skipped' => 0, 'periods' => []];
        $cfg    = $this->getConfig();
        if (empty($cfg['enabled'])) {
            return $result;
        }

        $db = \Config\Database::connect();
        if (!$db->tableExists('tugas_tambahan_remunerasi')) {
            return $result;
        }

        $pendingRows = $this->pengajuanModel
            ->select('id, user_id, periode_tahun, periode_bulan, status_approval, unit_tujuan_id, approver_1_id, approver_2_id')
            ->whereIn('status_approval', ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN'])
            ->where('is_locked', 0)
            ->findAll();

        if (empty($pendingRows)) {
            return $result;
        }

        try {
            $nowDt = new \DateTimeImmutable($nowOverride ?? 'now');
        } catch (\Throwable $e) {
            $nowDt = new \DateTimeImmutable('now');
        }

        $qualifyingPeriods = [];
        $rowsByPeriod      = [];
        foreach ($pendingRows as $row) {
            $tahun = (int) ($row['periode_tahun'] ?? 0);
            $bulan = (int) ($row['periode_bulan'] ?? 0);
            if ($tahun <= 0 || $bulan < 1 || $bulan > 12) {
                continue;
            }
            $periodKey = sprintf('%04d-%02d', $tahun, $bulan);
            $rowsByPeriod[$periodKey][] = $row;

            if (array_key_exists($periodKey, $qualifyingPeriods)) {
                continue;
            }
            if ($this->cutoffModel->isPeriodeDitutup($tahun, $bulan)) {
                $qualifyingPeriods[$periodKey] = null;
                continue;
            }

            $cutoffDt  = $this->getEffectiveCutoff($tahun, $bulan);
            $h2StartDt = $cutoffDt->setTime(0, 0, 0)->modify('-2 days');
            $qualifyingPeriods[$periodKey] = ($nowDt >= $h2StartDt && $nowDt <= $cutoffDt) ? $cutoffDt : null;
        }

        $activeCutoffs = array_filter($qualifyingPeriods);
        if (empty($activeCutoffs)) {
            return $result;
        }

        // Siapkan peta unit kerja & pegawai aktif sekali jalan (bebas N+1)
        $unitsMap = [];
        foreach ($this->unitKerjaModel->select('id, kepala_unit_id, koordinator_approver_id')->findAll() as $u) {
            $unitsMap[(int) $u['id']] = $u;
        }

        $usersMap = [];
        $userRows = $this->userModel
            ->select('id, role, unit_id, atasan_id, status_pegawai')
            ->where('status_pegawai', 'aktif')
            ->whereNotIn('role', ['taruna', 'alumni'])
            ->findAll();
        foreach ($userRows as $uRow) {
            $usersMap[(int) $uRow['id']] = $uRow;
        }

        $approverQueues = [];
        $candidateDedup = [];
        $candidateLinks = [];

        foreach ($activeCutoffs as $periodKey => $cutoffDt) {
            [$tahunStr, $bulanStr] = explode('-', $periodKey);
            $tahun = (int) $tahunStr;
            $bulan = (int) $bulanStr;
            $notifPath = "tugas-tambahan-remunerasi/persetujuan?tahun={$tahun}&bulan={$bulan}&pengingat=h2";
            $notifLink = site_url($notifPath);
            $candidateLinks[$periodKey] = $notifLink;
            $candidateLinks["{$periodKey}_rel"] = $notifPath;

            foreach ($rowsByPeriod[$periodKey] ?? [] as $row) {
                $submitterId = (int) ($row['user_id'] ?? 0);
                $status      = (string) ($row['status_approval'] ?? '');

                if ($status === 'PENDING_UNIT_TUJUAN') {
                    $targetId = (int) ($row['approver_1_id'] ?? 0);
                    if ($targetId <= 0 || $targetId === $submitterId) {
                        $unitRow  = $unitsMap[(int) ($row['unit_tujuan_id'] ?? 0)] ?? null;
                        $kepalaId = $unitRow ? (int) ($unitRow['kepala_unit_id'] ?? 0) : 0;
                        $koordId  = $unitRow ? (int) ($unitRow['koordinator_approver_id'] ?? 0) : 0;
                        $targetId = ($kepalaId > 0 && $kepalaId !== $submitterId)
                            ? $kepalaId
                            : (($koordId > 0 && $koordId !== $submitterId) ? $koordId : 0);
                    }
                    $stageKey = 'stage1';
                } else {
                    $targetId = (int) ($row['approver_2_id'] ?? 0);
                    if ($targetId <= 0 && isset($usersMap[$submitterId])) {
                        $targetId = (int) (PenilaianKinerjaPolicy::resolveAtasanId($usersMap[$submitterId], $bulan, $tahun) ?? 0);
                    }
                    $stageKey = 'stage2';
                }

                if ($targetId <= 0 || $targetId === $submitterId || !isset($usersMap[$targetId])) {
                    continue;
                }

                if (!isset($approverQueues[$periodKey][$targetId])) {
                    $approverQueues[$periodKey][$targetId] = ['stage1' => 0, 'stage2' => 0];
                }
                $approverQueues[$periodKey][$targetId][$stageKey]++;
                $candidateDedup[] = "{$periodKey}:{$targetId}";
            }
        }

        if (empty($approverQueues)) {
            return $result;
        }

        $alreadySentMap = $this->loadSentH2ReminderMap(
            array_values(array_unique($candidateDedup)),
            array_values(array_unique($candidateLinks))
        );

        helper('tanggal');
        foreach ($approverQueues as $periodKey => $approvers) {
            [$tahunStr, $bulanStr] = explode('-', $periodKey);
            $tahun        = (int) $tahunStr;
            $bulan        = (int) $bulanStr;
            $cutoffDt     = $activeCutoffs[$periodKey];
            $periodeLabel = bulan_indo($bulan) . ' ' . $tahun;
            $cutoffLabel  = sprintf(
                '%d %s %s pukul %s WIB',
                (int) $cutoffDt->format('j'),
                bulan_indo((int) $cutoffDt->format('n')),
                $cutoffDt->format('Y'),
                $cutoffDt->format('H:i')
            );
            $notifLink    = $candidateLinks[$periodKey];
            $notifRelLink = $candidateLinks["{$periodKey}_rel"] ?? '';
            $result['periods'][] = $periodKey;

            foreach ($approvers as $approverId => $counts) {
                $dedupKey = "{$periodKey}:{$approverId}";
                if (
                    isset($alreadySentMap[$dedupKey])
                    || isset($alreadySentMap["{$notifLink}|{$approverId}"])
                    || ($notifRelLink !== '' && isset($alreadySentMap["{$notifRelLink}|{$approverId}"]))
                ) {
                    $result['skipped']++;
                    continue;
                }

                $s1 = (int) ($counts['stage1'] ?? 0);
                $s2 = (int) ($counts['stage2'] ?? 0);
                if ($s1 <= 0 && $s2 <= 0) {
                    continue;
                }

                if ($s1 > 0 && $s2 > 0) {
                    $message = "Terdapat {$s1} pengajuan unit tujuan dan {$s2} pengajuan staf periode {$periodeLabel} yang belum diperiksa. Batas tutup buku {$cutoffLabel}.";
                } elseif ($s1 > 0) {
                    $message = "Terdapat {$s1} pengajuan tugas tambahan unit tujuan periode {$periodeLabel} yang belum diperiksa. Batas tutup buku {$cutoffLabel}.";
                } else {
                    $message = "Terdapat {$s2} pengajuan tugas tambahan staf periode {$periodeLabel} yang belum diperiksa. Batas tutup buku {$cutoffLabel}.";
                }

                $title = "Pengingat H-2 Tutup Buku ({$periodeLabel})";
                $this->safeNotify((int) $approverId, $title, $message, $notifLink);
                $this->safeAuditEntity('REMINDER_H2_CUTOFF', 'remun_h2_reminder', $dedupKey, [
                    'periode'     => $periodKey,
                    'approver_id' => (int) $approverId,
                    'stage1'      => $s1,
                    'stage2'      => $s2,
                    'cutoff_at'   => $cutoffDt->format('Y-m-d H:i:s'),
                ]);
                $alreadySentMap[$dedupKey] = true;
                $result['sent']++;
            }
        }

        return $result;
    }

    /**
     * Memuat peta anti-duplikat pengingat H-2 dari audit_logs dan notifications.
     *
     * @param list<string> $dedupKeys
     * @param list<string> $notifLinks
     * @return array<string, bool>
     */
    private function loadSentH2ReminderMap(array $dedupKeys, array $notifLinks): array
    {
        $sentMap = [];
        $db      = \Config\Database::connect();

        try {
            if (!empty($dedupKeys) && $db->tableExists('audit_logs')) {
                $auditRows = $db->table('audit_logs')
                    ->select('entity_id')
                    ->where('entity', 'remun_h2_reminder')
                    ->where('action', 'REMINDER_H2_CUTOFF')
                    ->whereIn('entity_id', $dedupKeys)
                    ->get()
                    ->getResultArray();
                foreach ($auditRows as $row) {
                    $key = (string) ($row['entity_id'] ?? '');
                    if ($key !== '') {
                        $sentMap[$key] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[TugasTambahanRemunerasiService::loadSentH2ReminderMap:audit] ' . $e->getMessage());
        }

        try {
            if (!empty($notifLinks) && $db->tableExists('notifications')) {
                $notifRows = $db->table('notifications')
                    ->select('user_id, link')
                    ->whereIn('link', $notifLinks)
                    ->get()
                    ->getResultArray();
                foreach ($notifRows as $row) {
                    $uid  = (int) ($row['user_id'] ?? 0);
                    $link = (string) ($row['link'] ?? '');
                    if ($uid > 0 && $link !== '') {
                        $sentMap["{$link}|{$uid}"] = true;
                    }
                }
            }
        } catch (\Throwable $e) {
            log_message('warning', '[TugasTambahanRemunerasiService::loadSentH2ReminderMap:notif] ' . $e->getMessage());
        }

        return $sentMap;
    }

    /**
     * Menghitung rekap akumulasi Tambahan Remunerasi Bulanan per pegawai.
     * Query sesuai SK Pasal 5: klasifikasi = 'JENIS_3' AND status_approval = 'APPROVED'.
     *
     * @return array{
     *   periode_tahun: int,
     *   periode_bulan: int,
     *   cutoff_info: ?array,
     *   effective_cutoff_at: string,
     *   max_bobot_bulanan: float,
     *   summary: array{total_pegawai: int, total_dokumen: int, total_bobot_dibayar: float},
     *   rows: array<int, array<string, mixed>>
     * }
     */
    public function calculateMonthlyRecap(int $tahun, int $bulan, ?int $unitId = null): array
    {
        $this->expireOverdueRevisions();

        $cfg = $this->getConfig();
        $maxBulanan = $cfg['max_bobot_bulanan'];

        $builder = $this->pengajuanModel
            ->select(
                'tugas_tambahan_remunerasi.*, '
                . 'u.nama_lengkap, u.nip, u.jabatan, u.unit AS unit_nama_user, u.unit_id AS unit_id_user, '
                . 'uk_tujuan.nama_unit AS nama_unit_tujuan, '
                . 'rb.nama_level, rb.kategori_peran'
            )
            ->join('users AS u', 'u.id = tugas_tambahan_remunerasi.user_id', 'inner')
            ->join('unit_kerja AS uk_tujuan', 'uk_tujuan.id = tugas_tambahan_remunerasi.unit_tujuan_id', 'left')
            ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = tugas_tambahan_remunerasi.kode_level_bobot', 'left')
            ->where('tugas_tambahan_remunerasi.klasifikasi', 'JENIS_3')
            ->where('tugas_tambahan_remunerasi.status_approval', 'APPROVED')
            ->where('tugas_tambahan_remunerasi.periode_tahun', $tahun)
            ->where('tugas_tambahan_remunerasi.periode_bulan', $bulan);

        if ($unitId !== null && $unitId > 0) {
            $builder->where('COALESCE(tugas_tambahan_remunerasi.unit_asal_id, u.unit_id) =', $unitId, false);
        }

        $approvedItems = $builder
            ->orderBy('u.nama_lengkap', 'ASC')
            ->orderBy('tugas_tambahan_remunerasi.tanggal_mulai', 'ASC')
            ->findAll();

        $grouped = [];
        foreach ($approvedItems as $item) {
            $uid = (int) $item['user_id'];
            if (!isset($grouped[$uid])) {
                $grouped[$uid] = [
                    'user_id'       => $uid,
                    'nama_lengkap'  => (string) ($item['nama_lengkap'] ?? ''),
                    'nip'           => (string) ($item['nip'] ?? '-'),
                    'jabatan'       => (string) ($item['jabatan'] ?? '-'),
                    'unit'          => (string) ($item['unit_nama_user'] ?? '-'),
                    'total_dokumen' => 0,
                    'bobot_bruto'   => 0.00,
                    'bobot_dibayar' => 0.00,
                    'items'         => [],
                ];
            }

            $bobotItem = round((float) ($item['bobot_final'] ?? 0), 2);
            $grouped[$uid]['total_dokumen']++;
            $grouped[$uid]['bobot_bruto'] = round($grouped[$uid]['bobot_bruto'] + $bobotItem, 2);
            $grouped[$uid]['items'][] = $item;
        }

        $totalDokumen = 0;
        $totalBobotDibayar = 0.00;
        foreach ($grouped as &$g) {
            $g['bobot_dibayar'] = ($maxBulanan > 0.0)
                ? round(min($maxBulanan, $g['bobot_bruto']), 2)
                : $g['bobot_bruto'];
            $totalDokumen += $g['total_dokumen'];
            $totalBobotDibayar = round($totalBobotDibayar + $g['bobot_dibayar'], 2);
        }
        unset($g);

        $cutoffRow = $this->cutoffModel->findByPeriode($tahun, $bulan);
        $effectiveCutoff = $this->getEffectiveCutoff($tahun, $bulan);

        return [
            'periode_tahun'       => $tahun,
            'periode_bulan'       => $bulan,
            'cutoff_info'         => $cutoffRow,
            'effective_cutoff_at' => $effectiveCutoff->format('Y-m-d H:i:s'),
            'max_bobot_bulanan'   => $maxBulanan,
            'summary'             => [
                'total_pegawai'       => count($grouped),
                'total_dokumen'       => $totalDokumen,
                'total_bobot_dibayar' => $totalBobotDibayar,
            ],
            'rows' => array_values($grouped),
        ];
    }

    /**
     * Menutup buku (cut-off) periode remunerasi bulanan secara atomik.
     *
     * @return array{success: bool, message: string, summary?: array}
     */
    public function closePeriodCutoff(array $actor, int $tahun, int $bulan, ?string $catatan = null): array
    {
        if (!TugasTambahanRemunerasiPolicy::canManageCutoff($actor)) {
            return ['success' => false, 'message' => 'Hanya Admin atau Kepegawaian yang berwenang menutup buku periode.'];
        }

        if ($this->cutoffModel->isPeriodeDitutup($tahun, $bulan)) {
            return ['success' => false, 'message' => 'Periode remunerasi ini sudah ditutup sebelumnya.'];
        }

        $nowStr = date('Y-m-d H:i:s');
        $actorId = (int) $actor['id'];
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // 1. Tolak otomatis seluruh berkas belum selesai (PENDING_UNIT_TUJUAN, PENDING_ATASAN, RETURNED) pada periode ini
            $unfinishedRows = $this->pengajuanModel
                ->where('periode_tahun', $tahun)
                ->where('periode_bulan', $bulan)
                ->whereIn('status_approval', ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN', 'RETURNED'])
                ->findAll();

            foreach ($unfinishedRows as $r) {
                $rid = (int) $r['id'];
                $prevSt = (string) ($r['status_approval'] ?? 'RETURNED');
                $this->pengajuanModel->update($rid, [
                    'status_approval' => 'REJECTED',
                    'rejected_reason' => 'AUTO_CUTOFF_EXPIRED',
                    'rejected_at'     => $nowStr,
                    'bobot_final'     => 0.00,
                    'is_locked'       => 1,
                ]);
                $this->logTambahanModel
                    ->where('tugas_tambahan_remunerasi_id', $rid)
                    ->set(['tugas_tambahan_remunerasi_id' => null])
                    ->update();
                $this->recordApprovalLog(
                    $rid,
                    $actorId,
                    'AUTO_CUTOFF_EXPIRED',
                    $prevSt,
                    'REJECTED',
                    $r['kode_level_bobot'] ?? null,
                    $r['kode_level_bobot'] ?? null,
                    null,
                    0.00,
                    'Ditolak otomatis karena belum selesai hingga tutup buku periode bulanan.'
                );
            }

            // 2. Kunci seluruh transaksi pada periode tersebut
            $this->pengajuanModel
                ->where('periode_tahun', $tahun)
                ->where('periode_bulan', $bulan)
                ->set(['is_locked' => 1])
                ->update();

            // 3. Hitung ringkasan snapshot
            $approvedRows = $this->pengajuanModel
                ->select('user_id')
                ->where('periode_tahun', $tahun)
                ->where('periode_bulan', $bulan)
                ->where('klasifikasi', 'JENIS_3')
                ->where('status_approval', 'APPROVED')
                ->findAll();

            $uniqueUsers = array_unique(array_column($approvedRows, 'user_id'));
            $totalPegawai = count($uniqueUsers);
            $totalDokumen = count($approvedRows);

            $existingCutoff = $this->cutoffModel->findByPeriode($tahun, $bulan);
            $cutoffPayload = [
                'periode_tahun'           => $tahun,
                'periode_bulan'           => $bulan,
                'cutoff_at'               => $nowStr,
                'status'                  => 'DITUTUP',
                'closed_by'               => $actorId,
                'closed_at'               => $nowStr,
                'total_pegawai'           => $totalPegawai,
                'total_dokumen_disetujui' => $totalDokumen,
                'catatan'                 => trim((string) ($catatan ?? '')) ?: null,
            ];

            if ($existingCutoff) {
                $this->cutoffModel->update((int) $existingCutoff['id'], $cutoffPayload);
            } else {
                $this->cutoffModel->insert($cutoffPayload);
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi tutup buku gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::closePeriodCutoff] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menutup buku periode. Silakan coba lagi.'];
        }

        $this->safeAudit('CUTOFF_TUGAS_TAMBAHAN_REMUN', "{$tahun}-{$bulan}", null, [
            'total_pegawai'            => $totalPegawai,
            'total_dokumen_disetujui'  => $totalDokumen,
            'auto_rejected_unfinished' => count($unfinishedRows),
        ]);

        // Kirim notifikasi ke pegawai yang pengajuannya otomatis ditutup saat cut-off
        foreach ($unfinishedRows as $ur) {
            $judulUr = (string) ($ur['judul_kegiatan'] ?? 'Tugas Tambahan');
            $this->safeNotify(
                (int) ($ur['user_id'] ?? 0),
                'Periode Remunerasi Ditutup',
                "Pengajuan \"{$judulUr}\" belum selesai diperiksa hingga tutup buku sehingga otomatis bernilai 0,00%.",
                site_url('tugas-tambahan-remunerasi')
            );
        }

        return [
            'success' => true,
            'message' => 'Periode remunerasi berhasil ditutup dan dikunci.',
            'summary' => [
                'total_pegawai'           => $totalPegawai,
                'total_dokumen_disetujui' => $totalDokumen,
            ],
        ];
    }

    /**
     * Membuka kembali periode remunerasi yang sudah ditutup (khusus Admin).
     *
     * @return array{success: bool, message: string}
     */
    public function reopenPeriodCutoff(array $actor, int $tahun, int $bulan, ?string $catatan = null): array
    {
        if (!TugasTambahanRemunerasiPolicy::canReopenCutoff($actor)) {
            return ['success' => false, 'message' => 'Hanya Admin yang berwenang membuka kembali periode yang sudah ditutup.'];
        }

        $existingCutoff = $this->cutoffModel->findByPeriode($tahun, $bulan);
        if (!$existingCutoff || ($existingCutoff['status'] ?? '') !== 'DITUTUP') {
            return ['success' => false, 'message' => 'Periode ini belum dalam status tutup buku.'];
        }

        $catatanClean = trim((string) ($catatan ?? ''));
        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->cutoffModel->update((int) $existingCutoff['id'], [
                'status'  => 'TERBUKA',
                'catatan' => $catatanClean !== '' ? $catatanClean : ($existingCutoff['catatan'] ?? null),
            ]);

            // Buka kunci transaksi non-REJECTED pada periode tersebut
            $this->pengajuanModel
                ->where('periode_tahun', $tahun)
                ->where('periode_bulan', $bulan)
                ->where('status_approval !=', 'REJECTED')
                ->set(['is_locked' => 0])
                ->update();

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi buka kembali periode gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::reopenPeriodCutoff] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal membuka kembali periode. Silakan coba lagi.'];
        }

        $this->safeAudit('REOPEN_CUTOFF_TUGAS_TAMBAHAN_REMUN', "{$tahun}-{$bulan}", ['status' => 'DITUTUP'], [
            'status'  => 'TERBUKA',
            'catatan' => $catatanClean,
        ]);

        return ['success' => true, 'message' => 'Periode remunerasi berhasil dibuka kembali.'];
    }

    /**
     * Menarik kembali pengajuan yang masih di tahap awal (belum diproses pemeriksa) ke status DRAFT.
     *
     * @return array{success: bool, message: string}
     */
    public function withdrawToDraft(array $actor, int $pengajuanId): array
    {
        $this->expireOverdueRevisions();

        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if ($this->cutoffModel->isPeriodeDitutup((int) $pengajuan['periode_tahun'], (int) $pengajuan['periode_bulan'])) {
            return ['success' => false, 'message' => 'Periode remunerasi ini sudah ditutup.'];
        }

        if (!TugasTambahanRemunerasiPolicy::canWithdrawToDraft($actor, $pengajuan)) {
            return ['success' => false, 'message' => 'Pengajuan ini sudah diproses dan tidak dapat ditarik ke draf.'];
        }

        $statusLama = (string) ($pengajuan['status_approval'] ?? '');
        $actorId = (int) ($actor['id'] ?? 0);

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->pengajuanModel->update($pengajuanId, [
                'status_approval' => 'DRAFT',
                'bobot_final'     => 0.00,
            ]);

            $this->recordApprovalLog(
                $pengajuanId,
                $actorId,
                'WITHDRAW_TO_DRAFT',
                $statusLama,
                'DRAFT',
                $pengajuan['kode_level_bobot'] ?? null,
                $pengajuan['kode_level_bobot'] ?? null,
                null,
                null,
                'Pegawai menarik kembali pengajuan ke draf.'
            );

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi tarik ke draf gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::withdrawToDraft] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menarik pengajuan ke draf. Silakan coba lagi.'];
        }

        $this->safeAudit('WITHDRAW_TUGAS_TAMBAHAN_REMUN', $pengajuanId, ['status_approval' => $statusLama], [
            'status_approval' => 'DRAFT',
        ]);

        return ['success' => true, 'message' => 'Pengajuan dikembalikan ke draf. Anda dapat mengubah atau menghapusnya.'];
    }

    /**
     * Menghapus pengajuan tugas tambahan oleh Atasan Langsung staf atau Admin
     * selama periode belum ditutup buku (mendukung semua status termasuk APPROVED & LOG_HARIAN).
     *
     * @return array{success: bool, message: string}
     */
    public function deleteBySupervisor(
        array $actor,
        int $pengajuanId,
        bool $deleteLinkedLogs = false,
        ?string $alasan = null
    ): array {
        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        $periodeTahun = (int) ($pengajuan['periode_tahun'] ?? date('Y'));
        $periodeBulan = (int) ($pengajuan['periode_bulan'] ?? date('n'));
        if ($this->cutoffModel->isPeriodeDitutup($periodeTahun, $periodeBulan)) {
            return ['success' => false, 'message' => 'Periode remunerasi sudah ditutup. Buka kembali periode terlebih dahulu jika perlu menghapus data.'];
        }

        $submitterId = (int) ($pengajuan['user_id'] ?? 0);
        $activeAtasanId = null;
        if ($submitterId > 0) {
            $submitterRow = $this->userModel
                ->select('id, role, atasan_id')
                ->find($submitterId);
            if ($submitterRow) {
                $activeAtasanId = PenilaianKinerjaPolicy::resolveAtasanId($submitterRow, $periodeBulan, $periodeTahun);
            }
        }

        if (!TugasTambahanRemunerasiPolicy::canDeleteBySupervisor($actor, $pengajuan, $activeAtasanId)) {
            return ['success' => false, 'message' => 'Anda tidak berwenang menghapus pengajuan ini.'];
        }

        $alasanClean = trim((string) ($alasan ?? ''));
        $deletedLogsCount = 0;

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            if ($deleteLinkedLogs) {
                $linkedLogs = $this->logTambahanModel
                    ->select('id')
                    ->where('user_id', $submitterId)
                    ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
                    ->findAll();
                $deletedLogsCount = count($linkedLogs);
                if ($deletedLogsCount > 0) {
                    $this->logTambahanModel
                        ->where('user_id', $submitterId)
                        ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
                        ->delete();
                }
            } else {
                $this->logTambahanModel
                    ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
                    ->set(['tugas_tambahan_remunerasi_id' => null])
                    ->update();
            }

            $this->approvalLogModel->where('pengajuan_id', $pengajuanId)->delete();
            $this->pengajuanModel->delete($pengajuanId);

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi penghapusan pengajuan gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::deleteBySupervisor] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menghapus pengajuan. Silakan coba lagi.'];
        }

        $this->safeAudit('DELETE_TUGAS_TAMBAHAN_REMUN', $pengajuanId, [
            'kode_pengajuan'  => $pengajuan['kode_pengajuan'] ?? '',
            'user_id'         => $submitterId,
            'judul_kegiatan'  => $pengajuan['judul_kegiatan'] ?? '',
            'status_approval' => $pengajuan['status_approval'] ?? '',
            'bobot_final'     => $pengajuan['bobot_final'] ?? 0,
        ], [
            'deleted_by'         => (int) ($actor['id'] ?? 0),
            'delete_linked_logs' => $deleteLinkedLogs,
            'deleted_logs_count' => $deletedLogsCount,
            'alasan'             => $alasanClean,
        ]);

        if ((int) ($actor['id'] ?? 0) !== $submitterId && $submitterId > 0) {
            $judul = (string) ($pengajuan['judul_kegiatan'] ?? 'Tugas Tambahan');
            $suffixAlasan = $alasanClean !== '' ? " Alasan: {$alasanClean}" : '';
            $this->safeNotify(
                $submitterId,
                'Pengajuan Tugas Tambahan Dihapus',
                "Pengajuan \"{$judul}\" telah dihapus oleh atasan atau admin.{$suffixAlasan}",
                site_url('tugas-tambahan-remunerasi')
            );
        }

        return ['success' => true, 'message' => 'Pengajuan tugas tambahan berhasil dihapus.'];
    }

    /**
     * Pemicu cadangan pengingat H-2 tutup buku (maksimal 1 kali per hari) agar tetap berjalan
     * meskipun cron job cPanel belum aktif.
     */
    public function maybeTriggerLazyH2Reminders(): void
    {
        try {
            $cacheKey = 'remun_tt_h2_check_' . date('Ymd');
            $cache = \Config\Services::cache();
            if ($cache->get($cacheKey)) {
                return;
            }
            $cache->save($cacheKey, 1, 14400); // Cek paling sering 4 jam sekali
            $this->sendH2CutoffReminders();
        } catch (\Throwable $e) {
            // Failsafe: tidak pernah mengganggu alur utama halaman
        }
    }

    /**
     * Menghapus pengajuan berstatus DRAFT milik pegawai sendiri secara atomik
     * serta melepaskan tautan opsional pada log_tugas_tambahan (tanpa menghapus log harian).
     *
     * @return array{success: bool, message: string}
     */
    public function deleteDraft(array $actor, int $pengajuanId): array
    {
        $pengajuan = $this->pengajuanModel->find($pengajuanId);
        if (!$pengajuan) {
            return ['success' => false, 'message' => 'Pengajuan tidak ditemukan.'];
        }

        if (!TugasTambahanRemunerasiPolicy::canEditOrDeleteDraft($actor, $pengajuan)) {
            return ['success' => false, 'message' => 'Hanya draf yang belum dikirim yang dapat dihapus.'];
        }

        $db = \Config\Database::connect();
        $db->transStart();
        try {
            $this->logTambahanModel
                ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
                ->set(['tugas_tambahan_remunerasi_id' => null])
                ->update();

            $this->approvalLogModel->where('pengajuan_id', $pengajuanId)->delete();
            $this->pengajuanModel->delete($pengajuanId);

            $db->transComplete();
            if ($db->transStatus() === false) {
                throw new \RuntimeException('Transaksi hapus draf gagal.');
            }
        } catch (\Throwable $e) {
            try {
                @$db->transRollback();
            } catch (\Throwable $t) {
            }
            log_message('error', '[TugasTambahanRemunerasiService::deleteDraft] ' . $e->getMessage());
            return ['success' => false, 'message' => 'Gagal menghapus draf. Silakan coba lagi.'];
        }

        $this->safeAudit('DELETE_DRAFT_TUGAS_TAMBAHAN_REMUN', $pengajuanId, [
            'kode_pengajuan' => $pengajuan['kode_pengajuan'] ?? '',
            'judul_kegiatan' => $pengajuan['judul_kegiatan'] ?? '',
        ], null);

        return ['success' => true, 'message' => 'Draf pengajuan berhasil dihapus.'];
    }

    /**
     * Helper internal untuk menerapkan filter kategori (PIKET vs REGULER) dan pencarian teks.
     */
    private function applyQueueCategoryAndSearchFilter($builder, ?string $kategoriFilter, ?string $search): void
    {
        $kat = strtoupper(trim((string) ($kategoriFilter ?? '')));
        if ($kat === 'PIKET') {
            $builder->whereIn('tugas_tambahan_remunerasi.kategori_penugasan', TugasTambahanRemunerasiModel::getPiketCategories());
        } elseif ($kat === 'REGULER') {
            $builder->where('tugas_tambahan_remunerasi.kategori_penugasan', 'REGULER');
        }

        $q = trim((string) ($search ?? ''));
        if ($q !== '') {
            $builder->groupStart()
                ->like('u.nama_lengkap', $q)
                ->orLike('tugas_tambahan_remunerasi.judul_kegiatan', $q)
                ->orLike('tugas_tambahan_remunerasi.nomor_surat_tugas', $q)
                ->orLike('tugas_tambahan_remunerasi.kode_pengajuan', $q)
            ->groupEnd();
        }
    }

    /**
     * Mengambil antrean persetujuan untuk Approver Tahap 1 (Unit Tujuan / Pusbangkar)
     * dan Approver Tahap 2 (Atasan Langsung), mendukung filter kategori dan pencarian nama/kegiatan.
     *
     * @return array{
     *   stage_1: array<int, array<string, mixed>>,
     *   stage_2: array<int, array<string, mixed>>,
     *   counts: array{stage_1_piket: int, stage_1_reguler: int, stage_2_piket: int, stage_2_reguler: int}
     * }
     */
    public function getApprovalQueue(
        array $actor,
        ?int $tahun = null,
        ?int $bulan = null,
        ?string $kategoriFilter = null,
        ?string $search = null
    ): array {
        $this->expireOverdueRevisions();

        $emptyCounts = [
            'stage_1_piket'   => 0,
            'stage_1_reguler' => 0,
            'stage_2_piket'   => 0,
            'stage_2_reguler' => 0,
        ];

        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0) {
            return ['stage_1' => [], 'stage_2' => [], 'counts' => $emptyCounts];
        }

        $roles    = PenilaianKinerjaPolicy::getUserRolesList($actor);
        $isAdmin  = in_array('admin', $roles, true);
        $isWadir  = in_array('wadir', $roles, true);
        $isDir    = in_array('direktur', $roles, true);

        // Unit di mana aktor bertindak sebagai Kepala Unit atau Approver Pengganti/Koordinator
        $managedUnitRows = $this->unitKerjaModel
            ->select('id')
            ->groupStart()
                ->where('kepala_unit_id', $actorId)
                ->orWhere('koordinator_approver_id', $actorId)
            ->groupEnd()
            ->findAll();
        $managedUnitIds = array_map(static fn (array $r): int => (int) $r['id'], $managedUnitRows);

        $baseSelect = 'tugas_tambahan_remunerasi.*, '
            . 'u.nama_lengkap AS nama_pegawai, u.nip AS nip_pegawai, u.jabatan AS jabatan_pegawai, u.unit AS unit_asal_nama, '
            . 'uk_tujuan.nama_unit AS nama_unit_tujuan, '
            . 'rb.nama_level, rb.kategori_peran, rb.bobot_maksimal AS bobot_level_ref';

        // 1. Antrean Tahap 1 (PENDING_UNIT_TUJUAN)
        $stage1 = [];
        if ($isAdmin || !empty($managedUnitIds)) {
            $b1 = $this->pengajuanModel
                ->select($baseSelect)
                ->join('users AS u', 'u.id = tugas_tambahan_remunerasi.user_id', 'inner')
                ->join('unit_kerja AS uk_tujuan', 'uk_tujuan.id = tugas_tambahan_remunerasi.unit_tujuan_id', 'left')
                ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = tugas_tambahan_remunerasi.kode_level_bobot', 'left')
                ->where('tugas_tambahan_remunerasi.status_approval', 'PENDING_UNIT_TUJUAN')
                ->where('tugas_tambahan_remunerasi.is_locked', 0)
                ->where('tugas_tambahan_remunerasi.user_id !=', $actorId);

            if (!$isAdmin) {
                $b1->groupStart()
                    ->where('tugas_tambahan_remunerasi.approver_1_id', $actorId)
                    ->orWhereIn('tugas_tambahan_remunerasi.unit_tujuan_id', $managedUnitIds)
                ->groupEnd();
            }
            if ($tahun !== null && $tahun > 0) {
                $b1->where('tugas_tambahan_remunerasi.periode_tahun', $tahun);
            }
            if ($bulan !== null && $bulan > 0) {
                $b1->where('tugas_tambahan_remunerasi.periode_bulan', $bulan);
            }
            $this->applyQueueCategoryAndSearchFilter($b1, $kategoriFilter, $search);

            $stage1 = $b1->orderBy('tugas_tambahan_remunerasi.updated_at', 'ASC')->findAll();
        }

        // 2. Antrean Tahap 2 (PENDING_ATASAN) — Role wadir tidak menilai staf
        $stage2 = [];
        if (!$isWadir) {
            $b2 = $this->pengajuanModel
                ->select($baseSelect)
                ->join('users AS u', 'u.id = tugas_tambahan_remunerasi.user_id', 'inner')
                ->join('unit_kerja AS uk_tujuan', 'uk_tujuan.id = tugas_tambahan_remunerasi.unit_tujuan_id', 'left')
                ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = tugas_tambahan_remunerasi.kode_level_bobot', 'left')
                ->where('tugas_tambahan_remunerasi.status_approval', 'PENDING_ATASAN')
                ->where('tugas_tambahan_remunerasi.is_locked', 0)
                ->where('tugas_tambahan_remunerasi.user_id !=', $actorId);

            if (!$isAdmin) {
                $b2->where('tugas_tambahan_remunerasi.approver_2_id', $actorId);
            }
            if ($tahun !== null && $tahun > 0) {
                $b2->where('tugas_tambahan_remunerasi.periode_tahun', $tahun);
            }
            if ($bulan !== null && $bulan > 0) {
                $b2->where('tugas_tambahan_remunerasi.periode_bulan', $bulan);
            }
            $this->applyQueueCategoryAndSearchFilter($b2, $kategoriFilter, $search);

            $stage2 = $b2->orderBy('tugas_tambahan_remunerasi.updated_at', 'ASC')->findAll();
        }

        $counts = $emptyCounts;
        foreach ($stage1 as $r1) {
            if (TugasTambahanRemunerasiModel::isPiketCategory((string) ($r1['kategori_penugasan'] ?? 'REGULER'))) {
                $counts['stage_1_piket']++;
            } else {
                $counts['stage_1_reguler']++;
            }
        }
        foreach ($stage2 as $r2) {
            if (TugasTambahanRemunerasiModel::isPiketCategory((string) ($r2['kategori_penugasan'] ?? 'REGULER'))) {
                $counts['stage_2_piket']++;
            } else {
                $counts['stage_2_reguler']++;
            }
        }

        return [
            'stage_1' => $stage1,
            'stage_2' => $stage2,
            'counts'  => $counts,
        ];
    }

    /**
     * Mengambil riwayat pengajuan yang pernah diproses (Disetujui / Dikembalikan / Ditolak) oleh aktor.
     * Tidak mengekspos stempel waktu persetujuan ke UI (kepatuhan AGENTS.md §4.L).
     *
     * @return array<int, array<string, mixed>>
     */
    public function getApprovalHistory(
        array $actor,
        ?int $tahun = null,
        ?int $bulan = null,
        ?string $kategoriFilter = null,
        ?string $search = null,
        int $limit = 150
    ): array {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0) {
            return [];
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('tugas_tambahan_approval_logs')) {
                return [];
            }

            $roles   = PenilaianKinerjaPolicy::getUserRolesList($actor);
            $isAdmin = in_array('admin', $roles, true);

            // Ambil ID log keputusan terakhir per pengajuan untuk aktor ini (atau semua pemeriksa bagi Admin)
            $logBuilder = $db->table('tugas_tambahan_approval_logs')
                ->select('pengajuan_id, MAX(id) AS last_log_id')
                ->whereIn('aksi', [
                    'APPROVE_STAGE_1',
                    'APPROVE_STAGE_2',
                    'APPROVE_FINAL',
                    'RETURN_FOR_REVISION',
                    'REJECT_PERMANENT',
                    'APPROVE_1',
                    'APPROVE_2',
                    'RETURN',
                    'REJECT',
                ]);
            if (!$isAdmin) {
                $logBuilder->where('actor_id', $actorId);
            }
            $logPairs = $logBuilder->groupBy('pengajuan_id')->get()->getResultArray();

            $actionMetaByPengajuan = [];
            if (!empty($logPairs)) {
                $lastLogIds = array_map(static fn (array $r): int => (int) $r['last_log_id'], $logPairs);
                $logDetailRows = $db->table('tugas_tambahan_approval_logs AS l')
                    ->select('l.pengajuan_id, l.aksi AS aksi_terakhir, l.catatan AS catatan_aksi, u_act.nama_lengkap AS nama_pemeriksa_aksi')
                    ->join('users AS u_act', 'u_act.id = l.actor_id', 'left')
                    ->whereIn('l.id', $lastLogIds)
                    ->get()
                    ->getResultArray();

                foreach ($logDetailRows as $ld) {
                    $actionMetaByPengajuan[(int) $ld['pengajuan_id']] = $ld;
                }
            }

            // Sertakan pula seluruh pengajuan non-DRAFT milik staf langsung (termasuk LOG_HARIAN & APPROVED)
            // agar Atasan Langsung & Admin dapat memantau dan menghapus pengajuan staf sebelum Tutup Buku.
            $isWadir = in_array('wadir', $roles, true);
            $directStafIds = [];
            if (!$isAdmin && !$isWadir) {
                $stafRows = $this->userModel->getStaf($actorId, date('Y-m-d'));
                $directStafIds = array_values(array_filter(array_map(
                    static fn (array $s): int => (int) ($s['id'] ?? 0),
                    $stafRows
                )));
            }

            $historyIds = array_keys($actionMetaByPengajuan);
            if (!$isAdmin && empty($historyIds) && empty($directStafIds)) {
                // Tetap cek jika ada baris yang approver_2_id = actorId
                $assignedRows = $this->pengajuanModel
                    ->select('id')
                    ->where('approver_2_id', $actorId)
                    ->where('status_approval !=', 'DRAFT')
                    ->findAll(1);
                if (empty($assignedRows)) {
                    return [];
                }
            }

            $builder = $this->pengajuanModel
                ->select(
                    'tugas_tambahan_remunerasi.id, tugas_tambahan_remunerasi.kode_pengajuan, tugas_tambahan_remunerasi.user_id, '
                    . 'tugas_tambahan_remunerasi.periode_tahun, tugas_tambahan_remunerasi.periode_bulan, '
                    . 'tugas_tambahan_remunerasi.tanggal_mulai, tugas_tambahan_remunerasi.tanggal_selesai, '
                    . 'tugas_tambahan_remunerasi.judul_kegiatan, tugas_tambahan_remunerasi.kategori_penugasan, '
                    . 'tugas_tambahan_remunerasi.nomor_surat_tugas, tugas_tambahan_remunerasi.kode_level_bobot, '
                    . 'tugas_tambahan_remunerasi.bobot_maksimal_snapshot, tugas_tambahan_remunerasi.persentase_capaian, '
                    . 'tugas_tambahan_remunerasi.bobot_final, tugas_tambahan_remunerasi.status_approval, '
                    . 'tugas_tambahan_remunerasi.approver_2_id, tugas_tambahan_remunerasi.is_locked, '
                    . 'tugas_tambahan_remunerasi.bukti_dasar_url, tugas_tambahan_remunerasi.bukti_output_url, '
                    . 'u.nama_lengkap AS nama_pegawai, u.nip AS nip_pegawai, u.unit AS unit_asal_nama, '
                    . 'uk_tujuan.nama_unit AS nama_unit_tujuan, '
                    . 'rb.nama_level, rb.kategori_peran'
                )
                ->join('users AS u', 'u.id = tugas_tambahan_remunerasi.user_id', 'inner')
                ->join('unit_kerja AS uk_tujuan', 'uk_tujuan.id = tugas_tambahan_remunerasi.unit_tujuan_id', 'left')
                ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = tugas_tambahan_remunerasi.kode_level_bobot', 'left')
                ->where('tugas_tambahan_remunerasi.status_approval !=', 'DRAFT');

            if (!$isAdmin) {
                $builder->where('tugas_tambahan_remunerasi.user_id !=', $actorId);
                $builder->groupStart();
                $hasCond = false;
                if (!empty($historyIds)) {
                    $builder->whereIn('tugas_tambahan_remunerasi.id', $historyIds);
                    $hasCond = true;
                }
                if (!$isWadir) {
                    if ($hasCond) {
                        $builder->orWhere('tugas_tambahan_remunerasi.approver_2_id', $actorId);
                    } else {
                        $builder->where('tugas_tambahan_remunerasi.approver_2_id', $actorId);
                        $hasCond = true;
                    }
                    if (!empty($directStafIds)) {
                        $builder->orWhereIn('tugas_tambahan_remunerasi.user_id', $directStafIds);
                    }
                }
                if (!$hasCond) {
                    $builder->where('1 = 0', null, false);
                }
                $builder->groupEnd();
            }

            if ($tahun !== null && $tahun > 0) {
                $builder->where('tugas_tambahan_remunerasi.periode_tahun', $tahun);
            }
            if ($bulan !== null && $bulan > 0) {
                $builder->where('tugas_tambahan_remunerasi.periode_bulan', $bulan);
            }
            $this->applyQueueCategoryAndSearchFilter($builder, $kategoriFilter, $search);

            $rows = $builder
                ->orderBy('tugas_tambahan_remunerasi.updated_at', 'DESC')
                ->orderBy('tugas_tambahan_remunerasi.id', 'DESC')
                ->findAll($limit);

            $closedPeriodeCache = [];
            $directStafLookup = array_flip($directStafIds);
            foreach ($rows as &$row) {
                $rid = (int) $row['id'];
                $meta = $actionMetaByPengajuan[$rid] ?? [];
                $row['aksi_terakhir']       = (string) ($meta['aksi_terakhir'] ?? '');
                $row['catatan_aksi']        = (string) ($meta['catatan_aksi'] ?? '');
                $row['nama_pemeriksa_aksi'] = (string) ($meta['nama_pemeriksa_aksi'] ?? '');

                $pKey = ((int) ($row['periode_tahun'] ?? 0)) . '-' . ((int) ($row['periode_bulan'] ?? 0));
                if (!array_key_exists($pKey, $closedPeriodeCache)) {
                    $closedPeriodeCache[$pKey] = $this->cutoffModel->isPeriodeDitutup(
                        (int) ($row['periode_tahun'] ?? 0),
                        (int) ($row['periode_bulan'] ?? 0)
                    );
                }
                $activeAtasanMatch = isset($directStafLookup[(int) ($row['user_id'] ?? 0)]) ? $actorId : null;
                $row['can_delete'] = !$closedPeriodeCache[$pKey]
                    && TugasTambahanRemunerasiPolicy::canDeleteBySupervisor($actor, $row, $activeAtasanMatch);
            }
            unset($row);

            return $rows;
        } catch (\Throwable $e) {
            return [];
        }
    }

    /**
     * Ringkasan cepat tindakan yang menunggu pengguna (berkas RETURNED milik sendiri + antrean approval).
     * Di-cache per request berdasarkan actor ID agar pemanggilan berulang dari Dashboard dan Sidebar
     * tidak menjalankan query ganda.
     *
     * @return array{
     *   returned_items: array<int, array<string, mixed>>,
     *   returned_count: int,
     *   pending_stage_1: int,
     *   pending_stage_2: int,
     *   pending_approvals: int,
     *   total_badge: int
     * }
     */
    public function getUserActionSummary(array $actor): array
    {
        $empty = [
            'returned_items'    => [],
            'returned_count'    => 0,
            'pending_stage_1'   => 0,
            'pending_stage_2'   => 0,
            'pending_approvals' => 0,
            'total_badge'       => 0,
        ];

        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0) {
            return $empty;
        }

        static $cache = [];
        if (isset($cache[$actorId])) {
            return $cache[$actorId];
        }

        try {
            $db = \Config\Database::connect();
            if (!$db->tableExists('tugas_tambahan_remunerasi')) {
                return $cache[$actorId] = $empty;
            }

            $this->expireOverdueRevisions();

            // 1. Berkas milik sendiri yang berstatus RETURNED (SLA 1 hari kerja)
            $returnedRows = $this->pengajuanModel
                ->select('id, judul_kegiatan, periode_bulan, periode_tahun, deadline_revisi, returned_from_stage, catatan_approver_1, catatan_approver_2')
                ->where('user_id', $actorId)
                ->where('status_approval', 'RETURNED')
                ->where('is_locked', 0)
                ->orderBy('deadline_revisi', 'ASC')
                ->orderBy('id', 'ASC')
                ->findAll();

            $returnedItems = [];
            $nowTs = time();
            foreach ($returnedRows as $r) {
                $catatan = (($r['returned_from_stage'] ?? '') === 'UNIT_TUJUAN')
                    ? trim((string) ($r['catatan_approver_1'] ?? ''))
                    : trim((string) ($r['catatan_approver_2'] ?? ($r['catatan_approver_1'] ?? '')));

                $deadlineStr = (string) ($r['deadline_revisi'] ?? '');
                $sisaLabel = '';
                if ($deadlineStr !== '' && strtotime($deadlineStr)) {
                    $diffSec = strtotime($deadlineStr) - $nowTs;
                    if ($diffSec > 0) {
                        $hours = (int) floor($diffSec / 3600);
                        $mins  = (int) floor(($diffSec % 3600) / 60);
                        $sisaLabel = $hours >= 1
                            ? "Sisa {$hours} jam {$mins} menit"
                            : "Sisa {$mins} menit";
                    }
                }

                $returnedItems[] = [
                    'id'              => (int) $r['id'],
                    'judul_kegiatan'  => (string) ($r['judul_kegiatan'] ?? 'Tugas Tambahan'),
                    'periode_bulan'   => (int) ($r['periode_bulan'] ?? date('n')),
                    'periode_tahun'   => (int) ($r['periode_tahun'] ?? date('Y')),
                    'deadline_revisi' => $deadlineStr,
                    'sisa_label'      => $sisaLabel,
                    'catatan'         => $catatan,
                ];
            }

            // 2. Hitung antrean persetujuan (Tahap 1 & Tahap 2) sesuai peran aktor
            $roles   = PenilaianKinerjaPolicy::getUserRolesList($actor);
            $isAdmin = in_array('admin', $roles, true);
            $isWadir = in_array('wadir', $roles, true);
            $isDir   = in_array('direktur', $roles, true);

            $managedUnitRows = $this->unitKerjaModel
                ->select('id')
                ->groupStart()
                    ->where('kepala_unit_id', $actorId)
                    ->orWhere('koordinator_approver_id', $actorId)
                ->groupEnd()
                ->findAll();
            $managedUnitIds = array_map(static fn (array $row): int => (int) $row['id'], $managedUnitRows);

            $pendingStage1 = 0;
            if ($isAdmin || !empty($managedUnitIds)) {
                $b1 = $db->table('tugas_tambahan_remunerasi')
                    ->where('status_approval', 'PENDING_UNIT_TUJUAN')
                    ->where('is_locked', 0)
                    ->where('user_id !=', $actorId);
                if (!$isAdmin) {
                    $b1->groupStart()
                        ->where('approver_1_id', $actorId)
                        ->orWhereIn('unit_tujuan_id', $managedUnitIds)
                    ->groupEnd();
                }
                $pendingStage1 = (int) $b1->countAllResults();
            }

            $pendingStage2 = 0;
            if (!$isWadir) {
                $b2 = $db->table('tugas_tambahan_remunerasi')
                    ->where('status_approval', 'PENDING_ATASAN')
                    ->where('is_locked', 0)
                    ->where('user_id !=', $actorId);
                if (!$isAdmin) {
                    $b2->where('approver_2_id', $actorId);
                }
                $pendingStage2 = (int) $b2->countAllResults();
            }

            $returnedCount    = count($returnedItems);
            $pendingApprovals = $pendingStage1 + $pendingStage2;

            $cache[$actorId] = [
                'returned_items'    => $returnedItems,
                'returned_count'    => $returnedCount,
                'pending_stage_1'   => $pendingStage1,
                'pending_stage_2'   => $pendingStage2,
                'pending_approvals' => $pendingApprovals,
                'total_badge'       => $returnedCount + $pendingApprovals,
            ];
        } catch (\Throwable $e) {
            $cache[$actorId] = $empty;
        }

        return $cache[$actorId];
    }

    /**
     * Rumus resmi bobot item: MIN(max_bobot_item, bobot_maksimal * persentase / 100).
     */
    public function computeBobotFinal(float $bobotMaksimal, float $persentaseCapaian, float $maxBobotItem = 1.50): float
    {
        $raw = ($bobotMaksimal * $persentaseCapaian) / 100.0;
        return round(min($maxBobotItem, max(0.0, $raw)), 2);
    }

    /**
     * Validasi anti-duplikat & pemblokiran pengajuan ulang nomor surat yang pernah ditolak.
     * 1 nomor surat = 1 klaim per pegawai (lintas bulan bila REJECTED).
     *
     * @return array{ok: bool, message: string}
     */
    private function checkAntiDuplicateAndRejectedBlock(
        int $userId,
        string $nomorNorm,
        string $kategori,
        string $tanggalMulai,
        ?int $excludeId = null
    ): array {
        // 1. Cek blokir pengajuan ulang yang sudah berstatus REJECTED (lintas bulan)
        $rejBuilder = $this->pengajuanModel
            ->select('id, kode_pengajuan')
            ->where('user_id', $userId)
            ->where('status_approval', 'REJECTED')
            ->where('nomor_surat_norm', $nomorNorm);

        if ($excludeId !== null) {
            $rejBuilder->where('id !=', $excludeId);
        }

        if ($rejBuilder->first()) {
            return [
                'ok'      => false,
                'message' => 'Dokumen dengan nomor surat ini sudah ditolak sebelumnya dan tidak dapat diajukan kembali.',
            ];
        }

        // 2. Cek duplikat aktif (tidak boleh klaim ganda 1 nomor surat)
        $dupBuilder = $this->pengajuanModel
            ->select('id, kode_pengajuan')
            ->where('user_id', $userId)
            ->whereIn('status_approval', ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN', 'RETURNED', 'APPROVED'])
            ->where('nomor_surat_norm', $nomorNorm);

        if ($excludeId !== null) {
            $dupBuilder->where('id !=', $excludeId);
        }

        if ($dupBuilder->first()) {
            return [
                'ok'      => false,
                'message' => 'Nomor surat tugas ini sudah pernah diajukan sebelumnya.',
            ];
        }

        return ['ok' => true, 'message' => ''];
    }

    private function generateKodePengajuan(int $tahun, int $bulan): string
    {
        $prefix = sprintf('TTR-%04d%02d-', $tahun, $bulan);
        $count = $this->pengajuanModel
            ->where('periode_tahun', $tahun)
            ->where('periode_bulan', $bulan)
            ->countAllResults();

        $seq = $count + 1;
        do {
            $candidate = $prefix . str_pad((string) $seq, 4, '0', STR_PAD_LEFT);
            $exists = $this->pengajuanModel->where('kode_pengajuan', $candidate)->countAllResults() > 0;
            $seq++;
        } while ($exists);

        return $candidate;
    }

    /**
     * Tentukan status baris sinkronisasi harian ('terkirim' jika tanggal itu sudah pernah dikirim,
     * atau 'draft' jika belum ada laporan terkirim agar pegawai tetap dapat melengkapi Tugas Pokok RHK).
     */
    private function resolveDailyLogSyncStatus(int $userId, string $tanggal): string
    {
        $db = \Config\Database::connect();

        $hasSentPokok = $db->table('log_kegiatan_harian')
            ->where('user_id', $userId)
            ->where('tanggal_kegiatan', $tanggal)
            ->where('status', 'terkirim')
            ->countAllResults() > 0;

        if ($hasSentPokok) {
            return 'terkirim';
        }

        $hasSentTambahan = $this->logTambahanModel
            ->where('user_id', $userId)
            ->where('tanggal_kegiatan', $tanggal)
            ->where('status', 'terkirim')
            ->countAllResults() > 0;

        return $hasSentTambahan ? 'terkirim' : 'draft';
    }

    /**
     * Saat pengajuan resmi disetujui (APPROVED), pastikan tersedia minimal 1 baris di Bagian B
     * Lapor Kegiatan Harian agar tanggal yang sudah lewat/terkunci tetap memuat kegiatan ini.
     */
    private function syncApprovedSubmissionToLogHarian(int $pengajuanId, array $pengajuan): void
    {
        $userId = (int) ($pengajuan['user_id'] ?? 0);
        $tanggalMulai = trim((string) ($pengajuan['tanggal_mulai'] ?? ''));
        $tanggalSelesai = trim((string) ($pengajuan['tanggal_selesai'] ?? $tanggalMulai));
        if ($userId <= 0 || !$this->isValidDateYmd($tanggalMulai)) {
            return;
        }
        if (!$this->isValidDateYmd($tanggalSelesai)) {
            $tanggalSelesai = $tanggalMulai;
        }

        // Jika sudah ada catatan harian tertaut untuk pengajuan ini, cukup selaraskan status_approval
        $existingAny = $this->logTambahanModel
            ->where('user_id', $userId)
            ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
            ->findAll();
        if (!empty($existingAny)) {
            $this->logTambahanModel
                ->where('user_id', $userId)
                ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
                ->set(['status_approval' => 'disetujui'])
                ->update();
            return;
        }

        $today = date('Y-m-d');
        $targetDate = ($tanggalMulai === $tanggalSelesai)
            ? $tanggalMulai
            : (($tanggalSelesai <= $today) ? $tanggalSelesai : $tanggalMulai);

        // Jika tanggal berada pada bulan lampau yang umumnya terkunci, langsung simpan sebagai 'terkirim'
        $statusLog = ($targetDate < date('Y-m-01'))
            ? 'terkirim'
            : $this->resolveDailyLogSyncStatus($userId, $targetDate);

        $this->syncSingleDayLogHarian(
            $pengajuanId,
            $userId,
            $targetDate,
            (string) ($pengajuan['judul_kegiatan'] ?? 'Tugas Tambahan'),
            (string) ($pengajuan['nomor_surat_tugas'] ?? ''),
            ($pengajuan['bukti_output_url'] ?? null) ?: ($pengajuan['bukti_dasar_url'] ?? null),
            $statusLog,
            true,
            $tanggalMulai,
            $tanggalSelesai,
            (string) ($pengajuan['uraian_kegiatan'] ?? '')
        );
    }

    private function syncSingleDayLogHarian(
        int $pengajuanId,
        int $userId,
        string $tanggal,
        string $judul,
        string $nomorSurat,
        ?string $linkBukti,
        string $statusLog,
        bool $isApprovedOrDirektur,
        ?string $tanggalMulai = null,
        ?string $tanggalSelesai = null,
        ?string $uraian = null
    ): void {
        $existingLog = $this->logTambahanModel
            ->where('user_id', $userId)
            ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
            ->where('tanggal_kegiatan', $tanggal)
            ->first();

        $metaParts = [];
        if (trim($nomorSurat) !== '') {
            $metaParts[] = 'No. ' . trim($nomorSurat);
        }
        if ($tanggalMulai && $tanggalSelesai && $tanggalMulai !== $tanggalSelesai) {
            $metaParts[] = date('d/m/Y', strtotime($tanggalMulai)) . '–' . date('d/m/Y', strtotime($tanggalSelesai));
        }
        $deskripsi = !empty($metaParts) ? ($judul . ' (' . implode(' · ', $metaParts) . ')') : $judul;
        $uraianClean = trim((string) ($uraian ?? ''));
        if ($uraianClean !== '') {
            $uraianRingkas = mb_strlen($uraianClean) > 160 ? (mb_substr($uraianClean, 0, 157) . '...') : $uraianClean;
            $deskripsi .= ' — ' . $uraianRingkas;
        }

        $payload = [
            'user_id'                      => $userId,
            'tugas_tambahan_remunerasi_id' => $pengajuanId,
            'tanggal_kegiatan'             => $tanggal,
            'deskripsi_kegiatan'           => $deskripsi,
            'jumlah_capaian'               => 1,
            'satuan'                       => 'Kegiatan',
            'link_bukti'                   => $linkBukti,
            'status'                       => $statusLog,
            'status_approval'              => $isApprovedOrDirektur ? 'disetujui' : 'menunggu_persetujuan',
        ];

        if ($existingLog) {
            if (($existingLog['status'] ?? '') !== 'terkirim') {
                $this->logTambahanModel->update((int) $existingLog['id'], $payload);
            }
        } else {
            $this->logTambahanModel->insert($payload);
        }
    }

    private function recordApprovalLog(
        int $pengajuanId,
        ?int $actorId,
        string $aksi,
        ?string $statusSebelum,
        string $statusSesudah,
        ?string $kodeLevelSebelum,
        ?string $kodeLevelSesudah,
        ?float $persenSebelum,
        ?float $persenSesudah,
        ?string $catatan
    ): void {
        $this->approvalLogModel->insert([
            'pengajuan_id'       => $pengajuanId,
            'actor_id'           => $actorId,
            'aksi'               => $aksi,
            'status_sebelum'     => $statusSebelum,
            'status_sesudah'     => $statusSesudah,
            'kode_level_sebelum' => $kodeLevelSebelum,
            'kode_level_sesudah' => $kodeLevelSesudah,
            'persentase_sebelum' => $persenSebelum,
            'persentase_sesudah' => $persenSesudah,
            'catatan'            => $catatan,
            'created_at'         => date('Y-m-d H:i:s'),
        ]);
    }

    private function normalizeAndValidateUrl($raw): ?string
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '' || $val === 'https://...' || $val === 'http://...') {
            return null;
        }
        if (!preg_match('/^https?:\/\//i', $val)) {
            $val = 'https://' . $val;
        }
        if (!preg_match('#^https?://[a-z0-9]#i', $val)) {
            return null;
        }

        return filter_var($val, FILTER_VALIDATE_URL) !== false ? $val : null;
    }

    private function isValidDateYmd(string $val): bool
    {
        if ($val === '') {
            return false;
        }
        $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $val);
        return $dt !== false && $dt->format('Y-m-d') === $val;
    }

    private function safeAudit(string $action, $entityId, $oldValues, $newValues): void
    {
        $this->safeAuditEntity($action, 'tugas_tambahan_remunerasi', $entityId, $newValues, $oldValues);
    }

    private function safeAuditEntity(string $action, string $entity, $entityId, $newValues = null, $oldValues = null): void
    {
        try {
            if (!function_exists('log_audit')) {
                helper('audit');
            }
            if (function_exists('log_audit')) {
                log_audit($action, $entity, $entityId, $oldValues, $newValues);
            }
        } catch (\Throwable $e) {
            log_message('error', '[TugasTambahanRemunerasiService::safeAuditEntity] ' . $e->getMessage());
        }
    }

    private function safeNotify(int $targetUserId, string $title, string $message, string $link): void
    {
        if ($targetUserId <= 0) {
            return;
        }
        try {
            helper('notification');
            if (function_exists('send_notification')) {
                send_notification($targetUserId, $title, $message, $link);
            }
        } catch (\Throwable $e) {
            log_message('error', '[TugasTambahanRemunerasiService::safeNotify] ' . $e->getMessage());
        }
    }
}
