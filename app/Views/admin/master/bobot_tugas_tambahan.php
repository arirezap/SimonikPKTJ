<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($page_title ?? 'Master Skala Bobot Remunerasi') ?><?= $this->endSection() ?>
<?= $this->section('page_title') ?>Master Skala Bobot Remunerasi<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .tabular-nums {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }

    .card-bento-ecc {
        background: var(--ecc-surface-white, #ffffff);
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 16px;
        padding: 24px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }

    .sb-kpi-card {
        background: var(--ecc-surface-white, #ffffff);
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 16px;
        padding: 16px 24px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
        height: 100%;
    }

    .sb-kpi-value {
        font-size: 1.5rem;
        font-weight: 700;
        line-height: 1.25;
        color: var(--text-dark, #0f172a);
    }

    .sb-title-sm {
        font-size: 0.95rem;
    }

    .sb-body {
        font-size: 0.875rem;
    }

    .sb-meta {
        font-size: 0.75rem;
        color: var(--text-muted, #64748b);
    }

    .sb-control {
        height: 36px;
        border-radius: 8px;
        font-size: 0.875rem;
        border-color: #cbd5e1;
        color: var(--text-dark, #0f172a);
    }

    .sb-control:focus,
    .sb-textarea:focus {
        border-color: var(--ecc-primary, #0d6efd);
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
    }

    .sb-textarea {
        border-radius: 8px;
        font-size: 0.875rem;
        border-color: #cbd5e1;
        color: var(--text-dark, #0f172a);
    }

    .sb-input-icon {
        height: 36px;
        border-radius: 8px 0 0 8px;
        border-color: #cbd5e1;
        background: #f8fafc;
        color: var(--text-muted, #64748b);
    }

    .sb-search-input {
        border-radius: 0 8px 8px 0;
    }

    .sb-btn {
        min-height: 36px;
        padding: 8px 16px;
        font-size: 0.875rem;
        font-weight: 600;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
    }

    .sb-pill {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 50rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.3;
    }

    .sb-filter-pill {
        min-height: 32px;
        padding: 4px 12px;
        border-radius: 50rem;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        background: #f8fafc;
        color: var(--text-secondary, #475569);
        transition: all 0.15s ease;
    }

    .sb-filter-pill.active {
        background: var(--ecc-primary, #0d6efd);
        border-color: var(--ecc-primary, #0d6efd);
        color: #ffffff;
    }

    .sb-icon-btn {
        width: 32px;
        height: 32px;
        padding: 0;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
    }

    .table-bento-scroll {
        max-height: 480px;
        overflow-y: auto;
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 12px;
    }

    .table-bento-sb {
        margin-bottom: 0;
        font-size: 0.875rem;
    }

    .table-bento-sb thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f8fafc;
        color: var(--text-secondary, #475569);
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 16px;
        border-bottom: 1px solid var(--ecc-border-slate, #e2e8f0);
        white-space: nowrap;
    }

    .table-bento-sb tbody td {
        padding: 12px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: var(--text-dark, #0f172a);
    }

    .table-bento-sb tbody tr.is-inactive {
        background: #f8fafc;
        opacity: 0.75;
    }

    .sb-mobile-card {
        background: var(--ecc-surface-white, #ffffff);
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 12px;
        padding: 16px;
        box-shadow: 0 4px 12px rgba(15, 23, 42, 0.04);
    }

    .sb-mobile-card.is-inactive {
        background: #f8fafc;
        opacity: 0.8;
    }

    .sb-notice-box {
        background: #f8fafc;
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 12px;
        padding: 12px 16px;
    }

    @media (max-width: 767.98px) {
        .card-bento-ecc,
        .sb-kpi-card {
            padding: 16px;
        }
        .sb-control,
        .sb-input-icon,
        .sb-btn,
        .sb-filter-pill {
            min-height: 44px;
            height: 44px;
        }
        .sb-icon-btn {
            width: 40px;
            height: 40px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .sb-filter-pill,
        .btn-tactile {
            transition: none;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$rows             = $items ?? [];
$usageMap         = $usageCounts ?? [];
$ceilingVal       = (float) ($maxItemCeiling ?? 1.50);
$ceilingFormatted = number_format($ceilingVal, 2, ',', '.');
$defaultPiket     = $defaultPiketItem ?? null;
$minBobotFmt      = number_format((float) ($minActiveBobot ?? 0), 2, ',', '.');
$maxBobotFmt      = number_format((float) ($maxActiveBobot ?? 0), 2, ',', '.');
$showModalName    = (string) (session()->getFlashdata('show_modal') ?? '');
$editModalId      = (int) (session()->getFlashdata('edit_bobot_id') ?? 0);
$isSystemAdmin    = !empty($isSystemAdmin);
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show border-0 shadow-sm rounded-3 sb-body" role="alert">
        <?= esc(session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 sb-body" role="alert">
        <?= esc(session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (session()->has('errors')): ?>
    <div class="alert alert-danger alert-dismissible fade show border-0 shadow-sm rounded-3 sb-body" role="alert">
        <strong>Periksa kembali isian berikut:</strong>
        <ul class="mb-0 mt-1 ps-3">
            <?php foreach (session('errors') as $error): ?>
                <li><?= esc($error) ?></li>
            <?php endforeach; ?>
        </ul>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<?php if (!empty($exceedCeilingCount)): ?>
    <div class="alert alert-warning border-0 shadow-sm rounded-3 sb-body" role="alert">
        Ada <strong><?= (int) $exceedCeilingCount ?> level aktif</strong> yang bobotnya melebihi batas per dokumen saat ini (<strong><?= esc($ceilingFormatted) ?>%</strong>). Pengajuan tetap dibatasi maksimal <strong><?= esc($ceilingFormatted) ?>%</strong> per dokumen<?php if ($isSystemAdmin): ?> kecuali batas disesuaikan di <a href="<?= site_url('settings') ?>" class="alert-link">Pengaturan Sistem</a><?php endif; ?>.
    </div>
<?php endif; ?>

<!-- 3 Kartu Ringkasan Skala Bobot -->
<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <div class="sb-kpi-card">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="fw-bold text-dark sb-title-sm">Level Aktif</span>
                <span class="sb-pill bg-primary-subtle text-primary border border-primary-subtle tabular-nums"><?= (int) ($activeCount ?? 0) ?> / <?= (int) ($totalCount ?? 0) ?></span>
            </div>
            <div class="sb-kpi-value tabular-nums mb-1"><?= (int) ($activeCount ?? 0) ?> <span class="sb-body fw-medium text-secondary">Skala Peran</span></div>
            <div class="sb-meta">Ditampilkan di formulir pengajuan pegawai.</div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="sb-kpi-card">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="fw-bold text-dark sb-title-sm">Bawaan Tugas Piket</span>
                <span class="sb-pill bg-success-subtle text-success border border-success-subtle tabular-nums"><?= $defaultPiket ? esc(number_format((float) $defaultPiket['bobot_maksimal'], 2, ',', '.')) . '%' : '-' ?></span>
            </div>
            <div class="sb-kpi-value mb-1"><?= $defaultPiket ? esc($defaultPiket['nama_level']) : 'Belum Diatur' ?></div>
            <div class="sb-meta"><?= $defaultPiket ? esc($defaultPiket['kategori_peran']) : 'Pilih 1 level untuk tugas piket otomatis.' ?></div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="sb-kpi-card">
            <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                <span class="fw-bold text-dark sb-title-sm">Rentang Bobot Aktif</span>
                <span class="sb-pill bg-info-subtle text-info-emphasis border border-info-subtle tabular-nums">Batas <?= esc($ceilingFormatted) ?>%</span>
            </div>
            <div class="sb-kpi-value tabular-nums mb-1"><?= esc($minBobotFmt) ?>% – <?= esc($maxBobotFmt) ?>%</div>
            <div class="sb-meta">
                Batas per dokumen saat ini: <strong class="text-dark tabular-nums"><?= esc($ceilingFormatted) ?>%</strong>
                <?php if ($isSystemAdmin): ?>
                    · <a href="<?= site_url('settings') ?>" class="text-decoration-none fw-semibold">Ubah batas</a>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<!-- Catatan Aturan Perubahan -->
<div class="sb-notice-box sb-meta mb-3">
    Perubahan nama level atau nilai bobot hanya berlaku untuk pengajuan baru. Pengajuan yang sudah masuk sebelumnya tetap menyimpan nilai bobot saat diajukan agar riwayat penilaian tetap konsisten.
</div>

<!-- Toolbar Pencarian, Filter Status, & Tambah -->
<div class="card-bento-ecc mb-3">
    <div class="row g-3 align-items-center justify-content-between">
        <div class="col-12 col-lg-5">
            <div class="input-group">
                <span class="input-group-text sb-input-icon border-end-0">
                    <i class="bi bi-search" aria-hidden="true"></i>
                </span>
                <input
                    type="search"
                    id="searchBobot"
                    class="form-control sb-control sb-search-input border-start-0 ps-1"
                    aria-label="Cari level, peran, atau contoh penugasan"
                    placeholder="Cari nama level, peran, atau contoh penugasan..."
                >
            </div>
        </div>

        <div class="col-12 col-lg-7 d-flex flex-wrap align-items-center justify-content-lg-end gap-2">
            <div class="d-flex flex-wrap align-items-center gap-1" id="statusBobotPills">
                <button type="button" class="sb-filter-pill active" data-status-filter="all">Semua</button>
                <button type="button" class="sb-filter-pill" data-status-filter="1">Aktif</button>
                <button type="button" class="sb-filter-pill" data-status-filter="0">Nonaktif</button>
            </div>

            <span class="sb-meta ms-lg-2">
                Menampilkan <strong id="countBobot" class="text-dark tabular-nums"><?= count($rows) ?></strong> level
            </span>

            <button type="button" class="btn btn-primary rounded-pill sb-btn btn-tactile" data-bs-toggle="modal" data-bs-target="#addBobotModal">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Tambah Level</span>
            </button>
        </div>
    </div>
</div>

<!-- Daftar Skala Bobot -->
<div class="card-bento-ecc">
    <?php if (empty($rows)): ?>
        <div class="text-center py-4 text-secondary sb-body">
            Belum ada data skala bobot. Tambahkan level pertama dengan tombol <strong>Tambah Level</strong>.
        </div>
    <?php else: ?>
        <!-- Tampilan Tabel Desktop -->
        <div class="table-bento-scroll d-none d-md-block">
            <table class="table table-hover align-middle table-bento-sb" id="tableBobotDesktop">
                <thead>
                    <tr>
                        <th style="width: 72px;">Urutan</th>
                        <th style="width: 168px;">Level &amp; Kode</th>
                        <th>Kategori Peran &amp; Contoh Penugasan</th>
                        <th class="text-end" style="width: 136px;">Bobot Maks.</th>
                        <th style="width: 176px;">Status &amp; Penanda</th>
                        <th class="text-end" style="width: 112px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($rows as $row): ?>
                        <?php
                        $id          = (int) ($row['id'] ?? 0);
                        $kode        = (string) ($row['kode_level'] ?? '');
                        $urutan      = (int) ($row['urutan_level'] ?? 0);
                        $namaLevel   = (string) ($row['nama_level'] ?? '');
                        $peran       = (string) ($row['kategori_peran'] ?? '');
                        $contoh      = (string) ($row['contoh_penugasan'] ?? '');
                        $bobot       = (float) ($row['bobot_maksimal'] ?? 0);
                        $isPiket     = (int) ($row['is_default_piket'] ?? 0) === 1;
                        $isAktif     = (int) ($row['is_aktif'] ?? 0) === 1;
                        $usedCount   = (int) ($usageMap[$kode] ?? 0);
                        $searchBlob  = strtolower($kode . ' ' . $namaLevel . ' ' . $peran . ' ' . $contoh);
                        ?>
                        <tr
                            class="bobot-row <?= $isAktif ? '' : 'is-inactive' ?>"
                            data-aktif="<?= $isAktif ? '1' : '0' ?>"
                            data-search="<?= esc($searchBlob) ?>"
                        >
                            <td class="fw-semibold tabular-nums text-secondary">#<?= $urutan ?></td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($namaLevel) ?></div>
                                <div class="sb-meta tabular-nums"><?= esc($kode) ?> · <?= $usedCount ?> pengajuan</div>
                            </td>
                            <td>
                                <div class="fw-semibold text-dark"><?= esc($peran) ?></div>
                                <?php if ($contoh !== ''): ?>
                                    <div class="sb-meta mt-1"><?= esc($contoh) ?></div>
                                <?php endif; ?>
                            </td>
                            <td class="text-end">
                                <span class="fw-bold text-primary tabular-nums"><?= esc(number_format($bobot, 2, ',', '.')) ?>%</span>
                                <?php if ($bobot > $ceilingVal + 0.0001): ?>
                                    <div class="sb-meta text-warning-emphasis">Melebihi batas</div>
                                <?php endif; ?>
                            </td>
                            <td>
                                <div class="d-flex flex-wrap gap-1">
                                    <?php if ($isAktif): ?>
                                        <span class="sb-pill bg-success-subtle text-success border border-success-subtle">Aktif</span>
                                    <?php else: ?>
                                        <span class="sb-pill bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                                    <?php endif; ?>
                                    <?php if ($isPiket): ?>
                                        <span class="sb-pill bg-primary-subtle text-primary border border-primary-subtle">Default Piket</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                            <td class="text-end">
                                <div class="d-inline-flex align-items-center gap-1">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-primary sb-icon-btn btn-edit-bobot"
                                        title="Edit level"
                                        aria-label="Edit <?= esc($namaLevel) ?>"
                                        data-id="<?= $id ?>"
                                        data-kode="<?= esc($kode) ?>"
                                        data-urutan="<?= $urutan ?>"
                                        data-nama="<?= esc($namaLevel) ?>"
                                        data-peran="<?= esc($peran) ?>"
                                        data-contoh="<?= esc($contoh) ?>"
                                        data-bobot="<?= esc(number_format($bobot, 2, ',', '')) ?>"
                                        data-piket="<?= $isPiket ? '1' : '0' ?>"
                                        data-aktif="<?= $isAktif ? '1' : '0' ?>"
                                    >
                                        <i class="bi bi-pencil" aria-hidden="true"></i>
                                    </button>
                                    <button
                                        type="button"
                                        class="btn btn-sm <?= $isAktif ? 'btn-outline-secondary' : 'btn-outline-success' ?> sb-icon-btn btn-toggle-bobot"
                                        title="<?= $isAktif ? 'Nonaktifkan level' : 'Aktifkan level' ?>"
                                        aria-label="<?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= esc($namaLevel) ?>"
                                        data-id="<?= $id ?>"
                                        data-nama="<?= esc($namaLevel) ?>"
                                        data-aktif="<?= $isAktif ? '1' : '0' ?>"
                                        data-piket="<?= $isPiket ? '1' : '0' ?>"
                                    >
                                        <i class="bi <?= $isAktif ? 'bi-pause-circle' : 'bi-check-circle' ?>" aria-hidden="true"></i>
                                    </button>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Tampilan Kartu Mobile -->
        <div class="d-md-none d-flex flex-column gap-3" id="listBobotMobile">
            <?php foreach ($rows as $row): ?>
                <?php
                $id          = (int) ($row['id'] ?? 0);
                $kode        = (string) ($row['kode_level'] ?? '');
                $urutan      = (int) ($row['urutan_level'] ?? 0);
                $namaLevel   = (string) ($row['nama_level'] ?? '');
                $peran       = (string) ($row['kategori_peran'] ?? '');
                $contoh      = (string) ($row['contoh_penugasan'] ?? '');
                $bobot       = (float) ($row['bobot_maksimal'] ?? 0);
                $isPiket     = (int) ($row['is_default_piket'] ?? 0) === 1;
                $isAktif     = (int) ($row['is_aktif'] ?? 0) === 1;
                $usedCount   = (int) ($usageMap[$kode] ?? 0);
                $searchBlob  = strtolower($kode . ' ' . $namaLevel . ' ' . $peran . ' ' . $contoh);
                ?>
                <div
                    class="sb-mobile-card bobot-card <?= $isAktif ? '' : 'is-inactive' ?>"
                    data-aktif="<?= $isAktif ? '1' : '0' ?>"
                    data-search="<?= esc($searchBlob) ?>"
                >
                    <div class="d-flex justify-content-between align-items-start gap-2 mb-2">
                        <div>
                            <div class="fw-bold text-dark">#<?= $urutan ?> · <?= esc($namaLevel) ?></div>
                            <div class="sb-meta tabular-nums"><?= esc($kode) ?> · <?= $usedCount ?> pengajuan</div>
                        </div>
                        <span class="fw-bold text-primary tabular-nums"><?= esc(number_format($bobot, 2, ',', '.')) ?>%</span>
                    </div>

                    <div class="sb-body fw-semibold text-dark mb-1"><?= esc($peran) ?></div>
                    <?php if ($contoh !== ''): ?>
                        <div class="sb-meta mb-2"><?= esc($contoh) ?></div>
                    <?php endif; ?>

                    <div class="d-flex justify-content-between align-items-center gap-2 pt-2 border-top">
                        <div class="d-flex flex-wrap gap-1">
                            <?php if ($isAktif): ?>
                                <span class="sb-pill bg-success-subtle text-success border border-success-subtle">Aktif</span>
                            <?php else: ?>
                                <span class="sb-pill bg-secondary-subtle text-secondary border border-secondary-subtle">Nonaktif</span>
                            <?php endif; ?>
                            <?php if ($isPiket): ?>
                                <span class="sb-pill bg-primary-subtle text-primary border border-primary-subtle">Default Piket</span>
                            <?php endif; ?>
                        </div>

                        <div class="d-inline-flex gap-1">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-primary sb-icon-btn btn-edit-bobot"
                                aria-label="Edit <?= esc($namaLevel) ?>"
                                data-id="<?= $id ?>"
                                data-kode="<?= esc($kode) ?>"
                                data-urutan="<?= $urutan ?>"
                                data-nama="<?= esc($namaLevel) ?>"
                                data-peran="<?= esc($peran) ?>"
                                data-contoh="<?= esc($contoh) ?>"
                                data-bobot="<?= esc(number_format($bobot, 2, ',', '')) ?>"
                                data-piket="<?= $isPiket ? '1' : '0' ?>"
                                data-aktif="<?= $isAktif ? '1' : '0' ?>"
                            >
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </button>
                            <button
                                type="button"
                                class="btn btn-sm <?= $isAktif ? 'btn-outline-secondary' : 'btn-outline-success' ?> sb-icon-btn btn-toggle-bobot"
                                aria-label="<?= $isAktif ? 'Nonaktifkan' : 'Aktifkan' ?> <?= esc($namaLevel) ?>"
                                data-id="<?= $id ?>"
                                data-nama="<?= esc($namaLevel) ?>"
                                data-aktif="<?= $isAktif ? '1' : '0' ?>"
                                data-piket="<?= $isPiket ? '1' : '0' ?>"
                            >
                                <i class="bi <?= $isAktif ? 'bi-pause-circle' : 'bi-check-circle' ?>" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div id="emptyFilterBobot" class="text-center py-4 text-secondary sb-body d-none">
            Tidak ada level skala bobot yang cocok dengan pencarian atau filter.
        </div>
    <?php endif; ?>
</div>

<!-- Form tersembunyi untuk ubah status aktif/nonaktif -->
<form id="formToggleBobot" method="post" class="d-none">
    <?= csrf_field() ?>
</form>

<!-- Modal Tambah Level -->
<div class="modal fade" id="addBobotModal" tabindex="-1" aria-labelledby="addBobotModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="<?= site_url('master-data/bobot-tugas-tambahan/store') ?>" method="post" class="modal-content border-0 rounded-4 shadow">
            <?= csrf_field() ?>
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold" id="addBobotModalLabel">Tambah Level Skala Bobot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label for="addKodeLevel" class="form-label fw-semibold sb-body">Kode Level <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="addKodeLevel"
                            name="kode_level"
                            class="form-control sb-control text-uppercase"
                            maxlength="10"
                            placeholder="Contoh: LVL_7"
                            value="<?= esc($showModalName === 'addBobotModal' ? old('kode_level', '') : '') ?>"
                            required
                        >
                        <div class="sb-meta mt-1">Huruf kapital, angka, atau garis bawah.</div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="addUrutanLevel" class="form-label fw-semibold sb-body">Urutan Tampil <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            id="addUrutanLevel"
                            name="urutan_level"
                            class="form-control sb-control tabular-nums"
                            min="1"
                            max="99"
                            value="<?= esc($showModalName === 'addBobotModal' ? old('urutan_level', (string) (count($rows) + 1)) : (string) (count($rows) + 1)) ?>"
                            required
                        >
                    </div>
                    <div class="col-12 col-sm-7">
                        <label for="addNamaLevel" class="form-label fw-semibold sb-body">Nama Level <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="addNamaLevel"
                            name="nama_level"
                            class="form-control sb-control"
                            maxlength="60"
                            placeholder="Contoh: Level 7"
                            value="<?= esc($showModalName === 'addBobotModal' ? old('nama_level', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12 col-sm-5">
                        <label for="addBobotMaksimal" class="form-label fw-semibold sb-body">Bobot Maks. (%) <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="addBobotMaksimal"
                            name="bobot_maksimal"
                            class="form-control sb-control tabular-nums"
                            inputmode="decimal"
                            placeholder="Contoh: 1,50"
                            value="<?= esc($showModalName === 'addBobotModal' ? old('bobot_maksimal', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12">
                        <label for="addKategoriPeran" class="form-label fw-semibold sb-body">Kategori Peran <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="addKategoriPeran"
                            name="kategori_peran"
                            class="form-control sb-control"
                            maxlength="100"
                            placeholder="Contoh: Ketua / Penanggung Jawab"
                            value="<?= esc($showModalName === 'addBobotModal' ? old('kategori_peran', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12">
                        <label for="addContohPenugasan" class="form-label fw-semibold sb-body">Contoh Penugasan</label>
                        <textarea
                            id="addContohPenugasan"
                            name="contoh_penugasan"
                            class="form-control sb-textarea"
                            rows="2"
                            placeholder="Contoh: Ketua tim atau koordinator kegiatan lintas unit"
                        ><?= esc($showModalName === 'addBobotModal' ? old('contoh_penugasan', '') : '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch mb-2">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="addDefaultPiket"
                                name="is_default_piket"
                                value="1"
                                <?= ($showModalName === 'addBobotModal' && old('is_default_piket')) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label sb-body fw-semibold" for="addDefaultPiket">Jadikan peran bawaan untuk Tugas Piket</label>
                        </div>
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="addIsAktif"
                                name="is_aktif"
                                value="1"
                                <?= ($showModalName !== 'addBobotModal' || old('is_aktif')) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label sb-body" for="addIsAktif">Aktif digunakan di formulir pengajuan</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-pill sb-btn btn-tactile" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill sb-btn btn-tactile">Simpan Level</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal Edit Level -->
<div class="modal fade" id="editBobotModal" tabindex="-1" aria-labelledby="editBobotModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form id="formEditBobot" action="<?= $editModalId > 0 ? site_url('master-data/bobot-tugas-tambahan/update/' . $editModalId) : '#' ?>" method="post" class="modal-content border-0 rounded-4 shadow">
            <?= csrf_field() ?>
            <div class="modal-header border-bottom px-4 py-3">
                <h5 class="modal-title fw-bold" id="editBobotModalLabel">Edit Level Skala Bobot</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-3">
                    <div class="col-12 col-sm-6">
                        <label for="editKodeLevel" class="form-label fw-semibold sb-body">Kode Level</label>
                        <input
                            type="text"
                            id="editKodeLevel"
                            class="form-control sb-control bg-light text-secondary tabular-nums"
                            value="<?= esc($showModalName === 'editBobotModal' ? old('kode_level_display', '') : '') ?>"
                            readonly
                        >
                        <input type="hidden" name="kode_level_display" id="editKodeLevelDisplay" value="<?= esc($showModalName === 'editBobotModal' ? old('kode_level_display', '') : '') ?>">
                        <div class="sb-meta mt-1">Kode level tidak dapat diubah.</div>
                    </div>
                    <div class="col-12 col-sm-6">
                        <label for="editUrutanLevel" class="form-label fw-semibold sb-body">Urutan Tampil <span class="text-danger">*</span></label>
                        <input
                            type="number"
                            id="editUrutanLevel"
                            name="urutan_level"
                            class="form-control sb-control tabular-nums"
                            min="1"
                            max="99"
                            value="<?= esc($showModalName === 'editBobotModal' ? old('urutan_level', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12 col-sm-7">
                        <label for="editNamaLevel" class="form-label fw-semibold sb-body">Nama Level <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="editNamaLevel"
                            name="nama_level"
                            class="form-control sb-control"
                            maxlength="60"
                            value="<?= esc($showModalName === 'editBobotModal' ? old('nama_level', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12 col-sm-5">
                        <label for="editBobotMaksimal" class="form-label fw-semibold sb-body">Bobot Maks. (%) <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="editBobotMaksimal"
                            name="bobot_maksimal"
                            class="form-control sb-control tabular-nums"
                            inputmode="decimal"
                            value="<?= esc($showModalName === 'editBobotModal' ? old('bobot_maksimal', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12">
                        <label for="editKategoriPeran" class="form-label fw-semibold sb-body">Kategori Peran <span class="text-danger">*</span></label>
                        <input
                            type="text"
                            id="editKategoriPeran"
                            name="kategori_peran"
                            class="form-control sb-control"
                            maxlength="100"
                            value="<?= esc($showModalName === 'editBobotModal' ? old('kategori_peran', '') : '') ?>"
                            required
                        >
                    </div>
                    <div class="col-12">
                        <label for="editContohPenugasan" class="form-label fw-semibold sb-body">Contoh Penugasan</label>
                        <textarea
                            id="editContohPenugasan"
                            name="contoh_penugasan"
                            class="form-control sb-textarea"
                            rows="2"
                        ><?= esc($showModalName === 'editBobotModal' ? old('contoh_penugasan', '') : '') ?></textarea>
                    </div>
                    <div class="col-12">
                        <div class="form-check form-switch mb-2">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="editDefaultPiket"
                                name="is_default_piket"
                                value="1"
                                <?= ($showModalName === 'editBobotModal' && old('is_default_piket')) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label sb-body fw-semibold" for="editDefaultPiket">Jadikan peran bawaan untuk Tugas Piket</label>
                        </div>
                        <div class="form-check form-switch">
                            <input
                                class="form-check-input"
                                type="checkbox"
                                id="editIsAktif"
                                name="is_aktif"
                                value="1"
                                <?= ($showModalName === 'editBobotModal' && old('is_aktif')) ? 'checked' : '' ?>
                            >
                            <label class="form-check-label sb-body" for="editIsAktif">Aktif digunakan di formulir pengajuan</label>
                        </div>
                    </div>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <button type="button" class="btn btn-light border rounded-pill sb-btn btn-tactile" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary rounded-pill sb-btn btn-tactile">Simpan Perubahan</button>
            </div>
        </form>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
(function () {
    const searchInput = document.getElementById('searchBobot');
    const pills = document.querySelectorAll('#statusBobotPills .sb-filter-pill');
    const desktopRows = document.querySelectorAll('#tableBobotDesktop tbody tr.bobot-row');
    const mobileCards = document.querySelectorAll('#listBobotMobile .bobot-card');
    const countLabel = document.getElementById('countBobot');
    const emptyState = document.getElementById('emptyFilterBobot');
    const desktopWrapper = document.querySelector('.table-bento-scroll');
    let activeStatus = 'all';

    function applyFilter() {
        const keyword = (searchInput ? searchInput.value : '').trim().toLowerCase();
        let visibleCount = 0;

        desktopRows.forEach(row => {
            const matchStatus = activeStatus === 'all' || row.dataset.aktif === activeStatus;
            const matchSearch = keyword === '' || (row.dataset.search || '').includes(keyword);
            const show = matchStatus && matchSearch;
            row.classList.toggle('d-none', !show);
            if (show) visibleCount++;
        });

        mobileCards.forEach(card => {
            const matchStatus = activeStatus === 'all' || card.dataset.aktif === activeStatus;
            const matchSearch = keyword === '' || (card.dataset.search || '').includes(keyword);
            card.classList.toggle('d-none', !(matchStatus && matchSearch));
        });

        if (countLabel) countLabel.textContent = String(visibleCount);
        if (emptyState) emptyState.classList.toggle('d-none', visibleCount > 0 || desktopRows.length === 0);
        if (desktopWrapper) desktopWrapper.classList.toggle('d-md-none', visibleCount === 0 && desktopRows.length > 0);
    }

    if (searchInput) {
        searchInput.addEventListener('input', applyFilter);
    }

    pills.forEach(pill => {
        pill.addEventListener('click', function () {
            pills.forEach(p => p.classList.remove('active'));
            this.classList.add('active');
            activeStatus = this.dataset.statusFilter || 'all';
            applyFilter();
        });
    });

    // Pastikan jika Default Piket dicentang, checkbox Aktif ikut otomatis menyala
    function bindDefaultPiketSwitch(piketId, aktifId) {
        const piketEl = document.getElementById(piketId);
        const aktifEl = document.getElementById(aktifId);
        if (!piketEl || !aktifEl) return;
        piketEl.addEventListener('change', function () {
            if (this.checked) {
                aktifEl.checked = true;
            }
        });
    }
    bindDefaultPiketSwitch('addDefaultPiket', 'addIsAktif');
    bindDefaultPiketSwitch('editDefaultPiket', 'editIsAktif');

    const editModalEl = document.getElementById('editBobotModal');
    const editForm = document.getElementById('formEditBobot');
    const updateBaseUrl = <?= json_encode(site_url('master-data/bobot-tugas-tambahan/update/')) ?>;
    const toggleBaseUrl = <?= json_encode(site_url('master-data/bobot-tugas-tambahan/toggle/')) ?>;

    document.querySelectorAll('.btn-edit-bobot').forEach(btn => {
        btn.addEventListener('click', function () {
            if (!editForm || !editModalEl) return;
            const id = this.dataset.id || '';
            editForm.action = updateBaseUrl + String(id);
            document.getElementById('editKodeLevel').value = this.dataset.kode || '';
            document.getElementById('editKodeLevelDisplay').value = this.dataset.kode || '';
            document.getElementById('editUrutanLevel').value = this.dataset.urutan || '';
            document.getElementById('editNamaLevel').value = this.dataset.nama || '';
            document.getElementById('editBobotMaksimal').value = this.dataset.bobot || '';
            document.getElementById('editKategoriPeran').value = this.dataset.peran || '';
            document.getElementById('editContohPenugasan').value = this.dataset.contoh || '';
            document.getElementById('editDefaultPiket').checked = this.dataset.piket === '1';
            document.getElementById('editIsAktif').checked = this.dataset.aktif === '1';

            if (typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(editModalEl).show();
            }
        });
    });

    document.querySelectorAll('.btn-toggle-bobot').forEach(btn => {
        btn.addEventListener('click', function () {
            const id = this.dataset.id || '';
            const nama = this.dataset.nama || 'level ini';
            const isAktif = this.dataset.aktif === '1';
            const isPiket = this.dataset.piket === '1';

            if (isAktif && isPiket) {
                const blockedMsg = 'Level "' + nama + '" menjadi bawaan tugas piket. Pindahkan penanda default piket ke level lain terlebih dahulu.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tidak Dapat Dinonaktifkan',
                        text: blockedMsg,
                        confirmButtonText: 'Mengerti',
                        buttonsStyling: false,
                        customClass: {
                            popup: 'rounded-4 shadow border-0 p-4',
                            title: 'fw-bold text-dark fs-5 mb-2',
                            htmlContainer: 'text-secondary small mb-3',
                            confirmButton: 'btn btn-primary rounded-pill px-4 py-2 fw-semibold btn-tactile'
                        }
                    });
                } else {
                    window.alert(blockedMsg);
                }
                return;
            }

            const titleText = isAktif ? 'Nonaktifkan Level?' : 'Aktifkan Level?';
            const bodyText = isAktif
                ? 'Level "' + nama + '" tidak akan muncul di formulir pengajuan baru.'
                : 'Level "' + nama + '" akan kembali muncul di formulir pengajuan.';
            const confirmText = isAktif ? 'Ya, Nonaktifkan' : 'Ya, Aktifkan';

            function submitToggle() {
                const toggleForm = document.getElementById('formToggleBobot');
                if (!toggleForm) return;
                toggleForm.action = toggleBaseUrl + String(id);
                toggleForm.submit();
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    icon: 'question',
                    title: titleText,
                    text: bodyText,
                    showCancelButton: true,
                    reverseButtons: true,
                    confirmButtonText: confirmText,
                    cancelButtonText: 'Batal',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-4 shadow border-0 p-4',
                        title: 'fw-bold text-dark fs-5 mb-2',
                        htmlContainer: 'text-secondary small mb-3',
                        confirmButton: 'btn btn-primary rounded-pill px-4 py-2 fw-semibold ms-2 btn-tactile',
                        cancelButton: 'btn btn-light border rounded-pill px-4 py-2 fw-semibold btn-tactile'
                    }
                }).then(result => {
                    if (result.isConfirmed) submitToggle();
                });
            } else if (window.confirm(bodyText)) {
                submitToggle();
            }
        });
    });

    <?php if ($showModalName !== ''): ?>
    const targetModalEl = document.getElementById(<?= json_encode($showModalName) ?>);
    if (targetModalEl && typeof bootstrap !== 'undefined') {
        bootstrap.Modal.getOrCreateInstance(targetModalEl).show();
    }
    <?php endif; ?>
})();
</script>
<?= $this->endSection() ?>
