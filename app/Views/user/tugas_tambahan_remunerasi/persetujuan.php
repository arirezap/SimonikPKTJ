<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Persetujuan Tugas Tambahan<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .num-tabular {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .ttr-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    .ttr-table {
        width: 100%;
        margin-bottom: 0;
        border-collapse: separate;
        border-spacing: 0;
    }
    .ttr-table thead th {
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
    .ttr-table tbody td {
        padding: 12px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        font-size: 0.875rem;
    }
    .ttr-table tbody tr:last-child td {
        border-bottom: 0;
    }
    .ttr-table tbody tr:hover td {
        background-color: #f8fafc;
    }
    .ttr-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 50rem;
        font-size: 0.75rem;
        font-weight: 600;
        white-space: nowrap;
    }
    .ttr-tab-nav .nav-link {
        border-radius: 50rem;
        padding: 8px 16px;
        font-weight: 600;
        font-size: 0.875rem;
        color: #475569;
        border: 1px solid #e2e8f0;
        background: #ffffff;
    }
    .ttr-tab-nav .nav-link.active {
        background: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
    }
    .ttr-mobile-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .ttr-preview-box {
        border-radius: 12px;
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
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
$tahunRange = range(2025, max((int) date('Y') + 1, 2027));
$stage1List   = is_array($stage1 ?? null) ? $stage1 : [];
$stage2List   = is_array($stage2 ?? null) ? $stage2 : [];
$historyRows  = is_array($historyList ?? null) ? $historyList : [];
$qCounts      = is_array($queueCounts ?? null) ? $queueCounts : ['stage_1_piket' => 0, 'stage_1_reguler' => 0, 'stage_2_piket' => 0, 'stage_2_reguler' => 0];
$count1       = count($stage1List);
$count2       = count($stage2List);
$countHistory = count($historyRows);
$filterKatAktif  = (string) ($filterKategori ?? 'ALL');
$filterSearchVal = (string) ($filterSearch ?? '');
$reqTabVal       = (string) ($reqTab ?? '');

if (in_array($reqTabVal, ['stage1', 'stage2', 'history'], true)) {
    $activeTab = $reqTabVal;
} elseif ($count1 > 0) {
    $activeTab = 'stage1';
} elseif ($count2 > 0) {
    $activeTab = 'stage2';
} elseif ($countHistory > 0) {
    $activeTab = 'history';
} else {
    $activeTab = 'stage1';
}

$hasActiveFilter = !empty($filterBulan) || !empty($filterTahun) || ($filterKatAktif !== 'ALL') || ($filterSearchVal !== '');
$maxRevisi  = (int) ($config['max_revisi'] ?? 1);
$slaHari    = (int) ($config['sla_hari_kerja'] ?? 1);
$maxBobotItem = (float) ($config['max_bobot_item'] ?? 1.50);

$aksiHistoryMeta = static function (string $aksi, string $status = ''): array {
    return match ($aksi) {
        'APPROVE_STAGE_1', 'APPROVE_1' => ['label' => 'Disetujui Tahap 1', 'cls' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
        'APPROVE_STAGE_2', 'APPROVE_FINAL', 'APPROVE_2' => ['label' => 'Disetujui Akhir', 'cls' => 'bg-success-subtle text-success-emphasis border border-success-subtle'],
        'RETURN_FOR_REVISION', 'RETURN' => ['label' => 'Dikembalikan', 'cls' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        'REJECT_PERMANENT', 'REJECT', 'AUTO_SLA_EXPIRED', 'AUTO_CUTOFF_EXPIRED' => ['label' => 'Ditolak', 'cls' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'],
        default => match ($status) {
            'LOG_HARIAN'          => ['label' => 'Catatan Harian', 'cls' => 'bg-light text-secondary border'],
            'APPROVED'            => ['label' => 'Disetujui Otomatis', 'cls' => 'bg-success-subtle text-success-emphasis border border-success-subtle'],
            'PENDING_UNIT_TUJUAN', 'PENDING_ATASAN' => ['label' => 'Menunggu Pemeriksaan', 'cls' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle'],
            'RETURNED'            => ['label' => 'Menunggu Perbaikan', 'cls' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
            'REJECTED'            => ['label' => 'Ditolak', 'cls' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'],
            default               => ['label' => 'Tercatat', 'cls' => 'bg-light text-secondary border'],
        },
    };
};

$statusCurrentMeta = static function (string $status): array {
    return match ($status) {
        'PENDING_UNIT_TUJUAN' => ['label' => 'Menunggu Unit Tujuan', 'cls' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
        'PENDING_ATASAN'      => ['label' => 'Menunggu Atasan', 'cls' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle'],
        'RETURNED'            => ['label' => 'Perlu Perbaikan', 'cls' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        'APPROVED'            => ['label' => 'Disetujui', 'cls' => 'bg-success-subtle text-success-emphasis border border-success-subtle'],
        'REJECTED'            => ['label' => 'Ditolak', 'cls' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'],
        'LOG_HARIAN'          => ['label' => 'Tercatat di Harian', 'cls' => 'bg-light text-secondary border'],
        default               => ['label' => $status, 'cls' => 'bg-light text-secondary border'],
    };
};

$kategoriLabels = [
    'REGULER'             => 'Tugas Tambahan',
    'PIKET_PEMBINA'       => 'Tugas Tambahan',
    'PIKET_PERWIRA_DINAS' => 'Tugas Tambahan',
    'PIKET_PERWIRA_JAGA'  => 'Tugas Tambahan',
];

$formatBobot = static fn ($val): string => number_format((float) $val, 2, ',', '.') . '%';

$safeUrl = static function ($url): string {
    $clean = trim((string) ($url ?? ''));
    return preg_match('#^https?://#i', $clean) ? $clean : '';
};

$renderQueueRows = static function (array $rows, string $stageKey) use ($kategoriLabels, $formatBobot, $safeUrl, $maxRevisi): void {
    ?>
    <!-- TABEL DESKTOP -->
    <div class="ttr-card overflow-hidden d-none d-md-block">
        <div class="table-responsive">
            <table class="ttr-table">
                <thead>
                    <tr>
                        <th scope="col" style="width: 22%;">Pegawai</th>
                        <th scope="col" style="width: 28%;">Kegiatan &amp; Nomor Surat</th>
                        <th scope="col" style="width: 18%;">Peran &amp; Bukti</th>
                        <th scope="col" style="width: 12%;" class="text-end">Usulan Bobot</th>
                        <th scope="col" style="width: 20%;" class="text-center">Keputusan</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (!empty($rows)): ?>
                        <?php foreach ($rows as $row): ?>
                            <?php
                            $rid        = (int) $row['id'];
                            $katCode    = (string) ($row['kategori_penugasan'] ?? 'REGULER');
                            $isPiket    = ($katCode !== 'REGULER');
                            $katLabel   = $kategoriLabels[$katCode] ?? 'Tugas Reguler';
                            $tglMulai   = !empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime($row['tanggal_mulai'])) : '-';
                            $tglSelesai = !empty($row['tanggal_selesai']) ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : $tglMulai;
                            $rentangTgl = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} – {$tglSelesai}";
                            $dasarUrl   = $safeUrl($row['bukti_dasar_url'] ?? '');
                            $outputUrl  = $safeUrl($row['bukti_output_url'] ?? '');
                            $jmlRevisi  = (int) ($row['jumlah_revisi'] ?? 0);
                            $canReturn  = ($jmlRevisi < $maxRevisi);
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($row['nama_pegawai'] ?? '-') ?></div>
                                    <div class="small text-secondary num-tabular"><?= esc($row['nip_pegawai'] ?: '-') ?></div>
                                    <div class="small text-secondary"><?= esc($row['unit_asal_nama'] ?? '-') ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($row['judul_kegiatan']) ?></div>
                                    <div class="small text-secondary mt-1 num-tabular">
                                        <?= esc($row['kode_pengajuan']) ?> &middot; No. <?= esc($row['nomor_surat_tugas']) ?>
                                    </div>
                                    <div class="small text-secondary num-tabular">
                                        <?= esc($rentangTgl) ?> &middot; <?= esc($row['nama_unit_tujuan'] ?? $katLabel) ?>
                                        <?php if (!empty($row['log_harian_count'])): ?>
                                            &middot; <span class="text-primary fw-semibold"><?= (int) $row['log_harian_count'] ?> catatan harian</span>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($jmlRevisi > 0): ?>
                                        <span class="ttr-pill bg-warning-subtle text-warning-emphasis border border-warning-subtle mt-1">Hasil Revisi</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small"><?= esc($row['nama_level'] ?? '-') ?></div>
                                    <div class="small text-secondary mb-2"><?= esc($row['kategori_peran'] ?? '-') ?></div>
                                    <div class="d-flex flex-wrap gap-1">
                                        <?php if ($dasarUrl !== ''): ?>
                                            <a href="<?= esc($dasarUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light border rounded-pill px-2 py-0 small">Dasar</a>
                                        <?php endif; ?>
                                        <?php if ($outputUrl !== ''): ?>
                                            <a href="<?= esc($outputUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light border rounded-pill px-2 py-0 small">Output</a>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="text-end num-tabular">
                                    <div class="fw-bold text-primary"><?= $formatBobot($row['bobot_maksimal_snapshot'] ?? 0) ?></div>
                                    <div class="small text-secondary">Capaian <?= number_format((float) ($row['persentase_capaian'] ?? 100), 0, ',', '.') ?>%</div>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex flex-wrap justify-content-center gap-1">
                                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2 btn-tactile btn-detail-app" data-id="<?= $rid ?>" title="Rincian &amp; Catatan Harian">
                                            Rincian
                                        </button>
                                        <button type="button"
                                            class="btn btn-success btn-sm rounded-pill px-3 fw-semibold btn-tactile btn-open-approve"
                                            data-id="<?= $rid ?>"
                                            data-stage="<?= esc($stageKey) ?>"
                                            data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                                            data-judul="<?= esc($row['judul_kegiatan']) ?>"
                                            data-is-piket="<?= $isPiket ? '1' : '0' ?>"
                                            data-level="<?= esc($row['kode_level_bobot'] ?? '') ?>"
                                            data-persen="<?= esc((float) ($row['persentase_capaian'] ?? 100)) ?>"
                                        >
                                            Setujui
                                        </button>
                                        <?php if ($canReturn): ?>
                                            <button type="button"
                                                class="btn btn-outline-warning btn-sm rounded-pill px-2 fw-semibold btn-tactile btn-open-return"
                                                data-id="<?= $rid ?>"
                                                data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                                                data-judul="<?= esc($row['judul_kegiatan']) ?>"
                                            >
                                                Kembalikan
                                            </button>
                                        <?php endif; ?>
                                        <button type="button"
                                            class="btn btn-outline-danger btn-sm rounded-pill px-2 fw-semibold btn-tactile btn-open-reject"
                                            data-id="<?= $rid ?>"
                                            data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                                            data-judul="<?= esc($row['judul_kegiatan']) ?>"
                                        >
                                            Tolak
                                        </button>
                                        <?php if (!empty($row['can_delete'])): ?>
                                            <button type="button"
                                                class="btn btn-light border text-danger btn-sm rounded-pill px-2 btn-tactile btn-open-delete"
                                                data-id="<?= $rid ?>"
                                                data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                                                data-judul="<?= esc($row['judul_kegiatan']) ?>"
                                                data-logs="<?= (int) ($row['log_harian_count'] ?? 0) ?>"
                                                title="Hapus pengajuan staf"
                                                aria-label="Hapus <?= esc($row['judul_kegiatan']) ?>"
                                            >
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php else: ?>
                        <tr>
                            <td colspan="5" class="text-center py-5 text-secondary">
                                Tidak ada pengajuan yang menunggu pemeriksaan pada antrean ini.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KARTU MOBILE -->
    <div class="d-md-none d-flex flex-column gap-3">
        <?php if (!empty($rows)): ?>
            <?php foreach ($rows as $row): ?>
                <?php
                $rid        = (int) $row['id'];
                $katCode    = (string) ($row['kategori_penugasan'] ?? 'REGULER');
                $isPiket    = ($katCode !== 'REGULER');
                $tglMulai   = !empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime($row['tanggal_mulai'])) : '-';
                $tglSelesai = !empty($row['tanggal_selesai']) ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : $tglMulai;
                $rentangTgl = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} – {$tglSelesai}";
                $dasarUrl   = $safeUrl($row['bukti_dasar_url'] ?? '');
                $outputUrl  = $safeUrl($row['bukti_output_url'] ?? '');
                $jmlRevisi  = (int) ($row['jumlah_revisi'] ?? 0);
                $canReturn  = ($jmlRevisi < $maxRevisi);
                ?>
                <article class="ttr-mobile-card">
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-dark"><?= esc($row['nama_pegawai'] ?? '-') ?></div>
                            <div class="small text-secondary"><?= esc($row['unit_asal_nama'] ?? '-') ?></div>
                        </div>
                        <span class="ttr-pill bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular">
                            <?= $formatBobot($row['bobot_maksimal_snapshot'] ?? 0) ?>
                        </span>
                    </div>
                    <div class="fw-semibold text-dark mb-1"><?= esc($row['judul_kegiatan']) ?></div>
                    <div class="small text-secondary num-tabular mb-2">
                        <?= esc($row['kode_pengajuan']) ?> &middot; <?= esc($rentangTgl) ?>
                        <?php if (!empty($row['nama_unit_tujuan'])): ?>
                            &middot; <?= esc($row['nama_unit_tujuan']) ?>
                        <?php endif; ?>
                        <?php if (!empty($row['log_harian_count'])): ?>
                            &middot; <span class="text-primary fw-semibold"><?= (int) $row['log_harian_count'] ?> catatan harian</span>
                        <?php endif; ?>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-3">
                        <?php if ($dasarUrl !== ''): ?>
                            <a href="<?= esc($dasarUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light border rounded-pill px-3">Dokumen Dasar</a>
                        <?php endif; ?>
                        <?php if ($outputUrl !== ''): ?>
                            <a href="<?= esc($outputUrl) ?>" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light border rounded-pill px-3">Bukti Output</a>
                        <?php endif; ?>
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-detail-app" data-id="<?= $rid ?>">Rincian</button>
                    </div>
                    <div class="d-flex flex-wrap gap-2 pt-2 border-top">
                        <button type="button"
                            class="btn btn-success btn-sm rounded-pill px-3 fw-semibold flex-grow-1 btn-open-approve"
                            data-id="<?= $rid ?>"
                            data-stage="<?= esc($stageKey) ?>"
                            data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                            data-judul="<?= esc($row['judul_kegiatan']) ?>"
                            data-is-piket="<?= $isPiket ? '1' : '0' ?>"
                            data-level="<?= esc($row['kode_level_bobot'] ?? '') ?>"
                            data-persen="<?= esc((float) ($row['persentase_capaian'] ?? 100)) ?>"
                        >Setujui</button>
                        <?php if ($canReturn): ?>
                            <button type="button"
                                class="btn btn-outline-warning btn-sm rounded-pill px-3 fw-semibold btn-open-return"
                                data-id="<?= $rid ?>"
                                data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                                data-judul="<?= esc($row['judul_kegiatan']) ?>"
                            >Kembalikan</button>
                        <?php endif; ?>
                        <button type="button"
                            class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold btn-open-reject"
                            data-id="<?= $rid ?>"
                            data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                            data-judul="<?= esc($row['judul_kegiatan']) ?>"
                        >Tolak</button>
                        <?php if (!empty($row['can_delete'])): ?>
                            <button type="button"
                                class="btn btn-light border text-danger btn-sm rounded-pill px-3 fw-semibold btn-open-delete"
                                data-id="<?= $rid ?>"
                                data-pegawai="<?= esc($row['nama_pegawai'] ?? '-') ?>"
                                data-judul="<?= esc($row['judul_kegiatan']) ?>"
                                data-logs="<?= (int) ($row['log_harian_count'] ?? 0) ?>"
                            >Hapus</button>
                        <?php endif; ?>
                    </div>
                </article>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="ttr-mobile-card text-center py-4 text-secondary">
                Tidak ada pengajuan yang menunggu pemeriksaan pada antrean ini.
            </div>
        <?php endif; ?>
    </div>
    <?php
};
?>

<div class="container-fluid px-2 px-md-3">
    <!-- HEADER -->
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-3 border-bottom gap-2">
        <div>
            <h1 class="h3 mb-1 fw-bold text-dark">Persetujuan Tugas Tambahan</h1>
            <p class="text-secondary small mb-0">
                Verifikasi bukti output, penyesuaian peran/capaian, dan persetujuan tugas tambahan remunerasi.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalPanduanPersetujuanTtr">
                <i class="bi bi-book" aria-hidden="true"></i>
                <span>Panduan Penilai</span>
            </button>
        </div>
    </div>

    <nav class="mb-3" aria-label="Navigasi Tugas Tambahan Remunerasi">
        <div class="nav d-inline-flex flex-wrap gap-1 p-1 rounded-pill" style="background-color: #f1f5f9;">
            <a class="nav-link rounded-pill px-3 py-2 fw-semibold small text-secondary text-decoration-none" href="<?= site_url('tugas-tambahan-remunerasi') ?>">
                Pengajuan Saya
            </a>
            <a class="nav-link rounded-pill px-3 py-2 fw-semibold small bg-white text-primary shadow-sm text-decoration-none d-inline-flex align-items-center gap-2" href="<?= site_url('tugas-tambahan-remunerasi/persetujuan') ?>" aria-current="page">
                <span>Persetujuan Tugas Tambahan</span>
                <?php if (($count1 + $count2) > 0): ?>
                    <span class="badge bg-primary text-white rounded-pill num-tabular"><?= $count1 + $count2 ?></span>
                <?php endif; ?>
            </a>
        </div>
    </nav>

    <!-- TOOLBAR FILTER & PENCARIAN (8-Point Grid) -->
    <div class="ttr-card p-3 mb-3">
        <form method="GET" action="<?= site_url('tugas-tambahan-remunerasi/persetujuan') ?>" id="formFilterPersetujuan" class="row g-2 align-items-end">
            <input type="hidden" name="tab" id="filterTabInput" value="<?= esc($activeTab) ?>">
            <div class="col-6 col-md-2">
                <label for="filterBulanPersetujuan" class="form-label small fw-semibold text-secondary mb-1">Bulan</label>
                <select name="bulan" id="filterBulanPersetujuan" class="form-select form-select-sm rounded-3" onchange="this.form.submit()">
                    <option value="">Semua Bulan</option>
                    <?php foreach ($namaBulanList as $mNum => $mLabel): ?>
                        <option value="<?= $mNum ?>" <?= ((int) ($filterBulan ?? 0) === $mNum) ? 'selected' : '' ?>><?= esc($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label for="filterTahunPersetujuan" class="form-label small fw-semibold text-secondary mb-1">Tahun</label>
                <select name="tahun" id="filterTahunPersetujuan" class="form-select form-select-sm rounded-3 num-tabular" onchange="this.form.submit()">
                    <option value="">Semua Tahun</option>
                    <?php foreach ($tahunRange as $yOpt): ?>
                        <option value="<?= $yOpt ?>" <?= ((int) ($filterTahun ?? 0) === $yOpt) ? 'selected' : '' ?>><?= $yOpt ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-5">
                <label for="filterSearchPersetujuan" class="form-label small fw-semibold text-secondary mb-1">Cari Staf / Kegiatan</label>
                <input type="search" name="q" id="filterSearchPersetujuan" class="form-control form-control-sm rounded-3" value="<?= esc($filterSearchVal) ?>" placeholder="Nama staf, judul, atau no. surat...">
            </div>
            <div class="col-12 col-md-3 d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold flex-grow-1 btn-tactile">Cari</button>
                <?php if ($hasActiveFilter): ?>
                    <a href="<?= site_url('tugas-tambahan-remunerasi/persetujuan?tab=' . urlencode($activeTab)) ?>" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">Reset</a>
                <?php endif; ?>
            </div>
        </form>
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

    <!-- TAB ANTREAN TAHAP 1, TAHAP 2 & RIWAYAT PERSETUJUAN -->
    <ul class="nav ttr-tab-nav gap-2 mb-3 flex-wrap" id="approvalTabs" role="tablist">
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'stage1' ? 'active' : '' ?>" id="tab-stage1" data-tab-key="stage1" data-bs-toggle="tab" data-bs-target="#pane-stage1" type="button" role="tab">
                Verifikasi Unit Tujuan (Tahap 1)
                <span class="badge rounded-pill ms-1 <?= $activeTab === 'stage1' ? 'bg-white text-primary' : 'bg-secondary-subtle text-dark' ?> num-tabular"><?= $count1 ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'stage2' ? 'active' : '' ?>" id="tab-stage2" data-tab-key="stage2" data-bs-toggle="tab" data-bs-target="#pane-stage2" type="button" role="tab">
                Persetujuan Staf Saya (Tahap Akhir)
                <span class="badge rounded-pill ms-1 <?= $activeTab === 'stage2' ? 'bg-white text-primary' : 'bg-secondary-subtle text-dark' ?> num-tabular"><?= $count2 ?></span>
            </button>
        </li>
        <li class="nav-item" role="presentation">
            <button class="nav-link <?= $activeTab === 'history' ? 'active' : '' ?>" id="tab-history" data-tab-key="history" data-bs-toggle="tab" data-bs-target="#pane-history" type="button" role="tab">
                Riwayat &amp; Daftar Staf
                <span class="badge rounded-pill ms-1 <?= $activeTab === 'history' ? 'bg-white text-primary' : 'bg-secondary-subtle text-dark' ?> num-tabular"><?= $countHistory ?></span>
            </button>
        </li>
    </ul>

    <div class="tab-content mb-4">
        <div class="tab-pane fade <?= $activeTab === 'stage1' ? 'show active' : '' ?>" id="pane-stage1" role="tabpanel" aria-labelledby="tab-stage1">
            <?php $renderQueueRows($stage1List, 'stage1'); ?>
        </div>
        <div class="tab-pane fade <?= $activeTab === 'stage2' ? 'show active' : '' ?>" id="pane-stage2" role="tabpanel" aria-labelledby="tab-stage2">
            <?php $renderQueueRows($stage2List, 'stage2'); ?>
        </div>
        <div class="tab-pane fade <?= $activeTab === 'history' ? 'show active' : '' ?>" id="pane-history" role="tabpanel" aria-labelledby="tab-history">
            <!-- TABEL DESKTOP RIWAYAT PERSETUJUAN -->
            <div class="ttr-card overflow-hidden d-none d-md-block">
                <div class="table-responsive">
                    <table class="ttr-table">
                        <thead>
                            <tr>
                                <th scope="col" style="width: 22%;">Pegawai</th>
                                <th scope="col" style="width: 30%;">Kegiatan &amp; Nomor Surat</th>
                                <th scope="col" style="width: 20%;">Keputusan Pemeriksaan</th>
                                <th scope="col" style="width: 16%;">Status &amp; Bobot</th>
                                <th scope="col" style="width: 12%;" class="text-center">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (!empty($historyRows)): ?>
                                <?php foreach ($historyRows as $hRow): ?>
                                    <?php
                                    $hid        = (int) $hRow['id'];
                                    $katCodeH   = (string) ($hRow['kategori_penugasan'] ?? 'REGULER');
                                    $katLabelH  = $kategoriLabels[$katCodeH] ?? 'Tugas Reguler';
                                    $tglMulaiH  = !empty($hRow['tanggal_mulai']) ? date('d/m/Y', strtotime($hRow['tanggal_mulai'])) : '-';
                                    $tglSelesaiH = !empty($hRow['tanggal_selesai']) ? date('d/m/Y', strtotime($hRow['tanggal_selesai'])) : $tglMulaiH;
                                    $rentangH   = ($tglMulaiH === $tglSelesaiH) ? $tglMulaiH : "{$tglMulaiH} – {$tglSelesaiH}";
                                    $aksiMeta   = $aksiHistoryMeta((string) ($hRow['aksi_terakhir'] ?? ''), (string) ($hRow['status_approval'] ?? ''));
                                    $statusMetaH = $statusCurrentMeta((string) ($hRow['status_approval'] ?? ''));
                                    $periodeH   = ($namaBulanList[(int) ($hRow['periode_bulan'] ?? 0)] ?? '') . ' ' . (int) ($hRow['periode_tahun'] ?? 0);
                                    ?>
                                    <tr>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= esc($hRow['nama_pegawai'] ?? '-') ?></div>
                                            <div class="small text-secondary num-tabular"><?= esc($hRow['nip_pegawai'] ?: '-') ?></div>
                                            <div class="small text-secondary"><?= esc($hRow['unit_asal_nama'] ?? '-') ?></div>
                                        </td>
                                        <td>
                                            <div class="fw-semibold text-dark"><?= esc($hRow['judul_kegiatan']) ?></div>
                                            <div class="small text-secondary mt-1 num-tabular">
                                                <?= esc($hRow['kode_pengajuan']) ?> &middot; No. <?= esc($hRow['nomor_surat_tugas']) ?>
                                            </div>
                                            <div class="small text-secondary num-tabular">
                                                <?= esc(trim($periodeH)) ?> &middot; <?= esc($rentangH) ?> &middot; <?= esc($hRow['nama_unit_tujuan'] ?? $katLabelH) ?>
                                            </div>
                                        </td>
                                        <td>
                                            <span class="ttr-pill <?= $aksiMeta['cls'] ?>"><?= esc($aksiMeta['label']) ?></span>
                                            <?php if (!empty($hRow['nama_pemeriksa_aksi']) && hasRole('admin')): ?>
                                                <div class="small text-secondary mt-1">Oleh: <?= esc($hRow['nama_pemeriksa_aksi']) ?></div>
                                            <?php endif; ?>
                                            <?php if (!empty($hRow['catatan_aksi'])): ?>
                                                <div class="small text-secondary mt-1 text-truncate" style="max-width: 240px;" title="<?= esc($hRow['catatan_aksi']) ?>">
                                                    <?= esc($hRow['catatan_aksi']) ?>
                                                </div>
                                            <?php endif; ?>
                                        </td>
                                        <td class="num-tabular">
                                            <span class="ttr-pill <?= $statusMetaH['cls'] ?>"><?= esc($statusMetaH['label']) ?></span>
                                            <div class="small mt-1 fw-bold <?= ((float) ($hRow['bobot_final'] ?? 0) > 0) ? 'text-success' : 'text-secondary' ?>">
                                                Bobot: <?= $formatBobot($hRow['bobot_final'] ?? 0) ?>
                                                <?php if (!empty($hRow['nama_level'])): ?>
                                                    <span class="fw-normal text-secondary">(<?= esc($hRow['nama_level']) ?>)</span>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            <div class="d-inline-flex gap-1">
                                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2 btn-tactile btn-detail-app" data-id="<?= $hid ?>" title="Lihat Rincian">
                                                    Rincian
                                                </button>
                                                <?php if (!empty($hRow['can_delete'])): ?>
                                                    <button type="button"
                                                        class="btn btn-outline-danger btn-sm rounded-pill px-2 btn-tactile btn-open-delete"
                                                        data-id="<?= $hid ?>"
                                                        data-pegawai="<?= esc($hRow['nama_pegawai'] ?? '-') ?>"
                                                        data-judul="<?= esc($hRow['judul_kegiatan']) ?>"
                                                        data-logs="<?= (int) ($hRow['log_harian_count'] ?? 0) ?>"
                                                        title="Hapus pengajuan staf"
                                                        aria-label="Hapus <?= esc($hRow['judul_kegiatan']) ?>"
                                                    >
                                                        <i class="bi bi-trash3" aria-hidden="true"></i>
                                                    </button>
                                                <?php endif; ?>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="5" class="text-center py-5 text-secondary">
                                        Belum ada riwayat persetujuan pada filter yang dipilih.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>

            <!-- KARTU MOBILE RIWAYAT PERSETUJUAN -->
            <div class="d-md-none d-flex flex-column gap-3">
                <?php if (!empty($historyRows)): ?>
                    <?php foreach ($historyRows as $hRow): ?>
                        <?php
                        $hid         = (int) $hRow['id'];
                        $katCodeH    = (string) ($hRow['kategori_penugasan'] ?? 'REGULER');
                        $katLabelH   = $kategoriLabels[$katCodeH] ?? 'Tugas Reguler';
                        $aksiMeta    = $aksiHistoryMeta((string) ($hRow['aksi_terakhir'] ?? ''), (string) ($hRow['status_approval'] ?? ''));
                        $statusMetaH = $statusCurrentMeta((string) ($hRow['status_approval'] ?? ''));
                        ?>
                        <article class="ttr-mobile-card">
                            <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                                <div>
                                    <div class="fw-bold text-dark"><?= esc($hRow['nama_pegawai'] ?? '-') ?></div>
                                    <div class="small text-secondary"><?= esc($hRow['unit_asal_nama'] ?? '-') ?></div>
                                </div>
                                <span class="ttr-pill <?= $statusMetaH['cls'] ?>"><?= esc($statusMetaH['label']) ?></span>
                            </div>
                            <div class="fw-semibold text-dark mb-1"><?= esc($hRow['judul_kegiatan']) ?></div>
                            <div class="small text-secondary num-tabular mb-2">
                                <?= esc($hRow['kode_pengajuan']) ?> &middot; <?= esc($hRow['nama_unit_tujuan'] ?? $katLabelH) ?> &middot; Bobot <strong><?= $formatBobot($hRow['bobot_final'] ?? 0) ?></strong>
                            </div>
                            <div class="d-flex justify-content-between align-items-center pt-2 border-top gap-2">
                                <span class="ttr-pill <?= $aksiMeta['cls'] ?>"><?= esc($aksiMeta['label']) ?></span>
                                <div class="d-flex gap-1">
                                    <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3 btn-detail-app" data-id="<?= $hid ?>">Rincian</button>
                                    <?php if (!empty($hRow['can_delete'])): ?>
                                        <button type="button"
                                            class="btn btn-sm btn-outline-danger rounded-pill px-3 btn-open-delete"
                                            data-id="<?= $hid ?>"
                                            data-pegawai="<?= esc($hRow['nama_pegawai'] ?? '-') ?>"
                                            data-judul="<?= esc($hRow['judul_kegiatan']) ?>"
                                            data-logs="<?= (int) ($hRow['log_harian_count'] ?? 0) ?>"
                                        >Hapus</button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </article>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="ttr-mobile-card text-center py-4 text-secondary">
                        Belum ada riwayat persetujuan pada filter yang dipilih.
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- MODAL SETUJUI -->
<div class="modal fade" id="modalSetujuiTtr" tabindex="-1" aria-labelledby="modalSetujuiTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="" method="POST" id="formSetujuiTtr" class="modal-content border-0 shadow rounded-4">
            <?= csrf_field() ?>
            <input type="hidden" name="filter_tahun" value="<?= esc($filterTahun ?? '') ?>">
            <input type="hidden" name="filter_bulan" value="<?= esc($filterBulan ?? '') ?>">
            <input type="hidden" name="filter_q" value="<?= esc($filterSearchVal) ?>">
            <input type="hidden" name="filter_tab" class="input-filter-tab" value="<?= esc($activeTab) ?>">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalSetujuiTtrLabel">Setujui Tugas Tambahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="ttr-preview-box mb-3 small">
                    <div class="fw-bold text-dark" id="appPegawaiText">-</div>
                    <div class="text-secondary" id="appJudulText">-</div>
                </div>

                <div class="mb-3">
                    <label for="appKodeLevel" class="form-label fw-semibold small mb-1">Level Peran &amp; Bobot Maksimal (Pasal 4 SK Direktur)</label>
                    <select name="kode_level_bobot" id="appKodeLevel" class="form-select">
                        <?php foreach (($bobotLevels ?? []) as $lvl): ?>
                            <option value="<?= esc($lvl['kode_level']) ?>" data-bobot="<?= esc((float) $lvl['bobot_maksimal']) ?>" data-contoh="<?= esc($lvl['contoh_penugasan'] ?? '') ?>">
                                <?= esc($lvl['nama_level']) ?> — <?= esc($lvl['kategori_peran']) ?> (Maks. <?= $formatBobot($lvl['bobot_maksimal']) ?>)
                            </option>
                        <?php endforeach; ?>
                    </select>
                    <input type="hidden" id="appKodeLevelHidden" value="">
                    <div class="small text-secondary mt-1" id="appLevelContoh"></div>
                    <div class="small text-secondary mt-1" id="appLevelHint">Anda dapat menyesuaikan level peran sesuai ketentuan SK Direktur.</div>
                </div>

                <div class="mb-3">
                    <label for="appPersentase" class="form-label fw-semibold small mb-1">Persentase Capaian Output (%)</label>
                    <div class="d-flex align-items-center gap-2">
                        <input type="number" name="persentase_capaian" id="appPersentase" class="form-control num-tabular" min="0" max="100" step="1" value="100" required>
                        <div class="btn-group btn-group-sm flex-shrink-0" role="group" aria-label="Preset capaian">
                            <button type="button" class="btn btn-outline-secondary btn-preset-pct" data-pct="50">50%</button>
                            <button type="button" class="btn btn-outline-secondary btn-preset-pct" data-pct="75">75%</button>
                            <button type="button" class="btn btn-outline-secondary btn-preset-pct" data-pct="100">100%</button>
                        </div>
                    </div>
                </div>

                <div class="alert alert-success py-2 px-3 small rounded-3 d-flex justify-content-between align-items-center mb-3">
                    <span>Perkiraan Bobot Dibayar</span>
                    <strong class="fs-6 num-tabular" id="appBobotPreview">0,00%</strong>
                </div>

                <div class="mb-0">
                    <label for="appCatatan" class="form-label fw-semibold small mb-1">Catatan Verifikasi (Opsional)</label>
                    <textarea name="catatan" id="appCatatan" rows="2" class="form-control" placeholder="Tambahkan catatan singkat bila diperlukan..."></textarea>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-success rounded-pill px-4 fw-semibold btn-tactile" id="btnSubmitApprove">Setujui</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL KEMBALIKAN (REVISI) -->
<div class="modal fade" id="modalKembalikanTtr" tabindex="-1" aria-labelledby="modalKembalikanTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalKembalikanTtrLabel">Kembalikan untuk Perbaikan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="" method="POST" id="formKembalikanTtr">
                <?= csrf_field() ?>
                <input type="hidden" name="filter_tahun" value="<?= esc($filterTahun ?? '') ?>">
                <input type="hidden" name="filter_bulan" value="<?= esc($filterBulan ?? '') ?>">
                <input type="hidden" name="filter_q" value="<?= esc($filterSearchVal) ?>">
                <input type="hidden" name="filter_tab" class="input-filter-tab" value="<?= esc($activeTab) ?>">
                <div class="modal-body p-4">
                    <div class="ttr-preview-box mb-3 small">
                        <div class="fw-bold text-dark" id="retPegawaiText">-</div>
                        <div class="text-secondary" id="retJudulText">-</div>
                    </div>
                    <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                        Pegawai diberi waktu <strong><?= $slaHari ?> hari kerja</strong> (tidak melewati batas cut-off bulan berjalan) untuk mengunggah ulang bukti. Jika terlambat, berkas ditolak otomatis.
                    </div>
                    <div class="mb-0">
                        <label for="retCatatan" class="form-label fw-semibold small mb-1">Catatan Perbaikan <span class="text-danger">*</span></label>
                        <textarea name="catatan" id="retCatatan" rows="3" class="form-control" placeholder="Jelaskan kekurangan bukti atau perbaikan yang diminta..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-warning rounded-pill px-4 fw-semibold btn-tactile">Kembalikan Berkas</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL TOLAK PERMANEN -->
<div class="modal fade" id="modalTolakTtr" tabindex="-1" aria-labelledby="modalTolakTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalTolakTtrLabel">Tolak Pengajuan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="" method="POST" id="formTolakTtr">
                <?= csrf_field() ?>
                <input type="hidden" name="filter_tahun" value="<?= esc($filterTahun ?? '') ?>">
                <input type="hidden" name="filter_bulan" value="<?= esc($filterBulan ?? '') ?>">
                <input type="hidden" name="filter_q" value="<?= esc($filterSearchVal) ?>">
                <input type="hidden" name="filter_tab" class="input-filter-tab" value="<?= esc($activeTab) ?>">
                <div class="modal-body p-4">
                    <div class="ttr-preview-box mb-3 small">
                        <div class="fw-bold text-dark" id="rejPegawaiText">-</div>
                        <div class="text-secondary" id="rejJudulText">-</div>
                    </div>
                    <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
                        Pengajuan yang ditolak mendapat bobot <strong>0,00%</strong>, dikunci, dan tidak dapat diajukan kembali.
                    </div>
                    <div class="mb-0">
                        <label for="rejCatatan" class="form-label fw-semibold small mb-1">Alasan Penolakan <span class="text-danger">*</span></label>
                        <textarea name="catatan" id="rejCatatan" rows="3" class="form-control" placeholder="Tuliskan alasan penolakan secara jelas..." required></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold btn-tactile">Ya, Tolak</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL HAPUS TUGAS TAMBAHAN (ATASAN LANGSUNG / ADMIN) -->
<div class="modal fade" id="modalHapusTtr" tabindex="-1" aria-labelledby="modalHapusTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalHapusTtrLabel">Hapus Tugas Tambahan?</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <form action="" method="POST" id="formHapusTtr">
                <?= csrf_field() ?>
                <input type="hidden" name="filter_tahun" value="<?= esc($filterTahun ?? '') ?>">
                <input type="hidden" name="filter_bulan" value="<?= esc($filterBulan ?? '') ?>">
                <input type="hidden" name="filter_q" value="<?= esc($filterSearchVal) ?>">
                <input type="hidden" name="filter_tab" class="input-filter-tab" value="<?= esc($activeTab) ?>">
                <div class="modal-body p-4">
                    <div class="ttr-preview-box mb-3 small">
                        <div class="fw-bold text-dark" id="delPegawaiText">-</div>
                        <div class="text-secondary" id="delJudulText">-</div>
                    </div>
                    <div class="alert alert-danger py-2 px-3 small rounded-3 mb-3">
                        Pengajuan ini akan dihapus dan tidak lagi dihitung pada tambahan remunerasi.
                    </div>
                    <div class="form-check mb-3" id="delLinkedLogsWrap">
                        <input class="form-check-input" type="checkbox" name="hapus_log_harian" value="1" id="delHapusLogHarian" checked>
                        <label class="form-check-label small text-dark" for="delHapusLogHarian">
                            Hapus juga catatan harian yang tertaut otomatis (<span id="delLogsCountText" class="fw-semibold num-tabular">0</span> catatan).
                        </label>
                    </div>
                    <div class="mb-0">
                        <label for="delAlasan" class="form-label fw-semibold small mb-1">Alasan Penghapusan (Opsional)</label>
                        <input type="text" name="alasan_hapus" id="delAlasan" class="form-control" maxlength="255" placeholder="Contoh: Data uji coba / salah pengajuan">
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-danger rounded-pill px-4 fw-semibold btn-tactile">Ya, Hapus</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- MODAL RINCIAN & CATATAN HARIAN TERTAUT -->
<div class="modal fade" id="modalDetailPersetujuanTtr" tabindex="-1" aria-labelledby="modalDetailPersetujuanTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalDetailPersetujuanTtrLabel">Rincian Pengajuan &amp; Catatan Harian</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4" id="detailAppBody">
                <div class="text-center py-4 text-secondary small">Memuat rincian...</div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PANDUAN PENILAI PERSETUJUAN TUGAS TAMBAHAN (DETAIL SESUAI SK DIREKTUR 2026) -->
<div class="modal fade" id="modalPanduanPersetujuanTtr" tabindex="-1" aria-labelledby="modalPanduanPersetujuanTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h2 class="modal-title h5 fw-bold text-dark mb-1" id="modalPanduanPersetujuanTtrLabel">Panduan Pejabat Penilai — Tugas Tambahan Remunerasi</h2>
                    <p class="small text-secondary mb-0">Acuan resmi pemeriksaan, pembobotan, dan pengembalian berkas sesuai Keputusan Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026 (28 Oktober 2026).</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column gap-3">
                    <section class="ttr-preview-box" aria-labelledby="panduanAppTahapTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanAppTahapTitle">1. Mekanisme Verifikasi Tahap 1 vs Tahap Akhir</h3>
                        <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                            <li>
                                <strong class="text-dark">Verifikasi Unit Tujuan (Tahap 1 &mdash; Kepala Unit Kerja Tujuan):</strong> Berlaku untuk penugasan pada unit kerja lain (lintas unit). Kepala Unit Tujuan memvalidasi kebenaran pelaksanaan tugas dan capaian output di unitnya berdasarkan Dokumen Dasar dan Bukti Output.
                            </li>
                            <li>
                                <strong class="text-dark">Persetujuan Staf Saya (Tahap Akhir &mdash; Atasan Langsung):</strong> Mengonfirmasi capaian kinerja staf, memastikan penugasan benar di luar tupoksi utama (bukan Jenis 1 atau Jenis 2 berhonor/perjadin), serta menerbitkan bobot final ke rekap bulanan.
                            </li>
                            <li>
                                <strong class="text-dark">Persetujuan 1 Tahap:</strong> Penugasan di dalam unit kerja sendiri (atau apabila Kepala Unit Tujuan sama dengan Atasan Langsung) langsung masuk antrean <strong class="text-dark">Persetujuan Staf Saya</strong>.
                            </li>
                        </ul>
                    </section>

                    <section class="ttr-preview-box" aria-labelledby="panduanAppBobotTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanAppBobotTitle">2. Skala Bobot Pasal 4 &amp; Penyesuaian % Capaian (Pasal 5)</h3>
                        <p class="small text-secondary mb-2">
                            Rumus resmi: <strong class="text-dark">Bobot Final = MIN(<?= $formatBobot($maxBobotItem) ?>, Bobot Maksimal Level &times; % Capaian)</strong>. Pejabat penilai berwenang menyesuaikan Level Peran maupun mengisi <strong class="text-dark">% Capaian Progress</strong> secara penuh (100%) atau parsial (mis. 50% / 75%) sesuai tingkat penyelesaian output.
                        </p>
                        <div class="table-responsive bg-white border rounded-3">
                            <table class="table table-sm mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="px-3 py-2">Level</th>
                                        <th scope="col" class="px-3 py-2">Kategori Peran &amp; Contoh</th>
                                        <th scope="col" class="px-3 py-2 text-end">Bobot Maks.</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($bobotLevels ?? []) as $lvlP): ?>
                                        <tr>
                                            <td class="px-3 py-2 fw-semibold text-dark text-nowrap"><?= esc($lvlP['nama_level']) ?></td>
                                            <td class="px-3 py-2 text-secondary">
                                                <strong class="text-dark"><?= esc($lvlP['kategori_peran']) ?></strong>
                                                <?php if (!empty($lvlP['contoh_penugasan'])): ?>
                                                    &mdash; <?= esc($lvlP['contoh_penugasan']) ?>
                                                <?php endif; ?>
                                            </td>
                                            <td class="px-3 py-2 text-end fw-bold text-primary num-tabular"><?= $formatBobot($lvlP['bobot_maksimal']) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="ttr-preview-box" aria-labelledby="panduanAppSlaTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanAppSlaTitle">3. Kebijakan Pengembalian (RETURNED) &amp; Penolakan (REJECTED)</h3>
                        <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                            <li>
                                <strong class="text-dark">Kembalikan untuk Perbaikan:</strong> Wajib disertai catatan perbaikan yang spesifik. Pegawai diberi batas waktu <strong class="text-dark num-tabular"><?= $slaHari ?> hari kerja</strong> (tidak melewati batas cut-off bulanan), maksimal <strong class="text-dark num-tabular"><?= $maxRevisi ?> kali</strong> siklus revisi. Berkas hasil perbaikan akan kembali langsung ke antrean pemeriksa yang mengembalikan.
                            </li>
                            <li>
                                <strong class="text-dark">Penolakan Otomatis / Permanen:</strong> Jika melewati tenggat revisi atau ditolak pemeriksa karena bukti tidak valid, status terkunci menjadi <strong class="text-danger">Ditolak (0,00%)</strong> dan nomor surat yang sama otomatis diblokir untuk pengajuan ulang lintas bulan.
                            </li>
                            <li>
                                <strong class="text-dark">Kepatuhan Audit (Itjen / BPK):</strong> Halaman ini tidak menampilkan jam persetujuan di layar, sedangkan seluruh riwayat keputusan tetap tercatat lengkap dalam jejak audit sistem dan dapat ditinjau pada tab <strong class="text-dark">Riwayat Persetujuan</strong>.
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold btn-tactile" data-bs-dismiss="modal">Saya Mengerti</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const maxBobotItem = <?= json_encode($maxBobotItem) ?>;
    const modalApprove = new bootstrap.Modal(document.getElementById('modalSetujuiTtr'));
    const modalReturn  = new bootstrap.Modal(document.getElementById('modalKembalikanTtr'));
    const modalReject  = new bootstrap.Modal(document.getElementById('modalTolakTtr'));
    const modalDelete  = new bootstrap.Modal(document.getElementById('modalHapusTtr'));
    const modalDetail  = new bootstrap.Modal(document.getElementById('modalDetailPersetujuanTtr'));

    const elLevel       = document.getElementById('appKodeLevel');
    const elLevelHidden = document.getElementById('appKodeLevelHidden');
    const elLevelContoh = document.getElementById('appLevelContoh');
    const elLevelHint   = document.getElementById('appLevelHint');
    const elPersen      = document.getElementById('appPersentase');
    const elBobotPrev   = document.getElementById('appBobotPreview');

    function escHtml(str) {
        return String(str ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#039;');
    }

    function safeHttpUrl(url) {
        const clean = String(url || '').trim();
        return /^https?:\/\//i.test(clean) ? clean : '';
    }

    function updateBobotPreview() {
        const selectedOpt = elLevel.options[elLevel.selectedIndex];
        const bobotMax = selectedOpt ? parseFloat(selectedOpt.dataset.bobot || '0') : 0;
        const contoh = selectedOpt ? (selectedOpt.dataset.contoh || '') : '';
        if (elLevelContoh) {
            elLevelContoh.textContent = contoh ? ('Contoh penugasan: ' + contoh) : '';
        }
        const pct = Math.min(100, Math.max(0, parseFloat(elPersen.value || '0') || 0));
        const finalVal = Math.min(maxBobotItem, (bobotMax * pct) / 100);
        elBobotPrev.textContent = finalVal.toFixed(2).replace('.', ',') + '%';
    }

    elLevel.addEventListener('change', updateBobotPreview);
    elPersen.addEventListener('input', updateBobotPreview);
    document.querySelectorAll('.btn-preset-pct').forEach(function(btn) {
        btn.addEventListener('click', function() {
            elPersen.value = this.dataset.pct || '100';
            updateBobotPreview();
        });
    });

    // Buka Modal Setujui
    document.querySelectorAll('.btn-open-approve').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id    = this.dataset.id;
            const stage = this.dataset.stage;

            document.getElementById('formSetujuiTtr').action = '<?= site_url('tugas-tambahan-remunerasi/persetujuan/setujui') ?>/' + id;
            document.getElementById('appPegawaiText').textContent = this.dataset.pegawai || '-';
            document.getElementById('appJudulText').textContent = this.dataset.judul || '-';
            document.getElementById('btnSubmitApprove').textContent = stage === 'stage1' ? 'Setujui & Teruskan ke Atasan' : 'Setujui Akhir';
            document.getElementById('appCatatan').value = '';

            if (this.dataset.level) {
                elLevel.value = this.dataset.level;
            }
            elPersen.value = this.dataset.persen || '100';

            elLevel.disabled = false;
            if (elLevelHidden) elLevelHidden.removeAttribute('name');
            elLevelHint.textContent = 'Anda dapat menyesuaikan level peran bila diperlukan.';

            updateBobotPreview();
            modalApprove.show();
        });
    });

    // Buka Modal Kembalikan
    document.querySelectorAll('.btn-open-return').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('formKembalikanTtr').action = '<?= site_url('tugas-tambahan-remunerasi/persetujuan/kembalikan') ?>/' + this.dataset.id;
            document.getElementById('retPegawaiText').textContent = this.dataset.pegawai || '-';
            document.getElementById('retJudulText').textContent = this.dataset.judul || '-';
            document.getElementById('retCatatan').value = '';
            modalReturn.show();
        });
    });

    // Buka Modal Tolak
    document.querySelectorAll('.btn-open-reject').forEach(function(btn) {
        btn.addEventListener('click', function() {
            document.getElementById('formTolakTtr').action = '<?= site_url('tugas-tambahan-remunerasi/persetujuan/tolak') ?>/' + this.dataset.id;
            document.getElementById('rejPegawaiText').textContent = this.dataset.pegawai || '-';
            document.getElementById('rejJudulText').textContent = this.dataset.judul || '-';
            document.getElementById('rejCatatan').value = '';
            modalReject.show();
        });
    });

    // Buka Modal Hapus (Atasan Langsung / Admin)
    document.querySelectorAll('.btn-open-delete').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const logsCount = parseInt(this.dataset.logs || '0', 10) || 0;
            document.getElementById('formHapusTtr').action = '<?= site_url('tugas-tambahan-remunerasi/persetujuan/hapus') ?>/' + this.dataset.id;
            document.getElementById('delPegawaiText').textContent = this.dataset.pegawai || '-';
            document.getElementById('delJudulText').textContent = this.dataset.judul || '-';
            document.getElementById('delAlasan').value = '';
            const wrapEl = document.getElementById('delLinkedLogsWrap');
            const chkEl = document.getElementById('delHapusLogHarian');
            const cntEl = document.getElementById('delLogsCountText');
            if (cntEl) cntEl.textContent = String(logsCount);
            if (wrapEl) wrapEl.classList.toggle('d-none', logsCount <= 0);
            if (chkEl) chkEl.checked = logsCount > 0;
            modalDelete.show();
        });
    });

    // Lihat Rincian & Catatan Harian Tertaut
    document.querySelectorAll('.btn-detail-app').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            const bodyEl = document.getElementById('detailAppBody');
            bodyEl.innerHTML = '<div class="text-center py-4 text-secondary small">Memuat rincian...</div>';
            modalDetail.show();

            try {
                const res = await fetch('<?= site_url('tugas-tambahan-remunerasi/detail') ?>/' + id, {
                    headers: { 'X-Requested-With': 'XMLHttpRequest' }
                });
                const payload = await res.json();
                if (!payload.success || !payload.pengajuan) {
                    bodyEl.innerHTML = '<div class="alert alert-danger small mb-0">' + escHtml(payload.message || 'Gagal memuat rincian.') + '</div>';
                    return;
                }
                const p = payload.pengajuan;
                const logs = Array.isArray(payload.linked_logs) ? payload.linked_logs : [];
                const dasarLink  = safeHttpUrl(p.bukti_dasar_url);
                const outputLink = safeHttpUrl(p.bukti_output_url);

                let html = '<div class="row g-3 mb-3">' +
                    '<div class="col-md-6"><div class="small text-secondary">Pegawai</div><div class="fw-bold text-dark">' + escHtml(p.nama_pegawai || '-') + '</div><div class="small text-secondary">' + escHtml(p.unit_asal_nama || '-') + '</div></div>' +
                    '<div class="col-md-6"><div class="small text-secondary">Kode &amp; Nomor Surat</div><div class="fw-semibold text-dark num-tabular">' + escHtml(p.kode_pengajuan) + (p.nomor_surat_tugas ? ' &middot; ' + escHtml(p.nomor_surat_tugas) : '') + '</div><div class="small text-secondary num-tabular">' + escHtml(p.tanggal_mulai) + (p.tanggal_selesai && p.tanggal_selesai !== p.tanggal_mulai ? ' s.d. ' + escHtml(p.tanggal_selesai) : '') + '</div></div>' +
                    '<div class="col-12"><div class="small text-secondary">Judul &amp; Uraian</div><div class="fw-bold text-dark">' + escHtml(p.judul_kegiatan) + '</div>' + (p.uraian_kegiatan ? '<div class="small text-secondary mt-1">' + escHtml(p.uraian_kegiatan) + '</div>' : '') + '</div>' +
                    '<div class="col-12 d-flex flex-wrap gap-2">' +
                        (dasarLink ? '<a href="' + escHtml(dasarLink) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Buka Dokumen Dasar</a>' : '') +
                        (outputLink ? '<a href="' + escHtml(outputLink) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Buka Bukti Output</a>' : '') +
                    '</div>' +
                '</div>';

                if (p.catatan_approver_1) {
                    html += '<div class="ttr-preview-box mb-3 small"><strong>Catatan Pemeriksa Tahap 1 (' + escHtml(p.nama_approver_1 || 'Kepala Unit') + '):</strong> ' + escHtml(p.catatan_approver_1) + '</div>';
                }

                const timeline = Array.isArray(payload.timeline) ? payload.timeline : [];
                const aksiLabelsId = {
                    SAVE_DRAFT: 'Simpan Draf',
                    SUBMIT: 'Diajukan',
                    SUBMIT_AUTO_APPROVED: 'Disetujui Otomatis',
                    AUTO_FILTER_JENIS_1: 'Dicatat di Harian',
                    AUTO_FILTER_JENIS_2: 'Dicatat di Harian',
                    APPROVE_STAGE_1: 'Disetujui Unit Tujuan',
                    APPROVE_STAGE_2: 'Disetujui Akhir',
                    APPROVE_FINAL: 'Disetujui Akhir',
                    RETURN_FOR_REVISION: 'Dikembalikan untuk Perbaikan',
                    RESUBMIT_REVISION: 'Mengunggah Perbaikan',
                    WITHDRAW_TO_DRAFT: 'Ditarik ke Draf',
                    REJECT_PERMANENT: 'Ditolak',
                    AUTO_SLA_EXPIRED: 'Ditolak Otomatis (Lewat Tenggat)',
                    AUTO_CUTOFF_EXPIRED: 'Ditolak Otomatis (Tutup Buku)'
                };
                if (timeline.length > 0) {
                    html += '<div class="mb-3"><div class="fw-bold small text-dark mb-2">Riwayat Proses</div><ul class="list-group list-group-flush border rounded-3">';
                    timeline.forEach(function(tl) {
                        const aksiLabel = aksiLabelsId[tl.aksi] || tl.aksi || '-';
                        html += '<li class="list-group-item py-2 px-3 small">' +
                            '<span class="fw-semibold text-dark">' + escHtml(tl.nama_aktor || 'Sistem') + '</span>' +
                            ' <span class="text-secondary">&mdash; ' + escHtml(aksiLabel) + '</span>' +
                            (tl.catatan ? '<div class="text-secondary mt-1">' + escHtml(tl.catatan) + '</div>' : '') +
                        '</li>';
                    });
                    html += '</ul></div>';
                }

                html += '<div><div class="fw-bold small text-dark mb-2">Catatan Kegiatan Harian Tertaut (' + logs.length + ' hari)</div>';
                if (logs.length > 0) {
                    html += '<div class="list-group list-group-flush border rounded-3">';
                    logs.forEach(function(lg) {
                        const lgLink = safeHttpUrl(lg.link_bukti);
                        html += '<div class="list-group-item py-2 px-3 small d-flex justify-content-between align-items-start gap-2">' +
                            '<div><div class="fw-semibold num-tabular">' + escHtml(lg.tanggal_kegiatan) + '</div><div class="text-secondary">' + escHtml(lg.deskripsi_kegiatan) + '</div></div>' +
                            (lgLink ? '<a href="' + escHtml(lgLink) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-light border rounded-pill px-2 flex-shrink-0">Bukti</a>' : '') +
                        '</div>';
                    });
                    html += '</div>';
                } else {
                    html += '<div class="small text-secondary">Belum ada catatan harian tertaut di Lapor Kegiatan Harian.</div>';
                }
                html += '</div>';

                bodyEl.innerHTML = html;
            } catch (err) {
                bodyEl.innerHTML = '<div class="alert alert-danger small mb-0">Gagal memuat rincian. Silakan coba lagi.</div>';
            }
        });
    });

    // Sinkronkan tab aktif pada form filter & gaya badge tab
    document.querySelectorAll('#approvalTabs button[data-bs-toggle="tab"]').forEach(function(tabBtn) {
        tabBtn.addEventListener('shown.bs.tab', function() {
            const tabKey = tabBtn.getAttribute('data-tab-key') || 'stage1';
            const hiddenTab = document.getElementById('filterTabInput');
            if (hiddenTab) {
                hiddenTab.value = tabKey;
            }
            document.querySelectorAll('.input-filter-tab').forEach(function(inp) {
                inp.value = tabKey;
            });
            document.querySelectorAll('#approvalTabs button[data-bs-toggle="tab"]').forEach(function(otherBtn) {
                const badge = otherBtn.querySelector('.badge');
                if (!badge) return;
                if (otherBtn.classList.contains('active')) {
                    badge.classList.remove('bg-secondary-subtle', 'text-dark');
                    badge.classList.add('bg-white', 'text-primary');
                } else {
                    badge.classList.remove('bg-white', 'text-primary');
                    badge.classList.add('bg-secondary-subtle', 'text-dark');
                }
            });
        });
    });
});
</script>
<?= $this->endSection() ?>
