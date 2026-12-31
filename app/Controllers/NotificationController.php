<?php

namespace App\Controllers;

use App\Models\HolidayModel;
use App\Models\LaporanHarian;
use App\Models\LogKegiatanHarian;
use App\Models\NotificationModel;
use App\Models\SettingModel;
use App\Models\User;

class NotificationController extends BaseController
{
    /**
     * Role akun sistem yang tidak memiliki kewajiban pengisian target / laporan harian pribadi.
     */
    private const NON_REPORTING_ROLES = ['admin', 'spm'];

    /**
     * Daftar ID pengingat virtual yang dapat ditandai sudah dibaca per hari.
     */
    private const KNOWN_VIRTUAL_IDS = [
        'virtual_reminder',
        'virtual_target_awal_bulan',
        'virtual_target_draft_reminder',
        'virtual_target_approval_needed',
        'virtual_penilaian_bulan_lalu',
        'virtual_remun_approval',
        'virtual_remun_returned',
    ];

    public function fetch()
    {
        try {
            if (!session()->get('isLoggedIn')) {
                return $this->response->setJSON(['status' => 'error', 'message' => 'Sesi berakhir.']);
            }

            helper(['role', 'notification', 'tanggal']);
            if (\App\Libraries\Ketarunaan\KetarunaanPolicy::isSelfAccountOnly()) {
                return $this->response->setStatusCode(403)->setJSON([
                    'status'       => 'error',
                    'message'      => 'Akses tidak diizinkan.',
                    'unread_count' => 0,
                    'count'        => 0,
                    'total_count'  => 0,
                    'data'         => [],
                ]);
            }

            $this->ensureCurrentYearHolidaysSynced();

            $userId = $this->resolveCurrentUserId();
            if ($userId === null) {
                return $this->response->setJSON([
                    'status'       => 'success',
                    'unread_count' => 0,
                    'count'        => 0,
                    'total_count'  => 0,
                    'data'         => [],
                ]);
            }

            $dbNotifications = get_user_notifications($userId, 20);
            if (!is_array($dbNotifications)) {
                $dbNotifications = [];
            }

            $unreadDbCount = count_unread_notifications($userId);

            $userRole            = strtolower((string) (session()->get('role') ?? 'user'));
            $isReportingAccount  = !in_array($userRole, self::NON_REPORTING_ROLES, true);
            $settingModel        = new SettingModel();
            $currentDay          = (int) date('j');
            $currentMonth        = (int) date('n');
            $currentYear         = (int) date('Y');
            $namaBulanIni        = function_exists('bulan_indo') ? bulan_indo($currentMonth) : date('F');
            $dismissedVirtualMap = $this->getDismissedVirtualMap();
            $virtualNotifications = [];

            // 1. Pengingat Laporan Harian (khusus akun pelapor pada hari kerja)
            if ($isReportingAccount && is_working_day()) {
                $logModel = new LogKegiatanHarian();
                $today    = date('Y-m-d');
                $hasLog   = $logModel
                    ->select('id')
                    ->where('user_id', $userId)
                    ->where('tanggal_kegiatan', $today)
                    ->first();

                if (!$hasLog) {
                    $virtualNotifications[] = $this->buildVirtualNotification(
                        'virtual_reminder',
                        'Laporan Harian Belum Terisi',
                        'Isi laporan kegiatan harian Anda untuk hari ini.',
                        site_url('log-kegiatan'),
                        'Hari ini',
                        $dismissedVirtualMap
                    );
                }
            }

            // 2. Pengingat Awal Bulan & Batas Target Kinerja Bulanan (khusus akun pelapor)
            if ($isReportingAccount) {
                $laporanModel = new LaporanHarian();
                $targetList   = $laporanModel
                    ->select('id, status, status_approval')
                    ->where('user_id', $userId)
                    ->where('bulan', $currentMonth)
                    ->where('tahun', $currentYear)
                    ->findAll();

                $isTargetDeadlineActive = $settingModel->getValue('enable_target_deadline', '0') === '1';
                $batasTarget            = (int) $settingModel->getValue('batas_input_target', 5);

                if (empty($targetList)) {
                    if ($isTargetDeadlineActive && $currentDay >= max(1, $batasTarget - 2) && $currentDay <= $batasTarget) {
                        $sisaHari     = $batasTarget - $currentDay;
                        $pesanTarget  = ($sisaHari === 0)
                            ? "Hari ini batas akhir pengisian target kinerja {$namaBulanIni}."
                            : "Batas pengisian target kinerja {$namaBulanIni} tersisa {$sisaHari} hari.";
                        $timeAgoLabel = 'Mendesak';
                    } else {
                        $pesanTarget  = 'Susun dan ajukan target kinerja bulanan ke atasan langsung.';
                        $timeAgoLabel = ($currentDay <= 5) ? 'Awal Bulan' : 'Penting';
                    }

                    if ($currentDay <= 10 || $isTargetDeadlineActive) {
                        $virtualNotifications[] = $this->buildVirtualNotification(
                            'virtual_target_awal_bulan',
                            "Target Kinerja {$namaBulanIni}",
                            $pesanTarget,
                            site_url('laporan-harian'),
                            $timeAgoLabel,
                            $dismissedVirtualMap
                        );
                    }
                } else {
                    $hasOnlyDraft = true;
                    foreach ($targetList as $t) {
                        if (($t['status'] ?? '') === 'terkirim' || ($t['status_approval'] ?? '') === 'disetujui') {
                            $hasOnlyDraft = false;
                            break;
                        }
                    }
                    if ($hasOnlyDraft && $currentDay <= 10) {
                        $virtualNotifications[] = $this->buildVirtualNotification(
                            'virtual_target_draft_reminder',
                            'Target Kinerja Masih Draf',
                            'Target kinerja masih draf. Ajukan ke atasan Anda.',
                            site_url('laporan-harian'),
                            'Perlu Dikirim',
                            $dismissedVirtualMap
                        );
                    }
                }
            }

            // 3. Pengingat Tugas Tambahan Remunerasi (antrean persetujuan / perlu perbaikan)
            if ($settingModel->getValue('remun_tt_enabled', '0') === '1') {
                try {
                    $remunSummary = \Config\Services::tugasTambahanRemunerasi()->getUserActionSummary([
                        'id'   => $userId,
                        'role' => $userRole,
                    ]);
                    $pendingApprovals = (int) ($remunSummary['pending_approvals'] ?? 0);
                    $returnedCount    = (int) ($remunSummary['returned_count'] ?? 0);

                    if ($pendingApprovals > 0) {
                        $virtualNotifications[] = $this->buildVirtualNotification(
                            'virtual_remun_approval',
                            'Persetujuan Tugas Tambahan',
                            "{$pendingApprovals} pengajuan tugas tambahan menunggu pemeriksaan Anda.",
                            site_url('tugas-tambahan-remunerasi/persetujuan'),
                            'Perlu Tindakan',
                            $dismissedVirtualMap
                        );
                    }

                    if ($returnedCount > 0) {
                        $virtualNotifications[] = $this->buildVirtualNotification(
                            'virtual_remun_returned',
                            'Perbaikan Tugas Tambahan',
                            "{$returnedCount} pengajuan tugas tambahan perlu diperbaiki sebelum batas waktu.",
                            site_url('tugas-tambahan-remunerasi'),
                            'Perlu Perbaikan',
                            $dismissedVirtualMap
                        );
                    }
                } catch (\Throwable $e) {
                    // Abaikan secara aman jika modul remunerasi belum terinisialisasi penuh
                }
            }

            // 4. Pengingat Atasan Langsung: Persetujuan Target & Penilaian Kinerja Staf
            $userModel  = new User();
            $daftarStaf = $userModel->getStaf($userId);
            if (!empty($daftarStaf)) {
                $stafIds      = array_values(array_filter(array_map(static fn(array $s): int => (int) ($s['id'] ?? 0), $daftarStaf)));
                $laporanModel = new LaporanHarian();

                if (!empty($stafIds)) {
                    $pendingTargets = $laporanModel
                        ->select('user_id')
                        ->whereIn('user_id', $stafIds)
                        ->where('bulan', $currentMonth)
                        ->where('tahun', $currentYear)
                        ->where('status', 'terkirim')
                        ->where('status_approval', 'menunggu_persetujuan')
                        ->groupBy('user_id')
                        ->findAll();

                    $totalStafPending = count($pendingTargets);
                    if ($totalStafPending > 0) {
                        $virtualNotifications[] = $this->buildVirtualNotification(
                            'virtual_target_approval_needed',
                            'Persetujuan Target Staf',
                            "{$totalStafPending} staf mengajukan target bulanan. Klik untuk memeriksa.",
                            site_url('laporan-harian?source_tab=staf'),
                            'Perlu Tindakan',
                            $dismissedVirtualMap
                        );
                    }

                    $bulanLalu      = ($currentMonth === 1) ? 12 : ($currentMonth - 1);
                    $tahunBulanLalu = ($currentMonth === 1) ? ($currentYear - 1) : $currentYear;
                    $namaBulanLalu  = function_exists('bulan_indo')
                        ? bulan_indo($bulanLalu)
                        : date('F', mktime(0, 0, 0, $bulanLalu, 10));

                    $targetBulanLalu = $laporanModel
                        ->select('user_id, status_penilaian')
                        ->whereIn('user_id', $stafIds)
                        ->where('bulan', $bulanLalu)
                        ->where('tahun', $tahunBulanLalu)
                        ->findAll();

                    $stafPerluDinilai = [];
                    foreach ($targetBulanLalu as $t) {
                        if (($t['status_penilaian'] ?? '') !== 'terbit') {
                            $stafPerluDinilai[$t['user_id']] = true;
                        }
                    }
                    $totalStafPerluDinilai = count($stafPerluDinilai);

                    if ($totalStafPerluDinilai > 0) {
                        $isPenilaianDeadlineActive = $settingModel->getValue('enable_penilaian_deadline', '0') === '1';
                        $batasPenilaian            = (int) $settingModel->getValue('batas_penilaian_kinerja', 10);

                        if ($isPenilaianDeadlineActive && $currentDay >= max(1, $batasPenilaian - 2) && $currentDay <= $batasPenilaian) {
                            $sisaHariPenilaian = $batasPenilaian - $currentDay;
                            $pesanPenilaian    = ($sisaHariPenilaian === 0)
                                ? "Hari ini batas penilaian kinerja staf ({$totalStafPerluDinilai} staf belum dinilai)."
                                : "Batas penilaian kinerja staf tersisa {$sisaHariPenilaian} hari ({$totalStafPerluDinilai} staf).";
                            $timeAgoPenilaian  = 'Mendesak';
                        } else {
                            $pesanPenilaian   = "{$totalStafPerluDinilai} staf menunggu penilaian kinerja periode {$namaBulanLalu}.";
                            $timeAgoPenilaian = ($currentDay <= 5) ? 'Awal Bulan' : 'Penting';
                        }

                        if ($currentDay <= 15 || $isPenilaianDeadlineActive) {
                            $virtualNotifications[] = $this->buildVirtualNotification(
                                'virtual_penilaian_bulan_lalu',
                                'Penilaian Kinerja Staf',
                                $pesanPenilaian,
                                site_url("penilaian-kinerja?bulan={$bulanLalu}&tahun={$tahunBulanLalu}&active_tab=staf"),
                                $timeAgoPenilaian,
                                $dismissedVirtualMap
                            );
                        }
                    }
                }
            }

            $formattedDbNotifs = [];
            foreach ($dbNotifications as $n) {
                $n['is_virtual'] = false;
                $n['time_ago']   = format_notif_time($n['created_at']);
                $n['link']       = normalize_notif_link($n['link'] ?? null);
                $formattedDbNotifs[] = $n;
            }

            $unreadVirtualCount = 0;
            foreach ($virtualNotifications as $vn) {
                if ((int) ($vn['is_read'] ?? 0) === 0) {
                    $unreadVirtualCount++;
                }
            }

            $allNotifications = array_merge($virtualNotifications, $formattedDbNotifs);
            $totalUnreadCount = $unreadDbCount + $unreadVirtualCount;

            return $this->response->setJSON([
                'status'       => 'success',
                'unread_count' => $totalUnreadCount,
                'count'        => $totalUnreadCount,
                'total_count'  => count($allNotifications),
                'data'         => $allNotifications,
            ]);
        } catch (\Throwable $e) {
            log_message('error', '[Notification Fetch Error] ' . $e->getMessage());
            return $this->response->setJSON([
                'status'  => 'error',
                'message' => 'Gagal memuat notifikasi. Silakan coba lagi.',
            ]);
        }
    }

