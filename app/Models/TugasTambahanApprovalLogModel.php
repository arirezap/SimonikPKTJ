<?php

namespace App\Models;

use CodeIgniter\Model;

class TugasTambahanApprovalLogModel extends Model
{
    protected $table            = 'tugas_tambahan_approval_logs';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'pengajuan_id',
        'actor_id',
        'aksi',
        'status_sebelum',
        'status_sesudah',
        'kode_level_sebelum',
        'kode_level_sesudah',
        'persentase_sebelum',
        'persentase_sesudah',
        'catatan',
        'created_at',
    ];

    protected $useTimestamps = false;

    public function getTimeline(int $pengajuanId): array
    {
        return $this->select('tugas_tambahan_approval_logs.*, users.nama_lengkap AS nama_aktor')
            ->join('users', 'users.id = tugas_tambahan_approval_logs.actor_id', 'left')
            ->where('tugas_tambahan_approval_logs.pengajuan_id', $pengajuanId)
            ->orderBy('tugas_tambahan_approval_logs.created_at', 'ASC')
            ->orderBy('tugas_tambahan_approval_logs.id', 'ASC')
            ->findAll();
    }
}
