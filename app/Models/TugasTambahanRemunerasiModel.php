<?php

namespace App\Models;

use CodeIgniter\Model;

class TugasTambahanRemunerasiModel extends Model
{
    protected $table            = 'tugas_tambahan_remunerasi';
    protected $primaryKey       = 'id';
    protected $useAutoIncrement = true;
    protected $returnType       = 'array';
    protected $useSoftDeletes   = false;
    protected $protectFields    = true;
    protected $allowedFields    = [
        'kode_pengajuan',
        'user_id',
        'unit_asal_id',
        'periode_tahun',
        'periode_bulan',
        'tanggal_mulai',
        'tanggal_selesai',
        'judul_kegiatan',
        'uraian_kegiatan',
        'kategori_penugasan',
        'unit_tujuan_id',
        'nomor_surat_tugas',
        'nomor_surat_norm',
        'tanggal_surat_tugas',
        'is_luar_tupoksi',
        'is_perjadin',
        'is_reward_lain',
        'klasifikasi',
        'kode_level_bobot_awal',
        'kode_level_bobot',
        'bobot_maksimal_snapshot',
        'bukti_dasar_url',
        'bukti_output_url',
        'persentase_capaian',
        'bobot_final',
        'butuh_dua_tahap',
        'approver_1_id',
        'approved_1_by',
        'approved_1_at',
        'catatan_approver_1',
        'approver_2_id',
        'approved_2_by',
        'approved_2_at',
        'catatan_approver_2',
        'status_approval',
        'returned_from_stage',
        'returned_by',
        'returned_at',
        'deadline_revisi',
        'jumlah_revisi',
        'rejected_reason',
        'rejected_at',
        'is_locked',
    ];

    protected $useTimestamps = true;
    protected $dateFormat    = 'datetime';
    protected $createdField  = 'created_at';
    protected $updatedField  = 'updated_at';

    /**
     * Normalisasi nomor surat untuk deteksi duplikat & pencegahan pengajuan ulang yang ditolak.
     */
    public static function normalizeNomorSurat(string $nomorSurat): string
    {
        $upper = strtoupper(trim($nomorSurat));
        return preg_replace('/[^A-Z0-9]/', '', $upper) ?? '';
    }

    /**
     * Daftar kategori piket ketarunaan sesuai SK Direktur PKTJ 2026.
     *
     * @return string[]
     */
    public static function getPiketCategories(): array
    {
        return ['PIKET_PEMBINA', 'PIKET_PERWIRA_DINAS', 'PIKET_PERWIRA_JAGA'];
    }

    public static function isPiketCategory(string $kategori): bool
    {
        return in_array($kategori, self::getPiketCategories(), true);
    }

    /**
     * Mengambil daftar penugasan milik pegawai pada tahun/bulan tertentu (bulan = null untuk semua bulan setahun).
     */
    public function getByUserPeriode(int $userId, int $tahun, ?int $bulan = null, ?string $statusFilter = null): array
    {
        $builder = $this->select(
                'tugas_tambahan_remunerasi.*, '
                . 'uk_tujuan.nama_unit AS nama_unit_tujuan, '
                . 'rb.nama_level, rb.kategori_peran, rb.bobot_maksimal AS bobot_level_ref, '
                . 'u_a1.nama_lengkap AS nama_approver_1, '
                . 'u_a2.nama_lengkap AS nama_approver_2'
            )
            ->join('unit_kerja AS uk_tujuan', 'uk_tujuan.id = tugas_tambahan_remunerasi.unit_tujuan_id', 'left')
            ->join('ref_bobot_tugas_tambahan AS rb', 'rb.kode_level = tugas_tambahan_remunerasi.kode_level_bobot', 'left')
            ->join('users AS u_a1', 'u_a1.id = COALESCE(tugas_tambahan_remunerasi.approved_1_by, tugas_tambahan_remunerasi.approver_1_id)', 'left', false)
            ->join('users AS u_a2', 'u_a2.id = COALESCE(tugas_tambahan_remunerasi.approved_2_by, tugas_tambahan_remunerasi.approver_2_id)', 'left', false)
            ->where('tugas_tambahan_remunerasi.user_id', $userId)
            ->where('tugas_tambahan_remunerasi.periode_tahun', $tahun);

        if ($bulan !== null && $bulan >= 1 && $bulan <= 12) {
            $builder->where('tugas_tambahan_remunerasi.periode_bulan', $bulan);
        }

        $statusFilter = strtoupper(trim((string) ($statusFilter ?? '')));
        if ($statusFilter === 'DIPROSES') {
            $builder->whereIn('tugas_tambahan_remunerasi.status_approval', ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN']);
        } elseif (in_array($statusFilter, ['DRAFT', 'LOG_HARIAN', 'PENDING_UNIT_TUJUAN', 'PENDING_ATASAN', 'RETURNED', 'APPROVED', 'REJECTED'], true)) {
            $builder->where('tugas_tambahan_remunerasi.status_approval', $statusFilter);
        }

        return $builder
            ->orderBy('tugas_tambahan_remunerasi.tanggal_mulai', 'DESC')
            ->orderBy('tugas_tambahan_remunerasi.id', 'DESC')
            ->findAll();
    }
}
