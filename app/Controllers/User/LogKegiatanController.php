<?php

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Models\HolidayModel;
use App\Models\LogKegiatanHarian;
use App\Models\LogTugasTambahan;
use App\Models\SettingModel;
use App\Models\TargetKinerja;
use App\Models\User;
use App\Libraries\PenilaianKinerjaPolicy;

class LogKegiatanController extends BaseController
{
    public function index()
    {
        $logModel = new LogKegiatanHarian();
        $targetModel = new TargetKinerja();

        $userId = session()->get('id') ?? session()->get('user_id');
        $userModel = new User();
        $currentUser = $userModel->select('id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id')->find($userId);

        // Ambil parameter tanggal dari GET atau POST, validasi tanggal kalender strict, sinkronkan ke session
        $isValidDateYmd = static function (?string $val): bool {
            if (!is_string($val) || $val === '') {
                return false;
            }
            $dt = \DateTimeImmutable::createFromFormat('Y-m-d', $val);
            return $dt !== false && $dt->format('Y-m-d') === $val;
        };

        $reqTanggal = trim((string) ($this->request->getVar('tanggal') ?? ''));
        if ($isValidDateYmd($reqTanggal)) {
            session()->set('log_kegiatan_tanggal', $reqTanggal);
            $tanggalTerpilih = $reqTanggal;
        } else {
            $sessTanggal = trim((string) (session()->get('log_kegiatan_tanggal') ?? ''));
            if ($isValidDateYmd($sessTanggal)) {
                $tanggalTerpilih = $sessTanggal;
            } else {
                $tanggalTerpilih = date('Y-m-d');
            }

            // Jika pegawai berstatus mutasi/pensiun/nonaktif dan tanggal default melampaui tmt_selesai, arahkan ke tmt_selesai
            if (($currentUser['status_pegawai'] ?? 'aktif') !== 'aktif' && !empty($currentUser['tmt_selesai'])) {
                if ($tanggalTerpilih > $currentUser['tmt_selesai']) {
                    $tanggalTerpilih = $currentUser['tmt_selesai'];
                    session()->set('log_kegiatan_tanggal', $tanggalTerpilih);
                }
            }
        }
        
        $bulanTerpilih = (int) date('n', strtotime($tanggalTerpilih));
        $tahunTerpilih = (int) date('Y', strtotime($tanggalTerpilih));

        // Ambil daftar target yang sudah dibuat user pada bulan tersebut
        $allTargets = $targetModel->where('user_id', $userId)
                                  ->where('bulan', $bulanTerpilih)
                                  ->where('tahun', $tahunTerpilih)
                                  ->findAll();

        $atasanIdPeriode = $this->resolveEffectiveAtasanId($currentUser, (int)$bulanTerpilih, (int)$tahunTerpilih);
        $hasAtasan = ($atasanIdPeriode !== null);

        $targetStatus = 'disetujui';
        if (empty($allTargets)) {
            $targetStatus = 'belum_ada';
        } else if ($hasAtasan) {
            foreach ($allTargets as $t) {
                if ($t['status_approval'] !== 'disetujui') {
                    $targetStatus = 'belum_disetujui';
                    break;
                }
            }
        }

        // Pastikan dropdown target selalu memiliki daftar target valid
        $daftarTarget = [];
        foreach ($allTargets as $t) {
            if (!$hasAtasan || $t['status_approval'] === 'disetujui' || $targetStatus === 'disetujui') {
                $daftarTarget[] = $t;
            }
        }
        if (empty($daftarTarget) && !empty($allTargets)) {
            $daftarTarget = $allTargets;
        }

        // Ambil log kegiatan harian & tugas tambahan yang sudah diinput pada tanggal tersebut
        $rekapData = $logModel->getLogWithTarget($userId, $tanggalTerpilih);
        $logTambahanModel = new LogTugasTambahan();
        $rekapDataTambahan = $logTambahanModel->getLogByDate($userId, $tanggalTerpilih);

        // Hitung akumulasi realisasi bulanan per Target RHK dari tanggal lain di bulan yang sama
        // (tanggal terpilih dihitung secara live di sisi klien agar tidak terjadi penghitungan ganda)
        $startDateMonth = sprintf('%04d-%02d-01', $tahunTerpilih, $bulanTerpilih);
        $endDateMonth   = date('Y-m-t', strtotime($startDateMonth));

        $targetIdsMonth = [];
        foreach ($daftarTarget as $tRow) {
            $tid = (int) ($tRow['id'] ?? 0);
            if ($tid > 0) {
                $targetIdsMonth[$tid] = $tid;
            }
        }
        foreach ($rekapData as $rRow) {
            $tid = (int) ($rRow['target_id'] ?? 0);
            if ($tid > 0) {
                $targetIdsMonth[$tid] = $tid;
            }
        }

        $otherDatesAgg = [];
        if (!empty($targetIdsMonth)) {
            $aggRows = $logModel->select("target_id,
                    SUM(CASE WHEN status = 'terkirim' THEN COALESCE(jumlah_capaian, 0) ELSE 0 END) AS total_terkirim_lain,
                    SUM(CASE WHEN status = 'draft' THEN COALESCE(jumlah_capaian, 0) ELSE 0 END) AS total_draft_lain,
                    SUM(COALESCE(jumlah_capaian, 0)) AS total_lain")
                ->where('user_id', $userId)
                ->whereIn('target_id', array_values($targetIdsMonth))
                ->where('tanggal_kegiatan >=', $startDateMonth)
                ->where('tanggal_kegiatan <=', $endDateMonth)
                ->where('tanggal_kegiatan !=', $tanggalTerpilih)
                ->groupBy('target_id')
                ->findAll();

            foreach ($aggRows as $ar) {
                $tid = (int) $ar['target_id'];
                $otherDatesAgg[$tid] = [
                    'terkirim_lain' => round((float) ($ar['total_terkirim_lain'] ?? 0), 4),
                    'draft_lain'    => round((float) ($ar['total_draft_lain'] ?? 0), 4),
                    'total_lain'    => round((float) ($ar['total_lain'] ?? 0), 4),
                ];
            }
        }

        $targetProgressMap = [];
        foreach ($daftarTarget as $tRow) {
            $tid = (int) ($tRow['id'] ?? 0);
            if ($tid <= 0) {
                continue;
            }
            $agg = $otherDatesAgg[$tid] ?? ['terkirim_lain' => 0.0, 'draft_lain' => 0.0, 'total_lain' => 0.0];
            $targetProgressMap[$tid] = [
                'id'            => $tid,
                'target'        => round((float) ($tRow['target_bulanan'] ?? 0), 4),
                'satuan'        => (string) ($tRow['satuan'] ?? ''),
                'terkirim_lain' => $agg['terkirim_lain'],
                'draft_lain'    => $agg['draft_lain'],
                'base_lain'     => $agg['total_lain'],
            ];
        }
        foreach ($rekapData as $rRow) {
            $tid = (int) ($rRow['target_id'] ?? 0);
            if ($tid > 0 && !isset($targetProgressMap[$tid])) {
                $agg = $otherDatesAgg[$tid] ?? ['terkirim_lain' => 0.0, 'draft_lain' => 0.0, 'total_lain' => 0.0];
                $targetProgressMap[$tid] = [
                    'id'            => $tid,
                    'target'        => round((float) ($rRow['target_bulanan'] ?? 0), 4),
                    'satuan'        => (string) ($rRow['satuan'] ?? ''),
                    'terkirim_lain' => $agg['terkirim_lain'],
                    'draft_lain'    => $agg['draft_lain'],
                    'base_lain'     => $agg['total_lain'],
                ];
            }
        }

        $today = date('Y-m-d');
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $endOfMonth = date('Y-m-t', strtotime($today));
        $maxAllowedDate = ($endOfMonth > $tomorrow) ? $endOfMonth : $tomorrow;

        // Batasi tanggal maksimal jika pegawai berstatus mutasi/pensiun/nonaktif dengan tmt_selesai
        if (($currentUser['status_pegawai'] ?? 'aktif') !== 'aktif' && !empty($currentUser['tmt_selesai'])) {
            if ($maxAllowedDate > $currentUser['tmt_selesai']) {
                $maxAllowedDate = $currentUser['tmt_selesai'];
            }
        }

        $isFutureDate = ($tanggalTerpilih > $today);
        $isTomorrow = ($tanggalTerpilih === $tomorrow);

        $isLocked = false;
        $lockReason = '';
        $allowEditSubmittedLog = $this->isEditSubmittedLogAllowed();

        // Deteksi apakah ada data eksisting berstatus terkirim atau draf revisi (izin buka kunci atasan)
        $hasSubmittedLogs = false;
        $isRevision = false;
        if (!empty($rekapData) || !empty($rekapDataTambahan)) {
            foreach ($rekapData as $r) {
                if (isset($r['status']) && $r['status'] === 'terkirim') {
                    $hasSubmittedLogs = true;
                    break;
                }
            }
            if (!$hasSubmittedLogs) {
                foreach ($rekapDataTambahan as $rT) {
                    if (isset($rT['status']) && $rT['status'] === 'terkirim') {
                        $hasSubmittedLogs = true;
                        break;
                    }
                }
            }
            if (!$hasSubmittedLogs && $tanggalTerpilih <= $today) {
                $isRevision = true;
            }
        }

        // 1. Aturan Khusus: Tanggal di luar batas masa depan / melewati TMT DILARANG KERAS
        if ($tanggalTerpilih > $maxAllowedDate) {
            $isLocked = true;
            if (($currentUser['status_pegawai'] ?? 'aktif') !== 'aktif' && !empty($currentUser['tmt_selesai']) && $tanggalTerpilih > $currentUser['tmt_selesai']) {
                $lockReason = 'Batas pengisian laporan adalah sampai akhir masa penugasan Anda (' . date('d/m/Y', strtotime($currentUser['tmt_selesai'])) . ').';
            } else {
                $lockReason = 'Laporan kegiatan hanya dapat diisi untuk tanggal di bulan ini.';
            }
        } else {
            // 2. Cek pembatasan deadline masa lalu / bulan sebelumnya dari Pengaturan Sistem Admin
            $lockCheck = $this->checkDateLockStatus($tanggalTerpilih, $currentUser, $isFutureDate, $isRevision);
            if ($lockCheck['is_locked']) {
                $isLocked = true;
                $lockReason = $lockCheck['reason'];
            } elseif ($targetStatus !== 'disetujui') {
                // 3. Cek persetujuan target bulanan (pengguna harus sudah memiliki target yang disetujui)
                $isLocked = true;
                $lockReason = ($targetStatus === 'belum_ada') 
                    ? 'Target Kinerja Bulanan untuk bulan ini belum dibuat.' 
                    : 'Target Kinerja Bulanan untuk bulan ini belum disetujui atasan.';
            } elseif (!$allowEditSubmittedLog) {
                // 4. Cek apakah laporan pada tanggal terpilih sudah pernah dikirim ke atasan
                if (!empty($rekapData)) {
                    foreach ($rekapData as $row) {
                        if (isset($row['status']) && $row['status'] === 'terkirim') {
                            $isLocked = true;
                            $lockReason = 'Laporan tanggal ini sudah dikirim dan terkunci.';
                            break;
                        }
                    }
                }
                if (!$isLocked && !empty($rekapDataTambahan)) {
                    foreach ($rekapDataTambahan as $rowTmb) {
                        if (isset($rowTmb['status']) && $rowTmb['status'] === 'terkirim') {
                            $isLocked = true;
                            $lockReason = 'Laporan tugas tambahan tanggal ini sudah dikirim dan terkunci.';
                            break;
                        }
                    }
                }
            }
        }

        // DATA STATUS HARIAN UNTUK DOT DATEPICKER (Tahun Terpilih - SARGable Date Range Query)
        $holidayModel = new HolidayModel();
        $startDateYear = sprintf('%04d-01-01', $tahunTerpilih);
        $endDateYear   = sprintf('%04d-12-31', $tahunTerpilih);

        $holidays = $holidayModel->where('holiday_date >=', $startDateYear)
                                 ->where('holiday_date <=', $endDateYear)
                                 ->findAll();
        $holidayMap = [];
        foreach ($holidays as $h) {
            $holidayMap[$h['holiday_date']] = $h['holiday_name'];
        }

        // Ambil semua log kegiatan harian & tugas tambahan user pada tahun ini (memanfaatkan index idx_lkh_user_tgl & idx_ltt_user_tgl)
        $yearlyLogs = $logModel->select('tanggal_kegiatan, status')
                               ->where('user_id', $userId)
                               ->where('tanggal_kegiatan >=', $startDateYear)
                               ->where('tanggal_kegiatan <=', $endDateYear)
                               ->findAll();
        $yearlyLogsTambahan = $logTambahanModel->select('tanggal_kegiatan, status')
                                              ->where('user_id', $userId)
                                              ->where('tanggal_kegiatan >=', $startDateYear)
                                              ->where('tanggal_kegiatan <=', $endDateYear)
                                              ->findAll();

        $dateStatusMap = [];
        foreach (array_merge($yearlyLogs, $yearlyLogsTambahan) as $rowLog) {
            $d = $rowLog['tanggal_kegiatan'];
            if (!isset($dateStatusMap[$d])) {
                $dateStatusMap[$d] = ['has_draft' => false, 'has_sent' => false, 'count' => 0];
            }
            $dateStatusMap[$d]['count']++;
            if ($rowLog['status'] === 'draft') {
                $dateStatusMap[$d]['has_draft'] = true;
            } elseif ($rowLog['status'] === 'terkirim') {
                $dateStatusMap[$d]['has_sent'] = true;
            }
        }

        // Format map sederhana untuk Flatpickr JS: [ 'YYYY-MM-DD' => 'terkirim' | 'draft' ]
        $flatpickrDateStatus = [];
        foreach ($dateStatusMap as $dateStr => $info) {
            if ($info['has_draft']) {
                $flatpickrDateStatus[$dateStr] = 'draft';
            } elseif ($info['has_sent']) {
                $flatpickrDateStatus[$dateStr] = 'terkirim';
            }
        }

        // Daftar induk penugasan Tugas Tambahan Remunerasi aktif (hanya dimuat jika modul aktif)
        $daftarPenugasanRemunerasi = [];
        $linkedPenugasanRemunerasi = [];
        $isRemunTtEnabled = ((new SettingModel())->getValue('remun_tt_enabled', '0') === '1');
        if ($isRemunTtEnabled) {
            try {
                $dbConn = \Config\Database::connect();
                if ($dbConn->tableExists('tugas_tambahan_remunerasi')) {
                    $remunModel = new \App\Models\TugasTambahanRemunerasiModel();
                    $daftarPenugasanRemunerasi = $remunModel
                        ->select('id, kode_pengajuan, judul_kegiatan, nomor_surat_tugas, tanggal_mulai, tanggal_selesai, status_approval')
                        ->where('user_id', $userId)
                        ->where('status_approval', 'APPROVED')
                        ->where('tanggal_mulai <=', $tanggalTerpilih)
                        ->where('tanggal_selesai >=', $tanggalTerpilih)
                        ->orderBy('tanggal_mulai', 'DESC')
                        ->orderBy('id', 'DESC')
                        ->findAll();

                    // Pastikan label penugasan yang sudah tertaut pada baris historis tetap tersedia untuk tampilan baca-saja
                    $activeIds = array_flip(array_map(static fn($r) => (int) ($r['id'] ?? 0), $daftarPenugasanRemunerasi));
                    $missingLinkedIds = [];
                    foreach ($rekapDataTambahan as $rTmb) {
                        $lid = (int) ($rTmb['tugas_tambahan_remunerasi_id'] ?? 0);
                        if ($lid > 0 && !isset($activeIds[$lid])) {
                            $missingLinkedIds[] = $lid;
                        }
                    }
                    if (!empty($missingLinkedIds)) {
                        $linkedPenugasanRemunerasi = $remunModel
                            ->select('id, kode_pengajuan, judul_kegiatan, nomor_surat_tugas, tanggal_mulai, tanggal_selesai, status_approval')
                            ->where('user_id', $userId)
                            ->whereIn('id', array_values(array_unique($missingLinkedIds)))
                            ->whereNotIn('status_approval', ['DRAFT', 'REJECTED'])
                            ->findAll();
                    }
                }
            } catch (\Throwable $e) {
                $daftarPenugasanRemunerasi = [];
                $linkedPenugasanRemunerasi = [];
            }
        }

        $data = [
            'title'                       => 'Lapor Kegiatan Harian',
            'tanggal_terpilih'            => $tanggalTerpilih,
            'today'                       => $today,
            'tomorrow'                    => $tomorrow,
            'max_future_date'             => $maxAllowedDate,
            'is_future_date'              => $isFutureDate,
            'is_tomorrow'                 => $isTomorrow,
            'daftar_target'               => $daftarTarget,
            'target_progress_map'         => $targetProgressMap,
            'rekap_data'                  => $rekapData,
            'rekap_data_tambahan'         => $rekapDataTambahan,
            'daftar_penugasan_remunerasi' => $daftarPenugasanRemunerasi,
            'linked_penugasan_remunerasi' => $linkedPenugasanRemunerasi,
            'is_remun_tt_enabled'         => $isRemunTtEnabled,
            'is_locked'                   => $isLocked,
            'lock_reason'                 => $lockReason,
            'allow_edit_submitted_log'    => $allowEditSubmittedLog,
            'has_submitted_logs'          => $hasSubmittedLogs,
            'target_status'               => $targetStatus,
            'date_status_map'             => $flatpickrDateStatus,
            'holiday_map'                 => $holidayMap
        ];

        return view('user/log_kegiatan/index', $data);
    }

    public function store()
    {
        $userId = session()->get('id') ?? session()->get('user_id');
        $tanggal = trim((string) ($this->request->getPost('tanggal') ?? ''));
        $userModel = new User();
        $currentUser = $userModel->select('id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id')->find($userId);
        $isDirektur = ($currentUser && $currentUser['role'] === 'direktur');

        $isDraft = $this->request->isAJAX() || $this->request->getPost('action') === 'draft';
        $status = $isDraft ? 'draft' : 'terkirim';

        $logModel = new LogKegiatanHarian();
        $logTambahanModel = new LogTugasTambahan();
        $existingData = $logModel->getLogWithTarget($userId, $tanggal);
        $existingTambahanData = $logTambahanModel->getLogByDate($userId, $tanggal);
        $allowEditSubmittedLog = $this->isEditSubmittedLogAllowed();

        // Deteksi apakah ada data eksisting berstatus terkirim atau draf revisi (izin buka kunci atasan)
        $hasSubmittedLogs = false;
        $isRevision = false;
        if (!empty($existingData) || !empty($existingTambahanData)) {
            foreach ($existingData as $r) {
                if (isset($r['status']) && $r['status'] === 'terkirim') {
                    $hasSubmittedLogs = true;
                    break;
                }
            }
            if (!$hasSubmittedLogs) {
                foreach ($existingTambahanData as $rT) {
                    if (isset($rT['status']) && $rT['status'] === 'terkirim') {
                        $hasSubmittedLogs = true;
                        break;
                    }
                }
            }
            if (!$hasSubmittedLogs && $tanggal <= date('Y-m-d')) {
                $isRevision = true;
            }
        }

        // 1. Cek apakah tanggal kegiatan terkunci oleh kebijakan batas waktu sistem (Pengaturan Admin & Masa Depan)
        $lockCheck = $this->checkDateLockStatus($tanggal, $currentUser, $isDraft, $isRevision);
        if ($lockCheck['is_locked']) {
            $msg = 'Gagal menyimpan: ' . $lockCheck['reason'];
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        }

        $bulanTerpilih = date('n', strtotime($tanggal));
        $tahunTerpilih = date('Y', strtotime($tanggal));

        // Cek persetujuan target bulanan
        $targetModel = new TargetKinerja();
        $allTargets = $targetModel->where('user_id', $userId)
                                  ->where('bulan', $bulanTerpilih)
                                  ->where('tahun', $tahunTerpilih)
                                  ->findAll();

        $atasanIdPeriode = $this->resolveEffectiveAtasanId($currentUser, (int)$bulanTerpilih, (int)$tahunTerpilih);
        $hasAtasan = ($atasanIdPeriode !== null);

        if (empty($allTargets)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Target Kinerja Bulanan bulan ini belum dibuat.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Target Kinerja Bulanan bulan ini belum dibuat.');
        }

        if ($hasAtasan) {
            foreach ($allTargets as $t) {
                if ($t['status_approval'] !== 'disetujui') {
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => 'Target Kinerja Bulanan bulan ini belum disetujui atasan.', 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', 'Target Kinerja Bulanan bulan ini belum disetujui atasan.');
                }
            }
        }

        $normalizeLink = static function ($raw): ?string {
            $val = trim((string) ($raw ?? ''));
            if ($val === '' || $val === 'https://...' || $val === 'http://...') {
                return null;
            }
            if (!preg_match('/^https?:\/\//i', $val)) {
                $val = 'https://' . $val;
            }
            return $val;
        };

        $rawLogIds              = (array) ($this->request->getPost('log_id') ?? []);
        $target_id_arr          = (array) ($this->request->getPost('target_id') ?? []);
        $deskripsi_kegiatan_arr = (array) ($this->request->getPost('deskripsi_kegiatan') ?? []);
        $jumlah_capaian_arr     = (array) ($this->request->getPost('jumlah_capaian') ?? []);
        $link_bukti_arr         = (array) ($this->request->getPost('link_bukti') ?? []);

        $rawTambahanIds                  = (array) ($this->request->getPost('log_tambahan_id') ?? []);
        $remunLinkIdsArr                 = (array) ($this->request->getPost('tugas_tambahan_remunerasi_id') ?? []);
        $deskripsi_kegiatan_tambahan_arr = (array) ($this->request->getPost('deskripsi_kegiatan_tambahan') ?? []);
        $jumlah_capaian_tambahan_arr     = (array) ($this->request->getPost('jumlah_capaian_tambahan') ?? []);
        $satuan_tambahan_arr             = (array) ($this->request->getPost('satuan_tambahan') ?? []);
        $link_bukti_tambahan_arr         = (array) ($this->request->getPost('link_bukti_tambahan') ?? []);

        $pokokRowCount = max(
            count($rawLogIds),
            count($target_id_arr),
            count($deskripsi_kegiatan_arr),
            count($jumlah_capaian_arr),
            count($link_bukti_arr)
        );
        $hasPokokInput = false;
        for ($idx = 0; $idx < $pokokRowCount; $idx++) {
            $tIdCheck      = $target_id_arr[$idx] ?? '';
            $descCheck     = trim((string) ($deskripsi_kegiatan_arr[$idx] ?? ''));
            $capaianCheck  = trim((string) ($jumlah_capaian_arr[$idx] ?? ''));
            $linkCheck     = $normalizeLink($link_bukti_arr[$idx] ?? null);
            $hasExistingId = !empty($rawLogIds[$idx]) && (int) $rawLogIds[$idx] > 0;

            if ($tIdCheck !== '' || $descCheck !== '' || $capaianCheck !== '' || $linkCheck !== null || ($isDraft && $hasExistingId)) {
                $hasPokokInput = true;
                break;
            }
        }

        $tmbRowCount = max(
            count($rawTambahanIds),
            count($deskripsi_kegiatan_tambahan_arr),
            count($jumlah_capaian_tambahan_arr),
            count($satuan_tambahan_arr),
            count($link_bukti_tambahan_arr)
        );
        $hasTambahanInput = false;
        for ($idx = 0; $idx < $tmbRowCount; $idx++) {
            $descTmbCheck    = trim((string) ($deskripsi_kegiatan_tambahan_arr[$idx] ?? ''));
            $capaianTmbCheck = trim((string) ($jumlah_capaian_tambahan_arr[$idx] ?? ''));
            $satuanTmbCheck  = trim((string) ($satuan_tambahan_arr[$idx] ?? ''));
            $hasSatuanCheck  = ($satuanTmbCheck !== '' && $satuanTmbCheck !== 'Satuan');
            $linkTmbCheck    = $normalizeLink($link_bukti_tambahan_arr[$idx] ?? null);
            $hasExistingTmb  = !empty($rawTambahanIds[$idx]) && (int) $rawTambahanIds[$idx] > 0;

            if ($descTmbCheck !== '' || $capaianTmbCheck !== '' || $hasSatuanCheck || $linkTmbCheck !== null || ($isDraft && $hasExistingTmb)) {
                $hasTambahanInput = true;
                break;
            }
        }

        // Jika tidak ada input baru dan tidak ada data draf eksisting
        if (!$hasPokokInput && !$hasTambahanInput && empty($existingData) && empty($existingTambahanData)) {
            if ($isDraft) {
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON([
                        'success'          => true,
                        'empty_draft'      => true,
                        'message'          => 'Belum ada isian untuk disimpan.',
                        'new_ids'          => [],
                        'new_tambahan_ids' => [],
                        'csrf_hash'        => csrf_hash()
                    ]);
                }
                return redirect()->back()->with('success', 'Belum ada isian untuk disimpan.');
            }

            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success'   => false,
                    'message'   => 'Isi minimal 1 kegiatan pokok atau tugas tambahan.',
                    'csrf_hash' => csrf_hash()
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Isi minimal 1 kegiatan pokok atau tugas tambahan.');
        }

        // Pengecekan keamanan: Apakah laporan hari ini telah dikunci?
        if (!hasRole('admin') && !$allowEditSubmittedLog && $hasSubmittedLogs) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Laporan tanggal ini sudah dikunci.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Laporan tanggal ini sudah dikunci.');
        }

