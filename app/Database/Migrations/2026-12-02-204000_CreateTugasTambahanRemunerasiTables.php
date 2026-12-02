<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTugasTambahanRemunerasiTables extends Migration
{
    public function up()
    {
        // 1. Tambah kolom pemetaan Kepala Unit & Unit Ketarunaan pada unit_kerja (idempoten)
        if (!$this->db->fieldExists('kepala_unit_id', 'unit_kerja')) {
            $this->db->query(
                "ALTER TABLE `unit_kerja`
                 ADD COLUMN `kepala_unit_id` INT UNSIGNED NULL DEFAULT NULL AFTER `parent_unit_id`,
                 ADD INDEX `idx_unit_kerja_kepala_unit_id` (`kepala_unit_id`)"
            );
        }

        if (!$this->db->fieldExists('koordinator_approver_id', 'unit_kerja')) {
            $this->db->query(
                "ALTER TABLE `unit_kerja`
                 ADD COLUMN `koordinator_approver_id` INT UNSIGNED NULL DEFAULT NULL AFTER `kepala_unit_id`,
                 ADD INDEX `idx_unit_kerja_koordinator_id` (`koordinator_approver_id`)"
            );
        }

        if (!$this->db->fieldExists('is_unit_ketarunaan', 'unit_kerja')) {
            $this->db->query(
                "ALTER TABLE `unit_kerja`
                 ADD COLUMN `is_unit_ketarunaan` TINYINT(1) NOT NULL DEFAULT 0 AFTER `koordinator_approver_id`"
            );
        }

        // Tandai Pusat Pengembangan/Pembangunan Karakter sebagai unit tujuan otomatis Piket Ketarunaan
        $this->db->query(
            "UPDATE `unit_kerja`
             SET `is_unit_ketarunaan` = 1
             WHERE `nama_unit` LIKE '%Pengembangan Karakter%'
                OR `nama_unit` LIKE '%Pembangunan Karakter%'"
        );

        // Auto-backfill kepala_unit_id pada unit yang memiliki tepat 1 pejabat aktif (manajemen/kabag)
        $units = $this->db->table('unit_kerja')
            ->select('id, parent_unit, kepala_unit_id')
            ->where('kepala_unit_id IS NULL', null, false)
            ->get()
            ->getResultArray();

        foreach ($units as $u) {
            if (($u['parent_unit'] ?? '') === 'pimpinan') {
                continue;
            }
            $leaders = $this->db->table('users')
                ->select('id')
                ->where('unit_id', (int) $u['id'])
                ->whereIn('role', ['manajemen', 'kabag_aak', 'kabag_kuk'])
                ->where('status_pegawai', 'aktif')
                ->orderBy('id', 'ASC')
                ->get()
                ->getResultArray();

            if (count($leaders) === 1) {
                $this->db->table('unit_kerja')
                    ->where('id', (int) $u['id'])
                    ->update(['kepala_unit_id' => (int) $leaders[0]['id']]);
            }
        }

        // 2. Tabel Master Skala Bobot Tugas Tambahan (SK Direktur PKTJ 2026 Pasal 4)
        if (!$this->db->tableExists('ref_bobot_tugas_tambahan')) {
            $this->db->query(
                "CREATE TABLE `ref_bobot_tugas_tambahan` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kode_level` VARCHAR(10) NOT NULL,
                    `urutan_level` TINYINT UNSIGNED NOT NULL,
                    `nama_level` VARCHAR(60) NOT NULL,
                    `kategori_peran` VARCHAR(100) NOT NULL,
                    `contoh_penugasan` TEXT NULL,
                    `bobot_maksimal` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
                    `is_default_piket` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_aktif` TINYINT(1) NOT NULL DEFAULT 1,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_rbtt_kode_level` (`kode_level`),
                    KEY `idx_rbtt_aktif_urutan` (`is_aktif`, `urutan_level`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // Seed 6 level bobot resmi (idempoten via cek kode_level)
        $now = date('Y-m-d H:i:s');
        $masterLevels = [
            [
                'kode_level'       => 'LVL_1',
                'urutan_level'     => 1,
                'nama_level'       => 'Level 1',
                'kategori_peran'   => 'Partisipasi Sederhana',
                'contoh_penugasan' => 'Peserta rapat/forum',
                'bobot_maksimal'   => 0.25,
                'is_default_piket' => 0,
            ],
            [
                'kode_level'       => 'LVL_2',
                'urutan_level'     => 2,
                'nama_level'       => 'Level 2',
                'kategori_peran'   => 'Pelaksana Ringan',
                'contoh_penugasan' => 'Notulis, moderator, atau tim dokumentasi',
                'bobot_maksimal'   => 0.50,
                'is_default_piket' => 0,
            ],
            [
                'kode_level'       => 'LVL_3',
                'urutan_level'     => 3,
                'nama_level'       => 'Level 3',
                'kategori_peran'   => 'Pelaksana Aktif',
                'contoh_penugasan' => 'Anggota panitia/tim kerja',
                'bobot_maksimal'   => 0.75,
                'is_default_piket' => 0,
            ],
            [
                'kode_level'       => 'LVL_4',
                'urutan_level'     => 4,
                'nama_level'       => 'Level 4',
                'kategori_peran'   => 'Tanggung Jawab Menengah',
                'contoh_penugasan' => 'PIC (Person in Charge), koordinator kecil, atau piket Pembina, Perwira Dinas, dan Perwira Jaga',
                'bobot_maksimal'   => 1.00,
                'is_default_piket' => 1,
            ],
            [
                'kode_level'       => 'LVL_5',
                'urutan_level'     => 5,
                'nama_level'       => 'Level 5',
                'kategori_peran'   => 'Koordinator Utama',
                'contoh_penugasan' => 'Sekretaris tim atau koordinator utama kegiatan',
                'bobot_maksimal'   => 1.25,
                'is_default_piket' => 0,
            ],
            [
                'kode_level'       => 'LVL_6',
                'urutan_level'     => 6,
                'nama_level'       => 'Level 6',
                'kategori_peran'   => 'Ketua / Penanggung Jawab',
                'contoh_penugasan' => 'Ketua tim atau project coordinator',
                'bobot_maksimal'   => 1.50,
                'is_default_piket' => 0,
            ],
        ];

        foreach ($masterLevels as $lvl) {
            $exists = $this->db->table('ref_bobot_tugas_tambahan')
                ->where('kode_level', $lvl['kode_level'])
                ->countAllResults();
            if ($exists === 0) {
                $lvl['is_aktif']   = 1;
                $lvl['created_at'] = $now;
                $lvl['updated_at'] = $now;
                $this->db->table('ref_bobot_tugas_tambahan')->insert($lvl);
            }
        }

        // 3. Tabel Transaksi Induk Penugasan Tugas Tambahan Remunerasi BLU (mendukung kegiatan 1 hari & multi-hari)
        if (!$this->db->tableExists('tugas_tambahan_remunerasi')) {
            $this->db->query(
                "CREATE TABLE `tugas_tambahan_remunerasi` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `kode_pengajuan` VARCHAR(32) NOT NULL,
                    `user_id` INT UNSIGNED NOT NULL,
                    `unit_asal_id` INT UNSIGNED NULL DEFAULT NULL,
                    `periode_tahun` SMALLINT UNSIGNED NOT NULL,
                    `periode_bulan` TINYINT UNSIGNED NOT NULL,
                    `tanggal_mulai` DATE NOT NULL,
                    `tanggal_selesai` DATE NOT NULL,
                    `judul_kegiatan` VARCHAR(255) NOT NULL,
                    `uraian_kegiatan` TEXT NULL,
                    `kategori_penugasan` ENUM('REGULER','PIKET_PEMBINA','PIKET_PERWIRA_DINAS','PIKET_PERWIRA_JAGA') NOT NULL DEFAULT 'REGULER',
                    `unit_tujuan_id` INT UNSIGNED NOT NULL,
                    `nomor_surat_tugas` VARCHAR(120) NOT NULL DEFAULT '',
                    `nomor_surat_norm` VARCHAR(120) NOT NULL DEFAULT '',
                    `tanggal_surat_tugas` DATE NULL DEFAULT NULL,
                    `is_luar_tupoksi` TINYINT(1) NOT NULL DEFAULT 1,
                    `is_perjadin` TINYINT(1) NOT NULL DEFAULT 0,
                    `is_reward_lain` TINYINT(1) NOT NULL DEFAULT 0,
                    `klasifikasi` ENUM('JENIS_1','JENIS_2','JENIS_3') NOT NULL DEFAULT 'JENIS_3',
                    `kode_level_bobot_awal` VARCHAR(10) NULL DEFAULT NULL,
                    `kode_level_bobot` VARCHAR(10) NULL DEFAULT NULL,
                    `bobot_maksimal_snapshot` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
                    `bukti_dasar_url` VARCHAR(500) NULL DEFAULT NULL,
                    `bukti_output_url` VARCHAR(500) NULL DEFAULT NULL,
                    `persentase_capaian` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
                    `bobot_final` DECIMAL(4,2) NOT NULL DEFAULT 0.00,
                    `butuh_dua_tahap` TINYINT(1) NOT NULL DEFAULT 0,
                    `approver_1_id` INT UNSIGNED NULL DEFAULT NULL,
                    `approved_1_by` INT UNSIGNED NULL DEFAULT NULL,
                    `approved_1_at` DATETIME NULL DEFAULT NULL,
                    `catatan_approver_1` TEXT NULL,
                    `approver_2_id` INT UNSIGNED NULL DEFAULT NULL,
                    `approved_2_by` INT UNSIGNED NULL DEFAULT NULL,
                    `approved_2_at` DATETIME NULL DEFAULT NULL,
                    `catatan_approver_2` TEXT NULL,
                    `status_approval` ENUM('DRAFT','LOG_HARIAN','PENDING_UNIT_TUJUAN','PENDING_ATASAN','RETURNED','APPROVED','REJECTED') NOT NULL DEFAULT 'DRAFT',
                    `returned_from_stage` ENUM('UNIT_TUJUAN','ATASAN') NULL DEFAULT NULL,
                    `returned_by` INT UNSIGNED NULL DEFAULT NULL,
                    `returned_at` DATETIME NULL DEFAULT NULL,
                    `deadline_revisi` DATETIME NULL DEFAULT NULL,
                    `jumlah_revisi` TINYINT UNSIGNED NOT NULL DEFAULT 0,
                    `rejected_reason` ENUM('AUTO_SLA_EXPIRED','AUTO_CUTOFF_EXPIRED','APPROVER_REJECTED') NULL DEFAULT NULL,
                    `rejected_at` DATETIME NULL DEFAULT NULL,
                    `is_locked` TINYINT(1) NOT NULL DEFAULT 0,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_ttr_kode_pengajuan` (`kode_pengajuan`),
                    KEY `idx_ttr_user_periode` (`user_id`, `periode_tahun`, `periode_bulan`),
                    KEY `idx_ttr_status_periode` (`status_approval`, `periode_tahun`, `periode_bulan`),
                    KEY `idx_ttr_approver1` (`approver_1_id`, `status_approval`),
                    KEY `idx_ttr_approver2` (`approver_2_id`, `status_approval`),
                    KEY `idx_ttr_deadline` (`status_approval`, `deadline_revisi`),
                    KEY `idx_ttr_anti_duplikat` (`user_id`, `nomor_surat_norm`, `kategori_penugasan`, `tanggal_mulai`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // 4. Tabel Riwayat Transisi Persetujuan (Append-Only Audit Trail)
        if (!$this->db->tableExists('tugas_tambahan_approval_logs')) {
            $this->db->query(
                "CREATE TABLE `tugas_tambahan_approval_logs` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `pengajuan_id` INT UNSIGNED NOT NULL,
                    `actor_id` INT UNSIGNED NULL DEFAULT NULL,
                    `aksi` VARCHAR(40) NOT NULL,
                    `status_sebelum` VARCHAR(30) NULL DEFAULT NULL,
                    `status_sesudah` VARCHAR(30) NOT NULL,
                    `kode_level_sebelum` VARCHAR(10) NULL DEFAULT NULL,
                    `kode_level_sesudah` VARCHAR(10) NULL DEFAULT NULL,
                    `persentase_sebelum` DECIMAL(5,2) NULL DEFAULT NULL,
                    `persentase_sesudah` DECIMAL(5,2) NULL DEFAULT NULL,
                    `catatan` TEXT NULL,
                    `created_at` DATETIME NOT NULL,
                    PRIMARY KEY (`id`),
                    KEY `idx_ttal_pengajuan` (`pengajuan_id`, `created_at`),
                    KEY `idx_ttal_actor` (`actor_id`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // 5. Tabel Kunci Tutup Buku (Cut-Off) Remunerasi Bulanan
        if (!$this->db->tableExists('remunerasi_cutoff_periode')) {
            $this->db->query(
                "CREATE TABLE `remunerasi_cutoff_periode` (
                    `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                    `periode_tahun` SMALLINT UNSIGNED NOT NULL,
                    `periode_bulan` TINYINT UNSIGNED NOT NULL,
                    `cutoff_at` DATETIME NOT NULL,
                    `status` ENUM('TERBUKA','DITUTUP') NOT NULL DEFAULT 'TERBUKA',
                    `closed_by` INT UNSIGNED NULL DEFAULT NULL,
                    `closed_at` DATETIME NULL DEFAULT NULL,
                    `total_pegawai` INT UNSIGNED NOT NULL DEFAULT 0,
                    `total_dokumen_disetujui` INT UNSIGNED NOT NULL DEFAULT 0,
                    `catatan` VARCHAR(255) NULL DEFAULT NULL,
                    `created_at` DATETIME NULL DEFAULT NULL,
                    `updated_at` DATETIME NULL DEFAULT NULL,
                    PRIMARY KEY (`id`),
                    UNIQUE KEY `uk_rcp_periode` (`periode_tahun`, `periode_bulan`),
                    KEY `idx_rcp_status` (`status`)
                ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
            );
        }

        // 6. Tambah tautan opsional Parent-Child pada log_tugas_tambahan (aman untuk 4.882 data historis)
        if ($this->db->tableExists('log_tugas_tambahan') && !$this->db->fieldExists('tugas_tambahan_remunerasi_id', 'log_tugas_tambahan')) {
            $this->db->query(
                "ALTER TABLE `log_tugas_tambahan`
                 ADD COLUMN `tugas_tambahan_remunerasi_id` INT UNSIGNED NULL DEFAULT NULL AFTER `user_id`,
                 ADD INDEX `idx_ltt_remun_id` (`tugas_tambahan_remunerasi_id`)"
            );
        }

        // 7. Seed parameter pengaturan default di tabel settings (idempoten)
        if ($this->db->tableExists('settings')) {
            $defaultSettings = [
                'remun_tt_enabled' => [
                    'setting_name'  => 'Status Modul Tugas Tambahan Remunerasi BLU',
                    'setting_value' => '0',
                    'description'   => 'Aktifkan (ON) untuk membuka pengajuan dan penilaian Tugas Tambahan Remunerasi BLU sesuai SK Direktur PKTJ 2026.',
                ],
                'remun_tt_cutoff_day' => [
                    'setting_name'  => 'Tanggal Batas Cut-Off Remunerasi Bulanan',
                    'setting_value' => '0',
                    'description'   => 'Isi 0 untuk akhir bulan berjalan, atau 1 sampai 15 untuk tanggal batas di bulan berikutnya.',
                ],
                'remun_tt_cutoff_time' => [
                    'setting_name'  => 'Jam Batas Cut-Off Remunerasi Bulanan',
                    'setting_value' => '23:59',
                    'description'   => 'Jam batas akhir (WIB) pengajuan, revisi, dan persetujuan pada tanggal cut-off bulanan.',
                ],
                'remun_tt_sla_hari_kerja' => [
                    'setting_name'  => 'Batas Waktu Revisi Tugas Tambahan (Hari Kerja)',
                    'setting_value' => '1',
                    'description'   => 'Jumlah hari kerja bagi pegawai untuk memperbaiki bukti output setelah dikembalikan pejabat pemeriksa.',
                ],
                'remun_tt_max_revisi' => [
                    'setting_name'  => 'Batas Maksimal Siklus Revisi',
                    'setting_value' => '1',
                    'description'   => 'Jumlah maksimal kesempatan perbaikan bukti output per pengajuan tugas tambahan.',
                ],
                'remun_tt_max_bobot_item' => [
                    'setting_name'  => 'Batas Maksimal Bobot per Dokumen (%)',
                    'setting_value' => '1.50',
                    'description'   => 'Batas bobot maksimal yang dapat dibayarkan untuk 1 dokumen tugas tambahan sesuai SK Direktur.',
                ],
                'remun_tt_max_bobot_bulanan' => [
                    'setting_name'  => 'Plafon Total Bobot Bulanan per Pegawai (%)',
                    'setting_value' => '0',
                    'description'   => 'Isi 0 jika tanpa batas akumulasi bulanan, atau masukkan batas maksimal persentase per bulan (contoh: 5.00).',
                ],
            ];

            foreach ($defaultSettings as $key => $cfg) {
                $exists = $this->db->table('settings')->where('setting_key', $key)->countAllResults();
                if ($exists === 0) {
                    $this->db->table('settings')->insert([
                        'setting_key'   => $key,
                        'setting_name'  => $cfg['setting_name'],
                        'setting_value' => $cfg['setting_value'],
                        'description'   => $cfg['description'],
                        'created_at'    => $now,
                        'updated_at'    => $now,
                    ]);
                }
            }
        }
    }

    public function down()
    {
        if ($this->db->tableExists('log_tugas_tambahan') && $this->db->fieldExists('tugas_tambahan_remunerasi_id', 'log_tugas_tambahan')) {
            $this->db->query(
                "ALTER TABLE `log_tugas_tambahan`
                 DROP INDEX `idx_ltt_remun_id`,
                 DROP COLUMN `tugas_tambahan_remunerasi_id`"
            );
        }

        $this->forge->dropTable('remunerasi_cutoff_periode', true);
        $this->forge->dropTable('tugas_tambahan_approval_logs', true);
        $this->forge->dropTable('tugas_tambahan_remunerasi', true);
        $this->forge->dropTable('ref_bobot_tugas_tambahan', true);

        if ($this->db->fieldExists('is_unit_ketarunaan', 'unit_kerja')) {
            $this->db->query("ALTER TABLE `unit_kerja` DROP COLUMN `is_unit_ketarunaan`");
        }
        if ($this->db->fieldExists('koordinator_approver_id', 'unit_kerja')) {
            $this->db->query("ALTER TABLE `unit_kerja` DROP INDEX `idx_unit_kerja_koordinator_id`, DROP COLUMN `koordinator_approver_id`");
        }
        if ($this->db->fieldExists('kepala_unit_id', 'unit_kerja')) {
            $this->db->query("ALTER TABLE `unit_kerja` DROP INDEX `idx_unit_kerja_kepala_unit_id`, DROP COLUMN `kepala_unit_id`");
        }

        if ($this->db->tableExists('settings')) {
            $this->db->table('settings')->whereIn('setting_key', [
                'remun_tt_enabled',
                'remun_tt_cutoff_day',
                'remun_tt_cutoff_time',
                'remun_tt_sla_hari_kerja',
                'remun_tt_max_revisi',
                'remun_tt_max_bobot_item',
                'remun_tt_max_bobot_bulanan',
            ])->delete();
        }
    }
}
