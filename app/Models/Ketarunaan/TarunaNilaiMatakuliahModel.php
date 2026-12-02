<?php

namespace App\Models\Ketarunaan;

use CodeIgniter\Model;

class TarunaNilaiMatakuliahModel extends Model
{
    protected $table            = 'taruna_nilai_matakuliah';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $protectFields    = true;
    protected $allowedFields    = [
        'nomor_taruna',
        'tahun_akademik_id',
        'program_studi_id',
        'tahun_ajaran',
        'semester',
        'kode_matakuliah',
        'nama_matakuliah',
        'sks',
        'nilai_tugas',
        'nilai_praktek',
        'nilai_uts',
        'nilai_uas',
        'nilai_angka',
        'nilai_huruf',
        'bobot_nilai',
        'mutu',
        'sumber_data',
        'created_at',
        'updated_at',
    ];

    protected $useTimestamps = true;
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';
}
