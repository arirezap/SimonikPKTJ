<?php

namespace App\Libraries\Remunerasi;

use App\Libraries\PenilaianKinerjaPolicy;

/**
 * TugasTambahanRemunerasiPolicy
 *
 * Sentralisasi otorisasi modul Penilaian Tugas Tambahan Remunerasi BLU:
 * pengajuan pegawai, verifikasi Kepala Unit Tujuan (Approver 1),
 * persetujuan Atasan Langsung (Approver 2), monitoring pimpinan/kepegawaian,
 * serta tutup buku (cut-off) bulanan.
 */
class TugasTambahanRemunerasiPolicy
{
    private const MONITORING_ROLES = ['admin', 'kepegawaian', 'direktur', 'wadir', 'kabag_aak', 'kabag_kuk'];
    private const CUTOFF_ROLES     = ['admin', 'kepegawaian'];

    /**
     * Cek apakah pengguna adalah pegawai yang berhak mengakses modul (bukan taruna/alumni).
     */
    public static function canAccessModule(array $user): bool
    {
        if (empty($user['id'])) {
            return false;
        }

        $roles = PenilaianKinerjaPolicy::getUserRolesList($user);
        if (empty($roles)) {
            return false;
        }

        // Taruna & alumni terisolasi dari modul kinerja/remunerasi pegawai
        $nonEmployeeOnly = array_diff($roles, ['taruna', 'alumni']);
        return !empty($nonEmployeeOnly);
    }