    public function markAsRead($id)
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setJSON(['status' => 'error']);
        }

        helper('role');
        if (\App\Libraries\Ketarunaan\KetarunaanPolicy::isSelfAccountOnly()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $idStr = trim((string) $id);
        if (str_starts_with($idStr, 'virtual_')) {
            $this->dismissVirtualIds([$idStr]);
        } else {
            $userId = $this->resolveCurrentUserId();
            if ($userId !== null && is_numeric($idStr)) {
                $notifModel = new NotificationModel();
                $notifModel->where('id', (int) $idStr)
                    ->where('user_id', $userId)
                    ->set(['is_read' => 1])
                    ->update();
            }
        }

        return $this->response->setJSON([
            'status'    => 'success',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    public function markAllAsRead()
    {
        if (!session()->get('isLoggedIn')) {
            return $this->response->setJSON(['status' => 'error', 'message' => 'Sesi berakhir.']);
        }

        helper('role');
        if (\App\Libraries\Ketarunaan\KetarunaanPolicy::isSelfAccountOnly()) {
            return $this->response->setStatusCode(403)->setJSON([
                'status'    => 'error',
                'message'   => 'Akses tidak diizinkan.',
                'csrf_hash' => csrf_hash(),
            ]);
        }

        $userId = $this->resolveCurrentUserId();
        if ($userId !== null) {
            $notifModel = new NotificationModel();
            $notifModel->where('user_id', $userId)
                ->where('is_read', 0)
                ->set(['is_read' => 1])
                ->update();
        }

        $this->dismissVirtualIds(self::KNOWN_VIRTUAL_IDS);

        return $this->response->setJSON([
            'status'    => 'success',
            'csrf_hash' => csrf_hash(),
        ]);
    }

    /**
     * Menyelesaikan ID numerik pengguna aktif (termasuk fallback sesi legacy NIP/username).
     */
    private function resolveCurrentUserId(): ?int
    {
        $rawId = session()->get('id') ?? session()->get('user_id');
        if ($rawId === null || $rawId === '') {
            return null;
        }

        if (!is_numeric($rawId) || strlen((string) $rawId) > 10) {
            $userModel = new User();
            $userDb    = $userModel
                ->select('id')
                ->where('username', (string) $rawId)
                ->orWhere('nip', (string) $rawId)
                ->first();
            return $userDb ? (int) $userDb['id'] : null;
        }

        $uid = (int) $rawId;
        return $uid > 0 ? $uid : null;
    }

    /**
     * Membangun payload pengingat virtual dengan mempertimbangkan status dibaca sesi harian.
     */
    private function buildVirtualNotification(
        string $id,
        string $title,
        string $message,
        string $link,
        string $timeAgo,
        array $dismissedMap
    ): array {
        $isDismissed = isset($dismissedMap[$id]);
        return [
            'id'         => $id,
            'title'      => $title,
            'message'    => $message,
            'link'       => $link,
            'is_read'    => $isDismissed ? 1 : 0,
            'time_ago'   => $timeAgo,
            'created_at' => date('Y-m-d H:i:s'),
            'is_virtual' => true,
        ];
    }

    /**
     * Mengambil peta ID pengingat virtual yang sudah ditandai dibaca hari ini.
     *
     * @return array<string, bool>
     */
    private function getDismissedVirtualMap(): array
    {
        $key  = 'dismissed_virtual_notifs_' . date('Y-m-d');
        $list = session()->get($key);
        if (!is_array($list)) {
            return [];
        }
        $map = [];
        foreach ($list as $item) {
            if (is_string($item) && $item !== '') {
                $map[$item] = true;
            }
        }
        return $map;
    }

    /**
     * Menyimpan ID pengingat virtual sebagai sudah dibaca untuk hari berjalan.
     *
     * @param string[] $ids
     */
    private function dismissVirtualIds(array $ids): void
    {
        $key     = 'dismissed_virtual_notifs_' . date('Y-m-d');
        $current = $this->getDismissedVirtualMap();
        foreach ($ids as $id) {
            if (is_string($id) && str_starts_with($id, 'virtual_')) {
                $current[$id] = true;
            }
        }
        session()->set($key, array_keys($current));
    }

    /**
     * Menjaga kalender hari libur tahun berjalan terisi otomatis (prioritas katalog resmi SKB 3 Menteri).
     */
    private function ensureCurrentYearHolidaysSynced(): void
    {
        $year       = (int) date('Y');
        $sessionKey = "holidays_synced_{$year}";
        if (session()->get($sessionKey)) {
            return;
        }

        try {
            $holidayModel = new HolidayModel();
            $count        = $holidayModel
                ->where('holiday_date >=', sprintf('%04d-01-01', $year))
                ->where('holiday_date <=', sprintf('%04d-12-31', $year))
                ->countAllResults();

            if ($count === 0) {
                $officialConfig = new \Config\IndonesianHolidays();
                $catalogItems   = $officialConfig->getByYear($year);
                $toInsert       = [];

                if (is_array($catalogItems) && !empty($catalogItems)) {
                    foreach ($catalogItems as $item) {
                        $toInsert[] = [
                            'holiday_date' => $item['date'],
                            'holiday_name' => $item['name'],
                            'is_national'  => (int) $item['is_national'],
                        ];
                    }
                } else {
                    $client    = \Config\Services::curlrequest();
                    $endpoints = [
                        "https://api-hari-libur.vercel.app/api?year={$year}",
                        "https://dayoffapi.vercel.app/api?year={$year}",
                        "https://date.nager.at/api/v3/PublicHolidays/{$year}/ID",
                    ];

                    foreach ($endpoints as $url) {
                        try {
                            $response = $client->request('GET', $url, [
                                'timeout'     => 3,
                                'http_errors' => false,
                                'headers'     => [
                                    'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) EvidenceCommandCenter/2.0',
                                    'Accept'     => 'application/json',
                                ],
                            ]);

                            if ($response->getStatusCode() !== 200) {
                                continue;
                            }

                            $parsed  = json_decode((string) $response->getBody(), true);
                            $rawList = (is_array($parsed) && isset($parsed['data']) && is_array($parsed['data']))
                                ? $parsed['data']
                                : $parsed;

                            if (!is_array($rawList) || empty($rawList)) {
                                continue;
                            }

                            $seen = [];
                            foreach ($rawList as $h) {
                                if (!is_array($h)) {
                                    continue;
                                }
                                $rawDate = trim((string) ($h['date'] ?? $h['holiday_date'] ?? $h['tanggal'] ?? ''));
                                $hName   = trim((string) ($h['description'] ?? $h['holiday_name'] ?? $h['keterangan'] ?? $h['localName'] ?? $h['name'] ?? ''));
                                if (!preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $rawDate, $m) || $hName === '') {
                                    continue;
                                }
                                if (!checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
                                    continue;
                                }
                                $hDate = sprintf('%04d-%02d-%02d', (int) $m[1], (int) $m[2], (int) $m[3]);
                                if (isset($seen[$hDate])) {
                                    continue;
                                }
                                $seen[$hDate] = true;

                                $isNational = 1;
                                if (isset($h['is_national_holiday'])) {
                                    $isNational = $h['is_national_holiday'] ? 1 : 0;
                                } elseif (isset($h['is_cuti'])) {
                                    $isNational = $h['is_cuti'] ? 0 : 1;
                                } elseif (stripos($hName, 'cuti bersama') !== false) {
                                    $isNational = 0;
                                }

                                $toInsert[] = [
                                    'holiday_date' => $hDate,
                                    'holiday_name' => mb_substr($hName, 0, 255),
                                    'is_national'  => $isNational,
                                ];
                            }

                            if (!empty($toInsert)) {
                                break;
                            }
                        } catch (\Throwable $e) {
                            continue;
                        }
                    }
                }

                if (!empty($toInsert)) {
                    $db = \Config\Database::connect();
                    $db->transStart();
                    $holidayModel->ignore(true)->insertBatch($toInsert);
                    $db->transComplete();
                }
            }
        } catch (\Throwable $e) {
            // Jangan gagalkan pemuatan notifikasi jika sinkronisasi awal tahun terkendala
        }

        session()->set($sessionKey, true);
    }
}
