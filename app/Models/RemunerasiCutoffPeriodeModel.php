<?php

namespace App\Models;

use CodeIgniter\Model;

class RemunerasiCutoffPeriodeModel extends Model
{
    protected $table            = 'remunerasi_cutoff_periode';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'periode_tahun',
        'periode_bulan',
        'cutoff_at',
        'status',
        'closed_by',
        'closed_at',
        'total_pegawai',
        'total_dokumen_disetujui',
        'catatan',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    public function findByPeriode(int $tahun, int $bulan): ?array
    {
        $row = $this->where('periode_tahun', $tahun)
            ->where('periode_bulan', $bulan)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function isPeriodeDitutup(int $tahun, int $bulan): bool
    {
        $row = $this->findByPeriode($tahun, $bulan);
        return $row !== null && ($row['status'] ?? '') === 'DITUTUP';
    }
}