    /**
     * Cek apakah pengguna boleh melihat detail sebuah pengajuan.
     */
    public static function canViewPengajuan(array $actor, array $pengajuan, ?array $unitTujuan = null): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0) {
            return false;
        }

        if ($actorId === (int) ($pengajuan['user_id'] ?? 0)) {
            return true;
        }

        if (self::canViewMonitoringRekap($actor)) {
            return true;
        }

        if (self::isAssignedApprover1($actorId, $pengajuan, $unitTujuan)) {
            return true;
        }

        if ($actorId === (int) ($pengajuan['approver_2_id'] ?? 0)) {
            return true;
        }

        if ($actorId === (int) ($pengajuan['approved_1_by'] ?? 0) || $actorId === (int) ($pengajuan['approved_2_by'] ?? 0)) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah pengguna boleh mengubah atau menghapus pengajuan berstatus DRAFT.
     */
    public static function canEditOrDeleteDraft(array $actor, array $pengajuan): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0 || $actorId !== (int) ($pengajuan['user_id'] ?? 0)) {
            return false;
        }

        return ($pengajuan['status_approval'] ?? '') === 'DRAFT' && empty($pengajuan['is_locked']);
    }

    /**
     * Cek apakah pegawai boleh menarik kembali pengajuan ke status DRAFT (sebelum diproses pemeriksa).
     */
    public static function canWithdrawToDraft(array $actor, array $pengajuan): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0 || $actorId !== (int) ($pengajuan['user_id'] ?? 0)) {
            return false;
        }
        if (!empty($pengajuan['is_locked'])) {
            return false;
        }

        $status = (string) ($pengajuan['status_approval'] ?? '');
        if ($status === 'PENDING_UNIT_TUJUAN') {
            return empty($pengajuan['approved_1_by']);
        }
        if ($status === 'PENDING_ATASAN') {
            // Untuk alur 2 tahap yang sudah lolos tahap 1, tidak boleh ditarik sepihak oleh pegawai
            return empty($pengajuan['butuh_dua_tahap']) && empty($pengajuan['approved_1_by']);
        }

        return false;
    }

    /**
     * Cek apakah Atasan Langsung atau Admin berwenang menghapus pengajuan tugas tambahan staf
     * selama periode belum ditutup buku (termasuk APPROVED, PENDING, RETURNED, REJECTED, dan LOG_HARIAN).
     */
    public static function canDeleteBySupervisor(array $actor, array $pengajuan, ?int $activeAtasanId = null): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0) {
            return false;
        }

        $roles = PenilaianKinerjaPolicy::getUserRolesList($actor);
        if (in_array('admin', $roles, true)) {
            return true;
        }

        // Role wadir tidak mengelola/menilai staf sesuai aturan tata kelola ECC
        if (in_array('wadir', $roles, true)) {
            return false;
        }

        // Atasan tidak menghapus pengajuan miliknya sendiri lewat endpoint atasan
        if ($actorId === (int) ($pengajuan['user_id'] ?? 0)) {
            return false;
        }

        if ($actorId === (int) ($pengajuan['approver_2_id'] ?? 0)) {
            return true;
        }

        if ($activeAtasanId !== null && $activeAtasanId > 0 && $actorId === $activeAtasanId) {
            return true;
        }

        return false;
    }

    /**
     * Cek apakah pegawai boleh mengunggah ulang revisi bukti.
     */
    public static function canResubmitRevision(array $actor, array $pengajuan): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0 || $actorId !== (int) ($pengajuan['user_id'] ?? 0)) {
            return false;
        }

        return ($pengajuan['status_approval'] ?? '') === 'RETURNED' && empty($pengajuan['is_locked']);
    }

    /**
     * Cek apakah aktor berwenang bertindak sebagai Approver Tahap 1 (Kepala Unit Tujuan / Pusbangkar).
     */
    public static function canActAsApprover1(array $actor, array $pengajuan, ?array $unitTujuan = null): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0 || $actorId === (int) ($pengajuan['user_id'] ?? 0)) {
            return false;
        }

        if (($pengajuan['status_approval'] ?? '') !== 'PENDING_UNIT_TUJUAN' || !empty($pengajuan['is_locked'])) {
            return false;
        }

        $roles = PenilaianKinerjaPolicy::getUserRolesList($actor);
        if (in_array('admin', $roles, true)) {
            return true;
        }

        return self::isAssignedApprover1($actorId, $pengajuan, $unitTujuan);
    }

    /**
     * Cek apakah aktor berwenang bertindak sebagai Approver Tahap 2 / Akhir (Atasan Langsung).
     */
    public static function canActAsApprover2(array $actor, array $pengajuan): bool
    {
        $actorId = (int) ($actor['id'] ?? 0);
        if ($actorId <= 0 || $actorId === (int) ($pengajuan['user_id'] ?? 0)) {
            return false;
        }

        if (($pengajuan['status_approval'] ?? '') !== 'PENDING_ATASAN' || !empty($pengajuan['is_locked'])) {
            return false;
        }

        $roles = PenilaianKinerjaPolicy::getUserRolesList($actor);
        // Role wadir tidak menilai staf sesuai aturan tata kelola ECC
        if (in_array('wadir', $roles, true)) {
            return false;
        }

        if (in_array('admin', $roles, true)) {
            return true;
        }

        return $actorId === (int) ($pengajuan['approver_2_id'] ?? 0);
    }

    /**
     * Cek apakah aktor boleh memproses persetujuan pada tahap aktif tiket saat ini.
     */
    public static function canActOnCurrentStage(array $actor, array $pengajuan, ?array $unitTujuan = null): bool
    {
        $status = (string) ($pengajuan['status_approval'] ?? '');
        if ($status === 'PENDING_UNIT_TUJUAN') {
            return self::canActAsApprover1($actor, $pengajuan, $unitTujuan);
        }
        if ($status === 'PENDING_ATASAN') {
            return self::canActAsApprover2($actor, $pengajuan);
        }

        return false;
    }

    /**
     * Cek apakah aktor berhak melihat rekap & monitoring remunerasi seluruh pegawai.
     */
    public static function canViewMonitoringRekap(array $actor): bool
    {
        $roles = PenilaianKinerjaPolicy::getUserRolesList($actor);
        return !empty(array_intersect($roles, self::MONITORING_ROLES));
    }

    /**
     * Cek apakah aktor berhak menjalankan tutup buku (cut-off) periode bulanan.
     */
    public static function canManageCutoff(array $actor): bool
    {
        $roles = PenilaianKinerjaPolicy::getUserRolesList($actor);
        return !empty(array_intersect($roles, self::CUTOFF_ROLES));
    }

    /**
     * Cek apakah aktor berhak membuka kembali periode yang sudah tutup buku (khusus Admin).
     */
    public static function canReopenCutoff(array $actor): bool
    {
        $roles = PenilaianKinerjaPolicy::getUserRolesList($actor);
        return in_array('admin', $roles, true);
    }

    private static function isAssignedApprover1(int $actorId, array $pengajuan, ?array $unitTujuan): bool
    {
        if ($unitTujuan !== null) {
            $kepalaId = (int) ($unitTujuan['kepala_unit_id'] ?? 0);
            $koordId  = (int) ($unitTujuan['koordinator_approver_id'] ?? 0);
            if ($kepalaId > 0 || $koordId > 0) {
                return ($actorId === $kepalaId) || ($actorId === $koordId);
            }
        }

        return $actorId === (int) ($pengajuan['approver_1_id'] ?? 0);
    }
}
