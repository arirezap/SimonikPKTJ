<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Libraries\AppLogService;
use App\Models\SettingModel;

class SettingsController extends BaseController
{
    private function ensureDefaultSettings(SettingModel $settingModel)
    {
        $defaultSettings = [
            'enable_target_deadline' => [
                'setting_name'  => 'Status Batas Waktu Target Bulanan',
                'setting_value' => '0',
                'description'   => 'Aktifkan (ON) untuk membatasi pengisian target bulanan hingga tanggal tertentu, atau Non-aktifkan (OFF) agar bebas diisi kapanpun.'
            ],
            'batas_input_target' => [
                'setting_name'  => 'Batas Tanggal Pengisian Target Bulanan',
                'setting_value' => '5',
                'description'   => 'Tanggal maksimal di bulan berjalan untuk menyusun dan mengirimkan target kinerja bulanan (Contoh: Tanggal 5).'
            ],
            'enable_monthly_log_deadline' => [
                'setting_name'  => 'Status Kunci Laporan Bulan Lalu',
                'setting_value' => '1',
                'description'   => 'Aktifkan (ON) untuk mengunci pengisian seluruh tanggal di bulan-bulan sebelumnya setelah melewati akhir bulan (plus toleransi hari), atau Non-aktifkan (OFF) agar bulan lalu tetap bebas diisi.'
            ],
            'toleransi_hari_bulan_lalu' => [
                'setting_name'  => 'Toleransi Hari Pengisian Bulan Lalu',
                'setting_value' => '0',
                'description'   => 'Jumlah hari toleransi tambahan setelah tanggal terakhir di bulan tersebut sebelum pengisian dikunci secara permanen (Contoh: 0 hari = terkunci tepat tanggal 1 bulan berikutnya).'
            ],
            'enable_log_deadline' => [
                'setting_name'  => 'Status Batas Waktu Harian Laporan',
                'setting_value' => '0',
                'description'   => 'Aktifkan (ON) untuk membatasi input laporan kegiatan harian dengan toleransi hari per tanggal kegiatan, atau Non-aktifkan (OFF) agar bebas diisi kapanpun.'
            ],
            'batas_input_log' => [
                'setting_name'  => 'Toleransi Hari Pelaporan Kegiatan Harian',
                'setting_value' => '3',
                'description'   => 'Jumlah toleransi hari maksimal setelah tanggal kegiatan untuk menginput laporan kegiatan harian (Contoh: 3 hari).'
            ],
            'enable_penilaian_deadline' => [
                'setting_name'  => 'Status Batas Waktu Penilaian Kinerja',
                'setting_value' => '0',
                'description'   => 'Aktifkan (ON) untuk membatasi penilaian kinerja oleh atasan hingga tanggal tertentu di bulan berikutnya, atau Non-aktifkan (OFF) agar bebas dinilai kapanpun.'
            ],
            'batas_penilaian_kinerja' => [
                'setting_name'  => 'Batas Tanggal Penilaian Kinerja oleh Atasan',
                'setting_value' => '10',
                'description'   => 'Tanggal maksimal di bulan berikutnya bagi atasan langsung untuk memberikan nilai capaian kinerja staf (Contoh: Tanggal 10).'
            ],
            'enable_edit_submitted_log' => [
                'setting_name'  => 'Izin Ubah Laporan Harian Terkirim',
                'setting_value' => '0',
                'description'   => 'Aktifkan (ON) agar semua pegawai dapat mengubah laporan hariannya setelah dikirim ke atasan langsung masing-masing, atau Non-aktifkan (OFF) agar laporan terkirim otomatis terkunci.'
            ],
            'enable_maintenance_mode' => [
                'setting_name'  => 'Status Mode Pemeliharaan (Maintenance Mode)',
                'setting_value' => '0',
                'description'   => 'Aktifkan (ON) untuk mengalihkan seluruh pengguna selain Administrator ke halaman pemeliharaan sementara saat pembaruan berlangsung.'
            ],
            'maintenance_message' => [
                'setting_name'  => 'Pesan Pemeliharaan Sistem',
                'setting_value' => 'Layanan sedang diperbarui untuk sementara. Silakan coba kembali beberapa saat lagi.',
                'description'   => 'Pesan kustom yang ditampilkan kepada pengguna saat mode pemeliharaan aktif.'
            ],
            'hide_heatmap_years' => [
                'setting_name'  => 'Tahun Penonaktifan Kalender Heatmap',
                'setting_value' => '[]',
                'description'   => 'Daftar tahun di mana kalender heatmap pada menu Rekap & Penilaian Kinerja disembunyikan untuk semua pengguna dan digantikan dengan tabel laporan harian.'
            ],
            'remun_tt_enabled' => [
                'setting_name'  => 'Status Modul Tugas Tambahan Remunerasi BLU',
                'setting_value' => '0',
                'description'   => 'Aktifkan (ON) untuk membuka pengajuan dan penilaian Tugas Tambahan Remunerasi BLU sesuai SK Direktur PKTJ 2026.'
            ],
            'remun_tt_effective_ym' => [
                'setting_name'  => 'Periode Mulai Berlaku Skema Remunerasi Tugas Tambahan',
                'setting_value' => date('Y-m'),
                'description'   => 'Bulan mulai berlakunya perhitungan baru (RHK maks 100% + bonus Tugas Tambahan Remunerasi). Periode sebelumnya tetap menjaga rumus historis.'
            ],
            'remun_tt_cutoff_day' => [
                'setting_name'  => 'Tanggal Batas Cut-Off Remunerasi Bulanan',
                'setting_value' => '0',
                'description'   => 'Isi 0 untuk akhir bulan berjalan, atau 1 sampai 15 untuk tanggal batas di bulan berikutnya.'
            ],
            'remun_tt_cutoff_time' => [
                'setting_name'  => 'Jam Batas Cut-Off Remunerasi Bulanan',
                'setting_value' => '23:59',
                'description'   => 'Jam batas akhir (WIB) pengajuan, revisi, dan persetujuan pada tanggal cut-off bulanan.'
            ],
            'remun_tt_sla_hari_kerja' => [
                'setting_name'  => 'Batas Waktu Revisi Tugas Tambahan (Hari Kerja)',
                'setting_value' => '1',
                'description'   => 'Jumlah hari kerja bagi pegawai untuk memperbaiki bukti output setelah dikembalikan pejabat pemeriksa.'
            ],
            'remun_tt_max_revisi' => [
                'setting_name'  => 'Batas Maksimal Siklus Revisi',
                'setting_value' => '1',
                'description'   => 'Jumlah maksimal kesempatan perbaikan bukti output per pengajuan tugas tambahan.'
            ],
            'remun_tt_max_bobot_item' => [
                'setting_name'  => 'Batas Maksimal Bobot per Dokumen (%)',
                'setting_value' => '1.50',
                'description'   => 'Batas bobot maksimal yang dapat dibayarkan untuk 1 dokumen tugas tambahan sesuai SK Direktur.'
            ],
            'remun_tt_max_bobot_bulanan' => [
                'setting_name'  => 'Plafon Total Bobot Bulanan per Pegawai (%)',
                'setting_value' => '0',
                'description'   => 'Isi 0 jika tanpa batas akumulasi bulanan, atau masukkan batas maksimal persentase per bulan.'
            ]
        ];

        foreach ($defaultSettings as $key => $data) {
            if (!$settingModel->find($key)) {
                $settingModel->insert([
                    'setting_key'   => $key,
                    'setting_name'  => $data['setting_name'],
                    'setting_value' => $data['setting_value'],
                    'description'   => $data['description'],
                    'created_at'    => date('Y-m-d H:i:s'),
                    'updated_at'    => date('Y-m-d H:i:s'),
                ]);
            }
        }
    }

