<?php

namespace App\Commands;

use CodeIgniter\CLI\BaseCommand;
use CodeIgniter\CLI\CLI;
use Config\Services;

/**
 * ExpireTugasTambahanRevisi
 *
 * Perintah CLI untuk Cron Job cPanel (misal setiap 15-30 menit):
 *   php /home/<user>/public_html/spark remunerasi:expire-tugas-tambahan
 *
 * Tugas yang dijalankan:
 * 1. Mengubah pengajuan Tugas Tambahan Remunerasi berstatus RETURNED yang melewati
 *    batas waktu perbaikan menjadi REJECTED (bobot 0,00%, terkunci) dan mengirim notifikasi.
 * 2. Mengirim notifikasi pengingat H-2 tutup buku bulanan kepada Kepala Unit Tujuan dan
 *    Atasan Langsung yang masih memiliki antrean belum diperiksa (1x per periode).
 */
class ExpireTugasTambahanRevisi extends BaseCommand
{
    protected $group       = 'Remunerasi';
    protected $name        = 'remunerasi:expire-tugas-tambahan';
    protected $description = 'Menolak otomatis revisi RETURNED melewati batas waktu dan mengirim pengingat H-2 cut-off.';

    public function run(array $params)
    {
        $service        = Services::tugasTambahanRemunerasi(false);
        $expiredCount   = $service->expireOverdueRevisions();
        $reminderResult = $service->sendH2CutoffReminders();

        $sentCount    = (int) ($reminderResult['sent'] ?? 0);
        $skippedCount = (int) ($reminderResult['skipped'] ?? 0);
        $timestamp    = date('Y-m-d H:i:s');

        CLI::write(
            "[{$timestamp}] Pemeriksaan selesai. Ditolak otomatis: {$expiredCount} pengajuan | Pengingat H-2 terkirim: {$sentCount} (dilewati duplikat: {$skippedCount}).",
            ($expiredCount > 0 || $sentCount > 0) ? 'yellow' : 'green'
        );
    }
}
