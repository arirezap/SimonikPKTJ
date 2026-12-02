<?php
$summary          = is_array($remunActionSummary ?? null) ? $remunActionSummary : [];
$returnedItems    = is_array($summary['returned_items'] ?? null) ? $summary['returned_items'] : [];
$returnedCount    = (int) ($summary['returned_count'] ?? 0);
$pendingStage1    = (int) ($summary['pending_stage_1'] ?? 0);
$pendingStage2    = (int) ($summary['pending_stage_2'] ?? 0);
$pendingApprovals = (int) ($summary['pending_approvals'] ?? 0);

if ($returnedCount <= 0 && $pendingApprovals <= 0) {
    return;
}

$formatDeadlineId = static function (?string $dt): string {
    if (empty($dt) || !strtotime($dt)) {
        return '-';
    }
    $bln = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Ags', 'Sep', 'Okt', 'Nov', 'Des'];
    $ts  = strtotime($dt);
    return date('d', $ts) . ' ' . ($bln[(int) date('n', $ts) - 1] ?? '') . ' ' . date('Y H:i', $ts) . ' WIB';
};
?>

<div class="d-flex flex-column gap-3 mb-4 bento-stagger bento-stagger-1" role="region" aria-label="Pengingat Tugas Tambahan Remunerasi">
    <?php if ($returnedCount > 0): ?>
        <?php $firstRet = $returnedItems[0]; ?>
        <div class="card border border-warning-subtle bg-warning-subtle rounded-4 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start align-items-md-center flex-wrap gap-3">
                    <div class="flex-grow-1" style="min-width: 0;">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <i class="bi bi-exclamation-triangle-fill text-warning-emphasis" aria-hidden="true"></i>
                            <h2 class="h6 fw-bold text-dark mb-0">
                                Perlu Perbaikan Tugas Tambahan (<?= $returnedCount ?> berkas)
                            </h2>
                        </div>
                        <p class="small text-dark mb-2">
                            Segera perbaiki dan kirim ulang bukti sebelum batas waktu agar pengajuan tidak ditolak otomatis.
                        </p>
                        <ul class="list-unstyled mb-0 d-flex flex-column gap-2 small">
                            <?php foreach (array_slice($returnedItems, 0, 3) as $retItem): ?>
                                <li class="bg-white border border-warning-subtle rounded-3 px-3 py-2 d-flex justify-content-between align-items-start flex-wrap gap-2">
                                    <div style="min-width: 0;">
                                        <span class="fw-semibold text-dark d-block"><?= esc($retItem['judul_kegiatan']) ?></span>
                                        <?php if (!empty($retItem['catatan'])): ?>
                                            <span class="text-muted d-block">Catatan: <?= esc($retItem['catatan']) ?></span>
                                        <?php endif; ?>
                                    </div>
                                    <div class="text-md-end num-tabular flex-shrink-0">
                                        <span class="badge bg-warning text-dark rounded-pill px-3 py-1 fw-semibold">
                                            Batas: <?= esc($formatDeadlineId($retItem['deadline_revisi'] ?? '')) ?>
                                        </span>
                                        <?php if (!empty($retItem['sisa_label'])): ?>
                                            <span class="d-block text-danger fw-semibold mt-1" style="font-size: 0.75rem;">
                                                <?= esc($retItem['sisa_label']) ?>
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                    <div class="flex-shrink-0">
                        <a href="<?= site_url('tugas-tambahan-remunerasi?bulan=' . (int) $firstRet['periode_bulan'] . '&tahun=' . (int) $firstRet['periode_tahun']) ?>" class="btn btn-warning btn-tactile text-dark fw-bold rounded-pill px-4 py-2 shadow-sm text-nowrap">
                            Perbaiki Sekarang
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>

    <?php if ($pendingApprovals > 0): ?>
        <?php
        $stageParts = [];
        if ($pendingStage1 > 0) {
            $stageParts[] = "Verifikasi Unit Tujuan: {$pendingStage1}";
        }
        if ($pendingStage2 > 0) {
            $stageParts[] = "Persetujuan Staf: {$pendingStage2}";
        }
        ?>
        <div class="card border border-primary-subtle bg-primary-subtle rounded-4 shadow-sm">
            <div class="card-body p-3 p-md-4">
                <div class="d-flex justify-content-between align-items-start align-items-md-center flex-wrap gap-3">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                            <i class="bi bi-clipboard-check-fill text-primary-emphasis" aria-hidden="true"></i>
                            <h2 class="h6 fw-bold text-dark mb-0 num-tabular">
                                Menunggu Persetujuan Tugas Tambahan (<?= $pendingApprovals ?> pengajuan)
                            </h2>
                        </div>
                        <p class="small text-dark mb-0 num-tabular">
                            <?= esc(implode(' · ', $stageParts)) ?>. Periksa sebelum batas waktu bulanan berakhir.
                        </p>
                    </div>
                    <div class="flex-shrink-0">
                        <a href="<?= site_url('tugas-tambahan-remunerasi/persetujuan') ?>" class="btn btn-primary btn-tactile fw-semibold rounded-pill px-4 py-2 shadow-sm text-nowrap">
                            Periksa Pengajuan
                        </a>
                    </div>
                </div>
            </div>
        </div>
    <?php endif; ?>
</div>