    public function index()
    {
        if (!hasRole('admin')) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak. Hanya administrator yang dapat mengubah pengaturan sistem.');
        }

        $settingModel = new SettingModel();
        $this->ensureDefaultSettings($settingModel);
        
        $settingsMap = $settingModel->getAllSettings();

        $db = \Config\Database::connect();
        $dbName = $db->getDatabase();
        $tables = $db->listTables();

        $totalAuditLogs = $db->table('audit_logs')->countAllResults();
        $totalNotifications = $db->table('notifications')->countAllResults();
        $appLogStats = (new AppLogService())->getStorageStats();

        $rawHiddenYears = $settingsMap['hide_heatmap_years']['setting_value'] ?? '[]';
        $hiddenHeatmapYears = json_decode($rawHiddenYears, true);
        if (!is_array($hiddenHeatmapYears)) {
            $hiddenHeatmapYears = [];
        }

        $currentYear = (int)date('Y');
        $availableYears = range(2024, max($currentYear + 2, 2028));

        $data = [
            'title'                      => 'Pengaturan Sistem',
            'settingsMap'                => $settingsMap,
            'isTargetDeadlineActive'     => ($settingsMap['enable_target_deadline']['setting_value'] ?? '0') === '1',
            'isMonthlyLogDeadlineActive' => ($settingsMap['enable_monthly_log_deadline']['setting_value'] ?? '1') === '1',
            'isLogDeadlineActive'        => ($settingsMap['enable_log_deadline']['setting_value'] ?? '0') === '1',
            'isPenilaianDeadlineActive'  => ($settingsMap['enable_penilaian_deadline']['setting_value'] ?? '0') === '1',
            'isEditSubmittedLogActive'   => ($settingsMap['enable_edit_submitted_log']['setting_value'] ?? '0') === '1',
            'isRemunTtEnabled'           => ($settingsMap['remun_tt_enabled']['setting_value'] ?? '0') === '1',
            'isMaintenanceActive'        => ($settingsMap['enable_maintenance_mode']['setting_value'] ?? '0') === '1',
            'maintenanceMessage'         => $settingsMap['maintenance_message']['setting_value'] ?? 'Layanan sedang diperbarui untuk sementara. Silakan coba kembali beberapa saat lagi.',
            'hiddenHeatmapYears'         => $hiddenHeatmapYears,
            'availableYears'             => $availableYears,
            'databaseName'               => $dbName,
            'totalTables'                => count($tables),
            'totalAuditLogs'             => $totalAuditLogs,
            'totalNotifications'         => $totalNotifications,
            'appLogStats'                => $appLogStats,
        ];
        
