<?php

namespace App\Models;

use CodeIgniter\Model;

class RefBobotTugasTambahanModel extends Model
{
    protected $table            = 'ref_bobot_tugas_tambahan';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_level',
        'urutan_level',
        'nama_level',
        'kategori_peran',
        'contoh_penugasan',
        'bobot_maksimal',
        'is_default_piket',
        'is_aktif',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function getActiveLevels(): array
    {
        return $this->where('is_aktif', 1)
            ->orderBy('urutan_level', 'ASC')
            ->findAll();
    }

    public function findByKode(string $kodeLevel): ?array
    {
        $row = $this->where('kode_level', trim($kodeLevel))->first();
        return is_array($row) ? $row : null;
    }

    public function getDefaultPiketLevel(): ?array
    {
        $row = $this->where('is_aktif', 1)
            ->where('is_default_piket', 1)
            ->orderBy('urutan_level', 'ASC')
            ->first();

        return is_array($row) ? $row : $this->findByKode('LVL_4');
    }
}
