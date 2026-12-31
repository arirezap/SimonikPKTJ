<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Tugas Tambahan Remunerasi<?= $this->endSection() ?>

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
    .ttr-kpi-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px 24px;
        height: 100%;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }
    .ttr-kpi-label {
        font-size: 0.75rem;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.4px;
        color: #475569;
        margin-bottom: 4px;
    }
    .ttr-kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.2;
        color: #0f172a;
    }
    .ttr-kpi-meta {
        font-size: 0.75rem;
        color: #475569;
        margin-top: 4px;
    }
    .ttr-filter-select {
        width: auto;
        min-width: 120px;
    }
    .ttr-quick-toolbar {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 12px 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.03);
    }
    .ttr-quick-pill {
        min-height: 32px;
        padding: 4px 12px;
        border-radius: 50rem;
        border: 1px solid #cbd5e1;
        background-color: #ffffff;
        color: #334155;
        font-size: 0.75rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        gap: 6px;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }
    .ttr-quick-pill:hover {
        background-color: #f8fafc;
        border-color: #94a3b8;
    }
    .ttr-quick-pill.active {
        background-color: #0d6efd;
        border-color: #0d6efd;
        color: #ffffff;
    }
    .ttr-quick-pill:focus-visible,
    .ttr-sort-btn:focus-visible {
        outline: none;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
    }
    .ttr-sort-btn {
        background: transparent;
        border: 0;
        padding: 2px 4px;
        margin: -2px -4px;
        border-radius: 6px;
        font: inherit;
        color: inherit;
        text-transform: inherit;
        letter-spacing: inherit;
        display: inline-flex;
        align-items: center;
        gap: 4px;
        cursor: pointer;
        transition: color 0.15s ease, background-color 0.15s ease;
    }
    .ttr-sort-btn:hover {
        color: #0d6efd;
        background-color: #eff6ff;
    }
    .ttr-sort-btn.is-sorted {
        color: #0d6efd;
    }
    .ttr-sort-icon {
        font-size: 0.75rem;
        opacity: 0.55;
    }
    .ttr-sort-btn.is-sorted .ttr-sort-icon {
        opacity: 1;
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
    .ttr-btn-icon {
        width: 32px;
        height: 32px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        padding: 0;
        border-radius: 8px;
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
    .ttr-filter-box {
        border-radius: 12px;
        padding: 12px 16px;
        border: 1px solid #e2e8f0;
        background-color: #f8fafc;
    }
    .ttr-mobile-card {
        background: #ffffff;
        border: 1px solid #e2e8f0;
        border-radius: 16px;
        padding: 16px;
        box-shadow: 0 2px 8px rgba(15, 23, 42, 0.04);
    }
    .ttr-main-tabs {
        display: inline-flex;
        flex-wrap: wrap;
        gap: 4px;
        background-color: #f1f5f9;
        padding: 4px;
        border-radius: 50rem;
    }
    .ttr-main-tabs .nav-link {
        border-radius: 50rem;
        padding: 8px 16px;
        font-size: 0.875rem;
        font-weight: 600;
        color: #475569;
        display: inline-flex;
        align-items: center;
        gap: 8px;
        text-decoration: none;
        transition: background-color 0.15s ease, color 0.15s ease, box-shadow 0.15s ease;
    }
    .ttr-main-tabs .nav-link:hover {
        color: #0f172a;
    }
    .ttr-main-tabs .nav-link.active {
        background-color: #ffffff;
        color: #0d6efd;
        box-shadow: 0 2px 6px rgba(15, 23, 42, 0.08);
    }
    .btn-tactile {
        transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .btn-tactile:active {
        transform: scale(0.97);
    }
    @media (max-width: 767.98px) {
        .ttr-kpi-card {
            padding: 16px;
        }
        .ttr-filter-select {
            width: 100%;
        }
        .ttr-quick-pill {
            min-height: 36px;
        }
        .ttr-btn-icon {
            min-width: 44px;
            min-height: 44px;
        }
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
$isAllMonthsView = !empty($isAllMonths) || (string) ($bulan ?? '') === 'all';
$bulanAktif = $isAllMonthsView ? (int) date('n') : (int) ($bulan ?? date('n'));
$statusFilterAktif = (string) ($statusFilter ?? 'ALL');
$tahunRange = range(max(2025, $tahunAktif - 1), max((int) date('Y') + 1, $tahunAktif + 1));

$statusFilterLabels = [
    'ALL'        => 'Semua Status',
    'APPROVED'   => 'Disetujui',
    'DIPROSES'   => 'Sedang Diproses',
    'RETURNED'   => 'Perlu Perbaikan',
    'DRAFT'      => 'Draf',
    'LOG_HARIAN' => 'Tercatat di Harian',
    'REJECTED'   => 'Ditolak',
];

$formatBobot = static fn ($val): string => number_format((float) $val, 2, ',', '.') . '%';

$kategoriLabels = [
    'REGULER'             => 'Tugas Tambahan',
    'PIKET_PEMBINA'       => 'Tugas Tambahan',
    'PIKET_PERWIRA_DINAS' => 'Tugas Tambahan',
    'PIKET_PERWIRA_JAGA'  => 'Tugas Tambahan',
];

$simpleRoleLabels = [
    'LVL_1' => 'Peserta rapat / kegiatan',
    'LVL_2' => 'Notulis / moderator / dokumentasi',
    'LVL_3' => 'Anggota panitia / tim kerja',
    'LVL_4' => 'PIC / Koordinator kecil',
    'LVL_5' => 'Sekretaris / Koordinator utama',
    'LVL_6' => 'Ketua tim / Penanggung jawab',
];

$statusMeta = static function (string $status): array {
    return match ($status) {
        'DRAFT'               => ['label' => 'Draf', 'cls' => 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle'],
        'LOG_HARIAN'          => ['label' => 'Tercatat di Harian', 'cls' => 'bg-light text-secondary border'],
        'PENDING_UNIT_TUJUAN' => ['label' => 'Diperiksa Unit Tujuan', 'cls' => 'bg-info-subtle text-info-emphasis border border-info-subtle'],
        'PENDING_ATASAN'      => ['label' => 'Menunggu Atasan', 'cls' => 'bg-primary-subtle text-primary-emphasis border border-primary-subtle'],
        'RETURNED'            => ['label' => 'Perlu Perbaikan', 'cls' => 'bg-warning-subtle text-warning-emphasis border border-warning-subtle'],
        'APPROVED'            => ['label' => 'Disetujui', 'cls' => 'bg-success-subtle text-success-emphasis border border-success-subtle'],
        'REJECTED'            => ['label' => 'Ditolak', 'cls' => 'bg-danger-subtle text-danger-emphasis border border-danger-subtle'],
        default               => ['label' => $status, 'cls' => 'bg-light text-secondary border'],
    };
};

$klasifikasiMeta = static function (string $klasifikasi): array {
    return match ($klasifikasi) {
        'JENIS_1' => ['label' => 'Tugas Rutin', 'cls' => 'bg-light text-secondary border'],
        'JENIS_2' => ['label' => 'Ada Honor / Perjadin', 'cls' => 'bg-light text-secondary border'],
        'JENIS_3' => ['label' => 'Dihitung Remunerasi', 'cls' => 'bg-success-subtle text-success-emphasis border border-success-subtle'],
        default   => ['label' => $klasifikasi, 'cls' => 'bg-light text-secondary border'],
    };
};

$unitKetarunaanId = !empty($unitKetarunaan['id']) ? (int) $unitKetarunaan['id'] : 0;
$defaultPiketKode = 'LVL_4';
foreach (($bobotLevels ?? []) as $bl) {
    if (!empty($bl['is_default_piket'])) {
        $defaultPiketKode = (string) $bl['kode_level'];
        break;
    }
}
$todayYmd = date('Y-m-d');
$defaultDateInPeriode = sprintf('%04d-%02d-01', $tahunAktif, $bulanAktif);
if ((int) date('Y') === $tahunAktif && (int) date('n') === $bulanAktif) {
    $defaultDateInPeriode = $todayYmd;
}
?>

<div class="container-fluid px-2 px-md-3">
    <!-- HEADER HALAMAN -->
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-3 border-bottom gap-2">
        <div>
            <h1 class="h3 mb-1 fw-bold text-dark">Tugas Tambahan Remunerasi</h1>
            <p class="text-secondary small mb-0">
                Catat dan ajukan tugas tambahan di luar pekerjaan utama Anda.
            </p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            <form method="GET" action="<?= site_url('tugas-tambahan-remunerasi') ?>" class="d-flex align-items-center gap-2 flex-wrap">
                <select name="bulan" class="form-select form-select-sm rounded-3 ttr-filter-select" aria-label="Pilih Bulan" onchange="this.form.submit()">
                    <option value="all" <?= $isAllMonthsView ? 'selected' : '' ?>>Semua Bulan (Setahun)</option>
                    <?php foreach ($namaBulanList as $mNum => $mLabel): ?>
                        <option value="<?= $mNum ?>" <?= (!$isAllMonthsView && $mNum === $bulanAktif) ? 'selected' : '' ?>><?= esc($mLabel) ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="tahun" class="form-select form-select-sm rounded-3 num-tabular ttr-filter-select" aria-label="Pilih Tahun" onchange="this.form.submit()">
                    <?php foreach ($tahunRange as $yOpt): ?>
                        <option value="<?= $yOpt ?>" <?= $yOpt === $tahunAktif ? 'selected' : '' ?>><?= $yOpt ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="status" class="form-select form-select-sm rounded-3 ttr-filter-select" aria-label="Filter Status" onchange="this.form.submit()">
                    <?php foreach ($statusFilterLabels as $stKey => $stLabel): ?>
                        <option value="<?= esc($stKey) ?>" <?= $statusFilterAktif === $stKey ? 'selected' : '' ?>><?= esc($stLabel) ?></option>
                    <?php endforeach; ?>
                </select>
            </form>
            <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile d-inline-flex align-items-center gap-2" data-bs-toggle="modal" data-bs-target="#modalPanduanTtr">
                <i class="bi bi-book" aria-hidden="true"></i>
                <span>Panduan &amp; Aturan</span>
            </button>
            <?php if (empty($isPeriodeDitutup)): ?>
                <button type="button" class="btn btn-primary btn-sm rounded-pill px-3 py-2 fw-semibold btn-tactile" id="btnTambahPengajuan">
                    + Ajukan Tugas Tambahan
                </button>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($canOpenApprovalPage)): ?>
        <nav class="mb-3" aria-label="Navigasi Tugas Tambahan Remunerasi">
            <div class="nav ttr-main-tabs">
                <a class="nav-link active" href="<?= site_url('tugas-tambahan-remunerasi') ?>" aria-current="page">
                    <span>Pengajuan Saya</span>
                </a>
                <a class="nav-link" href="<?= site_url('tugas-tambahan-remunerasi/persetujuan') ?>">
                    <span>Persetujuan Tugas Tambahan</span>
                    <?php if (!empty($pendingApprovalCount)): ?>
                        <span class="badge bg-primary text-white rounded-pill num-tabular"><?= (int) $pendingApprovalCount ?></span>
                    <?php endif; ?>
                </a>
            </div>
        </nav>
    <?php endif; ?>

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

    <?php if (empty($config['enabled'])): ?>
        <div class="alert alert-info shadow-sm py-2 px-3 small mb-3 rounded-3" role="status">
            <strong>Mode Persiapan Admin.</strong> Modul ini belum dibuka untuk seluruh pegawai. Aktifkan melalui menu <strong>Pengaturan Sistem</strong> saat siap digunakan.
        </div>
    <?php endif; ?>

    <?php if (!empty($isPeriodeDitutup)): ?>
        <div class="alert alert-warning shadow-sm py-2 px-3 small mb-3 rounded-3" role="status">
            <strong>Periode Ditutup.</strong> Pengajuan dan perbaikan untuk <?= esc($namaBulanList[$bulanAktif] ?? '') ?> <?= $tahunAktif ?> sudah ditutup.
        </div>
    <?php elseif (($summary['perlu_revisi'] ?? 0) > 0): ?>
        <div class="alert alert-warning shadow-sm py-2 px-3 small mb-3 rounded-3" role="alert">
            Anda memiliki <strong><?= (int) $summary['perlu_revisi'] ?> pengajuan yang perlu perbaikan</strong>. Unggah ulang bukti sebelum batas waktu agar tidak ditolak otomatis.
        </div>
    <?php endif; ?>

    <!-- RINGKASAN KPI -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="ttr-kpi-card">
                <div class="ttr-kpi-label">Tambahan Remunerasi</div>
                <div class="ttr-kpi-value text-success num-tabular"><?= $formatBobot($summary['bobot_dibayar'] ?? 0) ?></div>
                <div class="ttr-kpi-meta num-tabular">
                    <?php if ($isAllMonthsView): ?>
                        Akumulasi disetujui tahun <?= $tahunAktif ?>
                    <?php elseif (($config['max_bobot_bulanan'] ?? 0) > 0): ?>
                        Maks. <?= $formatBobot($config['max_bobot_bulanan']) ?> per bulan
                    <?php else: ?>
                        Dari tugas yang disetujui
                    <?php endif; ?>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ttr-kpi-card">
                <div class="ttr-kpi-label">Disetujui</div>
                <div class="ttr-kpi-value num-tabular"><?= (int) ($summary['disetujui'] ?? 0) ?></div>
                <div class="ttr-kpi-meta">Tugas selesai diperiksa</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ttr-kpi-card">
                <div class="ttr-kpi-label">Menunggu</div>
                <div class="ttr-kpi-value text-primary num-tabular"><?= (int) ($summary['diproses'] ?? 0) ?></div>
                <div class="ttr-kpi-meta">Sedang diperiksa</div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="ttr-kpi-card">
                <div class="ttr-kpi-label">Perlu Perbaikan / Draf</div>
                <div class="ttr-kpi-value <?= ($summary['perlu_revisi'] ?? 0) > 0 ? 'text-warning-emphasis' : '' ?> num-tabular">
                    <?= (int) ($summary['perlu_revisi'] ?? 0) ?> / <?= (int) ($summary['draf'] ?? 0) ?>
                </div>
                <div class="ttr-kpi-meta num-tabular">Batas bulan ini: <?= esc(date('d/m/Y H:i', strtotime($effectiveCutoff))) ?></div>
            </div>
        </div>
    </div>

    <?php if (!empty($items)): ?>
        <?php
        $quickCounts = [
            'ALL'        => count($items),
            'APPROVED'   => 0,
            'DIPROSES'   => 0,
            'RETURNED'   => 0,
            'DRAFT'      => 0,
            'LOG_HARIAN' => 0,
            'REJECTED'   => 0,
        ];
        foreach ($items as $qItem) {
            $qSt = (string) ($qItem['status_approval'] ?? '');
            if (in_array($qSt, ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN'], true)) {
                $quickCounts['DIPROSES']++;
            } elseif (isset($quickCounts[$qSt])) {
                $quickCounts[$qSt]++;
            }
        }
        $quickPillDefs = [
            'ALL'        => 'Semua',
            'APPROVED'   => 'Disetujui',
            'DIPROSES'   => 'Diproses',
            'RETURNED'   => 'Perlu Perbaikan',
            'DRAFT'      => 'Draf',
            'LOG_HARIAN' => 'Catatan Harian',
            'REJECTED'   => 'Ditolak',
        ];
        ?>
        <!-- TOOLBAR FILTER CEPAT & SORTING -->
        <div class="ttr-quick-toolbar mb-3">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-stretch align-items-lg-center gap-2 mb-2">
                <div class="d-flex align-items-center flex-wrap gap-2" role="group" aria-label="Filter cepat status pengajuan">
                    <?php foreach ($quickPillDefs as $pKey => $pLabel): ?>
                        <?php if ($pKey !== 'ALL' && ($quickCounts[$pKey] ?? 0) === 0) continue; ?>
                        <button type="button" class="ttr-quick-pill <?= $pKey === 'ALL' ? 'active' : '' ?>" data-quick-status="<?= esc($pKey) ?>">
                            <span><?= esc($pLabel) ?></span>
                            <span class="num-tabular opacity-75">(<?= (int) ($quickCounts[$pKey] ?? 0) ?>)</span>
                        </button>
                    <?php endforeach; ?>
                </div>
                <div class="d-flex align-items-center gap-2 flex-wrap">
                    <div class="input-group input-group-sm" style="min-width: 240px; flex: 1 1 240px;">
                        <span class="input-group-text bg-white border-end-0 text-secondary"><i class="bi bi-search" aria-hidden="true"></i></span>
                        <input type="search" id="ttrQuickSearch" class="form-control border-start-0 ps-0" placeholder="Cari kegiatan, no. surat, kode, unit..." aria-label="Cari pengajuan tugas tambahan">
                    </div>
                    <select id="ttrMobileSort" class="form-select form-select-sm d-md-none rounded-3" aria-label="Urutkan daftar">
                        <option value="tanggal:desc">Urutkan: Terbaru</option>
                        <option value="tanggal:asc">Urutkan: Terlama</option>
                        <option value="judul:asc">Urutkan: Nama Kegiatan (A–Z)</option>
                        <option value="bobot:desc">Urutkan: Bobot Tertinggi</option>
                        <option value="status:asc">Urutkan: Status</option>
                    </select>
                </div>
            </div>
            <div class="d-flex justify-content-between align-items-center small text-secondary">
                <span id="ttrVisibleCountText" class="num-tabular">Menampilkan <?= count($items) ?> dari <?= count($items) ?> pengajuan</span>
                <button type="button" id="ttrResetQuickFilter" class="btn btn-link btn-sm p-0 text-decoration-none fw-semibold d-none">Reset Filter Cepat</button>
            </div>
        </div>
    <?php endif; ?>

    <!-- TABEL DESKTOP -->
    <div class="ttr-card overflow-hidden mb-4 d-none d-md-block">
        <div class="table-responsive">
            <table class="ttr-table" id="ttrDesktopTable">
                <thead>
                    <tr>
                        <th scope="col" style="width: 30%;" aria-sort="none">
                            <button type="button" class="ttr-sort-btn" data-sort-key="judul">
                                <span>Kegiatan &amp; Nomor Surat</span>
                                <i class="bi bi-arrow-down-up ttr-sort-icon" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th scope="col" style="width: 17%;" aria-sort="none">
                            <button type="button" class="ttr-sort-btn" data-sort-key="peran">
                                <span>Keterangan &amp; Peran</span>
                                <i class="bi bi-arrow-down-up ttr-sort-icon" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th scope="col" style="width: 19%;" aria-sort="none">
                            <button type="button" class="ttr-sort-btn" data-sort-key="unit">
                                <span>Unit Tempat Tugas</span>
                                <i class="bi bi-arrow-down-up ttr-sort-icon" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th scope="col" style="width: 14%;" aria-sort="none">
                            <button type="button" class="ttr-sort-btn" data-sort-key="status">
                                <span>Status</span>
                                <i class="bi bi-arrow-down-up ttr-sort-icon" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th scope="col" style="width: 10%;" class="text-end" aria-sort="none">
                            <button type="button" class="ttr-sort-btn" data-sort-key="bobot">
                                <span>Tambahan</span>
                                <i class="bi bi-arrow-down-up ttr-sort-icon" aria-hidden="true"></i>
                            </button>
                        </th>
                        <th scope="col" style="width: 10%;" class="text-center">Aksi</th>
                    </tr>
                </thead>
                <tbody id="ttrTableBody">
                    <?php if (!empty($items)): ?>
                        <?php foreach ($items as $row): ?>
                            <?php
                            $rid       = (int) $row['id'];
                            $stRaw     = (string) ($row['status_approval'] ?? '');
                            $stGroup   = in_array($stRaw, ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN'], true) ? 'DIPROSES' : $stRaw;
                            $stInfo    = $statusMeta($stRaw);
                            $klInfo    = $klasifikasiMeta((string) ($row['klasifikasi'] ?? ''));
                            $katLabel  = $kategoriLabels[$row['kategori_penugasan'] ?? 'REGULER'] ?? 'Tugas Tambahan';
                            $tglMulai  = !empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime($row['tanggal_mulai'])) : '-';
                            $tglSelesai = !empty($row['tanggal_selesai']) ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : $tglMulai;
                            $rentangTgl = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} – {$tglSelesai}";
                            $isDraftRow = ($stRaw === 'DRAFT' && empty($row['is_locked']));
                            $isReturnedRow = ($stRaw === 'RETURNED' && empty($row['is_locked']));
                            $canWithdrawRow = empty($row['is_locked']) && (
                                ($stRaw === 'PENDING_UNIT_TUJUAN' && empty($row['approved_1_by']))
                                || ($stRaw === 'PENDING_ATASAN' && empty($row['butuh_dua_tahap']) && empty($row['approved_1_by']))
                            );
                            $kodeLvlRow = (string) ($row['kode_level_bobot'] ?? '');
                            $simpleRole = $simpleRoleLabels[$kodeLvlRow] ?? ($row['kategori_peran'] ?? '');
                            $searchBlob = strtolower(
                                ($row['judul_kegiatan'] ?? '') . ' ' .
                                ($row['kode_pengajuan'] ?? '') . ' ' .
                                ($row['nomor_surat_tugas'] ?? '') . ' ' .
                                ($row['nama_unit_tujuan'] ?? '') . ' ' .
                                $simpleRole . ' ' .
                                $klInfo['label'] . ' ' .
                                $stInfo['label']
                            );
                            ?>
                            <tr
                                data-status-group="<?= esc($stGroup) ?>"
                                data-search="<?= esc($searchBlob) ?>"
                                data-sort-judul="<?= esc(strtolower((string) ($row['judul_kegiatan'] ?? ''))) ?>"
                                data-sort-tanggal="<?= esc((string) ($row['tanggal_mulai'] ?? '')) ?>"
                                data-sort-peran="<?= esc(strtolower($klInfo['label'] . ' ' . $kodeLvlRow)) ?>"
                                data-sort-unit="<?= esc(strtolower((string) ($row['nama_unit_tujuan'] ?? ''))) ?>"
                                data-sort-status="<?= esc(strtolower($stInfo['label'])) ?>"
                                data-sort-bobot="<?= esc((float) ($row['bobot_final'] ?? 0)) ?>"
                            >
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc($row['judul_kegiatan']) ?></div>
                                    <div class="small text-secondary mt-1 num-tabular">
                                        <span class="fw-semibold"><?= esc($row['kode_pengajuan']) ?></span>
                                        <?php if (!empty($row['nomor_surat_tugas'])): ?>
                                            &middot; No. <?= esc($row['nomor_surat_tugas']) ?>
                                        <?php endif; ?>
                                    </div>
                                    <div class="small text-secondary num-tabular">
                                        <?php if ($isAllMonthsView && !empty($row['periode_bulan'])): ?>
                                            <span class="fw-semibold text-dark"><?= esc($namaBulanList[(int) $row['periode_bulan']] ?? '') ?> <?= (int) ($row['periode_tahun'] ?? $tahunAktif) ?></span> &middot;
                                        <?php endif; ?>
                                        <?= esc($rentangTgl) ?> &middot; <?= esc($katLabel) ?>
                                        <?php if (!empty($row['log_harian_count'])): ?>
                                            &middot; <span class="text-primary fw-semibold"><?= (int) $row['log_harian_count'] ?> catatan harian</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="ttr-pill <?= $klInfo['cls'] ?>"><?= esc($klInfo['label']) ?></span>
                                    <?php if ($simpleRole !== ''): ?>
                                        <div class="small text-secondary mt-1"><?= esc($simpleRole) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small"><?= esc($row['nama_unit_tujuan'] ?? '-') ?></div>
                                    <div class="small text-secondary mt-1">
                                        <?php if (!empty($row['butuh_dua_tahap'])): ?>
                                            Pemeriksa: <?= esc($row['nama_approver_1'] ?? 'Kepala Unit') ?> &rarr; <?= esc($row['nama_approver_2'] ?? 'Atasan') ?>
                                        <?php elseif (!empty($row['nama_approver_2'])): ?>
                                            Pemeriksa: <?= esc($row['nama_approver_2']) ?>
                                        <?php else: ?>
                                            -
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <span class="ttr-pill <?= $stInfo['cls'] ?>"><?= esc($stInfo['label']) ?></span>
                                    <?php if ($isReturnedRow && !empty($row['deadline_revisi'])): ?>
                                        <div class="small text-danger fw-semibold mt-1 num-tabular">
                                            Batas: <?= esc(date('d/m/Y H:i', strtotime($row['deadline_revisi']))) ?>
                                        </div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end num-tabular">
                                    <div class="fw-bold <?= ((float) ($row['bobot_final'] ?? 0) > 0) ? 'text-success' : 'text-secondary' ?>">
                                        <?= $formatBobot($row['bobot_final'] ?? 0) ?>
                                    </div>
                                    <?php if (($row['status_approval'] ?? '') === 'APPROVED'): ?>
                                        <div class="small text-secondary">Capaian <?= number_format((float) ($row['persentase_capaian'] ?? 100), 0, ',', '.') ?>%</div>
                                    <?php elseif (($row['klasifikasi'] ?? '') === 'JENIS_3' && ($row['bobot_maksimal_snapshot'] ?? 0) > 0): ?>
                                        <div class="small text-secondary">Maks. <?= $formatBobot($row['bobot_maksimal_snapshot']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex gap-1">
                                        <button type="button" class="btn btn-outline-secondary ttr-btn-icon btn-tactile btn-detail-ttr" data-id="<?= $rid ?>" title="Lihat Rincian" aria-label="Lihat rincian <?= esc($row['judul_kegiatan']) ?>">
                                            <i class="bi bi-eye" aria-hidden="true"></i>
                                        </button>
                                        <?php if ($isDraftRow): ?>
                                            <button type="button" class="btn btn-outline-primary ttr-btn-icon btn-tactile btn-edit-ttr" data-id="<?= $rid ?>" title="Ubah Draf" aria-label="Ubah draf <?= esc($row['judul_kegiatan']) ?>">
                                                <i class="bi bi-pencil" aria-hidden="true"></i>
                                            </button>
                                            <button type="button" class="btn btn-outline-danger ttr-btn-icon btn-tactile btn-hapus-ttr" data-id="<?= $rid ?>" data-judul="<?= esc($row['judul_kegiatan']) ?>" title="Hapus Draf" aria-label="Hapus draf <?= esc($row['judul_kegiatan']) ?>">
                                                <i class="bi bi-trash3" aria-hidden="true"></i>
                                            </button>
                                        <?php elseif ($isReturnedRow): ?>
                                            <button type="button" class="btn btn-warning btn-sm rounded-pill px-2 fw-semibold btn-tactile btn-revisi-ttr" data-id="<?= $rid ?>" title="Unggah Perbaikan">
                                                Revisi
                                            </button>
                                        <?php elseif ($canWithdrawRow): ?>
                                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-2 fw-semibold btn-tactile btn-tarik-ttr" data-id="<?= $rid ?>" data-judul="<?= esc($row['judul_kegiatan']) ?>" title="Tarik kembali ke draf">
                                                Tarik
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="ttrEmptyFilterRow" class="d-none">
                            <td colspan="6" class="text-center py-5 text-secondary">
                                Tidak ada pengajuan yang cocok dengan filter atau kata kunci pencarian.
                            </td>
                        </tr>
                    <?php else: ?>
                        <tr>
                            <td colspan="6" class="text-center py-5 text-secondary">
                                Belum ada pengajuan tugas tambahan untuk periode <?= esc($namaBulanList[$bulanAktif] ?? '') ?> <?= $tahunAktif ?>.
                            </td>
                        </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <!-- KARTU MOBILE -->
    <div class="d-md-none d-flex flex-column gap-3 mb-4" id="ttrMobileList">
        <?php if (!empty($items)): ?>
            <?php foreach ($items as $row): ?>
                <?php
                $rid        = (int) $row['id'];
                $stRaw      = (string) ($row['status_approval'] ?? '');
                $stGroup    = in_array($stRaw, ['PENDING_UNIT_TUJUAN', 'PENDING_ATASAN'], true) ? 'DIPROSES' : $stRaw;
                $stInfo     = $statusMeta($stRaw);
                $klInfo     = $klasifikasiMeta((string) ($row['klasifikasi'] ?? ''));
                $tglMulai   = !empty($row['tanggal_mulai']) ? date('d/m/Y', strtotime($row['tanggal_mulai'])) : '-';
                $tglSelesai = !empty($row['tanggal_selesai']) ? date('d/m/Y', strtotime($row['tanggal_selesai'])) : $tglMulai;
                $rentangTgl = ($tglMulai === $tglSelesai) ? $tglMulai : "{$tglMulai} – {$tglSelesai}";
                $isDraftRow = ($stRaw === 'DRAFT' && empty($row['is_locked']));
                $isReturnedRow = ($stRaw === 'RETURNED' && empty($row['is_locked']));
                $canWithdrawRow = empty($row['is_locked']) && (
                    ($stRaw === 'PENDING_UNIT_TUJUAN' && empty($row['approved_1_by']))
                    || ($stRaw === 'PENDING_ATASAN' && empty($row['butuh_dua_tahap']) && empty($row['approved_1_by']))
                );
                $kodeLvlMob = (string) ($row['kode_level_bobot'] ?? '');
                $simpleRoleMob = $simpleRoleLabels[$kodeLvlMob] ?? ($row['kategori_peran'] ?? '');
                $searchBlobMob = strtolower(
                    ($row['judul_kegiatan'] ?? '') . ' ' .
                    ($row['kode_pengajuan'] ?? '') . ' ' .
                    ($row['nomor_surat_tugas'] ?? '') . ' ' .
                    ($row['nama_unit_tujuan'] ?? '') . ' ' .
                    $simpleRoleMob . ' ' .
                    $klInfo['label'] . ' ' .
                    $stInfo['label']
                );
                ?>
                <article
                    class="ttr-mobile-card"
                    data-status-group="<?= esc($stGroup) ?>"
                    data-search="<?= esc($searchBlobMob) ?>"
                    data-sort-judul="<?= esc(strtolower((string) ($row['judul_kegiatan'] ?? ''))) ?>"
                    data-sort-tanggal="<?= esc((string) ($row['tanggal_mulai'] ?? '')) ?>"
                    data-sort-peran="<?= esc(strtolower($klInfo['label'] . ' ' . $kodeLvlMob)) ?>"
                    data-sort-unit="<?= esc(strtolower((string) ($row['nama_unit_tujuan'] ?? ''))) ?>"
                    data-sort-status="<?= esc(strtolower($stInfo['label'])) ?>"
                    data-sort-bobot="<?= esc((float) ($row['bobot_final'] ?? 0)) ?>"
                >
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-dark"><?= esc($row['judul_kegiatan']) ?></div>
                            <div class="small text-secondary num-tabular"><?= esc($row['kode_pengajuan']) ?> &middot; <?= esc($rentangTgl) ?></div>
                        </div>
                        <span class="ttr-pill <?= $stInfo['cls'] ?>"><?= esc($stInfo['label']) ?></span>
                    </div>
                    <div class="d-flex flex-wrap gap-2 mb-2">
                        <span class="ttr-pill <?= $klInfo['cls'] ?>"><?= esc($klInfo['label']) ?></span>
                        <?php if (!empty($row['nama_level'])): ?>
                            <span class="ttr-pill bg-light text-dark border"><?= esc($row['nama_level']) ?></span>
                        <?php endif; ?>
                    </div>
                    <div class="small text-secondary mb-2">
                        Unit: <span class="text-dark fw-semibold"><?= esc($row['nama_unit_tujuan'] ?? '-') ?></span>
                        <?php if (!empty($row['log_harian_count'])): ?>
                            &middot; <span class="text-primary fw-semibold"><?= (int) $row['log_harian_count'] ?> log harian</span>
                        <?php endif; ?>
                    </div>
                    <?php if ($isReturnedRow && !empty($row['deadline_revisi'])): ?>
                        <div class="small text-danger fw-semibold mb-2 num-tabular">
                            Batas perbaikan: <?= esc(date('d/m/Y H:i', strtotime($row['deadline_revisi']))) ?> WIB
                        </div>
                    <?php endif; ?>
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <div class="fw-bold num-tabular <?= ((float) ($row['bobot_final'] ?? 0) > 0) ? 'text-success' : 'text-secondary' ?>">
                            Bobot: <?= $formatBobot($row['bobot_final'] ?? 0) ?>
                        </div>
                        <div class="d-flex gap-2">
                            <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 btn-detail-ttr" data-id="<?= $rid ?>">Rincian</button>
                            <?php if ($isDraftRow): ?>
                                <button type="button" class="btn btn-outline-primary btn-sm rounded-pill px-3 btn-edit-ttr" data-id="<?= $rid ?>">Ubah</button>
                                <button type="button" class="btn btn-outline-danger btn-sm rounded-pill px-3 btn-hapus-ttr" data-id="<?= $rid ?>" data-judul="<?= esc($row['judul_kegiatan']) ?>">Hapus</button>
                            <?php elseif ($isReturnedRow): ?>
                                <button type="button" class="btn btn-warning btn-sm rounded-pill px-3 fw-semibold btn-revisi-ttr" data-id="<?= $rid ?>">Revisi</button>
                            <?php elseif ($canWithdrawRow): ?>
                                <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-3 fw-semibold btn-tarik-ttr" data-id="<?= $rid ?>" data-judul="<?= esc($row['judul_kegiatan']) ?>">Tarik ke Draf</button>
                            <?php endif; ?>
                        </div>
                    </div>
                </article>
            <?php endforeach; ?>
            <div id="ttrEmptyFilterMobile" class="ttr-mobile-card text-center py-4 text-secondary d-none">
                Tidak ada pengajuan yang cocok dengan filter atau kata kunci pencarian.
            </div>
        <?php else: ?>
            <div class="ttr-mobile-card text-center py-4 text-secondary">
                Belum ada pengajuan tugas tambahan untuk periode ini.
            </div>
        <?php endif; ?>
    </div>
</div>

<!-- MODAL PENGAJUAN / EDIT DRAF -->
<div class="modal fade" id="modalPengajuanTtr" tabindex="-1" aria-labelledby="modalPengajuanTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <form action="<?= site_url('tugas-tambahan-remunerasi/simpan') ?>" method="POST" id="formPengajuanTtr" class="modal-content border-0 shadow rounded-4" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="pengajuan_id" id="ttrPengajuanId" value="">
            <input type="hidden" name="filter_tahun" value="<?= $tahunAktif ?>">
            <input type="hidden" name="filter_bulan" value="<?= $bulanAktif ?>">
            <input type="hidden" name="action" id="ttrFormAction" value="submit">

            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalPengajuanTtrLabel">Ajukan Tugas Tambahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>

            <div class="modal-body p-4">
                    <input type="hidden" name="kategori_penugasan" id="ttrKategori" value="REGULER">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="ttrUnitTujuan" class="form-label fw-semibold small mb-1">Unit Tempat Tugas <span class="text-danger">*</span></label>
                            <select name="unit_tujuan_id" id="ttrUnitTujuan" class="form-select">
                                <option value="">-- Pilih Unit --</option>
                                <?php foreach (($units ?? []) as $u): ?>
                                    <option value="<?= (int) $u['id'] ?>" <?= ((int) $u['id'] === (int) $unitAsalId) ? 'selected' : '' ?>>
                                        <?= esc($u['nama_unit']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <div class="col-12">
                            <label for="ttrJudul" class="form-label fw-semibold small mb-1">Nama Kegiatan <span class="text-danger">*</span></label>
                            <input type="text" name="judul_kegiatan" id="ttrJudul" class="form-control" maxlength="255" placeholder="Contoh: Panitia Wisuda atau Tim Penyusun Kurikulum" value="<?= esc(old('judul_kegiatan')) ?>" required>
                        </div>

                        <div class="col-12 col-md-7">
                            <label for="ttrNomorSurat" class="form-label fw-semibold small mb-1">Nomor Surat Tugas / Perintah <span class="text-danger">*</span></label>
                            <input type="text" name="nomor_surat_tugas" id="ttrNomorSurat" class="form-control" maxlength="120" placeholder="Contoh: ST-PKTJ 123 Tahun 2026" value="<?= esc(old('nomor_surat_tugas')) ?>">
                        </div>
                        <div class="col-12 col-md-5">
                            <label for="ttrTanggalSurat" class="form-label fw-semibold small mb-1">Tanggal Surat (Opsional)</label>
                            <input type="date" name="tanggal_surat_tugas" id="ttrTanggalSurat" class="form-control num-tabular" value="<?= esc(old('tanggal_surat_tugas')) ?>">
                        </div>

                        <div class="col-6 col-md-6">
                            <label for="ttrTanggalMulai" class="form-label fw-semibold small mb-1">Tanggal Mulai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_mulai" id="ttrTanggalMulai" class="form-control num-tabular" value="<?= esc(old('tanggal_mulai', $defaultDateInPeriode)) ?>" required>
                        </div>
                        <div class="col-6 col-md-6">
                            <label for="ttrTanggalSelesai" class="form-label fw-semibold small mb-1">Tanggal Selesai <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_selesai" id="ttrTanggalSelesai" class="form-control num-tabular" value="<?= esc(old('tanggal_selesai', $defaultDateInPeriode)) ?>" required>
                        </div>

                        <div class="col-12">
                            <div class="alert alert-info py-2 px-3 small rounded-3 mb-2 d-none" id="ttrFutureDateHint" role="status">
                                Kegiatan belum dimulai. Simpan sebagai <strong>Draf</strong> dulu, lalu kirim setelah kegiatan dilaksanakan dan bukti hasil kerja tersedia.
                            </div>
                            <div class="small text-secondary d-none" id="ttrMultiDayHint">
                                Kegiatan beberapa hari cukup diajukan 1 kali. Aktivitas tiap harinya dapat ditautkan melalui <strong>Lapor Kegiatan Harian</strong>.
                            </div>
                            <div class="form-check mt-1" id="ttrSyncHarianWrap">
                                <input class="form-check-input" type="checkbox" name="sync_log_harian" value="1" id="ttrSyncHarian" checked>
                                <label class="form-check-label small text-dark" for="ttrSyncHarian">
                                    Catat otomatis ke Lapor Kegiatan Harian tanggal ini.
                                </label>
                            </div>
                            <div class="small text-secondary mt-1 d-none" id="ttrAutoSyncHarianNote">
                                Kegiatan ini akan otomatis dicatat di <strong>Lapor Kegiatan Harian</strong>.
                            </div>
                        </div>

                        <!-- KETERANGAN TUGAS (3 PERTANYAAN SEDERHANA) -->
                        <div class="col-12">
                            <div class="ttr-filter-box">
                                <div class="fw-bold text-dark small mb-2">Keterangan Tugas</div>
                                <div class="row g-2">
                                    <div class="col-12 col-md-4">
                                        <label for="ttrLuarTupoksi" class="form-label small fw-semibold mb-1">Di luar pekerjaan utama?</label>
                                        <select name="is_luar_tupoksi" id="ttrLuarTupoksi" class="form-select form-select-sm">
                                            <option value="1" selected>Ya</option>
                                            <option value="0">Tidak</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label for="ttrPerjadin" class="form-label small fw-semibold mb-1">Pakai perjalanan dinas?</label>
                                        <select name="is_perjadin" id="ttrPerjadin" class="form-select form-select-sm">
                                            <option value="0" selected>Tidak</option>
                                            <option value="1">Ya</option>
                                        </select>
                                    </div>
                                    <div class="col-12 col-md-4">
                                        <label for="ttrRewardLain" class="form-label small fw-semibold mb-1">Ada honor/lembur lain?</label>
                                        <select name="is_reward_lain" id="ttrRewardLain" class="form-select form-select-sm">
                                            <option value="0" selected>Tidak ada</option>
                                            <option value="1">Ya, ada</option>
                                        </select>
                                    </div>
                                </div>
                                <div class="small text-secondary mt-2">
                                    Pilih <strong>Ya, ada</strong> jika kegiatan ini dianggarkan honor, uang lembur, atau tunjangan lain.
                                </div>
                                <div class="mt-2 pt-2 border-top small" id="ttrFilterPreview"></div>
                            </div>
                        </div>

                        <div class="col-12" id="ttrLevelWrap">
                            <label for="ttrKodeLevel" class="form-label fw-semibold small mb-1">Peran Anda dalam Kegiatan <span class="text-danger">*</span></label>
                            <select name="kode_level_bobot" id="ttrKodeLevel" class="form-select">
                                <option value="">-- Pilih Peran Anda --</option>
                                <?php foreach (($bobotLevels ?? []) as $lvl): ?>
                                    <?php $kodeL = (string) $lvl['kode_level']; ?>
                                    <option value="<?= esc($kodeL) ?>" data-bobot="<?= esc($lvl['bobot_maksimal']) ?>">
                                        <?= esc($simpleRoleLabels[$kodeL] ?? $lvl['kategori_peran']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <div class="small text-secondary mt-1" id="ttrLevelNote">Peran dan penilaian akhir akan diperiksa oleh pejabat penilai.</div>
                        </div>

                        <div class="col-12 col-md-6">
                            <label for="ttrBuktiDasar" class="form-label fw-semibold small mb-1">Link Dokumen Dasar Penugasan <span class="text-danger">*</span></label>
                            <input type="url" name="bukti_dasar_url" id="ttrBuktiDasar" class="form-control" placeholder="https://drive.google.com/..." value="<?= esc(old('bukti_dasar_url')) ?>">
                            <div class="small text-secondary mt-1">Link Google Drive surat tugas, surat perintah, undangan, atau disposisi.</div>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="ttrBuktiOutput" class="form-label fw-semibold small mb-1">Link Bukti Hasil Kerja <span class="text-danger">*</span></label>
                            <input type="url" name="bukti_output_url" id="ttrBuktiOutput" class="form-control" placeholder="https://drive.google.com/..." value="<?= esc(old('bukti_output_url')) ?>">
                            <div class="small text-secondary mt-1">Link Google Drive daftar hadir, laporan tugas, paparan, atau hasil kerja.</div>
                        </div>

                        <div class="col-12">
                            <label for="ttrUraian" class="form-label fw-semibold small mb-1">Catatan Tambahan (Opsional)</label>
                            <textarea name="uraian_kegiatan" id="ttrUraian" rows="2" class="form-control" placeholder="Tuliskan ringkasan singkat jika perlu..."><?= esc(old('uraian_kegiatan')) ?></textarea>
                        </div>
                    </div>
                </div>

                <div class="modal-footer border-top px-4 py-3 d-flex justify-content-between flex-wrap gap-2">
                    <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-primary rounded-pill px-4 fw-semibold btn-tactile" id="btnSimpanDrafTtr">
                            Simpan Draf
                        </button>
                        <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold btn-tactile" id="btnAjukanTtr">
                            Kirim Pengajuan
                        </button>
                    </div>
                </div>
        </form>
    </div>
</div>

<!-- MODAL REVISI BUKTI -->
<div class="modal fade" id="modalRevisiTtr" tabindex="-1" aria-labelledby="modalRevisiTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable">
        <form action="" method="POST" id="formRevisiTtr" class="modal-content border-0 shadow rounded-4" novalidate>
            <?= csrf_field() ?>
            <input type="hidden" name="filter_tahun" value="<?= $tahunAktif ?>">
            <input type="hidden" name="filter_bulan" value="<?= $bulanAktif ?>">
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold text-dark mb-0" id="modalRevisiTtrLabel">Perbaikan Bukti Tugas Tambahan</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-warning py-2 px-3 small rounded-3 mb-3">
                    <div class="fw-bold mb-1" id="revJudulText">-</div>
                    <div id="revCatatanText" class="mb-1">-</div>
                    <div class="fw-semibold text-danger num-tabular" id="revDeadlineText"></div>
                </div>
                <div class="mb-3">
                    <label for="revBuktiDasar" class="form-label fw-semibold small mb-1">Tautan Dasar Penugasan (Google Drive) <span class="text-danger">*</span></label>
                    <input type="url" name="bukti_dasar_url" id="revBuktiDasar" class="form-control" placeholder="https://drive.google.com/..." required>
                </div>
                <div class="mb-3">
                    <label for="revBuktiOutput" class="form-label fw-semibold small mb-1">Tautan Bukti Output Perbaikan (Google Drive) <span class="text-danger">*</span></label>
                    <input type="url" name="bukti_output_url" id="revBuktiOutput" class="form-control" placeholder="https://drive.google.com/..." required>
                </div>
                <div class="mb-0">
                    <label for="revUraian" class="form-label fw-semibold small mb-1">Catatan Perbaikan / Uraian (Opsional)</label>
                    <textarea name="uraian_kegiatan" id="revUraian" rows="2" class="form-control"></textarea>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-pill px-3" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-warning rounded-pill px-4 fw-semibold btn-tactile">Kirim Perbaikan</button>
            </div>
        </form>
    </div>
</div>

<!-- MODAL RINCIAN & LOG HARIAN TERTAUT -->
<div class="modal fade" id="modalDetailTtr" tabindex="-1" aria-labelledby="modalDetailTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <h2 class="modal-title h5 fw-bold text-dark mb-0" id="modalDetailTtrLabel">Rincian Tugas Tambahan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4" id="detailTtrBody">
                <div class="text-center py-4 text-secondary small">Memuat rincian...</div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- MODAL PANDUAN & ATURAN TUGAS TAMBAHAN REMUNERASI (BAHASA SEDERHANA PEGAWAI) -->
<div class="modal fade" id="modalPanduanTtr" tabindex="-1" aria-labelledby="modalPanduanTtrLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h2 class="modal-title h5 fw-bold text-dark mb-1" id="modalPanduanTtrLabel">Panduan &amp; Aturan Tugas Tambahan</h2>
                    <p class="small text-secondary mb-0">Acuan resmi sesuai Keputusan Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026 (28 Oktober 2026).</p>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-column gap-3">
                    <section class="ttr-filter-box" aria-labelledby="panduanTtrKelayakanTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanTtrKelayakanTitle">1. Tugas Apa yang Dihitung Tambahan Remunerasi?</h3>
                        <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                            <li>
                                <strong class="text-dark">Dihitung Remunerasi:</strong> Pekerjaan di luar tugas pokok utama Anda, tidak memakai uang perjalanan dinas, serta tidak dianggarkan honor, uang lembur, atau tunjangan lain.
                            </li>
                            <li>
                                <strong class="text-dark">Hanya Catatan Harian:</strong> Pekerjaan rutin sesuai tugas pokok, perjalanan dinas, atau kegiatan yang dianggarkan honor/lembur tetap dicatat agar tersimpan di laporan harian tanpa menambah poin remunerasi.
                            </li>
                        </ul>
                    </section>

                    <section class="ttr-filter-box" aria-labelledby="panduanTtrPeranTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanTtrPeranTitle">2. Peran Kegiatan &amp; Besar Tambahan</h3>
                        <p class="small text-secondary mb-2">
                            Tambahan poin paling tinggi per dokumen surat tugas adalah <strong class="text-dark num-tabular"><?= $formatBobot($config['max_bobot_item'] ?? 1.50) ?></strong>. Untuk penugasan di luar unit kerja Anda, pemeriksaan tahap pertama dilakukan oleh Kepala Unit Kerja tujuan lalu dilanjutkan ke Atasan Langsung.
                        </p>
                        <div class="table-responsive bg-white border rounded-3">
                            <table class="table table-sm mb-0 small">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" class="px-3 py-2">Peran dalam Kegiatan</th>
                                        <th scope="col" class="px-3 py-2 text-end">Maks. Tambahan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach (($bobotLevels ?? []) as $lvlGuide): ?>
                                        <?php $kLvl = (string) ($lvlGuide['kode_level'] ?? ''); ?>
                                        <tr>
                                            <td class="px-3 py-2 text-dark"><?= esc($simpleRoleLabels[$kLvl] ?? ($lvlGuide['kategori_peran'] ?? '-')) ?></td>
                                            <td class="px-3 py-2 text-end fw-bold text-success num-tabular"><?= $formatBobot($lvlGuide['bobot_maksimal'] ?? 0) ?></td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </section>

                    <section class="ttr-filter-box" aria-labelledby="panduanTtrJadwalTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanTtrJadwalTitle">3. Mengisi Tanggal Mendatang, Multi-Hari &amp; Lintas Bulan</h3>
                        <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                            <li>
                                <strong class="text-dark">Kegiatan Belum Dimulai:</strong> Jika tanggal mulai masih di hari mendatang, klik <strong class="text-dark">Simpan Draf</strong> dulu. Pengajuan baru bisa dikirim setelah hari kegiatan tiba dan bukti hasil kerja tersedia.
                            </li>
                            <li>
                                <strong class="text-dark">Kegiatan Beberapa Hari / Lintas Bulan:</strong> Ajukan <strong class="text-dark">1 kali saja</strong> per surat tugas (periode otomatis mengikuti tanggal selesai). Setelah pengajuan <strong class="text-dark">Disetujui</strong>, Anda dapat mencatat aktivitas harian pada rentang tanggal pelaksanaan di menu <strong class="text-dark">Lapor Kegiatan Harian</strong> dengan memilih tautan penugasan tersebut.
                            </li>
                            <li>
                                <strong class="text-dark">Persiapan Sebelum Hari-H (contoh: panitia wisuda / gladi resik):</strong> Pekerjaan persiapan dicatat di <strong class="text-dark">Lapor Kegiatan Harian</strong>. Jika persiapan atau hari pelaksanaan dibayarkan lewat uang lembur atau perjalanan dinas, pilih <strong class="text-dark">Ya</strong> atau <strong class="text-dark">Ya, ada</strong> pada pertanyaan keterangan tugas.
                            </li>
                        </ul>
                    </section>

                    <section class="ttr-filter-box" aria-labelledby="panduanTtrRevisiTitle">
                        <h3 class="h6 fw-bold text-dark mb-2" id="panduanTtrRevisiTitle">4. Perbaikan Berkas &amp; Batas Waktu</h3>
                        <ul class="small text-secondary mb-0 ps-3 d-flex flex-column gap-2">
                            <li>
                                <strong class="text-dark">Kesempatan Perbaikan:</strong> Bila berkas dikembalikan pemeriksa, segera unggah ulang perbaikan dalam <strong class="text-dark num-tabular"><?= (int) ($config['sla_hari_kerja'] ?? 1) ?> hari kerja</strong> (tidak melewati batas waktu bulanan).
                            </li>
                            <li>
                                <strong class="text-dark">Terlambat / Ditolak:</strong> Berkas yang melewati batas perbaikan atau ditolak pemeriksa otomatis bernilai <strong class="text-dark">0,00%</strong> dan nomor surat yang sama tidak dapat diajukan lagi.
                            </li>
                        </ul>
                    </section>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-primary rounded-pill px-4 fw-semibold btn-tactile" data-bs-dismiss="modal">Mengerti</button>
            </div>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    const unitAsalId     = <?= (int) $unitAsalId ?>;
    const defaultDateStr = <?= json_encode($defaultDateInPeriode) ?>;
    const todayYmd       = <?= json_encode($todayYmd) ?>;
    const csrfName       = <?= json_encode(csrf_token()) ?>;
    let csrfHash         = <?= json_encode(csrf_hash()) ?>;

    const modalPengajuanEl = document.getElementById('modalPengajuanTtr');
    const modalRevisiEl    = document.getElementById('modalRevisiTtr');
    const modalDetailEl    = document.getElementById('modalDetailTtr');
    const modalPengajuan   = modalPengajuanEl ? new bootstrap.Modal(modalPengajuanEl) : null;
    const modalRevisi      = modalRevisiEl ? new bootstrap.Modal(modalRevisiEl) : null;
    const modalDetail      = modalDetailEl ? new bootstrap.Modal(modalDetailEl) : null;

    const elKategori    = document.getElementById('ttrKategori');
    const elUnit        = document.getElementById('ttrUnitTujuan');
    const elLevel       = document.getElementById('ttrKodeLevel');
    const elLevelWrap   = document.getElementById('ttrLevelWrap');
    const elLevelNote   = document.getElementById('ttrLevelNote');
    const elLuarTupoksi = document.getElementById('ttrLuarTupoksi');
    const elPerjadin    = document.getElementById('ttrPerjadin');
    const elRewardLain  = document.getElementById('ttrRewardLain');
    const elPreview     = document.getElementById('ttrFilterPreview');
    const elTglMulai    = document.getElementById('ttrTanggalMulai');
    const elTglSelesai  = document.getElementById('ttrTanggalSelesai');
    const elFutureHint  = document.getElementById('ttrFutureDateHint');
    const elMultiHint   = document.getElementById('ttrMultiDayHint');
    const elSyncWrap    = document.getElementById('ttrSyncHarianWrap');
    const elSyncCheck   = document.getElementById('ttrSyncHarian');
    const elAutoSyncNote = document.getElementById('ttrAutoSyncHarianNote');
    const btnDraf       = document.getElementById('btnSimpanDrafTtr');
    const btnAjukan     = document.getElementById('btnAjukanTtr');
    let prevTglMulai    = elTglMulai ? elTglMulai.value : defaultDateStr;
    let userSyncPref    = true;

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

    function isLogHarianSelection() {
        return (elLuarTupoksi && elLuarTupoksi.value !== '1')
            || (elPerjadin && elPerjadin.value === '1')
            || (elRewardLain && elRewardLain.value === '1');
    }

    function updateDateRangeUI() {
        const m = elTglMulai.value;
        const s = elTglSelesai.value;
        if (m && (!s || s < m)) {
            elTglSelesai.value = m;
        }
        const isMulti = Boolean(elTglMulai.value && elTglSelesai.value && elTglSelesai.value > elTglMulai.value);
        const isFuture = Boolean(elTglMulai.value && elTglMulai.value > todayYmd);
        const isLogOnly = isLogHarianSelection();
        if (elFutureHint) elFutureHint.classList.toggle('d-none', !isFuture);
        if (elMultiHint) elMultiHint.classList.toggle('d-none', !isMulti || isLogOnly);
        if (elAutoSyncNote) elAutoSyncNote.classList.toggle('d-none', !isLogOnly || isFuture);
        if (elSyncWrap) elSyncWrap.classList.toggle('d-none', isLogOnly || isMulti || isFuture);
        if (elSyncCheck) {
            elSyncCheck.checked = isLogOnly ? !isFuture : (!isMulti && !isFuture && userSyncPref);
        }
        if (btnAjukan) {
            btnAjukan.disabled = isFuture;
            btnAjukan.title = isFuture ? 'Kegiatan belum dimulai. Simpan sebagai Draf dulu.' : '';
        }
    }

    function updateFormRules() {
        elUnit.disabled = false;
        elLevel.disabled = false;
        if (elLevelNote) {
            elLevelNote.textContent = 'Peran dan penilaian akhir akan diperiksa oleh pejabat penilai.';
        }

        // Pratinjau sederhana untuk pegawai
        const luarTupoksi = elLuarTupoksi.value === '1';
        const perjadin    = elPerjadin.value === '1';
        const rewardLain  = elRewardLain.value === '1';
        const selectedUnitId = parseInt(elUnit.value || '0', 10);
        const isCrossUnit = selectedUnitId > 0 && unitAsalId > 0 && selectedUnitId !== unitAsalId;

        if (!luarTupoksi) {
            elPreview.innerHTML = '<span class="fw-semibold text-secondary">Masuk catatan harian saja</span> — tidak menambah remunerasi karena termasuk pekerjaan utama.';
            elLevelWrap.classList.add('d-none');
        } else if (perjadin || rewardLain) {
            const sebab = perjadin ? 'termasuk perjalanan dinas' : 'dianggarkan honor atau lembur lain';
            elPreview.innerHTML = '<span class="fw-semibold text-secondary">Masuk catatan harian saja</span> — tidak menambah remunerasi karena ' + sebab + '.';
            elLevelWrap.classList.add('d-none');
        } else {
            const routingText = isCrossUnit
                ? 'Diperiksa Kepala Unit Tujuan lalu Atasan Langsung'
                : 'Diperiksa Atasan Langsung';
            elPreview.innerHTML = '<span class="fw-semibold text-success">Dihitung sebagai tambahan remunerasi</span> &middot; ' + routingText + '.';
            elLevelWrap.classList.remove('d-none');
        }
        updateDateRangeUI();
    }

    function resetPengajuanModal() {
        document.getElementById('modalPengajuanTtrLabel').textContent = 'Ajukan Tugas Tambahan';
        document.getElementById('ttrPengajuanId').value = '';
        elKategori.value = 'REGULER';
        elUnit.value = unitAsalId > 0 ? String(unitAsalId) : '';
        document.getElementById('ttrJudul').value = '';
        document.getElementById('ttrNomorSurat').value = '';
        document.getElementById('ttrTanggalSurat').value = '';
        elTglMulai.value = defaultDateStr;
        elTglSelesai.value = defaultDateStr;
        prevTglMulai = defaultDateStr;
        elLuarTupoksi.value = '1';
        elPerjadin.value = '0';
        elRewardLain.value = '0';
        elLevel.value = '';
        document.getElementById('ttrBuktiDasar').value = '';
        document.getElementById('ttrBuktiOutput').value = '';
        document.getElementById('ttrUraian').value = '';
        userSyncPref = true;
        updateFormRules();
    }

    [elKategori, elUnit, elLuarTupoksi, elPerjadin, elRewardLain].forEach(function(el) {
        if (el) el.addEventListener('change', updateFormRules);
    });
    if (elSyncCheck) {
        elSyncCheck.addEventListener('change', function() {
            userSyncPref = Boolean(elSyncCheck.checked);
        });
    }
    if (elTglMulai) {
        elTglMulai.addEventListener('change', function() {
            const newMulai = elTglMulai.value;
            if (newMulai && (!elTglSelesai.value || elTglSelesai.value === prevTglMulai || elTglSelesai.value < newMulai)) {
                elTglSelesai.value = newMulai;
            }
            prevTglMulai = newMulai;
            updateDateRangeUI();
        });
    }
    if (elTglSelesai) elTglSelesai.addEventListener('change', updateDateRangeUI);

    const btnTambah = document.getElementById('btnTambahPengajuan');
    if (btnTambah && modalPengajuan) {
        btnTambah.addEventListener('click', function() {
            resetPengajuanModal();
            modalPengajuan.show();
        });
    }

    function submitPengajuanForm(actionType) {
        const judul = document.getElementById('ttrJudul').value.trim();
        if (!judul) {
            if (typeof Swal !== 'undefined') {
                Swal.fire('Judul Kosong', 'Isi judul kegiatan terlebih dahulu.', 'warning');
            } else {
                alert('Isi judul kegiatan terlebih dahulu.');
            }
            return;
        }
        if (actionType === 'submit' && elTglMulai.value && elTglMulai.value > todayYmd) {
            const msg = 'Kegiatan belum dimulai. Simpan sebagai draf dulu, lalu kirim setelah kegiatan dilaksanakan.';
            if (typeof Swal !== 'undefined') {
                Swal.fire('Belum Dapat Dikirim', msg, 'info');
            } else {
                alert(msg);
            }
            return;
        }
        document.getElementById('ttrFormAction').value = actionType;
        document.getElementById('formPengajuanTtr').submit();
    }

    if (btnDraf) btnDraf.addEventListener('click', function() { submitPengajuanForm('draft'); });
    if (btnAjukan) btnAjukan.addEventListener('click', function() { submitPengajuanForm('submit'); });

    async function fetchDetail(id) {
        const res = await fetch('<?= site_url('tugas-tambahan-remunerasi/detail') ?>/' + id, {
            headers: { 'X-Requested-With': 'XMLHttpRequest' }
        });
        return await res.json();
    }

    // Edit Draf
    document.querySelectorAll('.btn-edit-ttr').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            try {
                const payload = await fetchDetail(id);
                if (!payload.success || !payload.pengajuan) {
                    alert(payload.message || 'Gagal memuat data draf.');
                    return;
                }
                const p = payload.pengajuan;
                document.getElementById('modalPengajuanTtrLabel').textContent = 'Ubah Draf Tugas Tambahan';
                document.getElementById('ttrPengajuanId').value = p.id;
                if (elKategori) elKategori.value = 'REGULER';
                elUnit.value = p.unit_tujuan_id ? String(p.unit_tujuan_id) : '';
                document.getElementById('ttrJudul').value = p.judul_kegiatan || '';
                document.getElementById('ttrNomorSurat').value = p.nomor_surat_tugas || '';
                document.getElementById('ttrTanggalSurat').value = p.tanggal_surat_tugas || '';
                elTglMulai.value = p.tanggal_mulai || defaultDateStr;
                elTglSelesai.value = p.tanggal_selesai || p.tanggal_mulai || defaultDateStr;
                prevTglMulai = elTglMulai.value;
                elLuarTupoksi.value = String(p.is_luar_tupoksi ?? 1);
                elPerjadin.value = String(p.is_perjadin ?? 0);
                elRewardLain.value = String(p.is_reward_lain ?? 0);
                elLevel.value = p.kode_level_bobot || '';
                document.getElementById('ttrBuktiDasar').value = p.bukti_dasar_url || '';
                document.getElementById('ttrBuktiOutput').value = p.bukti_output_url || '';
                document.getElementById('ttrUraian').value = p.uraian_kegiatan || '';
                userSyncPref = true;
                updateFormRules();
                modalPengajuan.show();
            } catch (err) {
                alert('Gagal memuat data draf. Silakan coba lagi.');
            }
        });
    });

    // Buka Modal Revisi
    document.querySelectorAll('.btn-revisi-ttr').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            try {
                const payload = await fetchDetail(id);
                if (!payload.success || !payload.pengajuan) {
                    alert(payload.message || 'Gagal memuat data revisi.');
                    return;
                }
                const p = payload.pengajuan;
                document.getElementById('formRevisiTtr').action = '<?= site_url('tugas-tambahan-remunerasi/revisi') ?>/' + id;
                document.getElementById('revJudulText').textContent = p.judul_kegiatan || '-';
                const catatan = p.returned_from_stage === 'UNIT_TUJUAN'
                    ? (p.catatan_approver_1 || '-')
                    : (p.catatan_approver_2 || p.catatan_approver_1 || '-');
                document.getElementById('revCatatanText').textContent = 'Catatan pemeriksa: ' + catatan;
                document.getElementById('revDeadlineText').textContent = p.deadline_revisi
                    ? ('Batas waktu unggah ulang: ' + p.deadline_revisi + ' WIB')
                    : '';
                document.getElementById('revBuktiDasar').value = p.bukti_dasar_url || '';
                document.getElementById('revBuktiOutput').value = p.bukti_output_url || '';
                document.getElementById('revUraian').value = p.uraian_kegiatan || '';
                modalRevisi.show();
            } catch (err) {
                alert('Gagal memuat data revisi. Silakan coba lagi.');
            }
        });
    });

    // Lihat Rincian & Log Harian Tertaut
    document.querySelectorAll('.btn-detail-ttr').forEach(function(btn) {
        btn.addEventListener('click', async function() {
            const id = this.dataset.id;
            const bodyEl = document.getElementById('detailTtrBody');
            bodyEl.innerHTML = '<div class="text-center py-4 text-secondary small">Memuat rincian...</div>';
            modalDetail.show();

            try {
                const payload = await fetchDetail(id);
                if (!payload.success || !payload.pengajuan) {
                    bodyEl.innerHTML = '<div class="alert alert-danger small mb-0">' + escHtml(payload.message || 'Gagal memuat rincian.') + '</div>';
                    return;
                }
                const p = payload.pengajuan;
                const logs = Array.isArray(payload.linked_logs) ? payload.linked_logs : [];
                const tl = Array.isArray(payload.timeline) ? payload.timeline : [];

                const dasarLink  = safeHttpUrl(p.bukti_dasar_url);
                const outputLink = safeHttpUrl(p.bukti_output_url);

                let html = '<div class="row g-3 mb-3">' +
                    '<div class="col-md-6"><div class="small text-secondary">Kode &amp; Nomor Surat</div><div class="fw-semibold text-dark num-tabular">' + escHtml(p.kode_pengajuan) + (p.nomor_surat_tugas ? ' &middot; ' + escHtml(p.nomor_surat_tugas) : '') + '</div></div>' +
                    '<div class="col-md-6"><div class="small text-secondary">Rentang Pelaksanaan</div><div class="fw-semibold text-dark num-tabular">' + escHtml(p.tanggal_mulai) + (p.tanggal_selesai && p.tanggal_selesai !== p.tanggal_mulai ? ' s.d. ' + escHtml(p.tanggal_selesai) : '') + '</div></div>' +
                    '<div class="col-12"><div class="small text-secondary">Judul Kegiatan</div><div class="fw-bold text-dark">' + escHtml(p.judul_kegiatan) + '</div>' + (p.uraian_kegiatan ? '<div class="small text-secondary mt-1">' + escHtml(p.uraian_kegiatan) + '</div>' : '') + '</div>' +
                    '<div class="col-md-6"><div class="small text-secondary">Unit Tujuan</div><div class="fw-semibold text-dark">' + escHtml(p.nama_unit_tujuan || '-') + '</div></div>' +
                    '<div class="col-md-6"><div class="small text-secondary">Level &amp; Bobot</div><div class="fw-semibold text-dark num-tabular">' + escHtml(p.nama_level || '-') + ' &middot; Bobot Akhir: <span class="text-success">' + Number(p.bobot_final || 0).toFixed(2).replace('.', ',') + '%</span></div></div>' +
                    '<div class="col-12 d-flex flex-wrap gap-2">' +
                        (dasarLink ? '<a href="' + escHtml(dasarLink) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-primary rounded-pill px-3"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Dokumen Dasar</a>' : '<span class="small text-secondary">Dokumen dasar belum diisi</span>') +
                        (outputLink ? '<a href="' + escHtml(outputLink) + '" target="_blank" rel="noopener noreferrer" class="btn btn-sm btn-outline-success rounded-pill px-3"><i class="bi bi-box-arrow-up-right me-1" aria-hidden="true"></i>Bukti Output</a>' : '<span class="small text-secondary">Bukti output belum diisi</span>') +
                    '</div>' +
                '</div>';

                if (p.catatan_approver_1 || p.catatan_approver_2) {
                    html += '<div class="ttr-filter-box mb-3 small">';
                    if (p.catatan_approver_1) {
                        html += '<div><strong>Catatan Pemeriksa Tahap 1 (' + escHtml(p.nama_approver_1 || 'Kepala Unit') + '):</strong> ' + escHtml(p.catatan_approver_1) + '</div>';
                    }
                    if (p.catatan_approver_2) {
                        html += '<div class="mt-1"><strong>Catatan Atasan Langsung (' + escHtml(p.nama_approver_2 || 'Atasan') + '):</strong> ' + escHtml(p.catatan_approver_2) + '</div>';
                    }
                    html += '</div>';
                }

                // Catatan Harian Tertaut dari /log-kegiatan
                html += '<div class="mb-3"><div class="fw-bold small text-dark mb-2">Catatan Kegiatan Harian Tertaut (' + logs.length + ' hari)</div>';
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
                    html += '<div class="small text-secondary">Belum ada catatan harian yang ditautkan dari Lapor Kegiatan Harian.</div>';
                }
                html += '</div>';

                // Riwayat Proses (label bahasa Indonesia non-teknis, tanpa stempel jam persetujuan)
                const statusLabelsId = {
                    DRAFT: 'Draf',
                    LOG_HARIAN: 'Tercatat di Harian',
                    PENDING_UNIT_TUJUAN: 'Diperiksa Unit Tujuan',
                    PENDING_ATASAN: 'Menunggu Atasan',
                    RETURNED: 'Perlu Perbaikan',
                    APPROVED: 'Disetujui',
                    REJECTED: 'Ditolak'
                };
                if (tl.length > 0) {
                    html += '<div><div class="fw-bold small text-dark mb-2">Riwayat Proses</div><ul class="list-group list-group-flush border rounded-3 small">';
                    tl.forEach(function(step) {
                        const stLabel = statusLabelsId[step.status_sesudah] || step.status_sesudah || '-';
                        html += '<li class="list-group-item py-2 px-3">' +
                            '<span class="fw-semibold text-dark">' + escHtml(stLabel) + '</span> &middot; ' + escHtml(step.nama_aktor || 'Sistem') +
                            (step.catatan ? '<div class="text-secondary mt-1">' + escHtml(step.catatan) + '</div>' : '') +
                        '</li>';
                    });
                    html += '</ul></div>';
                }

                bodyEl.innerHTML = html;
            } catch (err) {
                bodyEl.innerHTML = '<div class="alert alert-danger small mb-0">Gagal memuat rincian. Silakan coba lagi.</div>';
            }
        });
    });

    // Hapus Draf
    document.querySelectorAll('.btn-hapus-ttr').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const judul = this.dataset.judul || 'draf ini';

            const doDelete = async function() {
                const body = new URLSearchParams();
                body.append(csrfName, csrfHash);
                try {
                    const res = await fetch('<?= site_url('tugas-tambahan-remunerasi/hapus') ?>/' + id, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: body.toString()
                    });
                    const data = await res.json();
                    if (data.csrf_hash) csrfHash = data.csrf_hash;
                    if (data.success) {
                        window.location.reload();
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire('Gagal', data.message || 'Gagal menghapus draf.', 'error');
                    } else {
                        alert(data.message || 'Gagal menghapus draf.');
                    }
                } catch (e) {
                    alert('Gagal menghapus draf. Silakan coba lagi.');
                }
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Hapus Draf?',
                    text: 'Draf "' + judul + '" akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(function(res) {
                    if (res.isConfirmed) doDelete();
                });
            } else if (confirm('Draf "' + judul + '" akan dihapus.')) {
                doDelete();
            }
        });
    });

    // Tarik Pengajuan Kembali ke Draf (sebelum diproses pemeriksa)
    document.querySelectorAll('.btn-tarik-ttr').forEach(function(btn) {
        btn.addEventListener('click', function() {
            const id = this.dataset.id;
            const judul = this.dataset.judul || 'pengajuan ini';

            const doWithdraw = async function() {
                const body = new URLSearchParams();
                body.append(csrfName, csrfHash);
                try {
                    const res = await fetch('<?= site_url('tugas-tambahan-remunerasi/tarik') ?>/' + id, {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8',
                            'X-Requested-With': 'XMLHttpRequest'
                        },
                        body: body.toString()
                    });
                    const data = await res.json();
                    if (data.csrf_hash) csrfHash = data.csrf_hash;
                    if (data.success) {
                        window.location.reload();
                    } else if (typeof Swal !== 'undefined') {
                        Swal.fire('Gagal', data.message || 'Gagal menarik pengajuan.', 'error');
                    } else {
                        alert(data.message || 'Gagal menarik pengajuan.');
                    }
                } catch (e) {
                    alert('Gagal menarik pengajuan. Silakan coba lagi.');
                }
            };

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Tarik ke Draf?',
                    text: 'Pengajuan "' + judul + '" akan dikembalikan ke draf agar dapat diubah atau dihapus.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'Ya, Tarik',
                    cancelButtonText: 'Batal'
                }).then(function(res) {
                    if (res.isConfirmed) doWithdraw();
                });
            } else if (confirm('Pengajuan "' + judul + '" akan dikembalikan ke draf.')) {
                doWithdraw();
            }
        });
    });

    updateDateRangeUI();
    updateFormRules();

    // Filter Cepat & Sorting Tabel Pengajuan
    const quickSearchInput = document.getElementById('ttrQuickSearch');
    const quickPills = document.querySelectorAll('.ttr-quick-pill');
    const resetQuickBtn = document.getElementById('ttrResetQuickFilter');
    const visibleCountEl = document.getElementById('ttrVisibleCountText');
    const tableBody = document.getElementById('ttrTableBody');
    const mobileList = document.getElementById('ttrMobileList');
    const emptyFilterRow = document.getElementById('ttrEmptyFilterRow');
    const emptyFilterMobile = document.getElementById('ttrEmptyFilterMobile');
    const sortButtons = document.querySelectorAll('.ttr-sort-btn');
    const mobileSortSelect = document.getElementById('ttrMobileSort');

    let activeQuickStatus = 'ALL';
    let currentSortKey = '';
    let currentSortDir = 'asc';

    function applyQuickFilter() {
        const keyword = (quickSearchInput ? quickSearchInput.value : '').trim().toLowerCase();
        const rows = tableBody ? Array.from(tableBody.querySelectorAll('tr[data-status-group]')) : [];
        const cards = mobileList ? Array.from(mobileList.querySelectorAll('article[data-status-group]')) : [];
        const total = rows.length || cards.length;
        let visible = 0;

        rows.forEach(function(row) {
            const matchStatus = activeQuickStatus === 'ALL' || row.dataset.statusGroup === activeQuickStatus;
            const matchSearch = keyword === '' || (row.dataset.search || '').includes(keyword);
            const show = matchStatus && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visible++;
        });

        let mobileVisible = 0;
        cards.forEach(function(card) {
            const matchStatus = activeQuickStatus === 'ALL' || card.dataset.statusGroup === activeQuickStatus;
            const matchSearch = keyword === '' || (card.dataset.search || '').includes(keyword);
            const show = matchStatus && matchSearch;
            card.classList.toggle('d-none', !show);
            if (show) mobileVisible++;
        });

        const shownCount = rows.length ? visible : mobileVisible;
        if (emptyFilterRow) emptyFilterRow.classList.toggle('d-none', shownCount > 0 || total === 0);
        if (emptyFilterMobile) emptyFilterMobile.classList.toggle('d-none', shownCount > 0 || total === 0);
        if (visibleCountEl) visibleCountEl.textContent = 'Menampilkan ' + shownCount + ' dari ' + total + ' pengajuan';
        if (resetQuickBtn) resetQuickBtn.classList.toggle('d-none', activeQuickStatus === 'ALL' && keyword === '');
    }

    function compareItems(a, b, key, dir) {
        const attrName = 'sort' + key.charAt(0).toUpperCase() + key.slice(1);
        const valA = a.dataset[attrName] || '';
        const valB = b.dataset[attrName] || '';
        let cmp = 0;
        if (key === 'bobot') {
            cmp = (parseFloat(valA) || 0) - (parseFloat(valB) || 0);
        } else {
            cmp = valA.localeCompare(valB, 'id');
        }
        return dir === 'asc' ? cmp : -cmp;
    }

    function applySort(key, dir) {
        currentSortKey = key;
        currentSortDir = dir;

        if (tableBody) {
            const rows = Array.from(tableBody.querySelectorAll('tr[data-status-group]'));
            rows.sort(function(a, b) { return compareItems(a, b, key, dir); });
            rows.forEach(function(r) { tableBody.appendChild(r); });
            if (emptyFilterRow) tableBody.appendChild(emptyFilterRow);
        }

        if (mobileList) {
            const cards = Array.from(mobileList.querySelectorAll('article[data-status-group]'));
            cards.sort(function(a, b) { return compareItems(a, b, key, dir); });
            cards.forEach(function(c) { mobileList.appendChild(c); });
            if (emptyFilterMobile) mobileList.appendChild(emptyFilterMobile);
        }

        sortButtons.forEach(function(btn) {
            const th = btn.closest('th');
            const icon = btn.querySelector('.ttr-sort-icon');
            const isActive = btn.dataset.sortKey === key;
            btn.classList.toggle('is-sorted', isActive);
            if (th) th.setAttribute('aria-sort', isActive ? (dir === 'asc' ? 'ascending' : 'descending') : 'none');
            if (icon) {
                icon.className = 'bi ttr-sort-icon ' + (isActive ? (dir === 'asc' ? 'bi-arrow-up' : 'bi-arrow-down') : 'bi-arrow-down-up');
            }
        });
    }

    quickPills.forEach(function(pill) {
        pill.addEventListener('click', function() {
            quickPills.forEach(function(p) { p.classList.remove('active'); });
            this.classList.add('active');
            activeQuickStatus = this.dataset.quickStatus || 'ALL';
            applyQuickFilter();
        });
    });

    if (quickSearchInput) {
        quickSearchInput.addEventListener('input', applyQuickFilter);
    }

    if (resetQuickBtn) {
        resetQuickBtn.addEventListener('click', function() {
            activeQuickStatus = 'ALL';
            if (quickSearchInput) quickSearchInput.value = '';
            quickPills.forEach(function(p) {
                p.classList.toggle('active', p.dataset.quickStatus === 'ALL');
            });
            applyQuickFilter();
        });
    }

    sortButtons.forEach(function(btn) {
        btn.addEventListener('click', function() {
            const key = this.dataset.sortKey;
            if (!key) return;
            const nextDir = (currentSortKey === key && currentSortDir === 'asc') ? 'desc' : 'asc';
            applySort(key, nextDir);
        });
    });

    if (mobileSortSelect) {
        mobileSortSelect.addEventListener('change', function() {
            const parts = String(this.value || 'tanggal:desc').split(':');
            applySort(parts[0] || 'tanggal', parts[1] || 'desc');
        });
    }
});
</script>
<?= $this->endSection() ?>
