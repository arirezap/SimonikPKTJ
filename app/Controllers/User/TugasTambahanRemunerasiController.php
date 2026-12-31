<?php

namespace App\Controllers\User;

use App\Controllers\BaseController;
use App\Libraries\Remunerasi\TugasTambahanRemunerasiPolicy;
use App\Libraries\Remunerasi\TugasTambahanRemunerasiService;
use App\Models\LogTugasTambahan;
use App\Models\RefBobotTugasTambahanModel;
use App\Models\RemunerasiCutoffPeriodeModel;
use App\Models\TugasTambahanApprovalLogModel;
use App\Models\TugasTambahanRemunerasiModel;
use App\Models\UnitKerja;
use App\Models\User;
use Config\Services;

class TugasTambahanRemunerasiController extends BaseController
{
    private TugasTambahanRemunerasiService $service;

    public function __construct()
    {
        $this->service = Services::tugasTambahanRemunerasi();
    }

    private function getCurrentEmployee(): ?array
    {
        $userId = (int) (session()->get('id') ?? session()->get('user_id') ?? 0);
        if ($userId <= 0) {
            return null;
        }

        return (new User())
            ->select('id, nama_lengkap, nip, username, role, unit, unit_id, jabatan, status_pegawai, atasan_id')
            ->find($userId);
    }

    private function checkModuleReady(array $currentUser): bool
    {
        $cfg = $this->service->getConfig();
        return !empty($cfg['enabled']);
    }

    private function redirectModuleDisabled(bool $isJson = false)
    {
        $msg = hasRole('admin')
            ? 'Fitur Tugas Tambahan Remunerasi masih nonaktif. Aktifkan di Pengaturan Sistem untuk mulai menggunakan.'
            : 'Modul Tugas Tambahan Remunerasi belum diaktifkan.';

        if ($isJson) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'   => false,
                'message'   => $msg,
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return redirect()->to(hasRole('admin') ? 'settings' : 'dashboard')->with('error', $msg);
    }

