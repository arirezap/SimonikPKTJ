<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

/**
 * Migrasi Modul Magang Luar Negeri (ECC 2.0):
 * - magang_ln_negara: Master negara tujuan & bahasa utama (dapat ditambah pengelola).
 * - magang_ln_program: Program magang & kontrol buka/tutup pendaftaran.
 * - magang_ln_peminat: Pengajuan taruna/i beserta kemampuan bahasa awal.
 * - magang_ln_pelatihan: Catatan kehadiran & nilai tes pelatihan bahasa oleh pengawas/pusbangkar/penyelenggara.
 */
class CreateMagangLuarNegeriTables extends Migration
{
    public function up()
    {
        // 1. Master Negara Tujuan
        if (!$this->db->tableExists('magang_ln_negara')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'kode_negara' => ['type' => 'VARCHAR', 'constraint' => 16],
                'nama_negara' => ['type' => 'VARCHAR', 'constraint' => 100],
                'bahasa_utama' => ['type' => 'VARCHAR', 'constraint' => 100],
                'standar_bahasa' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'is_aktif' => ['type' => 'TINYINT', 'constraint' => 1, 'default' => 1],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('kode_negara', 'uq_magang_ln_negara_kode');
            $this->forge->createTable('magang_ln_negara', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        // 2. Program Magang Luar Negeri
        if (!$this->db->tableExists('magang_ln_program')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'kode_program' => ['type' => 'VARCHAR', 'constraint' => 40],
                'negara_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nama_program' => ['type' => 'VARCHAR', 'constraint' => 180],
                'mitra_penyelenggara' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'kuota' => ['type' => 'INT', 'constraint' => 11, 'null' => true],
                'tanggal_buka' => ['type' => 'DATE', 'null' => true],
                'tanggal_tutup' => ['type' => 'DATE', 'null' => true],
                'status_pendaftaran' => ['type' => 'ENUM', 'constraint' => ['draf', 'dibuka', 'ditutup'], 'default' => 'dibuka'],
                'syarat_bahasa' => ['type' => 'VARCHAR', 'constraint' => 255, 'null' => true],
                'keterangan' => ['type' => 'TEXT', 'null' => true],
                'dibuat_oleh' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey('kode_program', 'uq_magang_ln_program_kode');
            $this->forge->addKey('negara_id', false, false, 'idx_magang_ln_program_negara');
            $this->forge->addKey('status_pendaftaran', false, false, 'idx_magang_ln_program_status');
            $this->forge->createTable('magang_ln_program', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        // 3. Peminat (Taruna/i) & Kemampuan Bahasa Awal
        if (!$this->db->tableExists('magang_ln_peminat')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'program_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nomor_taruna' => ['type' => 'VARCHAR', 'constraint' => 30],
                'bahasa_dikuasai' => ['type' => 'VARCHAR', 'constraint' => 120],
                'tingkat_bahasa' => ['type' => 'ENUM', 'constraint' => ['belum_bisa', 'dasar', 'menengah', 'mahir'], 'default' => 'dasar'],
                'sertifikat_bahasa' => ['type' => 'VARCHAR', 'constraint' => 150, 'null' => true],
                'skor_bahasa_awal' => ['type' => 'VARCHAR', 'constraint' => 50, 'null' => true],
                'motivasi' => ['type' => 'TEXT', 'null' => true],
                'status_peminat' => ['type' => 'ENUM', 'constraint' => ['diajukan', 'diterima_pelatihan', 'lulus_seleksi', 'berangkat', 'selesai', 'ditolak'], 'default' => 'diajukan'],
                'catatan_seleksi' => ['type' => 'TEXT', 'null' => true],
                'tanggal_daftar' => ['type' => 'DATETIME', 'null' => true],
                'diverifikasi_oleh' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'tanggal_verifikasi' => ['type' => 'DATE', 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(['program_id', 'nomor_taruna'], 'uq_magang_ln_peminat_prog_taruna');
            $this->forge->addKey('nomor_taruna', false, false, 'idx_magang_ln_peminat_taruna');
            $this->forge->addKey('status_peminat', false, false, 'idx_magang_ln_peminat_status');
            $this->forge->createTable('magang_ln_peminat', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        // 4. Pelatihan Bahasa (Kehadiran & Nilai Tes)
        if (!$this->db->tableExists('magang_ln_pelatihan')) {
            $this->forge->addField([
                'id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true, 'auto_increment' => true],
                'peminat_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nomor_taruna' => ['type' => 'VARCHAR', 'constraint' => 30],
                'program_id' => ['type' => 'INT', 'constraint' => 11, 'unsigned' => true],
                'nama_pelatihan' => ['type' => 'VARCHAR', 'constraint' => 180],
                'penyelenggara' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'tanggal_sesi' => ['type' => 'DATE'],
                'jenis_catatan' => ['type' => 'ENUM', 'constraint' => ['kehadiran', 'nilai_tes', 'gabungan'], 'default' => 'gabungan'],
                'status_kehadiran' => ['type' => 'ENUM', 'constraint' => ['hadir', 'izin', 'sakit', 'alfa'], 'default' => 'hadir'],
                'materi_atau_tes' => ['type' => 'VARCHAR', 'constraint' => 180, 'null' => true],
                'nilai_tes' => ['type' => 'DECIMAL', 'constraint' => '6,2', 'null' => true],
                'level_capaian' => ['type' => 'VARCHAR', 'constraint' => 80, 'null' => true],
                'catatan_pengawas' => ['type' => 'TEXT', 'null' => true],
                'diinput_oleh' => ['type' => 'VARCHAR', 'constraint' => 120, 'null' => true],
                'created_at' => ['type' => 'DATETIME', 'null' => true],
                'updated_at' => ['type' => 'DATETIME', 'null' => true],
            ]);
            $this->forge->addKey('id', true);
            $this->forge->addKey('peminat_id', false, false, 'idx_magang_ln_pelatihan_peminat');
            $this->forge->addKey('nomor_taruna', false, false, 'idx_magang_ln_pelatihan_taruna');
            $this->forge->addKey('program_id', false, false, 'idx_magang_ln_pelatihan_program');
            $this->forge->addKey('tanggal_sesi', false, false, 'idx_magang_ln_pelatihan_tanggal');
            $this->forge->createTable('magang_ln_pelatihan', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        // Seed idempoten Negara Tujuan awal: Jepang
        $now    = date('Y-m-d H:i:s');
        $negara = $this->db->table('magang_ln_negara')->where('kode_negara', 'JP')->get()->getRowArray();
        if (!$negara) {
            $this->db->table('magang_ln_negara')->insert([
                'kode_negara'    => 'JP',
                'nama_negara'    => 'Jepang',
                'bahasa_utama'   => 'Bahasa Jepang',
                'standar_bahasa' => 'JLPT N4 / JFT-Basic A2',
                'is_aktif'       => 1,
                'created_at'     => $now,
                'updated_at'     => $now,
            ]);
            $negaraId = (int) $this->db->insertID();
        } else {
            $negaraId = (int) $negara['id'];
        }

        // Seed idempoten Program awal: Magang Jepang 2026 (Dibuka)
        $program = $this->db->table('magang_ln_program')->where('kode_program', 'MLN-JP-2026')->get()->getRowArray();
        if (!$program && $negaraId > 0) {
            $this->db->table('magang_ln_program')->insert([
                'kode_program'        => 'MLN-JP-2026',
                'negara_id'           => $negaraId,
                'nama_program'        => 'Program Magang Luar Negeri Jepang 2026',
                'mitra_penyelenggara' => 'Pusbangkar & LPK Mitra Jepang',
                'kuota'               => 30,
                'tanggal_buka'        => null,
                'tanggal_tutup'       => null,
                'status_pendaftaran'  => 'dibuka',
                'syarat_bahasa'       => 'Mengikuti Pelatihan Bahasa Jepang / Target JLPT N4 atau JFT-Basic A2',
                'keterangan'          => 'Pendaftaran peminat magang luar negeri tujuan Jepang bagi taruna/i PKTJ.',
                'dibuat_oleh'         => 'Sistem ECC 2.0',
                'created_at'          => $now,
                'updated_at'          => $now,
            ]);
        }
    }

    public function down()
    {
        $this->forge->dropTable('magang_ln_pelatihan', true);
        $this->forge->dropTable('magang_ln_peminat', true);
        $this->forge->dropTable('magang_ln_program', true);
        $this->forge->dropTable('magang_ln_negara', true);
    }
}
