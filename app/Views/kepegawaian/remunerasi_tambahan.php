<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Rekap Remunerasi Tugas Tambahan<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .num-tabular {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .rt-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    .rt-kpi {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px 20px;
        height: 100%;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    .rt-kpi-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        margin-bottom: 4px;
    }
    .rt-kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.2;
        color: #0f172a;
    }
    .rt-kpi-meta {
        font-size: 0.75rem;
        color: #64748b;
        margin-top: 4px;
    }
    .rt-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .rt-table thead th {
        background-color: #f8fafc;
        color: #475569;
        font-weight: 700;
        font-size: 0.75rem;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        border-bottom: 2px solid #e2e8f0;
        padding: 12px 16px;
        white-space: nowrap;
    }
    .rt-table tbody td {
        padding: 12px 16px;
        vertical-align: top;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
    }
    .rt-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .rt-table tbody tr:hover td {
        background-color: #f8fafc;
    }
    .rt-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 50rem;
        font-size: 0.75rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .rt-status-strip {
        background: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 16px;
    }
    .btn-tactile {
        transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .btn-tactile:active {
        transform: scale(0.97);
    }
    @media (prefers-reduced-motion: reduce) {
        .btn-tactile {
            transition: none;
            transform: none !important;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$namaBulanList = [
    1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
    5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
    9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
];
$tahunAktif = (int) ($tahun ?? date('Y'));
$bulanAktif = (int) ($bulan ?? date('n'));
$tahunRange = range(2025, max((int) date('Y') + 1, $tahunAktif + 1));

$rows        = $recap['rows'] ?? [];
$summary     = $recap['summary'] ?? ['total_pegawai' => 0, 'total_dokumen' => 0, 'total_bobot_dibayar' => 0];
$cutoffInfo  = $recap['cutoff_info'] ?? null;
$isDitutup   = $cutoffInfo !== null && ($cutoffInfo['status'] ?? '') === 'DITUTUP';
$maxBulanan  = (float) ($recap['max_bobot_bulanan'] ?? 0);
$effectiveCo = (string) ($recap['effective_cutoff_at'] ?? '');

$formatBobot = static fn ($v): string => number_format((float) $v, 2, ',', '.') . '%';

$exportQuery = http_build_query(array_filter([
    'tahun'   => $tahunAktif,
    'bulan'   => $bulanAktif,
    'unit_id' => $unitId,
]));

$pendingTotal = (int) ($statusCounts['PENDING_UNIT_TUJUAN'] ?? 0) + (int) ($statusCounts['PENDING_ATASAN'] ?? 0);
$returnedTotal = (int) ($statusCounts['RETURNED'] ?? 0);
?>

<div class="container-fluid px-2 px-md-3">
    <!-- HEADER -->
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-3 border-bottom gap-2">
        <div>
            <h1 class="h3 mb-1 fw-bold text-dark">Rekap Remunerasi Tugas Tambahan</h1>
            <p class="text-secondary small mb-0">
                Akumulasi bobot Tugas Tambahan Jenis 3 yang disetujui untuk perhitungan remunerasi BLU periode <?= esc($namaBulan) ?> <?= $tahunAktif ?>.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <a href="<?= site_url('kepegawaian/remunerasi-tambahan/export-excel?' . $exportQuery) ?>" class="btn btn-outline-success btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile">
                Unduh Excel
            </a>
            <a href="<?= site_url('kepegawaian/remunerasi-tambahan/export-pdf?' . $exportQuery) ?>" class="btn btn-outline-danger btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile">
                Unduh PDF
            </a>
            <?php if (!empty($canManageCutoff) && !$isDitutup): ?>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile" data-bs-toggle="modal" data-bs-target="#modalCutoffPeriode">
                    Tutup Buku (Cut-Off)
                </button>
            <?php elseif (!empty($canReopenCutoff) && $isDitutup): ?>
                <button type="button" class="btn btn-outline-warning btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile" data-bs-toggle="modal" data-bs-target="#modalBukaPeriode">
                    Buka Kembali Periode
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')): ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm py-2 px-3 small mb-3 rounded-3" role="alert">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')): ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm py-2 px-3 small mb-3 rounded-3" role="alert">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- FILTER PERIODE & UNIT -->
    <div class="rt-card p-3 mb-3">
        <form method="GET" action="<?= site_url('kepegawaian/remunerasi-tambahan') ?>" class="row g-2 align-items-end">
            <div class="col-6 col-md-2">
                <label for="filterBulan" class="form-label small fw-semibold mb-1">Bulan</label>
                <select name="bulan" id="filterBulan" class="form-select form-select-sm rounded-3">
                    <?php foreach ($namaBulanList as $mNum => $mLabel): ?>
                        <option value="<?= $mNum ?>" <?= $mNum === $bulanAktif ? 'selected' : '' ?>><?= esc($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filterTahun" class="form-label small fw-semibold mb-1">Tahun</label>
                <select name="tahun" id="filterTahun" class="form-select form-select-sm rounded-3 num-tabular">
                    <?php foreach ($tahunRange as $yOpt): ?>
                        <option value="<?= $yOpt ?>" <?= $yOpt === $tahunAktif ? 'selected' : '' ?>><?= $yOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-5">
                <label for="filterUnit" class="form-label small fw-semibold mb-1">Unit Kerja</label>
                <select name="unit_id" id="filterUnit" class="form-select form-select-sm rounded-3">
                    <option value="">Semua Unit Kerja</option>
                    <?php foreach (($units ?? []) as $u): ?>
                        <option value="<?= (int) $u['id'] ?>" <?= ((int) ($unitId ?? 0) === (int) $u['id']) ? 'selected' : '' ?>>
                            <?= esc($u['nama_unit']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-4 fw-semibold btn-tactile flex-grow-1">Tampilkan</button>
                <a href="<?= site_url('kepegawaian/remunerasi-tambahan') ?>" class="btn btn-light border btn-sm rounded-pill px-3">Reset</a>
            </div>
        </form>
    </div>

    <!-- KPI SUMMARY -->
    <div class="row g-3 mb-3">
        <div class="col-6 col-lg-3">
            <div class="rt-kpi">
                <div class="rt-kpi-label">Pegawai Penerima</div>
                <div class="rt-kpi-value num-tabular"><?= (int) $summary['total_pegawai'] ?></div>
                <div class="rt-kpi-meta">Memiliki Jenis 3 disetujui</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="rt-kpi">
                <div class="rt-kpi-label">Dokumen Disetujui</div>
                <div class="rt-kpi-value text-success num-tabular"><?= (int) $summary['total_dokumen'] ?></div>
                <div class="rt-kpi-meta">Siap masuk perhitungan BLU</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="rt-kpi">
                <div class="rt-kpi-label">Total Akumulasi Bobot</div>
                <div class="rt-kpi-value text-primary num-tabular"><?= $formatBobot($summary['total_bobot_dibayar']) ?></div>
                <div class="rt-kpi-meta">
                    <?= $maxBulanan > 0 ? ('Plafon maks. ' . $formatBobot($maxBulanan) . '/pegawai') : 'Tanpa plafon bulanan' ?>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="rt-kpi">
                <div class="rt-kpi-label">Status Periode</div>
                <div class="mt-1">
                    <?php if ($isDitutup): ?>
                        <span class="rt-pill bg-success-subtle text-success-emphasis border border-success-subtle">Sudah Tutup Buku</span>
                    <?php else: ?>
                        <span class="rt-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle">Terbuka</span>
                    <?php endif; ?>
                </div>
                <div class="rt-kpi-meta num-tabular mt-2">
                    Cut-off: <?= $effectiveCo !== '' ? esc(date('d/m/Y H:i', strtotime($effectiveCo))) : '-' ?> WIB
                </div>
            </div>
        </div>
    </div>

    <!-- STATUS PENGAJUAN PERIODE INI -->
    <div class="rt-status-strip d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4 small">
        <div class="d-flex flex-wrap gap-3 num-tabular">
            <span>Menunggu Verifikasi Unit: <strong><?= (int) ($statusCounts['PENDING_UNIT_TUJUAN'] ?? 0) ?></strong></span>
            <span>Menunggu Atasan: <strong><?= (int) ($statusCounts['PENDING_ATASAN'] ?? 0) ?></strong></span>
            <span>Perlu Revisi: <strong class="<?= $returnedTotal > 0 ? 'text-warning-emphasis' : '' ?>"><?= $returnedTotal ?></strong></span>
            <span>Ditolak (0%): <strong><?= (int) ($statusCounts['REJECTED'] ?? 0) ?></strong></span>
            <span>Log Harian Non-Remuneratif: <strong><?= (int) ($statusCounts['LOG_HARIAN'] ?? 0) ?></strong></span>
        </div>
        <?php if (!$isDitutup && ($pendingTotal > 0 || $returnedTotal > 0)): ?>
            <span class="text-warning-emphasis fw-semibold">Masih ada berkas belum selesai sebelum tutup buku.</span>
        <?php endif; ?>
    </div>

    <!-- TABEL REKAP -->
    <div class="rt-card overflow-hidden mb-4">
        <div class="table-responsive">
            <table class="rt-table">
                <thead>
                    <tr>
                        <th scope="col" style="width: 5%;" class="text-center">No</th>
                        <th scope="col" style="width: 24%;">Pegawai</th>
                        <th scope="col" style="width: 19%;">Unit Kerja</th>
                        <th scope="col" style="width: 28%;">Rincian Dokumen Disetujui</th>
                        <th scope="col" style="width: 12%;" class="text-end">Bobot Bruto</th>
                        <th scope="col" style="width: 12%;" class="text-end">Bobot Dibayar</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $idx => $emp): ?>
                            <tr>
                                <td class="text-center text-secondary fw-semibold num-tabular"><?= $idx + 1 ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($emp['nama_lengkap']) ?></div>
                                    <div class="small text-secondary num-tabular"><?= esc($emp['nip']) ?></div>
                                    <div class="small text-secondary"><?= esc($emp['jabatan']) ?></div>
                                </td>
                                <td>
                                    <div class="text-dark small fw-semibold"><?= esc($emp['unit']) ?></div>
                                    <div class="small text-secondary num-tabular mt-1"><?= (int) $emp['total_dokumen'] ?> dokumen</div>
                                </td>
                                <td>
                                    <ul class="list-unstyled mb-0 small d-flex flex-column gap-1">
                                        <?php foreach (($emp['items'] ?? []) as $it): ?>
                                            <li>
                                                <span class="fw-semibold text-dark"><?= esc($it['judul_kegiatan']) ?></span>
                                                <span class="text-secondary num-tabular">
                                                    (<?= esc($it['nama_level'] ?? '-') ?>, <?= number_format((float) ($it['persentase_capaian'] ?? 100), 0, ',', '.') ?>% &rarr; <strong><?= $formatBobot($it['bobot_final'] ?? 0) ?></strong>)
                                                </span>
                                            </li>
                                        <?php endforeach; ?>
                                    </ul>
                                </td>
                                <td class="text-end num-tabular text-secondary fw-semibold">
                                    <?= $formatBobot($emp['bobot_bruto']) ?>
                                </td>
                                <td class="text-end num-tabular">
                                    <span class="fw-bold text-success fs-6"><?= $formatBobot($emp['bobot_dibayar']) ?></span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-secondary">
                                Belum ada Tugas Tambahan Jenis 3 yang disetujui pada periode <?= esc($namaBulan) ?> <?= $tahunAktif ?>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if (!empty($canManageCutoff) && !$isDitutup): ?>
    <!-- MODAL TUTUP BUKU (CUT-OFF) -->
    <div class="modal fade" id="modalCutoffPeriode" tabindex="-1" aria-labelledby="modalCutoffPeriodeLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark mb-0" id="modalCutoffPeriodeLabel">Tutup Buku Periode <?= esc($namaBulan) ?> <?= $tahunAktif ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="<?= site_url('kepegawaian/remunerasi-tambahan/cutoff') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tahun" value="<?= $tahunAktif ?>">
                    <input type="hidden" name="bulan" value="<?= $bulanAktif ?>">
                    <div class="modal-body p-4">
                        <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                            Tutup buku akan <strong>mengunci seluruh pengajuan</strong> periode <?= esc($namaBulan) ?> <?= $tahunAktif ?> dan mengubah berkas yang belum selesai — <strong>Menunggu Pemeriksaan (<?= $pendingTotal ?>)</strong> dan <strong>Perlu Perbaikan (<?= $returnedTotal ?>)</strong> — menjadi <strong>Ditolak (0,00%)</strong> secara otomatis.
                        </div>
                        <div class="mb-0">
                            <label for="cutoffCatatan" class="form-label fw-semibold small mb-1">Catatan Tutup Buku (Opsional)</label>
                            <textarea name="catatan" id="cutoffCatatan" rows="2" class="form-control" placeholder="Contoh: Cut-off final pembayaran remunerasi bulan berjalan"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold btn-tactile">Konfirmasi Tutup Buku</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php elseif (!empty($canReopenCutoff) && $isDitutup): ?>
    <!-- MODAL BUKA KEMBALI PERIODE (KHUSUS ADMIN) -->
    <div class="modal fade" id="modalBukaPeriode" tabindex="-1" aria-labelledby="modalBukaPeriodeLabel" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content border-0 shadow rounded-4">
                <div class="modal-header border-bottom px-4 py-3">
                    <h5 class="modal-title fw-bold text-dark mb-0" id="modalBukaPeriodeLabel">Buka Kembali Periode <?= esc($namaBulan) ?> <?= $tahunAktif ?></h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <form action="<?= site_url('kepegawaian/remunerasi-tambahan/buka-periode') ?>" method="POST">
                    <?= csrf_field() ?>
                    <input type="hidden" name="tahun" value="<?= $tahunAktif ?>">
                    <input type="hidden" name="bulan" value="<?= $bulanAktif ?>">
                    <div class="modal-body p-4">
                        <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                            Periode <?= esc($namaBulan) ?> <?= $tahunAktif ?> akan dibuka kembali agar pengajuan dan persetujuan dapat diperbarui.
                        </div>
                        <div class="mb-0">
                            <label for="reopenCatatan" class="form-label fw-semibold small mb-1">Alasan Pembukaan (Opsional)</label>
                            <textarea name="catatan" id="reopenCatatan" rows="2" class="form-control" placeholder="Contoh: Koreksi data pengajuan sebelum rekap final"></textarea>
                        </div>
                    </div>
                    <div class="modal-footer border-top px-4 py-3">
                        <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                        <button type="submit" class="btn btn-warning rounded-pill px-4 fw-semibold btn-tactile">Buka Kembali</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
<?php endif; ?>
<?= $this->endSection() ?>
