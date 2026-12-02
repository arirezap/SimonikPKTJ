<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class CreateTarunaNilaiMatakuliahTable extends Migration
{
    public function up(): void
    {
        if (!$this->db->tableExists('taruna_nilai_matakuliah')) {
            $this->forge->addField([
                'id' => [
                    'type'           => 'INT',
                    'constraint'     => 10,
                    'unsigned'       => true,
                    'auto_increment' => true,
                ],
                'nomor_taruna' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'tahun_akademik_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                    'null'       => true,
                    'default'    => null,
                ],
                'program_studi_id' => [
                    'type'       => 'INT',
                    'constraint' => 10,
                    'unsigned'   => true,
                ],
                'tahun_ajaran' => [
                    'type'       => 'INT',
                    'constraint' => 4,
                ],
                'semester' => [
                    'type'       => 'INT',
                    'constraint' => 2,
                    'default'    => 1,
                ],
                'kode_matakuliah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 30,
                ],
                'nama_matakuliah' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 180,
                ],
                'sks' => [
                    'type'       => 'INT',
                    'constraint' => 3,
                    'default'    => 2,
                ],
                'nilai_tugas' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'nilai_praktek' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'nilai_uts' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'nilai_uas' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'nilai_angka' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '5,2',
                    'default'    => 0.00,
                ],
                'nilai_huruf' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 5,
                ],
                'bobot_nilai' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '4,2',
                    'default'    => 0.00,
                ],
                'mutu' => [
                    'type'       => 'DECIMAL',
                    'constraint' => '6,2',
                    'default'    => 0.00,
                ],
                'sumber_data' => [
                    'type'       => 'VARCHAR',
                    'constraint' => 100,
                    'default'    => 'SIAKAD PKTJ',
                ],
                'created_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
                'updated_at' => [
                    'type' => 'DATETIME',
                    'null' => true,
                ],
            ]);

            $this->forge->addKey('id', true);
            $this->forge->addUniqueKey(
                ['nomor_taruna', 'tahun_ajaran', 'semester', 'kode_matakuliah', 'nama_matakuliah'],
                'uniq_nilai_mk_taruna'
            );
            $this->forge->addKey(['nomor_taruna', 'semester'], false, false, 'idx_nilai_mk_taruna_sem');
            $this->forge->addKey(['tahun_akademik_id', 'program_studi_id'], false, false, 'idx_nilai_mk_ta_prodi');

            $this->forge->createTable('taruna_nilai_matakuliah', true, [
                'ENGINE'  => 'InnoDB',
                'CHARSET' => 'utf8mb4',
                'COLLATE' => 'utf8mb4_unicode_ci',
            ]);
        }

        if ($this->db->tableExists('taruna_nilai_ip')) {
            $newFields = [];
            if (!$this->db->fieldExists('sks_tempuh', 'taruna_nilai_ip')) {
                $newFields['sks_tempuh'] = [
                    'type'       => 'INT',
                    'constraint' => 3,
                    'default'    => 20,
                    'after'      => 'ip_semester',
                ];
            }
            if (!$this->db->fieldExists('jumlah_mk', 'taruna_nilai_ip')) {
                $newFields['jumlah_mk'] = [
                    'type'       => 'INT',
                    'constraint' => 3,
                    'default'    => 0,
                    'after'      => 'sks_lulus',
                ];
            }
            if (!$this->db->fieldExists('jumlah_mk_d', 'taruna_nilai_ip')) {
                $newFields['jumlah_mk_d'] = [
                    'type'       => 'INT',
                    'constraint' => 3,
                    'default'    => 0,
                    'after'      => 'jumlah_mk',
                ];
            }
            if (!$this->db->fieldExists('jumlah_mk_e', 'taruna_nilai_ip')) {
                $newFields['jumlah_mk_e'] = [
                    'type'       => 'INT',
                    'constraint' => 3,
                    'default'    => 0,
                    'after'      => 'jumlah_mk_d',
                ];
            }
            if (!empty($newFields)) {
                $this->forge->addColumn('taruna_nilai_ip', $newFields);
            }
        }
    }

    public function down(): void
    {
        if ($this->db->tableExists('taruna_nilai_ip')) {
            foreach (['jumlah_mk_e', 'jumlah_mk_d', 'jumlah_mk', 'sks_tempuh'] as $col) {
                if ($this->db->fieldExists($col, 'taruna_nilai_ip')) {
                    $this->forge->dropColumn('taruna_nilai_ip', $col);
                }
            }
        }

        $this->forge->dropTable('taruna_nilai_matakuliah', true);
    }
}