    public function index()
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }

        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $this->service->expireOverdueRevisions();
        $this->service->maybeTriggerLazyH2Reminders();

        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $bulanRaw = strtolower(trim((string) ($this->request->getGet('bulan') ?? date('n'))));
        $isAllMonths = ($bulanRaw === 'all' || $bulanRaw === '0');
        $bulan = $isAllMonths ? null : (int) $bulanRaw;

        if ($tahun < 2024 || $tahun > 2099) {
            $tahun = (int) date('Y');
        }
        if (!$isAllMonths && ($bulan < 1 || $bulan > 12)) {
            $bulan = (int) date('n');
        }

        $statusFilterRaw = strtoupper(trim((string) ($this->request->getGet('status') ?? 'ALL')));
        $allowedStatusFilters = ['ALL', 'APPROVED', 'DIPROSES', 'RETURNED', 'DRAFT', 'LOG_HARIAN', 'REJECTED'];
        $statusFilter = in_array($statusFilterRaw, $allowedStatusFilters, true) ? $statusFilterRaw : 'ALL';

        $userId = (int) $currentUser['id'];
        $pengajuanModel = new TugasTambahanRemunerasiModel();
        $allPeriodeItems = $pengajuanModel->getByUserPeriode($userId, $tahun, $bulan, null);
        $items = ($statusFilter === 'ALL')
            ? $allPeriodeItems
            : $pengajuanModel->getByUserPeriode($userId, $tahun, $bulan, $statusFilter);

        // Hitung jumlah catatan harian tertaut di log_tugas_tambahan untuk tiap induk penugasan
        $logCountMap = [];
        if (!empty($items)) {
            $ids = array_map(static fn (array $r): int => (int) $r['id'], $items);
            $counts = (new LogTugasTambahan())
                ->select('tugas_tambahan_remunerasi_id, COUNT(id) AS jml')
                ->where('user_id', $userId)
                ->whereIn('tugas_tambahan_remunerasi_id', $ids)
                ->groupBy('tugas_tambahan_remunerasi_id')
                ->findAll();
            foreach ($counts as $c) {
                $logCountMap[(int) $c['tugas_tambahan_remunerasi_id']] = (int) $c['jml'];
            }
        }

        $cfg = $this->service->getConfig();
        $summary = [
            'total_pengajuan'  => count($allPeriodeItems),
            'disetujui'        => 0,
            'diproses'         => 0,
            'perlu_revisi'     => 0,
            'draf'             => 0,
            'bobot_bruto'      => 0.00,
            'bobot_dibayar'    => 0.00,
        ];

        // Ringkasan KPI selalu dihitung dari seluruh pengajuan periode agar tidak menyesatkan saat filter status aktif
        foreach ($allPeriodeItems as $sItem) {
            $st = (string) ($sItem['status_approval'] ?? '');
            if ($st === 'APPROVED' && ($sItem['klasifikasi'] ?? '') === 'JENIS_3') {
                $summary['disetujui']++;
                $summary['bobot_bruto'] = round($summary['bobot_bruto'] + (float) ($sItem['bobot_final'] ?? 0), 2);
            } elseif (in_array($st, ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN'], true)) {
                $summary['diproses']++;
            } elseif ($st === 'RETURNED') {
                $summary['perlu_revisi']++;
            } elseif ($st === 'DRAFT') {
                $summary['draf']++;
            }
        }

        foreach ($items as &$item) {
            $id = (int) $item['id'];
            $item['log_harian_count'] = $logCountMap[$id] ?? 0;
        }
        unset($item);

        $summary['bobot_dibayar'] = (!$isAllMonths && $cfg['max_bobot_bulanan'] > 0.0)
            ? round(min($cfg['max_bobot_bulanan'], $summary['bobot_bruto']), 2)
            : $summary['bobot_bruto'];

        // Referensi form
        $unitModel = new UnitKerja();
        $units = $unitModel
            ->select('id, nama_unit, parent_unit, kepala_unit_id, is_unit_ketarunaan')
            ->where('(parent_unit IS NULL OR parent_unit != "pimpinan")', null, false)
            ->orderBy('nama_unit', 'ASC')
            ->findAll();
        $unitKetarunaan = $unitModel->getUnitKetarunaan();

        $bobotLevels = (new RefBobotTugasTambahanModel())->getActiveLevels();
        $bulanRef = $isAllMonths ? (int) date('n') : (int) $bulan;
        $penugasanPeriode = (new User())->getPenugasanPeriode($userId, $bulanRef, $tahun);
        $unitAsalId = !empty($penugasanPeriode['unit_id'])
            ? (int) $penugasanPeriode['unit_id']
            : (!empty($currentUser['unit_id']) ? (int) $currentUser['unit_id'] : 0);

        $cutoffModel = new RemunerasiCutoffPeriodeModel();
        $isPeriodeDitutup = $isAllMonths
            ? $cutoffModel->isPeriodeDitutup((int) date('Y'), (int) date('n'))
            : $cutoffModel->isPeriodeDitutup($tahun, (int) $bulan);
        $effectiveCutoff  = $this->service->getEffectiveCutoff($isAllMonths ? (int) date('Y') : $tahun, $bulanRef);

        // Hitung jumlah antrean persetujuan aktif untuk tombol pintas Approver
        $queue = $this->service->getApprovalQueue($currentUser);
        $pendingApprovalCount = count($queue['stage_1']) + count($queue['stage_2']);
        $hasDirectStaf = !empty((new User())->getStaf($userId, date('Y-m-d')));
        $canOpenApprovalPage = $pendingApprovalCount > 0
            || $hasDirectStaf
            || hasAnyRole(['admin', 'direktur', 'manajemen', 'kabag', 'kabag_aak', 'kabag_kuk', 'katim', 'kanit', 'kapokja'])
            || ((new UnitKerja())->groupStart()->where('kepala_unit_id', $userId)->orWhere('koordinator_approver_id', $userId)->groupEnd()->countAllResults() > 0);

        $data = [
            'title'                => 'Tugas Tambahan Remunerasi',
            'currentUser'          => $currentUser,
            'tahun'                => $tahun,
            'bulan'                => $isAllMonths ? 'all' : $bulan,
            'isAllMonths'          => $isAllMonths,
            'statusFilter'         => $statusFilter,
            'items'                => $items,
            'summary'              => $summary,
            'config'               => $cfg,
            'units'                => $units,
            'unitKetarunaan'       => $unitKetarunaan,
            'unitAsalId'           => $unitAsalId,
            'bobotLevels'          => $bobotLevels,
            'isPeriodeDitutup'     => $isPeriodeDitutup,
            'effectiveCutoff'      => $effectiveCutoff->format('Y-m-d H:i:s'),
            'pendingApprovalCount' => $pendingApprovalCount,
            'canOpenApprovalPage'  => $canOpenApprovalPage,
        ];

        return view('user/tugas_tambahan_remunerasi/index', $data);
    }

    public function simpan()
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses.');
        }

        if (!$this->checkModuleReady($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Modul Tugas Tambahan Remunerasi belum diaktifkan.');
        }

        $action = strtolower(trim((string) ($this->request->getPost('action') ?? 'submit')));
        $isDraft = ($action === 'draft');
        $pengajuanIdRaw = $this->request->getPost('pengajuan_id');
        $pengajuanId = (!empty($pengajuanIdRaw) && is_numeric($pengajuanIdRaw)) ? (int) $pengajuanIdRaw : null;

        $input = [
            'tanggal_mulai'       => $this->request->getPost('tanggal_mulai'),
            'tanggal_selesai'     => $this->request->getPost('tanggal_selesai'),
            'judul_kegiatan'      => $this->request->getPost('judul_kegiatan'),
            'uraian_kegiatan'     => $this->request->getPost('uraian_kegiatan'),
            'kategori_penugasan'  => $this->request->getPost('kategori_penugasan'),
            'unit_tujuan_id'      => $this->request->getPost('unit_tujuan_id'),
            'nomor_surat_tugas'   => $this->request->getPost('nomor_surat_tugas'),
            'tanggal_surat_tugas' => $this->request->getPost('tanggal_surat_tugas'),
            'is_luar_tupoksi'     => $this->request->getPost('is_luar_tupoksi'),
            'is_perjadin'         => $this->request->getPost('is_perjadin'),
            'is_reward_lain'      => $this->request->getPost('is_reward_lain'),
            'kode_level_bobot'    => $this->request->getPost('kode_level_bobot'),
            'bukti_dasar_url'     => $this->request->getPost('bukti_dasar_url'),
            'bukti_output_url'    => $this->request->getPost('bukti_output_url'),
            'sync_log_harian'     => $this->request->getPost('sync_log_harian'),
        ];

        $result = $this->service->saveDraftOrSubmit($currentUser, $input, $isDraft, $pengajuanId);

        $redirectTahun = (int) ($this->request->getPost('filter_tahun') ?? date('Y'));
        $redirectBulan = (int) ($this->request->getPost('filter_bulan') ?? date('n'));
        if (!empty($result['data']['periode_tahun'])) {
            $redirectTahun = (int) $result['data']['periode_tahun'];
            $redirectBulan = (int) $result['data']['periode_bulan'];
        }

        if (!$result['success']) {
            return redirect()->to("tugas-tambahan-remunerasi?tahun={$redirectTahun}&bulan={$redirectBulan}")
                ->withInput()
                ->with('error', $result['message']);
        }

        return redirect()->to("tugas-tambahan-remunerasi?tahun={$redirectTahun}&bulan={$redirectBulan}")
            ->with('success', $result['message']);
    }

    public function detail($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Akses ditolak.',
            ]);
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled(true);
        }

        $this->service->expireOverdueRevisions();
        $this->service->maybeTriggerLazyH2Reminders();

        $pengajuanId = (int) $id;
        $pengajuan = (new TugasTambahanRemunerasiModel())
            ->select(
                'tugas_tambahan_remunerasi.*, '
                . 'u.nama_lengkap AS nama_pegawai, u.nip AS nip_pegawai, u.unit AS unit_asal_nama, '
                . 'uk_tujuan.nama_unit AS nama_unit_tujuan, '
                . 'rb.nama_level, rb.kategori_peran, '
                . 'u_a1.nama_lengkap AS nama_approver_1, '
                . 'u_a2.nama_lengkap AS nama_approver_2'
            )
            ->join('users AS u', 'u.id = tugas_tambahan_remunerasi.user_id', 'inner')
            ->join('unit_kerja AS uk_tujuan', 'uk_tujuan.id = tugas_tambahan_remunerasi.unit_tujuan_id', 'left')
            ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = tugas_tambahan_remunerasi.kode_level_bobot', 'left')
            ->join('users AS u_a1', 'u_a1.id = COALESCE(tugas_tambahan_remunerasi.approved_1_by, tugas_tambahan_remunerasi.approver_1_id)', 'left', false)
            ->join('users AS u_a2', 'u_a2.id = COALESCE(tugas_tambahan_remunerasi.approved_2_by, tugas_tambahan_remunerasi.approver_2_id)', 'left', false)
            ->find($pengajuanId);

        if (!$pengajuan) {
            return $this->response->setStatusCode(404)->setJSON([
                'success' => false,
                'message' => 'Pengajuan tidak ditemukan.',
            ]);
        }

        $unitTujuan = (new UnitKerja())->find((int) $pengajuan['unit_tujuan_id']);
        if (!TugasTambahanRemunerasiPolicy::canViewPengajuan($currentUser, $pengajuan, $unitTujuan)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success' => false,
                'message' => 'Anda tidak berwenang melihat data ini.',
            ]);
        }

        // Ambil catatan aktivitas harian tertaut dari log_tugas_tambahan (untuk kegiatan multi-hari)
        $linkedLogs = (new LogTugasTambahan())
            ->select('id, tanggal_kegiatan, deskripsi_kegiatan, jumlah_capaian, satuan, link_bukti, status')
            ->where('tugas_tambahan_remunerasi_id', $pengajuanId)
            ->orderBy('tanggal_kegiatan', 'ASC')
            ->findAll();

        // Ambil riwayat proses tanpa mengekspos stempel jam persetujuan di UI (kepatuhan AGENTS.md §4.L)
        $rawTimeline = (new TugasTambahanApprovalLogModel())->getTimeline($pengajuanId);
        $safeTimeline = [];
        foreach ($rawTimeline as $tl) {
            $safeTimeline[] = [
                'aksi'           => (string) ($tl['aksi'] ?? ''),
                'status_sesudah' => (string) ($tl['status_sesudah'] ?? ''),
                'nama_aktor'     => (string) ($tl['nama_aktor'] ?? 'Sistem'),
                'catatan'        => (string) ($tl['catatan'] ?? ''),
            ];
        }

        // Hapus stempel waktu persetujuan dari payload respons UI (database-only)
        unset($pengajuan['approved_1_at'], $pengajuan['approved_2_at'], $pengajuan['returned_at'], $pengajuan['rejected_at']);

        return $this->response->setJSON([
            'success'     => true,
            'pengajuan'   => $pengajuan,
            'linked_logs' => $linkedLogs,
            'timeline'    => $safeTimeline,
        ]);
    }

    public function revisi($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $input = [
            'bukti_dasar_url'  => $this->request->getPost('bukti_dasar_url'),
            'bukti_output_url' => $this->request->getPost('bukti_output_url'),
            'uraian_kegiatan'  => $this->request->getPost('uraian_kegiatan'),
        ];

        $result = $this->service->resubmitRevision($currentUser, (int) $id, $input);

        $redirectTahun = (int) ($this->request->getPost('filter_tahun') ?? date('Y'));
        $redirectBulan = (int) ($this->request->getPost('filter_bulan') ?? date('n'));

        if (!$result['success']) {
            return redirect()->to("tugas-tambahan-remunerasi?tahun={$redirectTahun}&bulan={$redirectBulan}")
                ->with('error', $result['message']);
        }

        return redirect()->to("tugas-tambahan-remunerasi?tahun={$redirectTahun}&bulan={$redirectBulan}")
            ->with('success', $result['message']);
    }

    public function tarikKeDraf($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'   => false,
                'message'   => 'Akses ditolak.',
                'csrf_hash' => csrf_hash(),
            ]);
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled($this->request->isAJAX());
        }

        $result = $this->service->withdrawToDraft($currentUser, (int) $id);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success'   => $result['success'],
                'message'   => $result['message'],
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return redirect()->back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function hapus($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return $this->response->setStatusCode(403)->setJSON([
                'success'   => false,
                'message'   => 'Akses ditolak.',
                'csrf_hash' => csrf_hash(),
            ]);
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled($this->request->isAJAX());
        }

        $result = $this->service->deleteDraft($currentUser, (int) $id);

        if ($this->request->isAJAX()) {
            return $this->response->setJSON([
                'success'   => $result['success'],
                'message'   => $result['message'],
                'csrf_hash' => csrf_hash(),
            ]);
        }

        return redirect()->back()->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function persetujuan()
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }

        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $this->service->maybeTriggerLazyH2Reminders();

        $filterTahunRaw = $this->request->getGet('tahun');
        $filterBulanRaw = $this->request->getGet('bulan');
        $filterTahun = (!empty($filterTahunRaw) && is_numeric($filterTahunRaw)) ? (int) $filterTahunRaw : null;
        $filterBulan = (!empty($filterBulanRaw) && is_numeric($filterBulanRaw)) ? (int) $filterBulanRaw : null;

        $filterKatRaw = strtoupper(trim((string) ($this->request->getGet('kategori') ?? 'ALL')));
        $filterKategori = in_array($filterKatRaw, ['ALL', 'PIKET', 'REGULER'], true) ? $filterKatRaw : 'ALL';
        $filterSearch = trim((string) ($this->request->getGet('q') ?? ''));
        $reqTab = strtolower(trim((string) ($this->request->getGet('tab') ?? '')));
        $reqTab = in_array($reqTab, ['stage1', 'stage2', 'history'], true) ? $reqTab : '';

        $queue = $this->service->getApprovalQueue(
            $currentUser,
            $filterTahun,
            $filterBulan,
            $filterKategori !== 'ALL' ? $filterKategori : null,
            $filterSearch !== '' ? $filterSearch : null
        );
        $stage1      = $queue['stage_1'];
        $stage2      = $queue['stage_2'];
        $queueCounts = $queue['counts'] ?? ['stage_1_piket' => 0, 'stage_1_reguler' => 0, 'stage_2_piket' => 0, 'stage_2_reguler' => 0];

        $historyList = $this->service->getApprovalHistory(
            $currentUser,
            $filterTahun,
            $filterBulan,
            $filterKategori !== 'ALL' ? $filterKategori : null,
            $filterSearch !== '' ? $filterSearch : null
        );

        // Hitung jumlah catatan harian tertaut di log_tugas_tambahan untuk antrean dan riwayat dalam 1 batch query
        $allIds = array_values(array_unique(array_merge(
            array_map(static fn (array $r): int => (int) $r['id'], $stage1),
            array_map(static fn (array $r): int => (int) $r['id'], $stage2),
            array_map(static fn (array $r): int => (int) $r['id'], $historyList)
        )));
        $logCountMap = [];
        if (!empty($allIds)) {
            $counts = (new LogTugasTambahan())
                ->select('tugas_tambahan_remunerasi_id, COUNT(id) AS jml')
                ->whereIn('tugas_tambahan_remunerasi_id', $allIds)
                ->groupBy('tugas_tambahan_remunerasi_id')
                ->findAll();
            foreach ($counts as $c) {
                $logCountMap[(int) $c['tugas_tambahan_remunerasi_id']] = (int) $c['jml'];
            }
        }

        foreach ($stage1 as &$r1) {
            $r1['log_harian_count'] = $logCountMap[(int) $r1['id']] ?? 0;
        }
        unset($r1);

        foreach ($stage2 as &$r2) {
            $r2['log_harian_count'] = $logCountMap[(int) $r2['id']] ?? 0;
            $r2['can_delete'] = TugasTambahanRemunerasiPolicy::canDeleteBySupervisor($currentUser, $r2, null);
        }
        unset($r2);

        foreach ($historyList as &$rh) {
            $rh['log_harian_count'] = $logCountMap[(int) $rh['id']] ?? 0;
        }
        unset($rh);

        $data = [
            'title'          => 'Persetujuan Tugas Tambahan',
            'currentUser'    => $currentUser,
            'stage1'         => $stage1,
            'stage2'         => $stage2,
            'queueCounts'    => $queueCounts,
            'historyList'    => $historyList,
            'filterTahun'    => $filterTahun,
            'filterBulan'    => $filterBulan,
            'filterKategori' => $filterKategori,
            'filterSearch'   => $filterSearch,
            'reqTab'         => $reqTab,
            'bobotLevels'    => (new RefBobotTugasTambahanModel())->getActiveLevels(),
            'config'         => $this->service->getConfig(),
        ];

        return view('user/tugas_tambahan_remunerasi/persetujuan', $data);
    }

    public function setujui($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $kodeLevel = trim((string) ($this->request->getPost('kode_level_bobot') ?? ''));
        $persenRaw = str_replace(',', '.', trim((string) ($this->request->getPost('persentase_capaian') ?? '100')));
        $persentase = is_numeric($persenRaw) ? (float) $persenRaw : 100.0;
        $catatan = trim((string) ($this->request->getPost('catatan') ?? ''));

        $result = $this->service->approve(
            $currentUser,
            (int) $id,
            $kodeLevel !== '' ? $kodeLevel : null,
            $persentase,
            $catatan !== '' ? $catatan : null
        );

        return redirect()->to($this->buildApprovalRedirectUrl())
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function kembalikan($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $catatan = trim((string) ($this->request->getPost('catatan') ?? ''));
        $result = $this->service->returnForRevision($currentUser, (int) $id, $catatan);

        return redirect()->to($this->buildApprovalRedirectUrl())
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function tolak($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $catatan = trim((string) ($this->request->getPost('catatan') ?? ''));
        $result = $this->service->reject($currentUser, (int) $id, $catatan);

        return redirect()->to($this->buildApprovalRedirectUrl())
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function hapusOlehAtasan($id)
    {
        $currentUser = $this->getCurrentEmployee();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canAccessModule($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses.');
        }
        if (!$this->checkModuleReady($currentUser)) {
            return $this->redirectModuleDisabled();
        }

        $deleteLinkedLogs = !empty($this->request->getPost('hapus_log_harian'))
            && (string) $this->request->getPost('hapus_log_harian') !== '0';
        $alasan = trim((string) ($this->request->getPost('alasan_hapus') ?? ''));

        $result = $this->service->deleteBySupervisor($currentUser, (int) $id, $deleteLinkedLogs, $alasan);

        return redirect()->to($this->buildApprovalRedirectUrl())
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    private function buildApprovalRedirectUrl(): string
    {
        $query = [];
        $tahun = $this->request->getPost('filter_tahun');
        $bulan = $this->request->getPost('filter_bulan');
        $search = trim((string) ($this->request->getPost('filter_q') ?? ''));
        $tab = strtolower(trim((string) ($this->request->getPost('filter_tab') ?? '')));
        if (!empty($tahun) && is_numeric($tahun)) {
            $query['tahun'] = (int) $tahun;
        }
        if (!empty($bulan) && is_numeric($bulan)) {
            $query['bulan'] = (int) $bulan;
        }
        if ($search !== '') {
            $query['q'] = $search;
        }
        if (in_array($tab, ['stage1', 'stage2', 'history'], true)) {
            $query['tab'] = $tab;
        }

        return 'tugas-tambahan-remunerasi/persetujuan' . (!empty($query) ? ('?' . http_build_query($query)) : '');
    }
}
