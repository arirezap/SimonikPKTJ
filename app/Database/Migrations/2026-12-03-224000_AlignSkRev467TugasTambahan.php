<?php

namespace App\Database\Migrations;

use CodeIgniter\Database\Migration;

class AlignSkRev467TugasTambahan extends Migration
{
    public function up()
    {
        if ($this->db->tableExists('ref_bobot_tugas_tambahan')) {
            $this->db->table('ref_bobot_tugas_tambahan')
                ->where('kode_level', 'LVL_4')
                ->update([
                    'contoh_penugasan' => 'PIC (Person in Charge), koordinator kecil.',
                    'is_default_piket' => 0,
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);

            $this->db->table('ref_bobot_tugas_tambahan')
                ->where('is_default_piket', 1)
                ->update([
                    'is_default_piket' => 0,
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);
        }

        if ($this->db->tableExists('settings')) {
            $this->db->table('settings')
                ->where('setting_key', 'remun_tt_enabled')
                ->update([
                    'description' => 'Aktifkan (ON) untuk membuka pengajuan dan penilaian Tugas Tambahan Remunerasi BLU sesuai SK Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026.',
                    'updated_at'  => date('Y-m-d H:i:s'),
                ]);
        }
    }

    public function down()
    {
        if ($this->db->tableExists('ref_bobot_tugas_tambahan')) {
            $this->db->table('ref_bobot_tugas_tambahan')
                ->where('kode_level', 'LVL_4')
                ->update([
                    'contoh_penugasan' => 'PIC (Person in Charge), koordinator kecil, atau piket Pembina, Perwira Dinas, dan Perwira Jaga',
                    'is_default_piket' => 1,
                    'updated_at'       => date('Y-m-d H:i:s'),
                ]);
        }
    }
}