        // Laporan yang sudah terkirim tidak boleh diturunkan kembali menjadi draf melalui simpan sementara
        if ($hasSubmittedLogs && $isDraft) {
            $msg = 'Laporan yang sudah dikirim hanya dapat diperbarui melalui tombol Perbarui Laporan.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        }

        // Buat lookup status Tambahan eksisting (dan daftar terkunci jika mode ubah terkirim nonaktif)
        $lockedTambahanIds = [];
        $existingTambahanById = [];
        foreach ($existingTambahanData as $row) {
            $existingTambahanById[(int) $row['id']] = $row;
            if (!$allowEditSubmittedLog && !hasRole('admin') && isset($row['status']) && $row['status'] === 'terkirim') {
                $lockedTambahanIds[] = (int) $row['id'];
            }
        }

        // Untuk submit "Simpan & Kirim" jika tidak ada data baru (hanya mengupdate draf -> terkirim)
        if (!$isDraft && !$hasPokokInput && !$hasTambahanInput && (!empty($existingData) || !empty($existingTambahanData))) {
            // LKH-03: Validasi kelengkapan semua draf eksisting sebelum diubah statusnya menjadi terkirim
            foreach ($existingData as $rPokok) {
                $tIdVal = (int) ($rPokok['target_id'] ?? 0);
                $desc = trim((string)($rPokok['deskripsi_kegiatan'] ?? ''));
                $cVal = (float)($rPokok['jumlah_capaian'] ?? 0);
                $bukti = trim((string)($rPokok['link_bukti'] ?? ''));
                if ($tIdVal <= 0 || $desc === '' || $cVal <= 0 || $bukti === '' || !preg_match('#^https?://#i', $bukti)) {
                    $msg = 'Lengkapi target RHK, deskripsi, capaian (> 0), dan tautan bukti pada draf sebelum mengirim.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
            }

            foreach ($existingTambahanData as $rTmb) {
                $desc = trim((string)($rTmb['deskripsi_kegiatan'] ?? ''));
                $cVal = (float)($rTmb['jumlah_capaian'] ?? 0);
                $bukti = trim((string)($rTmb['link_bukti'] ?? ''));
                if ($desc === '' || $cVal <= 0 || $bukti === '' || !preg_match('#^https?://#i', $bukti)) {
                    $msg = 'Lengkapi deskripsi, capaian (> 0), dan tautan bukti pada draf sebelum mengirim.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
            }

            $db = \Config\Database::connect();
            $db->transStart();
            try {
                $logModel->where('user_id', $userId)
                         ->where('tanggal_kegiatan', $tanggal)
                         ->set(['status' => 'terkirim'])
                         ->update();

                $logTambahanModel = new LogTugasTambahan();
                $logTambahanModel->where('user_id', $userId)
                                 ->where('tanggal_kegiatan', $tanggal)
                                 ->set(['status' => 'terkirim'])
                                 ->update();

                $db->transComplete();
            } catch (\Throwable $e) {
                try { @$db->transRollback(); } catch (\Throwable $t) {}
                log_message('error', '[LogKegiatanController::store:draft_to_sent] ' . $e->getMessage() . ' | User: ' . $userId);
                return redirect()->back()->with('error', 'Gagal mengirim laporan harian.');
            }

            if ($db->transStatus() === false) {
                try { @$db->transRollback(); } catch (\Throwable $t) {}
                return redirect()->back()->with('error', 'Gagal mengirim laporan. Silakan coba lagi.');
            }
                     
            if ($atasanIdPeriode !== null) {
                try {
                    helper('notification');
                    send_notification(
                        $atasanIdPeriode,
                        'Laporan Harian Baru',
                        $currentUser['nama_lengkap'] . " mengirimkan Laporan Harian untuk tanggal $tanggal.",
                        site_url('penilaian-kinerja')
                    );
                } catch (\Throwable $e) {
                    log_message('error', '[LogKegiatanController::store:draft_to_sent:notification] ' . $e->getMessage() . ' | User: ' . $userId);
                }
            }
            
            return redirect()->to('/log-kegiatan')->with('success', 'Laporan kegiatan berhasil dikirim.');
        }

        $today = date('Y-m-d');
        $endOfMonth = date('Y-m-t', strtotime($today));
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $maxAllowedDate = ($endOfMonth > $tomorrow) ? $endOfMonth : $tomorrow;

        if ($tanggal > $maxAllowedDate) {
            $msg = 'Laporan kegiatan hanya dapat diisi untuk tanggal di bulan ini.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        } elseif ($tanggal > $today && !$isDraft) {
            $msg = 'Kegiatan tanggal mendatang hanya dapat disimpan sebagai draf.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        }

        // Fitur batas pelaporan masa lalu dihapus atas permintaan user


        // LKH-01: Validasi IDOR Kepemilikan Record Tugas Pokok
        $validTargetIds = array_map('intval', array_column($allTargets, 'id'));
        $cleanLogIds = array_values(array_unique(array_filter(array_map('intval', $rawLogIds), fn($v) => $v > 0)));
        $validExistingLogIds = [];
        if (!empty($cleanLogIds)) {
            $checkPokokRows = $logModel->whereIn('id', $cleanLogIds)->findAll();
            foreach ($checkPokokRows as $cRow) {
                if ((int)$cRow['user_id'] !== (int)$userId || $cRow['tanggal_kegiatan'] !== $tanggal) {
                    $msg = 'Akses ditolak. Data kegiatan tidak sesuai akun Anda.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                $validExistingLogIds[(int)$cRow['id']] = true;
            }
            foreach ($cleanLogIds as $cId) {
                if (!isset($validExistingLogIds[$cId])) {
                    $msg = 'Data kegiatan tidak ditemukan.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
            }
        }

        $dataToUpdate = [];
        $dataToInsert = [];
        $allPokokIds = []; // Semua ID tugas pokok (existing + baru) untuk sinkronisasi UI

        for ($index = 0; $index < $pokokRowCount; $index++) {
            $rawTargetVal   = $target_id_arr[$index] ?? '';
            $targetId       = ($rawTargetVal !== '' && $rawTargetVal !== null && (int) $rawTargetVal > 0) ? (int) $rawTargetVal : null;
            $deskripsiPokok = trim((string) ($deskripsi_kegiatan_arr[$index] ?? ''));
            $capaianStr     = trim((string) ($jumlah_capaian_arr[$index] ?? ''));
            $capaianValNum  = str_replace(',', '.', $capaianStr);
            $linkBukti      = $normalizeLink($link_bukti_arr[$index] ?? null);
            $candidateId    = !empty($rawLogIds[$index]) ? (int) $rawLogIds[$index] : 0;
            $isExistingRow  = ($candidateId > 0 && isset($validExistingLogIds[$candidateId]));

            $rowHasAnyInput = ($targetId !== null || $deskripsiPokok !== '' || $capaianStr !== '' || $linkBukti !== null);
            if (!$rowHasAnyInput && !$isExistingRow) {
                continue;
            }

            // Validasi IDOR Target RHK: pastikan target_id milik user jika sudah dipilih
            if ($targetId !== null && !in_array($targetId, $validTargetIds, true)) {
                $msg = 'Akses ditolak. Target tidak sesuai akun Anda.';
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                }
                return redirect()->back()->with('error', $msg);
            }

            // LKH-03 & LKH-04: Validasi target, deskripsi, capaian, dan link bukti saat Kirim Laporan
            if (!$isDraft) {
                if ($targetId === null) {
                    $msg = 'Target RHK kegiatan baris ' . ($index + 1) . ' wajib dipilih.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($deskripsiPokok === '') {
                    $msg = 'Deskripsi kegiatan baris ' . ($index + 1) . ' wajib diisi.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($capaianStr === '' || !is_numeric($capaianValNum) || !is_finite((float)$capaianValNum) || (float)$capaianValNum <= 0 || (float)$capaianValNum >= 1000000000000000) {
                    $msg = 'Jumlah capaian kegiatan baris ' . ($index + 1) . ' harus lebih dari 0 dan di bawah 1.000 triliun.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($linkBukti === null || !preg_match('/^https?:\/\/[a-z0-9]/i', $linkBukti)) {
                    $msg = 'Tautan bukti kegiatan baris ' . ($index + 1) . ' wajib diisi dengan benar.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                $capaianToSave = (float) $capaianValNum;
            } else {
                // Mode Draf: simpan apa adanya dalam kondisi parsial (target boleh kosong, capaian kosong tetap NULL)
                if ($capaianStr !== '' && is_numeric($capaianValNum) && is_finite((float)$capaianValNum) && (float)$capaianValNum >= 0 && (float)$capaianValNum < 1000000000000000) {
                    $capaianToSave = (float) $capaianValNum;
                } else {
                    $capaianToSave = null;
                }
            }

            $rowData = [
                'user_id'            => $userId,
                'target_id'          => $targetId,
                'tanggal_kegiatan'   => $tanggal,
                'deskripsi_kegiatan' => $deskripsiPokok,
                'jumlah_capaian'     => $capaianToSave,
                'link_bukti'         => $linkBukti,
                'status'             => $status
            ];

            if ($isExistingRow) {
                $rowData['id'] = $candidateId;
                $dataToUpdate[] = $rowData;
                $allPokokIds[$index] = $candidateId;
            } else {
                $dataToInsert[$index] = $rowData;
            }
        }

        // --- OLAP SIMULTAN UNTUK TUGAS TAMBAHAN ---
        $logTambahanModel = new LogTugasTambahan();

        // LKH-01: Validasi IDOR Kepemilikan Record Tugas Tambahan
        $cleanTambahanIds = array_values(array_unique(array_filter(array_map('intval', $rawTambahanIds), fn($v) => $v > 0)));
        $validExistingTambahanIds = [];
        if (!empty($cleanTambahanIds)) {
            $checkTmbRows = $logTambahanModel->whereIn('id', $cleanTambahanIds)->findAll();
            foreach ($checkTmbRows as $cTmb) {
                if ((int)$cTmb['user_id'] !== (int)$userId || $cTmb['tanggal_kegiatan'] !== $tanggal) {
                    $msg = 'Akses ditolak. Data tugas tambahan tidak sesuai akun Anda.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                $validExistingTambahanIds[(int)$cTmb['id']] = true;
            }
            foreach ($cleanTambahanIds as $cTmbId) {
                if (!isset($validExistingTambahanIds[$cTmbId])) {
                    $msg = 'Data tugas tambahan tidak ditemukan.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
            }
        }

        // Validasi IDOR & status tautan Induk Penugasan Remunerasi (hanya aktif saat remun_tt_enabled = 1)
        // - Pilihan baru hanya boleh dari pengajuan APPROVED dalam rentang tanggal kegiatan
        // - Baris eksisting yang sudah tertaut otomatis ke LOG_HARIAN tetap dipertahankan tautannya
        $isRemunTtEnabledStore = ((new SettingModel())->getValue('remun_tt_enabled', '0') === '1');
        $cleanRemunLinkIds = $isRemunTtEnabledStore
            ? array_values(array_unique(array_filter(array_map('intval', $remunLinkIdsArr), fn($v) => $v > 0)))
            : [];
        $existingLinkedRemunIds = [];
        foreach ($existingTambahanById as $exTmbRow) {
            $exRemunId = (int) ($exTmbRow['tugas_tambahan_remunerasi_id'] ?? 0);
            if ($exRemunId > 0) {
                $existingLinkedRemunIds[$exRemunId] = true;
            }
        }
        $validRemunLinkMap = [];
        $validPreservedLinkMap = [];
        if ($isRemunTtEnabledStore && !empty($cleanRemunLinkIds)) {
            $remunCheckRows = (new \App\Models\TugasTambahanRemunerasiModel())
                ->select('id, user_id, status_approval, tanggal_mulai, tanggal_selesai')
                ->where('user_id', (int) $userId)
                ->whereIn('id', $cleanRemunLinkIds)
                ->whereIn('status_approval', ['APPROVED', 'LOG_HARIAN'])
                ->findAll();
            foreach ($remunCheckRows as $rmRow) {
                $rmId = (int) $rmRow['id'];
                $rmStatus = (string) ($rmRow['status_approval'] ?? '');
                $inDateRange = ($rmRow['tanggal_mulai'] <= $tanggal && $rmRow['tanggal_selesai'] >= $tanggal);
                if ($rmStatus === 'APPROVED' && $inDateRange) {
                    $validRemunLinkMap[$rmId] = true;
                } elseif ($rmStatus === 'LOG_HARIAN' && isset($existingLinkedRemunIds[$rmId])) {
                    $validPreservedLinkMap[$rmId] = true;
                }
            }
        }

        $dataTambahanToUpdate = [];
        $dataTambahanToInsert = [];
        $allTambahanIds = []; // Semua ID tugas tambahan (existing + baru) untuk sinkronisasi UI

        for ($index = 0; $index < $tmbRowCount; $index++) {
            $cleanDescTmb   = trim((string) ($deskripsi_kegiatan_tambahan_arr[$index] ?? ''));
            $candidateTmbId = !empty($rawTambahanIds[$index]) ? (int) $rawTambahanIds[$index] : 0;
            $isExistingTmb  = ($candidateTmbId > 0 && isset($validExistingTambahanIds[$candidateTmbId]));
            $rawRemunLinkId = !empty($remunLinkIdsArr[$index]) ? (int) $remunLinkIdsArr[$index] : 0;
            $existingRowRemunId = $isExistingTmb
                ? (int) ($existingTambahanById[$candidateTmbId]['tugas_tambahan_remunerasi_id'] ?? 0)
                : 0;
            if ($isRemunTtEnabledStore) {
                if ($rawRemunLinkId > 0 && isset($validRemunLinkMap[$rawRemunLinkId])) {
                    $remunLinkId = $rawRemunLinkId;
                } elseif ($isExistingTmb && $rawRemunLinkId > 0 && $rawRemunLinkId === $existingRowRemunId && isset($validPreservedLinkMap[$rawRemunLinkId])) {
                    $remunLinkId = $rawRemunLinkId;
                } else {
                    $remunLinkId = null;
                }
            } else {
                $remunLinkId = $isExistingTmb ? ($existingTambahanById[$candidateTmbId]['tugas_tambahan_remunerasi_id'] ?? null) : null;
            }

            // Skip Tambahan yang sudah terkirim — tidak boleh diubah
            if ($candidateTmbId > 0 && in_array($candidateTmbId, $lockedTambahanIds, true)) {
                continue;
            }

            $capaianStrTmb    = trim((string) ($jumlah_capaian_tambahan_arr[$index] ?? ''));
            $capaianValNumTmb = str_replace(',', '.', $capaianStrTmb);
            $rawSatuanTmb     = trim((string) ($satuan_tambahan_arr[$index] ?? ''));
            $hasSatuanInput   = ($rawSatuanTmb !== '' && $rawSatuanTmb !== 'Satuan');
            $linkBuktiTmb     = $normalizeLink($link_bukti_tambahan_arr[$index] ?? null);

            $tmbHasAnyInput = ($cleanDescTmb !== '' || $capaianStrTmb !== '' || $hasSatuanInput || $linkBuktiTmb !== null);
            if (!$tmbHasAnyInput && !$isExistingTmb) {
                continue;
            }

            if (!$isDraft) {
                if ($cleanDescTmb === '') {
                    $msg = 'Deskripsi tugas tambahan baris ' . ($index + 1) . ' wajib diisi.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($capaianStrTmb === '' || !is_numeric($capaianValNumTmb) || !is_finite((float)$capaianValNumTmb) || (float)$capaianValNumTmb <= 0 || (float)$capaianValNumTmb >= 1000000000000000) {
                    $msg = 'Jumlah capaian tugas tambahan baris ' . ($index + 1) . ' harus lebih dari 0 dan di bawah 1.000 triliun.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($linkBuktiTmb === null || !preg_match('/^https?:\/\/[a-z0-9]/i', $linkBuktiTmb)) {
                    $msg = 'Tautan bukti tugas tambahan baris ' . ($index + 1) . ' wajib diisi dengan benar.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                $capaianSaveTmb = (float) $capaianValNumTmb;
                $satuanTmb      = $hasSatuanInput ? $rawSatuanTmb : 'Kegiatan';
            } else {
                if ($capaianStrTmb !== '' && is_numeric($capaianValNumTmb) && is_finite((float)$capaianValNumTmb) && (float)$capaianValNumTmb >= 0 && (float)$capaianValNumTmb < 1000000000000000) {
                    $capaianSaveTmb = (float) $capaianValNumTmb;
                } else {
                    $capaianSaveTmb = null;
                }
                $satuanTmb = $hasSatuanInput ? $rawSatuanTmb : null;
            }

            $rowTmbData = [
                'user_id'                      => $userId,
                'tugas_tambahan_remunerasi_id' => $remunLinkId,
                'tanggal_kegiatan'             => $tanggal,
                'deskripsi_kegiatan'           => $cleanDescTmb,
                'jumlah_capaian'               => $capaianSaveTmb,
                'satuan'                       => $satuanTmb,
                'link_bukti'                   => $linkBuktiTmb,
                'status'                       => $status,
                'status_approval'              => ($isDirektur ? 'disetujui' : 'menunggu_persetujuan')
            ];

            if ($isExistingTmb) {
                $oldTmb = $existingTambahanById[$candidateTmbId] ?? null;
                $isUnchangedSubmitted = $oldTmb !== null
                    && ($oldTmb['status'] ?? '') === 'terkirim'
                    && trim((string) ($oldTmb['deskripsi_kegiatan'] ?? '')) === $cleanDescTmb
                    && abs((float) ($oldTmb['jumlah_capaian'] ?? 0) - (float) ($capaianSaveTmb ?? 0)) < 0.00001
                    && trim((string) ($oldTmb['satuan'] ?? '')) === (string) ($satuanTmb ?? '')
                    && trim((string) ($oldTmb['link_bukti'] ?? '')) === (string) ($linkBuktiTmb ?? '');

                if ($isUnchangedSubmitted) {
                    $rowTmbData['status_approval']  = $oldTmb['status_approval'] ?? ($isDirektur ? 'disetujui' : 'menunggu_persetujuan');
                    $rowTmbData['nilai_capaian']    = $oldTmb['nilai_capaian'] ?? null;
                    $rowTmbData['status_penilaian'] = $oldTmb['status_penilaian'] ?? null;
                    $rowTmbData['penilai_id']       = $oldTmb['penilai_id'] ?? null;
                    $rowTmbData['penilaian_at']     = $oldTmb['penilaian_at'] ?? null;
                } else {
                    // Reset nilai capaian bila isi tugas tambahan yang sudah dinilai diubah
                    $rowTmbData['nilai_capaian']    = null;
                    $rowTmbData['status_penilaian'] = null;
                    $rowTmbData['penilai_id']       = null;
                    $rowTmbData['penilaian_at']     = null;
                }

                $rowTmbData['id'] = $candidateTmbId;
                $dataTambahanToUpdate[] = $rowTmbData;
                $allTambahanIds[$index] = $candidateTmbId; // Catat ID existing
            } else {
                $dataTambahanToInsert[$index] = $rowTmbData;
            }
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            if (!empty($dataToUpdate)) {
                $logModel->updateBatch($dataToUpdate, 'id');
            }
            if (!empty($dataToInsert)) {
                foreach ($dataToInsert as $origIndex => $insertRow) {
                    $logModel->insert($insertRow);
                    $newId = $logModel->getInsertID();
                    $allPokokIds[$origIndex] = $newId;
                }
            }

            if (!empty($dataTambahanToUpdate)) {
                $logTambahanModel->updateBatch($dataTambahanToUpdate, 'id');
            }
            if (!empty($dataTambahanToInsert)) {
                foreach ($dataTambahanToInsert as $origIndex => $insertRow) {
                    $logTambahanModel->insert($insertRow);
                    $newId = $logTambahanModel->getInsertID();
                    $allTambahanIds[$origIndex] = $newId; // Catat ID baru
                }
            }

            // Jika submit normal (Simpan & Kirim), ubah status semua log tanggal ini menjadi terkirim di dalam transaksi atomik
            if (!$isDraft) {
                $logModel->where('user_id', $userId)
                         ->where('tanggal_kegiatan', $tanggal)
                         ->set(['status' => 'terkirim'])
                         ->update();

                $logTambahanModel->where('user_id', $userId)
                                 ->where('tanggal_kegiatan', $tanggal)
                                 ->set(['status' => 'terkirim'])
                                 ->update();
            }

            $db->transComplete();
        } catch (\Throwable $e) {
            try { @$db->transRollback(); } catch (\Throwable $t) {}
            log_message('error', '[LogKegiatanController::store] ' . $e->getMessage() . ' | User: ' . $userId . ' | Tanggal: ' . $tanggal);
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan data. Silakan coba lagi.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Gagal menyimpan data. Silakan coba lagi.');
        }

        if ($db->transStatus() === false) {
            try { @$db->transRollback(); } catch (\Throwable $t) {}
            log_message('error', '[LogKegiatanController::store] transStatus false | User: ' . $userId . ' | Tanggal: ' . $tanggal);
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan data. Silakan coba lagi.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Gagal menyimpan data. Silakan coba lagi.');
        }

        // Kirim notifikasi ke atasan jika laporan resmi dikirim (bukan draf)
        if (!$isDraft && $atasanIdPeriode !== null) {
            try {
                helper('notification');
                $notifTitle = $hasSubmittedLogs ? 'Pembaruan Laporan Harian' : 'Laporan Harian Baru';
                $notifText  = $hasSubmittedLogs
                    ? $currentUser['nama_lengkap'] . " memperbarui Laporan Harian untuk tanggal $tanggal."
                    : $currentUser['nama_lengkap'] . " mengirimkan Laporan Harian untuk tanggal $tanggal.";
                send_notification(
                    $atasanIdPeriode,
                    $notifTitle,
                    $notifText,
                    site_url('penilaian-kinerja')
                );
            } catch (\Throwable $e) {
                log_message('error', '[LogKegiatanController::store:notification] ' . $e->getMessage() . ' | User: ' . $userId);
            }
        }

        if ($this->request->isAJAX()) {
            if (function_exists('log_audit')) {
                log_audit(
                    'DRAFT_LOG_HARIAN',
                    'log_kegiatan_harian',
                    $userId,
                    null,
                    [
                        'tanggal'         => $tanggal,
                        'jumlah_pokok'    => count($dataToUpdate) + count($dataToInsert),
                        'jumlah_tambahan' => count($dataTambahanToUpdate) + count($dataTambahanToInsert),
                        'mode'            => 'draft'
                    ]
                );
            }
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Draf kegiatan berhasil disimpan.',
                'new_ids' => $allPokokIds ?? [],
                'new_tambahan_ids' => $allTambahanIds ?? [],
                'csrf_hash' => csrf_hash()
            ]);
        }

        if (function_exists('log_audit')) {
            log_audit(
                $hasSubmittedLogs ? 'UPDATE_SUBMITTED_LOG_HARIAN' : 'SUBMIT_LOG_HARIAN',
                'log_kegiatan_harian',
                $userId,
                null,
                [
                    'tanggal'            => $tanggal,
                    'jumlah_pokok'       => count($dataToUpdate) + count($dataToInsert),
                    'jumlah_tambahan'    => count($dataTambahanToUpdate) + count($dataTambahanToInsert),
                    'mode'               => 'terkirim',
                    'is_edit_submitted'  => $hasSubmittedLogs
                ]
            );
        }

        $successMsg = $hasSubmittedLogs
            ? 'Perubahan laporan kegiatan berhasil disimpan.'
            : 'Laporan kegiatan berhasil dikirim.';

        return redirect()->to('/log-kegiatan?tanggal=' . urlencode($tanggal))
                         ->with('success', $successMsg);
    }
    
    public function hapus()
    {
        $id = $this->request->getPost('id');
        if ($id) {
            $logModel = new LogKegiatanHarian();
            $userId = session()->get('id') ?? session()->get('user_id');
            $row = $logModel->find($id);
            if ($row && ($row['user_id'] == $userId || hasRole('admin'))) {
                $userModel = new User();
                $currentUser = $userModel->select('id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id')->find($userId);
                $isRowDraft = isset($row['status']) && $row['status'] === 'draft';
                $isRevision = $isRowDraft && ($row['tanggal_kegiatan'] <= date('Y-m-d'));
                $lockCheck = $this->checkDateLockStatus($row['tanggal_kegiatan'], $currentUser, $isRowDraft, $isRevision);
                if ($lockCheck['is_locked']) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Laporan terkunci: ' . $lockCheck['reason'], 'csrf_hash' => csrf_hash()]);
                }
                if (!hasRole('admin') && !$this->isEditSubmittedLogAllowed() && isset($row['status']) && $row['status'] === 'terkirim') {
                    return $this->response->setJSON(['success' => false, 'message' => 'Laporan yang sudah terkirim tidak dapat dihapus.', 'csrf_hash' => csrf_hash()]);
                }
                $logModel->delete($id);
                if (function_exists('log_audit')) {
                    log_audit('DELETE_LOG_HARIAN', 'log_kegiatan_harian', $id, $row, null);
                }
                return $this->response->setJSON(['success' => true, 'csrf_hash' => csrf_hash()]);
            }
        }
        return $this->response->setJSON(['success' => false, 'message' => 'Gagal menghapus data.', 'csrf_hash' => csrf_hash()]);
    }

    public function storeTugasTambahan()
    {
        $userId = session()->get('id') ?? session()->get('user_id');
        $isDraft = $this->request->isAJAX() || $this->request->getPost('action') === 'draft';
        $status = $isDraft ? 'draft' : 'terkirim';

        $rules = [
            'tanggal' => 'required',
        ];
        if (!$isDraft) {
            $rules['deskripsi_kegiatan_tambahan.*'] = 'required';
        }

        if (!$this->validate($rules)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Form tugas tambahan belum lengkap atau tautan bukti belum benar.',
                    'csrf_hash' => csrf_hash()
                ]);
            }
            return redirect()->back()->withInput()->with('error', 'Form tugas tambahan belum lengkap atau tautan bukti belum benar.');
        }

        $logTambahanModel = new LogTugasTambahan();
        $logModel = new LogKegiatanHarian();
        $tanggal = trim((string) $this->request->getPost('tanggal'));
        $dtCheck = \DateTimeImmutable::createFromFormat('Y-m-d', $tanggal);
        if (!$dtCheck || $dtCheck->format('Y-m-d') !== $tanggal) {
            $msg = 'Format tanggal tidak valid.';
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        }
        $userModel = new User();
        $currentUser = $userModel->select('id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id')->find($userId);
        $isDirektur = ($currentUser && $currentUser['role'] === 'direktur');

        $existingPokok = $logModel->where('user_id', $userId)->where('tanggal_kegiatan', $tanggal)->findAll();
        $existingTambahan = $logTambahanModel->where('user_id', $userId)->where('tanggal_kegiatan', $tanggal)->findAll();

        // LKH-02: Pengecekan apakah laporan pada tanggal ini sudah dikirim/terkunci
        if (!hasRole('admin') && !$isDirektur && !$this->isEditSubmittedLogAllowed()) {
            $isAnySent = false;
            foreach ($existingPokok as $r) {
                if (isset($r['status']) && $r['status'] === 'terkirim') {
                    $isAnySent = true;
                    break;
                }
            }
            if (!$isAnySent) {
                foreach ($existingTambahan as $rTmb) {
                    if (isset($rTmb['status']) && $rTmb['status'] === 'terkirim') {
                        $isAnySent = true;
                        break;
                    }
                }
            }

            if ($isAnySent) {
                $msg = 'Laporan tanggal ini sudah dikirim dan terkunci.';
                if ($this->request->isAJAX()) {
                    return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                }
                return redirect()->back()->with('error', $msg);
            }
        }

        // Deteksi apakah ada data eksisting berstatus draf revisi (izin buka kunci atasan) pada tanggal lampau
        $isRevision = false;
        if (!empty($existingPokok) || !empty($existingTambahan)) {
            $hasSent = false;
            foreach ($existingPokok as $r) {
                if (isset($r['status']) && $r['status'] === 'terkirim') {
                    $hasSent = true;
                    break;
                }
            }
            if (!$hasSent) {
                foreach ($existingTambahan as $rT) {
                    if (isset($rT['status']) && $rT['status'] === 'terkirim') {
                        $hasSent = true;
                        break;
                    }
                }
            }
            if (!$hasSent && $tanggal <= date('Y-m-d')) {
                $isRevision = true;
            }
        }

        // Cek apakah tanggal kegiatan terkunci oleh kebijakan batas waktu sistem (Pengaturan Admin & Masa Depan)
        $lockCheck = $this->checkDateLockStatus($tanggal, $currentUser, $isDraft, $isRevision);
        if ($lockCheck['is_locked']) {
            $msg = 'Gagal menyimpan: ' . $lockCheck['reason'];
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', $msg);
        }

        $bulanTerpilih = date('n', strtotime($tanggal));
        $tahunTerpilih = date('Y', strtotime($tanggal));

        // Cek persetujuan target bulanan
        $targetModel = new TargetKinerja();
        $allTargets = $targetModel->where('user_id', $userId)
                                  ->where('bulan', $bulanTerpilih)
                                  ->where('tahun', $tahunTerpilih)
                                  ->findAll();

        $atasanIdPeriode = $this->resolveEffectiveAtasanId($currentUser, (int)$bulanTerpilih, (int)$tahunTerpilih);
        $hasAtasan = ($atasanIdPeriode !== null);

        if (empty($allTargets)) {
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Target Kinerja Bulanan bulan ini belum dibuat.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Target Kinerja Bulanan bulan ini belum dibuat.');
        }

        if ($hasAtasan) {
            foreach ($allTargets as $t) {
                if ($t['status_approval'] !== 'disetujui') {
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => 'Target Kinerja Bulanan bulan ini belum disetujui atasan.', 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', 'Target Kinerja Bulanan bulan ini belum disetujui atasan.');
                }
            }
        }

        $rawLogIds = (array) ($this->request->getPost('log_tambahan_id') ?? []);
        $deskripsi_kegiatan_arr = (array) ($this->request->getPost('deskripsi_kegiatan_tambahan') ?? []);
        $link_bukti_arr = (array) ($this->request->getPost('link_bukti_tambahan') ?? []);
        $jumlah_capaian_tambahan_arr = (array) ($this->request->getPost('jumlah_capaian_tambahan') ?? []);
        $satuan_tambahan_arr = (array) ($this->request->getPost('satuan_tambahan') ?? []);

        // LKH-01: Validasi IDOR Kepemilikan Record Tugas Tambahan
        $cleanTambahanIds = array_values(array_unique(array_filter(array_map('intval', $rawLogIds), fn($v) => $v > 0)));
        $validExistingTambahanIds = [];
        if (!empty($cleanTambahanIds)) {
            $checkTmbRows = $logTambahanModel->whereIn('id', $cleanTambahanIds)->findAll();
            foreach ($checkTmbRows as $cTmb) {
                if ((int)$cTmb['user_id'] !== (int)$userId || $cTmb['tanggal_kegiatan'] !== $tanggal) {
                    $msg = 'Akses ditolak. Data tugas tambahan tidak sesuai akun Anda.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                $validExistingTambahanIds[(int)$cTmb['id']] = true;
            }
            foreach ($cleanTambahanIds as $cTmbId) {
                if (!isset($validExistingTambahanIds[$cTmbId])) {
                    $msg = 'Data tugas tambahan tidak ditemukan.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
            }
        }

        $dataToUpdate = [];
        $dataToInsert = [];
        $tmbRowCount = max(
            count($rawLogIds),
            count($deskripsi_kegiatan_arr),
            count($link_bukti_arr),
            count($jumlah_capaian_tambahan_arr),
            count($satuan_tambahan_arr)
        );

        for ($index = 0; $index < $tmbRowCount; $index++) {
            $cleanDesc = trim((string) ($deskripsi_kegiatan_arr[$index] ?? ''));
            $capaianStrTmb = trim((string) ($jumlah_capaian_tambahan_arr[$index] ?? ''));
            $capaianValNumTmb = str_replace(',', '.', $capaianStrTmb);
            $rawSatuanTmb = trim((string) ($satuan_tambahan_arr[$index] ?? ''));
            $hasSatuanInput = ($rawSatuanTmb !== '' && $rawSatuanTmb !== 'Satuan');

            $linkBuktiTmb = !empty($link_bukti_arr[$index]) ? trim((string) $link_bukti_arr[$index]) : null;
            if ($linkBuktiTmb === 'https://...' || $linkBuktiTmb === 'http://...' || $linkBuktiTmb === '') {
                $linkBuktiTmb = null;
            } elseif ($linkBuktiTmb !== null && !preg_match('/^https?:\/\//i', $linkBuktiTmb)) {
                $linkBuktiTmb = 'https://' . $linkBuktiTmb;
            }

            $candidateId = !empty($rawLogIds[$index]) ? (int) $rawLogIds[$index] : 0;
            $isExistingRow = ($candidateId > 0 && isset($validExistingTambahanIds[$candidateId]));
            $hasAnyInput = ($cleanDesc !== '' || $capaianStrTmb !== '' || $hasSatuanInput || $linkBuktiTmb !== null);
            if (!$hasAnyInput && !$isExistingRow) {
                continue;
            }

            // LKH-03 & LKH-04: Validasi deskripsi, capaian, dan link bukti untuk tugas tambahan
            if (!$isDraft) {
                if ($cleanDesc === '') {
                    $msg = 'Deskripsi tugas tambahan baris ' . ($index + 1) . ' wajib diisi.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($capaianStrTmb === '' || !is_numeric($capaianValNumTmb) || !is_finite((float)$capaianValNumTmb) || (float)$capaianValNumTmb <= 0 || (float)$capaianValNumTmb >= 1000000000000000) {
                    $msg = 'Jumlah capaian tugas tambahan baris ' . ($index + 1) . ' harus lebih dari 0 dan di bawah 1.000 triliun.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                if ($linkBuktiTmb === null || !preg_match('/^https?:\/\/[a-z0-9]/i', $linkBuktiTmb)) {
                    $msg = 'Tautan bukti tugas tambahan baris ' . ($index + 1) . ' wajib diisi dengan benar.';
                    if ($this->request->isAJAX()) {
                        return $this->response->setJSON(['success' => false, 'message' => $msg, 'csrf_hash' => csrf_hash()]);
                    }
                    return redirect()->back()->with('error', $msg);
                }
                $capaianSaveTmb = (float) $capaianValNumTmb;
                $satuanTmb = $hasSatuanInput ? $rawSatuanTmb : 'Kegiatan';
            } else {
                if ($capaianStrTmb !== '' && is_numeric($capaianValNumTmb) && is_finite((float)$capaianValNumTmb) && (float)$capaianValNumTmb >= 0 && (float)$capaianValNumTmb < 1000000000000000) {
                    $capaianSaveTmb = (float) $capaianValNumTmb;
                } else {
                    $capaianSaveTmb = null;
                }
                $satuanTmb = $hasSatuanInput ? $rawSatuanTmb : null;
            }

            $rowData = [
                'user_id'            => $userId,
                'tanggal_kegiatan'   => $tanggal,
                'deskripsi_kegiatan' => $cleanDesc,
                'jumlah_capaian'     => $capaianSaveTmb,
                'satuan'             => $satuanTmb,
                'link_bukti'         => $linkBuktiTmb,
                'status'             => $status,
                'status_approval'    => ($isDirektur ? 'disetujui' : 'menunggu_persetujuan')
            ];

            if ($isExistingRow) {
                $rowData['id'] = $candidateId;
                $dataToUpdate[] = $rowData;
            } else {
                $dataToInsert[$index] = $rowData;
            }
        }

        $insertedIds = [];
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            if (!empty($dataToUpdate)) {
                $logTambahanModel->updateBatch($dataToUpdate, 'id');
            }
            if (!empty($dataToInsert)) {
                foreach ($dataToInsert as $origIndex => $insertRow) {
                    $logTambahanModel->insert($insertRow);
                    $insertedIds[$origIndex] = $logTambahanModel->getInsertID();
                }
            }

            $db->transComplete();
        } catch (\Throwable $e) {
            try { @$db->transRollback(); } catch (\Throwable $t) {}
            log_message('error', '[LogKegiatanController::storeTugasTambahan] ' . $e->getMessage());
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan data. Silakan coba lagi.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Gagal menyimpan data. Silakan coba lagi.');
        }

        if ($db->transStatus() === false) {
            try { @$db->transRollback(); } catch (\Throwable $t) {}
            if ($this->request->isAJAX()) {
                return $this->response->setJSON(['success' => false, 'message' => 'Gagal menyimpan data. Silakan coba lagi.', 'csrf_hash' => csrf_hash()]);
            }
            return redirect()->back()->with('error', 'Gagal menyimpan data. Silakan coba lagi.');
        }

        if (function_exists('log_audit')) {
            log_audit(
                $isDraft ? 'DRAFT_TUGAS_TAMBAHAN' : 'SUBMIT_TUGAS_TAMBAHAN',
                'log_tugas_tambahan',
                $userId,
                null,
                [
                    'tanggal'      => $tanggal,
                    'jumlah_tugas' => count($dataToUpdate) + count($dataToInsert),
                    'mode'         => $status
                ]
            );
        }

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success' => true,
                'message' => 'Draf tugas tambahan berhasil disimpan.',
                'new_ids' => $insertedIds,
                'csrf_hash' => csrf_hash()
            ]);
        }

        return redirect()->to('/log-kegiatan')->with('success', 'Tugas tambahan berhasil dikirim.');
    }