        return view('admin/settings/index', $data);
    }

    public function store()
    {
        if (!hasRole('admin')) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak.');
        }

        $settingModel = new SettingModel();
        $this->ensureDefaultSettings($settingModel);
        
        $db = \Config\Database::connect();
        $db->transStart();

        try {
            // 1. Simpan status masing-masing saklar toggle (1 per 1)
            $toggles = [
                'enable_target_deadline'      => $this->request->getPost('enable_target_deadline') ? '1' : '0',
                'enable_monthly_log_deadline' => $this->request->getPost('enable_monthly_log_deadline') ? '1' : '0',
                'enable_log_deadline'         => $this->request->getPost('enable_log_deadline') ? '1' : '0',
                'enable_penilaian_deadline'   => $this->request->getPost('enable_penilaian_deadline') ? '1' : '0',
                'enable_edit_submitted_log'   => $this->request->getPost('enable_edit_submitted_log') ? '1' : '0',
                'remun_tt_enabled'            => $this->request->getPost('remun_tt_enabled') ? '1' : '0',
                'enable_maintenance_mode'     => $this->request->getPost('enable_maintenance_mode') ? '1' : '0',
            ];

            foreach ($toggles as $tKey => $tVal) {
                $settingModel->update($tKey, [
                    'setting_value' => $tVal,
                    'updated_at'    => date('Y-m-d H:i:s')
                ]);
            }

            // 2. Simpan nilai parameter angka dan teks dengan batasan (clamping) valid dan whitelist kunci resmi
            $allowedSettingKeys = [
                'batas_input_target',
                'toleransi_hari_bulan_lalu',
                'batas_input_log',
                'batas_penilaian_kinerja',
                'maintenance_message',
                'remun_tt_cutoff_day',
                'remun_tt_cutoff_time',
                'remun_tt_sla_hari_kerja',
                'remun_tt_max_revisi',
                'remun_tt_max_bobot_item',
                'remun_tt_max_bobot_bulanan',
                'remun_tt_effective_ym',
            ];

            $settings = $this->request->getPost('settings');
            $cleanSettings = [];
            if ($settings && is_array($settings)) {
                foreach ($settings as $key => $value) {
                    if (!in_array($key, $allowedSettingKeys, true)) {
                        continue;
                    }

                    $valClean = $this->sanitizeSettingValue($key, $value);
                    $cleanSettings[$key] = $valClean;
                    $settingModel->update($key, [
                        'setting_value' => (string)$valClean,
                        'updated_at'    => date('Y-m-d H:i:s')
                    ]);
                }
            }

            // 3. Simpan pengaturan tahun penonaktifan kalender heatmap
            $rawHeatmapYears = $this->request->getPost('hide_heatmap_years');
            $cleanHeatmapYears = [];
            if (is_array($rawHeatmapYears)) {
                foreach ($rawHeatmapYears as $yr) {
                    $yrInt = (int)$yr;
                    if ($yrInt >= 2020 && $yrInt <= 2099) {
                        $cleanHeatmapYears[] = (string)$yrInt;
                    }
                }
            }
            $cleanHeatmapYears = array_values(array_unique($cleanHeatmapYears));
            sort($cleanHeatmapYears);

            $settingModel->update('hide_heatmap_years', [
                'setting_value' => json_encode($cleanHeatmapYears),
                'updated_at'    => date('Y-m-d H:i:s')
            ]);

            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->back()->with('error', 'Gagal menyimpan pengaturan. Silakan coba lagi.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[SettingsController::store] ' . $e->getMessage());
            return redirect()->back()->with('error', 'Gagal menyimpan pengaturan. Silakan coba lagi.');
        }

        // Invalidate in-memory cache seketika
        SettingModel::clearCache();

        log_audit('UPDATE', 'settings', 'system_and_deadlines', null, [
            'toggles'            => $toggles,
            'values'             => $cleanSettings,
            'hide_heatmap_years' => $cleanHeatmapYears
        ]);
        
        $msg = $toggles['enable_maintenance_mode'] === '1'
            ? 'Pengaturan berhasil diperbarui. MODE PEMELIHARAAN AKTIF untuk seluruh pengguna non-admin.'
            : 'Pengaturan sistem berhasil diperbarui.';

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Rilis 1-Klik Tugas Tambahan Remunerasi BLU:
     * Mengaktifkan remun_tt_enabled = 1 sekaligus menyelaraskan periode mulai berlaku.
     */
    public function launchRemunTt()
    {
        if (!hasRole('admin')) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak.');
        }

        $settingModel = new SettingModel();
        $this->ensureDefaultSettings($settingModel);

        $currentYm  = date('Y-m');
        $rawYm      = trim((string) ($this->request->getPost('effective_ym') ?? ''));
        $targetYm   = (preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $rawYm) && $rawYm >= $currentYm)
            ? $rawYm
            : $currentYm;

        $remunParamKeys = [
            'remun_tt_cutoff_day',
            'remun_tt_cutoff_time',
            'remun_tt_sla_hari_kerja',
            'remun_tt_max_revisi',
            'remun_tt_max_bobot_item',
            'remun_tt_max_bobot_bulanan',
        ];
        $postedSettings = (array) ($this->request->getPost('settings') ?? []);

        $db  = \Config\Database::connect();
        $now = date('Y-m-d H:i:s');
        $db->transStart();
        try {
            $settingModel->update('remun_tt_enabled', [
                'setting_value' => '1',
                'updated_at'    => $now,
            ]);
            $settingModel->update('remun_tt_effective_ym', [
                'setting_value' => $targetYm,
                'updated_at'    => $now,
            ]);

            $savedParams = [];
            foreach ($remunParamKeys as $rKey) {
                if (array_key_exists($rKey, $postedSettings)) {
                    $cleanVal = $this->sanitizeSettingValue($rKey, $postedSettings[$rKey]);
                    $savedParams[$rKey] = $cleanVal;
                    $settingModel->update($rKey, [
                        'setting_value' => $cleanVal,
                        'updated_at'    => $now,
                    ]);
                }
            }

            $db->transComplete();
            if ($db->transStatus() === false) {
                return redirect()->to('settings')->with('error', 'Gagal merilis fitur Tugas Tambahan Remunerasi. Silakan coba lagi.');
            }
        } catch (\Throwable $e) {
            $db->transRollback();
            log_message('error', '[SettingsController::launchRemunTt] ' . $e->getMessage());
            return redirect()->to('settings')->with('error', 'Gagal merilis fitur Tugas Tambahan Remunerasi. Silakan coba lagi.');
        }

        SettingModel::clearCache();
        log_audit('LAUNCH_REMUN_TT', 'settings', 'remun_tt_enabled', null, [
            'remun_tt_enabled'      => '1',
            'remun_tt_effective_ym' => $targetYm,
            'params'                => $savedParams,
        ]);

        return redirect()->to('settings')->with(
            'success',
            "Tugas Tambahan Remunerasi BLU resmi dirilis untuk seluruh pengguna mulai periode {$targetYm}."
        );
    }

    /**
     * Normalisasi dan pembatasan aman nilai pengaturan numerik/teks.
     */
    private function sanitizeSettingValue(string $key, $value): string
    {
        if ($key === 'maintenance_message') {
            return trim((string) $value);
        }
        if ($key === 'remun_tt_effective_ym') {
            $ymStr = trim((string) $value);
            return preg_match('/^20\d{2}-(0[1-9]|1[0-2])$/', $ymStr) ? $ymStr : date('Y-m');
        }
        if ($key === 'remun_tt_cutoff_time') {
            $timeStr = trim((string) $value);
            return preg_match('/^(?:[01]\d|2[0-3]):[0-5]\d$/', $timeStr) ? $timeStr : '23:59';
        }
        if ($key === 'remun_tt_max_bobot_item') {
            $numDec = (float) str_replace(',', '.', trim((string) $value));
            return number_format(min(5.00, max(0.25, $numDec)), 2, '.', '');
        }
        if ($key === 'remun_tt_max_bobot_bulanan') {
            $numDec  = (float) str_replace(',', '.', trim((string) $value));
            $clamped = min(50.00, max(0.00, $numDec));
            return $clamped <= 0 ? '0' : number_format($clamped, 2, '.', '');
        }

        $rawVal = (int) trim((string) $value);
        if (in_array($key, ['batas_input_target', 'batas_penilaian_kinerja'], true)) {
            return (string) min(31, max(1, $rawVal));
        }
        if ($key === 'toleransi_hari_bulan_lalu') {
            return (string) min(30, max(0, $rawVal));
        }
        if ($key === 'batas_input_log') {
            return (string) min(60, max(1, $rawVal));
        }
        if ($key === 'remun_tt_cutoff_day') {
            return (string) min(15, max(0, $rawVal));
        }
        if ($key === 'remun_tt_sla_hari_kerja') {
            return (string) min(5, max(1, $rawVal));
        }
        if ($key === 'remun_tt_max_revisi') {
            return (string) min(3, max(1, $rawVal));
        }

        return (string) max(0, $rawVal);
    }

    /**
     * Pencadangan Basis Data 1-Klik untuk Superadmin (Pure PHP Unbuffered Stream Writer)
     * Menghasilkan berkas .sql standar yang 100% kompatibel dengan phpMyAdmin / MySQL
     */
    public function backupDatabase()
    {
        if (!hasRole('admin')) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak. Hanya administrator yang dapat mencadangkan basis data.');
        }

        // Hindari batas waktu eksekusi skrip saat streaming basis data besar
        if (function_exists('set_time_limit')) {
            @set_time_limit(0);
        }

        // Batasi frekuensi pencadangan (maksimal 3 kali per menit)
        if (!$this->checkExportRateLimit('BACKUP_DATABASE', 3, 60)) {
            $this->session->setFlashdata('error', 'Pencadangan basis data dibatasi. Silakan tunggu beberapa saat sebelum mencoba kembali.');
            $referer = $this->request->getServer('HTTP_REFERER');
            return !empty($referer) ? redirect()->back() : redirect()->to(site_url('settings'));
        }

        $db = \Config\Database::connect();
        $dbName = $db->getDatabase();
        $tables = $db->listTables();

        // Audit Trail Pencatatan Backup
        helper('audit');
        if (function_exists('log_audit')) {
            $currentUserId = session()->get('id') ?? session()->get('user_id');
            log_audit(
                'BACKUP_DATABASE',
                'database',
                $currentUserId,
                null,
                [
                    'database'     => $dbName,
                    'total_tables' => count($tables),
                    'ip'           => $this->request->getIPAddress()
                ]
            );
        }

        $timestamp = date('Ymd_His');
        $fileName = 'backup_' . $dbName . '_' . $timestamp . '.sql';

        // Bersihkan output buffer sebelum streaming berkas SQL
        while (ob_get_level() > 0) {
            ob_end_clean();
        }

        header('Content-Type: application/sql; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Access-Control-Expose-Headers: Content-Disposition');
        header('Cache-Control: max-age=0, must-revalidate, post-check=0, pre-check=0');
        header('Pragma: public');
        header('Expires: 0');

        // Header SQL Kompatibel phpMyAdmin / MySQL
        echo "-- ==========================================================\n";
        echo "-- Evidence Command Center (ECC) Database Backup\n";
        echo "-- Versi Basis Data: MySQL / MariaDB\n";
        echo "-- Database: `" . $dbName . "`\n";
        echo "-- Waktu Pencadangan: " . date('Y-m-d H:i:s') . "\n";
        echo "-- ==========================================================\n\n";
        echo "SET FOREIGN_KEY_CHECKS=0;\n";
        echo "SET SQL_MODE = \"NO_AUTO_VALUE_ON_ZERO\";\n";
        echo "SET AUTOCOMMIT = 0;\n";
        echo "START TRANSACTION;\n";
        echo "SET time_zone = \"+00:00\";\n\n";

        foreach ($tables as $table) {
            echo "-- --------------------------------------------------------\n";
            echo "-- Struktur Tabel: `" . $table . "`\n";
            echo "-- --------------------------------------------------------\n";
            echo "DROP TABLE IF EXISTS `" . $table . "`;\n";

            $createRow = $db->query("SHOW CREATE TABLE `" . $table . "`")->getRowArray();
            if ($createRow && isset($createRow['Create Table'])) {
                echo $createRow['Create Table'] . ";\n\n";
            }

            // Data Baris (Unbuffered Streaming O(1) Memory)
            $count = $db->table($table)->countAllResults();
            if ($count > 0) {
                echo "-- Data untuk Tabel: `" . $table . "` (Total: " . $count . " baris)\n";
                $query = $db->query("SELECT * FROM `" . $table . "`");
                $batch = [];
                $batchSize = 100;
                $fields = null;

                while ($row = $query->getUnbufferedRow('array')) {
                    if ($fields === null) {
                        $fields = '`' . implode('`, `', array_keys($row)) . '`';
                    }

                    $escapedValues = [];
                    foreach ($row as $val) {
                        if ($val === null) {
                            $escapedValues[] = 'NULL';
                        } elseif (is_numeric($val) && !is_string($val)) {
                            $escapedValues[] = $val;
                        } else {
                            $escapedValues[] = $db->escape($val);
                        }
                    }
                    $batch[] = '(' . implode(', ', $escapedValues) . ')';

                    if (count($batch) >= $batchSize) {
                        echo "INSERT INTO `" . $table . "` (" . $fields . ") VALUES\n" . implode(",\n", $batch) . ";\n";
                        $batch = [];
                        flush();
                    }
                }

                if (!empty($batch)) {
                    echo "INSERT INTO `" . $table . "` (" . $fields . ") VALUES\n" . implode(",\n", $batch) . ";\n";
                    flush();
                }
                echo "\n";
            }
        }

        echo "COMMIT;\n";
        echo "SET FOREIGN_KEY_CHECKS=1;\n";
        echo "-- Akhir Cadangan Basis Data ECC --\n";
        exit;
    }

    /**
     * Pembersihan & Manajemen Retensi Data Log (Housekeeping)
     * Menghapus catatan log lama (audit_logs & notifications) berdasarkan ambang batas bulan
     */
    public function purgeLogs()
    {
        if (!hasRole('admin')) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak. Hanya administrator yang dapat membersihkan log sistem.');
        }

        $retentionMonths = (int)$this->request->getPost('retention_months');
        if (!in_array($retentionMonths, [3, 6, 12], true)) {
            $retentionMonths = 12; // default 12 bulan
        }

        $target = (string)($this->request->getPost('target_table') ?? 'all');
        if (!in_array($target, ['all', 'audit_logs', 'notifications'], true)) {
            $target = 'all';
        }

        $cutoffDate = date('Y-m-d H:i:s', strtotime("-{$retentionMonths} months"));

        $db = \Config\Database::connect();
        $deletedAudit = 0;
        $deletedNotif = 0;

        $db->transStart();

        if ($target === 'all' || $target === 'audit_logs') {
            $db->table('audit_logs')
               ->where('created_at <', $cutoffDate)
               ->delete();
            $deletedAudit = (int)$db->affectedRows();
        }

        if ($target === 'all' || $target === 'notifications') {
            $db->table('notifications')
               ->where('created_at <', $cutoffDate)
               ->delete();
            $deletedNotif = (int)$db->affectedRows();
        }

        $db->transComplete();

        if ($db->transStatus() === false) {
            return redirect()->back()->with('error', 'Gagal membersihkan log. Silakan coba lagi.');
        }

        // Catat jejak audit atas pembersihan log
        helper('audit');
        if (function_exists('log_audit')) {
            $currentUserId = session()->get('id') ?? session()->get('user_id');
            log_audit(
                'PURGE_OLD_LOGS',
                'system',
                $currentUserId,
                null,
                [
                    'retention_months' => $retentionMonths,
                    'cutoff_date'      => $cutoffDate,
                    'deleted_audit'    => $deletedAudit,
                    'deleted_notif'    => $deletedNotif,
                    'target'           => $target
                ]
            );
        }

        $totalDeleted = $deletedAudit + $deletedNotif;
        $msg = $totalDeleted > 0
            ? "Pembersihan berhasil. Sebanyak {$totalDeleted} catatan log yang berusia lebih dari {$retentionMonths} bulan telah dibersihkan."
            : "Tidak ada catatan log yang berusia lebih dari {$retentionMonths} bulan. Seluruh data masih dalam rentang waktu aktif.";

        return redirect()->back()->with('success', $msg);
    }

    /**
     * Pembersihan berkas log aplikasi harian (writable/logs/log-YYYY-MM-DD.log).
     */
    public function purgeAppLogs()
    {
        if (!hasRole('admin')) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak.');
        }

        $retentionDays = (int) $this->request->getPost('retention_days');
        if (!in_array($retentionDays, [7, 14, 30, 90], true)) {
            $retentionDays = 30;
        }

        $result = (new AppLogService())->purgeOlderThanDays($retentionDays);

        helper('audit');
        if (function_exists('log_audit')) {
            $currentUserId = session()->get('id') ?? session()->get('user_id');
            log_audit(
                'PURGE_APP_LOGS',
                'system',
                $currentUserId,
                null,
                $result
            );
        }

        if ($result['deleted_files'] > 0) {
            $freed = number_format($result['freed_mb'], 2, ',', '.');
            $msg = "Pembersihan berhasil. Sebanyak {$result['deleted_files']} berkas log aplikasi ({$freed} MB) yang berusia lebih dari {$result['retention_days']} hari telah dihapus.";
        } else {
            $msg = "Tidak ada berkas log aplikasi yang berusia lebih dari {$result['retention_days']} hari.";
        }

        return redirect()->back()->with('success', $msg);
    }
}