    public function hapusTugasTambahan()
    {
        $id = $this->request->getPost('id');
        if ($id) {
            $logTambahanModel = new LogTugasTambahan();
            $userId = session()->get('id') ?? session()->get('user_id');
            $row = $logTambahanModel->find($id);
            if ($row && ($row['user_id'] == $userId || hasRole('admin'))) {
                $userModel = new User();
                $currentUser = $userModel->select('id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id')->find($userId);
                $isRowDraft = isset($row['status']) && $row['status'] === 'draft';
                $isRevision = $isRowDraft && ($row['tanggal_kegiatan'] <= date('Y-m-d'));
                $lockCheck = $this->checkDateLockStatus($row['tanggal_kegiatan'], $currentUser, $isRowDraft, $isRevision);
                if ($lockCheck['is_locked']) {
                    return $this->response->setJSON(['success' => false, 'message' => 'Laporan terkunci: ' . $lockCheck['reason'], 'csrf_hash' => csrf_hash()]);
                }
                if (!hasRole('admin') && !$this->isEditSubmittedLogAllowed() && isset($row['status']) && $row['status'] === 'terkirim') {
                    return $this->response->setJSON(['success' => false, 'message' => 'Tugas tambahan yang sudah terkirim tidak dapat dihapus.', 'csrf_hash' => csrf_hash()]);
                }
                $logTambahanModel->delete($id);
                if (function_exists('log_audit')) {
                    log_audit('DELETE_TUGAS_TAMBAHAN', 'log_tugas_tambahan', $id, $row, null);
                }
                return $this->response->setJSON(['success' => true, 'csrf_hash' => csrf_hash()]);
            }
        }
        return $this->response->setJSON(['success' => false, 'message' => 'Gagal menghapus data tugas tambahan.', 'csrf_hash' => csrf_hash()]);
    }

    /**
     * [SUPERADMIN ONLY] Membuka kunci laporan harian staf yang sudah berstatus 'terkirim'
     * agar staf dapat merevisi laporannya. Setelah staf menyimpan ulang dengan
     * "Simpan & Kirim", laporan akan terkunci kembali otomatis ke status 'terkirim'.
     */
    public function bukaKunci()
    {
        $targetUserId = $this->request->getPost('target_user_id');
        $tanggal      = $this->request->getPost('tanggal');

        if (!$targetUserId || !$tanggal) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Parameter tidak lengkap.',
                'csrf_hash' => csrf_hash()
            ]);
        }

        helper(['notification']);
        $currentUserId = session()->get('id') ?? session()->get('user_id');
        $logModel        = new LogKegiatanHarian();
        $logTambahanModel = new LogTugasTambahan();
        $userModel       = new User();
        $selectUserCols  = 'id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id';

        $currentUser = $userModel->select($selectUserCols)->find($currentUserId);
        if (!$currentUser) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Sesi telah berakhir.',
                'csrf_hash' => csrf_hash()
            ]);
        }

        // Verifikasi staf yang akan dibuka kuncinya
        $targetUser = $userModel->select($selectUserCols)->find($targetUserId);
        if (!$targetUser) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Staf tidak ditemukan.',
                'csrf_hash' => csrf_hash()
            ]);
        }

        $revBulan = (int)date('n', strtotime($tanggal));
        $revTahun = (int)date('Y', strtotime($tanggal));

        // Otorisasi via PenilaianKinerjaPolicy: Admin, Direktur, Kepegawaian (Tugas Belajar), dan Atasan Langsung
        if (!PenilaianKinerjaPolicy::canOpenRevision($currentUser, $targetUser, $revBulan, $revTahun)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Akses ditolak. Izin revisi hanya untuk atasan langsung atau pimpinan.',
                'csrf_hash' => csrf_hash()
            ]);
        }

        // Ambil data lama untuk pengecekan & audit trail (baik tugas pokok maupun tugas tambahan)
        $existingData     = $logModel->where('user_id', $targetUserId)
                                     ->where('tanggal_kegiatan', $tanggal)
                                     ->findAll();
        $existingTambahan = $logTambahanModel->where('user_id', $targetUserId)
                                             ->where('tanggal_kegiatan', $tanggal)
                                             ->findAll();

        if (empty($existingData) && empty($existingTambahan)) {
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Tidak ada laporan pada tanggal ini.',
                'csrf_hash' => csrf_hash()
            ]);
        }


        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // Ubah status log_kegiatan_harian kembali menjadi 'draft'
            $logModel->where('user_id', $targetUserId)
                     ->where('tanggal_kegiatan', $tanggal)
                     ->set(['status' => 'draft'])
                     ->update();

            // Ubah status log_tugas_tambahan kembali menjadi 'draft' dan reset nilai capaiannya (RPK-07 & K-04)
            $logTambahanModel->where('user_id', $targetUserId)
                             ->where('tanggal_kegiatan', $tanggal)
                             ->set([
                                 'status'           => 'draft',
                                 'status_approval'  => 'menunggu_persetujuan',
                                 'nilai_capaian'    => null,
                                 'status_penilaian' => null
                             ])
                             ->update();

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success' => false,
                    'message' => 'Gagal memberikan izin revisi. Silakan coba lagi.',
                    'csrf_hash' => csrf_hash()
                ]);
            }

            $stafNama = $targetUser['nama'] ?? $targetUser['nama_lengkap'] ?? 'Staf';

            // Catat ke Audit Log dengan old values dan new values lengkap
            if (function_exists('log_audit')) {
                $oldValues = [
                    'tanggal'                    => $tanggal,
                    'status_pokok_sebelumnya'    => !empty($existingData) ? ($existingData[0]['status'] ?? 'terkirim') : null,
                    'status_tambahan_sebelumnya' => !empty($existingTambahan) ? ($existingTambahan[0]['status'] ?? 'terkirim') : null,
                    'jumlah_pokok'               => count($existingData),
                    'jumlah_tambahan'            => count($existingTambahan)
                ];
                $newValues = [
                    'tanggal'     => $tanggal,
                    'staf'        => $stafNama,
                    'status_baru' => 'draft',
                    'dibuka_oleh' => session()->get('nama') ?? session()->get('nama_lengkap')
                ];
                log_audit('UNLOCK_LAPORAN', 'log_kegiatan_harian', $targetUserId, $oldValues, $newValues);
            }

            // Kirim notifikasi ke staf bersangkutan
            if (function_exists('send_notification')) {
                try {
                    $tanggalFormatted = date('d M Y', strtotime($tanggal));
                    send_notification(
                        $targetUserId,
                        'Laporan Dibuka untuk Revisi',
                        "Laporan harian Anda untuk tanggal {$tanggalFormatted} telah dibuka kembali untuk direvisi. Silakan perbarui dan kirim ulang laporan Anda.",
                        site_url('log-kegiatan')
                    );
                } catch (\Throwable $e) {
                    log_message('error', '[LogKegiatanController::bukaKunci:notification] ' . $e->getMessage() . ' | TargetUser: ' . $targetUserId);
                }
            }

            return $this->response->setJSON([
                'success' => true,
                'message' => "Izin revisi laporan {$stafNama} tanggal " . date('d M Y', strtotime($tanggal)) . " berhasil dibuka.",
                'csrf_hash' => csrf_hash()
            ]);

        } catch (\Throwable $e) {
            try { @$db->transRollback(); } catch (\Throwable $t) {}
            log_message('error', '[LogKegiatanController::bukaKunci] ' . $e->getMessage() . ' | TargetUser: ' . $targetUserId . ' | Tanggal: ' . $tanggal);
            return $this->response->setJSON([
                'success' => false,
                'message' => 'Gagal memberikan izin revisi. Silakan coba lagi.',
                'csrf_hash' => csrf_hash()
            ]);
        }
    }

    /**
     * Membuka kunci laporan harian staf untuk banyak tanggal sekaligus (1 staf terpilih).
     */
    public function bukaKunciMassal()
    {
        $targetUserId = (int) $this->request->getPost('target_user_id');
        $rawTanggalList = $this->request->getPost('tanggal_list');

        if (is_string($rawTanggalList)) {
            $decoded = json_decode($rawTanggalList, true);
            $rawTanggalList = is_array($decoded) ? $decoded : explode(',', $rawTanggalList);
        }

        $tanggalList = [];
        if (is_array($rawTanggalList)) {
            foreach ($rawTanggalList as $tgl) {
                $tglClean = trim((string) $tgl);
                if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $tglClean) && strtotime($tglClean) !== false) {
                    $tanggalList[$tglClean] = $tglClean;
                }
            }
        }
        $tanggalList = array_values($tanggalList);
        sort($tanggalList);

        if ($targetUserId <= 0 || empty($tanggalList)) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Pilih minimal 1 tanggal laporan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        helper(['notification']);
        $currentUserId  = session()->get('id') ?? session()->get('user_id');
        $logModel       = new LogKegiatanHarian();
        $logTambahanModel = new LogTugasTambahan();
        $userModel      = new User();
        $selectUserCols = 'id, nama_lengkap, nip, username, role, unit, status_pegawai, tmt_selesai, dispensasi_lampau_sampai, atasan_id';

        $currentUser = $userModel->select($selectUserCols)->find($currentUserId);
        if (!$currentUser) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Sesi telah berakhir.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $targetUser = $userModel->select($selectUserCols)->find($targetUserId);
        if (!$targetUser) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Staf tidak ditemukan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        // Validasi otorisasi untuk setiap periode bulan/tahun dari tanggal yang dipilih
        $checkedPeriods = [];
        foreach ($tanggalList as $tgl) {
            $ts = strtotime($tgl);
            $revBulan = (int) date('n', $ts);
            $revTahun = (int) date('Y', $ts);
            $periodKey = $revTahun . '-' . $revBulan;
            if (!isset($checkedPeriods[$periodKey])) {
                if (!PenilaianKinerjaPolicy::canOpenRevision($currentUser, $targetUser, $revBulan, $revTahun)) {
                    return $this->response->setJSON([
                        'success'   => false,
                        'message'   => 'Akses ditolak. Izin revisi hanya untuk atasan langsung atau pimpinan.',
                        'csrf_hash' => csrf_hash(),
                    ]);
                }
                $checkedPeriods[$periodKey] = true;
            }
        }

        $existingData = $logModel->where('user_id', $targetUserId)
                                 ->whereIn('tanggal_kegiatan', $tanggalList)
                                 ->findAll();
        $existingTambahan = $logTambahanModel->where('user_id', $targetUserId)
                                             ->whereIn('tanggal_kegiatan', $tanggalList)
                                             ->findAll();

        $validDatesMap = [];
        foreach ($existingData as $row) {
            if (!empty($row['tanggal_kegiatan'])) {
                $validDatesMap[$row['tanggal_kegiatan']] = true;
            }
        }
        foreach ($existingTambahan as $row) {
            if (!empty($row['tanggal_kegiatan'])) {
                $validDatesMap[$row['tanggal_kegiatan']] = true;
            }
        }
        $validDates = array_keys($validDatesMap);
        sort($validDates);

        if (empty($validDates)) {
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Tidak ada laporan pada tanggal yang dipilih.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $db = \Config\Database::connect();
        $db->transStart();

        try {
            $logModel->where('user_id', $targetUserId)
                     ->whereIn('tanggal_kegiatan', $validDates)
                     ->set(['status' => 'draft'])
                     ->update();

            $logTambahanModel->where('user_id', $targetUserId)
                             ->whereIn('tanggal_kegiatan', $validDates)
                             ->set([
                                 'status'           => 'draft',
                                 'status_approval'  => 'menunggu_persetujuan',
                                 'nilai_capaian'    => null,
                                 'status_penilaian' => null,
                             ])
                             ->update();

            $db->transComplete();

            if ($db->transStatus() === false) {
                return $this->response->setJSON([
                    'success'   => false,
                    'message'   => 'Gagal memberikan izin revisi. Silakan coba lagi.',
                    'csrf_hash' => csrf_hash(),
                ]);
            }

            $stafNama = $targetUser['nama'] ?? $targetUser['nama_lengkap'] ?? 'Staf';
            $jumlahTanggal = count($validDates);

            if (function_exists('log_audit')) {
                $oldValues = [
                    'tanggal_list'    => $validDates,
                    'jumlah_tanggal'  => $jumlahTanggal,
                    'jumlah_pokok'    => count($existingData),
                    'jumlah_tambahan' => count($existingTambahan),
                ];
                $newValues = [
                    'tanggal_list'   => $validDates,
                    'jumlah_tanggal' => $jumlahTanggal,
                    'staf'           => $stafNama,
                    'status_baru'    => 'draft',
                    'dibuka_oleh'    => session()->get('nama') ?? session()->get('nama_lengkap'),
                ];
                log_audit('UNLOCK_LAPORAN', 'log_kegiatan_harian', $targetUserId, $oldValues, $newValues);
            }

            if (function_exists('send_notification')) {
                try {
                    $formattedDates = array_map(static fn($d) => date('d M Y', strtotime($d)), array_slice($validDates, 0, 5));
                    $ringkasTanggal = implode(', ', $formattedDates);
                    if ($jumlahTanggal > 5) {
                        $ringkasTanggal .= ' (+' . ($jumlahTanggal - 5) . ' tanggal lainnya)';
                    }
                    send_notification(
                        $targetUserId,
                        'Laporan Dibuka untuk Revisi',
                        "Laporan harian Anda untuk {$jumlahTanggal} tanggal ({$ringkasTanggal}) telah dibuka kembali untuk direvisi. Silakan perbarui dan kirim ulang laporan Anda.",
                        site_url('log-kegiatan')
                    );
                } catch (\Throwable $e) {
                    log_message('error', '[LogKegiatanController::bukaKunciMassal:notification] ' . $e->getMessage() . ' | TargetUser: ' . $targetUserId);
                }
            }

            return $this->response->setJSON([
                'success'   => true,
                'message'   => "Izin revisi {$jumlahTanggal} tanggal laporan {$stafNama} berhasil dibuka.",
                'csrf_hash' => csrf_hash(),
            ]);
        } catch (\Throwable $e) {
            try { @$db->transRollback(); } catch (\Throwable $t) {}
            log_message('error', '[LogKegiatanController::bukaKunciMassal] ' . $e->getMessage() . ' | TargetUser: ' . $targetUserId);
            return $this->response->setJSON([
                'success'   => false,
                'message'   => 'Gagal memberikan izin revisi. Silakan coba lagi.',
                'csrf_hash' => csrf_hash(),
            ]);
        }
    }

    /**
     * Helper untuk mengecek apakah tanggal kegiatan terkunci oleh kebijakan batas waktu sistem
     * @return array ['is_locked' => bool, 'reason' => string]
     */
    private function checkDateLockStatus(string $tanggal, ?array $currentUser = null, bool $isDraft = false, bool $isRevision = false): array
    {
        $today = date('Y-m-d');
        $endOfMonth = date('Y-m-t', strtotime($today));
        $tomorrow = date('Y-m-d', strtotime('+1 day'));
        $maxAllowedDate = ($endOfMonth > $tomorrow) ? $endOfMonth : $tomorrow;

        $userStatus = $currentUser['status_pegawai'] ?? 'aktif';
        $hasDispensasi = !empty($currentUser['dispensasi_lampau_sampai']) && $currentUser['dispensasi_lampau_sampai'] >= $today;

        // 0. Cek Status Pegawai (Mutasi Keluar, Pensiun, Nonaktif) & Batas Akhir Penugasan (TMT)
        if ($userStatus !== 'aktif') {
            if (!empty($currentUser['tmt_selesai'])) {
                if ($tanggal > $currentUser['tmt_selesai']) {
                    $tglTmt = date('d/m/Y', strtotime($currentUser['tmt_selesai']));
                    return [
                        'is_locked' => true,
                        'reason'    => "Tanggal kegiatan melebihi batas akhir penugasan Anda ({$tglTmt})."
                    ];
                }
            } elseif (!$hasDispensasi) {
                return [
                    'is_locked' => true,
                    'reason'    => 'Akun dalam status arsip kepegawaian. Tidak dapat menambah atau mengubah laporan kegiatan.'
                ];
            }
        }

        // Sesuaikan batas maksimal jika akun memiliki tmt_selesai
        if ($userStatus !== 'aktif' && !empty($currentUser['tmt_selesai'])) {
            if ($maxAllowedDate > $currentUser['tmt_selesai']) {
                $maxAllowedDate = $currentUser['tmt_selesai'];
            }
        }

        // 1. Tanggal kegiatan melebihi batas DILARANG KERAS
        if ($tanggal > $maxAllowedDate) {
            $lockMsg = ($userStatus !== 'aktif' && !empty($currentUser['tmt_selesai']))
                ? 'Batas pengisian laporan adalah sampai akhir masa penugasan Anda (' . date('d/m/Y', strtotime($currentUser['tmt_selesai'])) . ').'
                : 'Laporan kegiatan hanya dapat diisi untuk tanggal di bulan ini.';
            return [
                'is_locked' => true,
                'reason'    => $lockMsg
            ];
        }

        // 2. Tanggal di masa depan (tanggal > today) HANYA boleh disimpan sebagai draf, TIDAK boleh dikirim resmi
        if ($tanggal > $today && !$isDraft) {
            return [
                'is_locked' => true,
                'reason'    => 'Kegiatan tanggal mendatang hanya dapat disimpan sebagai draf.'
            ];
        }

        // Jika laporan merupakan revisi yang telah diizinkan, memiliki dispensasi lampau aktif,
        // ATAU pegawai mutasi/pensiun yang mengisi kegiatan dalam masa aktif penugasannya (tanggal <= tmt_selesai)
        $isWithinTmtPenugasan = ($userStatus !== 'aktif' && !empty($currentUser['tmt_selesai']) && $tanggal <= $currentUser['tmt_selesai']);
        if ($isRevision || $hasDispensasi || $isWithinTmtPenugasan) {
            return ['is_locked' => false, 'reason' => ''];
        }

        $settingModel = new SettingModel();

        // 3. Kunci Pengisian Bulan Lalu (End-of-Month Cutoff Deadline) dari Pengaturan Sistem Admin
        $isMonthlyDeadlineActive = $settingModel->getValue('enable_monthly_log_deadline', '1') === '1';
        if ($isMonthlyDeadlineActive) {
            $toleransiDays = (int) $settingModel->getValue('toleransi_hari_bulan_lalu', 0);
            $lastDayOfMonth = date('Y-m-t', strtotime($tanggal));
            $deadlineDate = date('Y-m-d', strtotime("$lastDayOfMonth + {$toleransiDays} days"));

            if ($today > $deadlineDate) {
                $bulanIndo = ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'];
                $mIndex = (int) date('n', strtotime($tanggal)) - 1;
                $tahunKegiatan = date('Y', strtotime($tanggal));
                $namaBulan = ($bulanIndo[$mIndex] ?? '') . " {$tahunKegiatan}";
                $tglBatasIndo = date('d', strtotime($deadlineDate)) . ' ' . ($bulanIndo[(int)date('n', strtotime($deadlineDate)) - 1] ?? '') . ' ' . date('Y', strtotime($deadlineDate));

                return [
                    'is_locked' => true,
                    'reason'    => "Pengisian laporan periode {$namaBulan} telah ditutup sejak {$tglBatasIndo}."
                ];
            }
        }

        // 4. Toleransi Harian Berjalan (Rolling Daily Limit) dari Pengaturan Sistem Admin
        $isDailyDeadlineActive = $settingModel->getValue('enable_log_deadline', '0') === '1';
        if ($isDailyDeadlineActive) {
            $batasLogDays = (int) $settingModel->getValue('batas_input_log', 3);
            $diffDays = (int) floor((strtotime($today) - strtotime($tanggal)) / 86400);
            if ($diffDays > $batasLogDays) {
                return [
                    'is_locked' => true,
                    'reason'    => "Batas pengisian laporan adalah maksimal {$batasLogDays} hari dari tanggal kegiatan."
                ];
            }
        }

        return ['is_locked' => false, 'reason' => ''];
    }

    /**
     * Cek kebijakan sistem apakah pegawai diizinkan mengubah laporan kegiatan
     * yang sudah dikirim ke atasan langsung.
     */
    private function isEditSubmittedLogAllowed(): bool
    {
        return (new SettingModel())->getValue('enable_edit_submitted_log', '0') === '1';
    }

    /**
     * Resolusi ID atasan langsung efektif pada periode bulan & tahun tertentu
     * (mengutamakan riwayat_atasan, fallback ke users.atasan_id; null untuk Direktur).
     */
    private function resolveEffectiveAtasanId(?array $user, int $bulan, int $tahun): ?int
    {
        if (!$user || strtolower((string) ($user['role'] ?? '')) === 'direktur') {
            return null;
        }

        $resolved = PenilaianKinerjaPolicy::resolveAtasanId($user, $bulan, $tahun);
        return !empty($resolved) ? (int) $resolved : null;
    }
}
