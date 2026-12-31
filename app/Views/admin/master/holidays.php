<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?><?= esc($page_title ?? 'Master Hari Libur Nasional') ?><?= $this->endSection() ?>
<?= $this->section('page_title') ?>Master Hari Libur Nasional<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .hl-tabular {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }

    .hl-bento-card {
        background: var(--ecc-surface-white, #ffffff);
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 16px;
        padding: 24px;
    }

    .hl-kpi-card {
        background: var(--ecc-surface-white, #ffffff);
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 16px;
        padding: 16px 24px;
        height: 100%;
    }

    .hl-kpi-label {
        font-size: 0.75rem;
        font-weight: 600;
        color: var(--text-muted, #64748b);
        margin-bottom: 4px;
    }

    .hl-kpi-value {
        font-size: 1.75rem;
        font-weight: 700;
        line-height: 1.25;
        color: var(--text-dark, #0f172a);
        margin-bottom: 4px;
    }

    .hl-kpi-sub {
        font-size: 0.75rem;
        color: var(--text-muted, #64748b);
    }

    .hl-control {
        height: 36px;
        border-radius: 8px;
        font-size: 0.875rem;
        border-color: #cbd5e1;
        color: var(--text-dark, #0f172a);
    }

    .hl-control:focus {
        border-color: var(--ecc-primary, #0d6efd);
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
    }

    .hl-input-icon {
        height: 36px;
        border-radius: 8px 0 0 8px;
        border-color: #cbd5e1;
        background: #f8fafc;
        color: var(--text-muted, #64748b);
    }

    .hl-search-input {
        border-radius: 0 8px 8px 0;
    }

    .hl-btn {
        min-height: 36px;
        padding: 8px 16px;
        font-size: 0.875rem;
        font-weight: 600;
        border-radius: 50rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: 8px;
        white-space: nowrap;
        transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1), background-color 0.15s ease, border-color 0.15s ease;
    }

    .hl-btn:active {
        transform: scale(0.97);
    }

    .hl-filter-pill {
        min-height: 32px;
        padding: 4px 12px;
        border-radius: 50rem;
        font-size: 0.75rem;
        font-weight: 600;
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        background: #f8fafc;
        color: #475569;
        cursor: pointer;
        transition: background-color 0.15s ease, border-color 0.15s ease, color 0.15s ease;
    }

    .hl-filter-pill:hover {
        border-color: #cbd5e1;
        color: #0f172a;
    }

    .hl-filter-pill.active {
        background: var(--ecc-primary, #0d6efd);
        border-color: var(--ecc-primary, #0d6efd);
        color: #ffffff;
    }

    .hl-badge {
        display: inline-flex;
        align-items: center;
        padding: 4px 12px;
        border-radius: 50rem;
        font-size: 0.75rem;
        font-weight: 600;
        line-height: 1.3;
        white-space: nowrap;
    }

    .hl-badge-national {
        background: #fef2f2;
        color: #b91c1c;
        border: 1px solid rgba(185, 28, 28, 0.22);
    }

    .hl-badge-joint {
        background: #f0f9ff;
        color: #0369a1;
        border: 1px solid rgba(3, 105, 161, 0.22);
    }

    .hl-action-btn {
        width: 36px;
        height: 36px;
        padding: 0;
        border-radius: 8px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        transition: transform 0.15s cubic-bezier(0.16, 1, 0.3, 1);
    }

    .hl-action-btn:active {
        transform: scale(0.95);
    }

    .hl-table-wrap {
        max-height: 480px;
        overflow-y: auto;
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 12px;
    }

    .hl-table {
        margin-bottom: 0;
        font-size: 0.875rem;
    }

    .hl-table thead th {
        position: sticky;
        top: 0;
        z-index: 2;
        background: #f8fafc;
        color: #475569;
        font-size: 0.75rem;
        font-weight: 600;
        text-transform: uppercase;
        letter-spacing: 0.04em;
        padding: 12px 16px;
        border-bottom: 1px solid var(--ecc-border-slate, #e2e8f0);
        white-space: nowrap;
    }

    .hl-table tbody td {
        padding: 12px 16px;
        vertical-align: middle;
        border-bottom: 1px solid #f1f5f9;
        color: var(--text-dark, #0f172a);
    }

    .hl-table tbody tr:last-child td {
        border-bottom: none;
    }

    .hl-date-main {
        font-weight: 600;
        color: #0f172a;
        line-height: 1.35;
    }

    .hl-date-day {
        font-size: 0.75rem;
        color: #64748b;
        line-height: 1.35;
    }

    .hl-mobile-card {
        background: var(--ecc-surface-white, #ffffff);
        border: 1px solid var(--ecc-border-slate, #e2e8f0);
        border-radius: 12px;
        padding: 16px;
    }

    .hl-mobile-action {
        min-height: 40px;
        border-radius: 8px;
        font-size: 0.875rem;
        font-weight: 600;
    }

    .hl-modal-header {
        background: #ffffff;
        border-bottom: 1px solid var(--ecc-border-slate, #e2e8f0);
        padding: 16px 24px;
    }

    .hl-modal-body {
        padding: 24px;
    }

    .hl-modal-footer {
        background: #f8fafc;
        border-top: 1px solid var(--ecc-border-slate, #e2e8f0);
        padding: 16px 24px;
    }

    @media (max-width: 767.98px) {
        .hl-bento-card {
            padding: 16px;
        }
        .hl-kpi-card {
            padding: 16px;
        }
    }

    @media (prefers-reduced-motion: reduce) {
        .hl-btn,
        .hl-filter-pill,
        .hl-action-btn {
            transition: none;
        }
        .hl-btn:active,
        .hl-action-btn:active {
            transform: none;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$selectedYear       = (int) ($selectedYear ?? date('Y'));
$yearOptions        = $yearOptions ?? [$selectedYear];
$totalCount         = (int) ($totalCount ?? count($items ?? []));
$nationalCount      = (int) ($nationalCount ?? 0);
$jointLeaveCount    = (int) ($jointLeaveCount ?? 0);
$hasOfficialCatalog = !empty($hasOfficialCatalog);
$showModal          = session()->getFlashdata('show_modal');
$editHolidayId      = (int) (session()->getFlashdata('edit_holiday_id') ?? 0);
$defaultNewDate     = ($selectedYear === (int) date('Y')) ? date('Y-m-d') : sprintf('%04d-01-01', $selectedYear);
$oldAddIsNational   = ($showModal === 'addHolidayModal') ? (string) old('is_national', '1') : '1';
?>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success alert-dismissible fade show mb-4" role="alert">
        <?= esc((string) session()->getFlashdata('success')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button>
    </div>
<?php endif; ?>

<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger alert-dismissible fade show mb-4" role="alert">
        <?= esc((string) session()->getFlashdata('error')) ?>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup pemberitahuan"></button>
    </div>
<?php endif; ?>

<!-- Ringkasan Tahun Terpilih -->
<div class="row g-3 mb-4">
    <div class="col-12 col-sm-4">
        <div class="hl-kpi-card">
            <div class="hl-kpi-label">Total Hari Libur <?= $selectedYear ?></div>
            <div class="hl-kpi-value hl-tabular" id="kpiTotalHoliday"><?= $totalCount ?></div>
            <div class="hl-kpi-sub">
                <?= $hasOfficialCatalog ? 'Mengacu ketetapan SKB 3 Menteri' : 'Dapat diperbarui atau ditambah manual' ?>
            </div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="hl-kpi-card">
            <div class="hl-kpi-label">Libur Nasional</div>
            <div class="hl-kpi-value hl-tabular" style="color: #b91c1c;"><?= $nationalCount ?></div>
            <div class="hl-kpi-sub">Tanggal merah resmi</div>
        </div>
    </div>
    <div class="col-6 col-sm-4">
        <div class="hl-kpi-card">
            <div class="hl-kpi-label">Cuti Bersama</div>
            <div class="hl-kpi-value hl-tabular" style="color: #0369a1;"><?= $jointLeaveCount ?></div>
            <div class="hl-kpi-sub">Hari libur bersama</div>
        </div>
    </div>
</div>

<!-- Panel Daftar Hari Libur -->
<div class="hl-bento-card">
    <!-- Toolbar Filter & Aksi -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2 flex-grow-1" style="min-width: 240px;">
            <form action="<?= site_url('master-data/holidays') ?>" method="GET" class="m-0">
                <select name="tahun" id="filterTahun" class="form-select hl-control hl-tabular" style="width: 120px;" aria-label="Pilih tahun kalender" onchange="this.form.submit()">
                    <?php foreach ($yearOptions as $yr): ?>
                        <option value="<?= (int) $yr ?>" <?= ((int) $yr === $selectedYear) ? 'selected' : '' ?>>
                            Tahun <?= (int) $yr ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </form>

            <div class="input-group flex-grow-1" style="max-width: 320px;">
                <span class="input-group-text hl-input-icon" aria-hidden="true"><i class="bi bi-search"></i></span>
                <input type="search" id="searchHoliday" class="form-control hl-control hl-search-input border-start-0 ps-0" placeholder="Cari tanggal atau keterangan..." aria-label="Cari tanggal atau keterangan hari libur">
            </div>
        </div>

        <div class="d-flex flex-wrap align-items-center gap-2">
            <form action="<?= site_url('master-data/holidays/sync') ?>" method="POST" id="formSync" class="m-0">
                <?= csrf_field() ?>
                <input type="hidden" name="tahun" value="<?= $selectedYear ?>">
                <button type="button" class="btn btn-outline-secondary hl-btn" onclick="confirmSync()">
                    <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                    <span>Perbarui Kalender <?= $selectedYear ?></span>
                </button>
            </form>
            <button type="button" class="btn btn-primary hl-btn" data-bs-toggle="modal" data-bs-target="#addHolidayModal">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>Tambah Libur</span>
            </button>
        </div>
    </div>

    <!-- Filter Cepat Kategori -->
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <div class="d-flex flex-wrap align-items-center gap-2" role="group" aria-label="Filter kategori hari libur">
            <button type="button" class="hl-filter-pill active" data-category="all">
                Semua (<span class="hl-tabular"><?= $totalCount ?></span>)
            </button>
            <button type="button" class="hl-filter-pill" data-category="national">
                Libur Nasional (<span class="hl-tabular"><?= $nationalCount ?></span>)
            </button>
            <button type="button" class="hl-filter-pill" data-category="joint">
                Cuti Bersama (<span class="hl-tabular"><?= $jointLeaveCount ?></span>)
            </button>
        </div>
        <div class="small text-muted hl-tabular" id="visibleInfo">
            Menampilkan <?= $totalCount ?> dari <?= $totalCount ?> hari libur
        </div>
    </div>

    <?php if (empty($items)): ?>
        <div class="text-center py-5 border rounded-3" style="border-color: #e2e8f0 !important;">
            <p class="fw-semibold text-dark mb-1">Belum ada data hari libur untuk tahun <?= $selectedYear ?></p>
            <p class="text-muted small mb-3">
                Klik <strong>Perbarui Kalender <?= $selectedYear ?></strong> untuk memuat daftar hari libur resmi secara otomatis.
            </p>
            <button type="button" class="btn btn-primary hl-btn" onclick="confirmSync()">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                <span>Perbarui Kalender <?= $selectedYear ?></span>
            </button>
        </div>
    <?php else: ?>
        <!-- Tampilan Tabel Desktop -->
        <div class="d-none d-md-block">
            <div class="hl-table-wrap">
                <table class="table table-hover align-middle hl-table" id="tabelHoliday">
                    <thead>
                        <tr>
                            <th style="width: 64px;" class="text-center">No</th>
                            <th style="width: 224px;">Tanggal</th>
                            <th>Keterangan</th>
                            <th style="width: 168px;" class="text-center">Kategori</th>
                            <th style="width: 112px;" class="text-center">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($items as $index => $item): ?>
                            <?php
                            $isNat      = !empty($item['is_national']);
                            $tglIndo    = tanggal_indo($item['holiday_date']);
                            $hariIndo   = hari_indo($item['holiday_date']);
                            $catKey     = $isNat ? 'national' : 'joint';
                            $searchText = strtolower($tglIndo . ' ' . $hariIndo . ' ' . $item['holiday_date'] . ' ' . $item['holiday_name'] . ' ' . ($isNat ? 'libur nasional' : 'cuti bersama'));
                            ?>
                            <tr class="holiday-item" data-category="<?= $catKey ?>" data-search="<?= esc($searchText, 'attr') ?>">
                                <td class="text-center text-muted fw-semibold hl-tabular nomor-holiday"><?= $index + 1 ?></td>
                                <td>
                                    <div class="hl-date-main hl-tabular"><?= esc($tglIndo) ?></div>
                                    <div class="hl-date-day"><?= esc($hariIndo) ?></div>
                                </td>
                                <td class="fw-medium text-dark">
                                    <?= esc($item['holiday_name']) ?>
                                </td>
                                <td class="text-center">
                                    <?php if ($isNat): ?>
                                        <span class="hl-badge hl-badge-national">Libur Nasional</span>
                                    <?php else: ?>
                                        <span class="hl-badge hl-badge-joint">Cuti Bersama</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-center">
                                    <div class="d-inline-flex align-items-center gap-2">
                                        <button type="button"
                                            class="btn btn-outline-secondary hl-action-btn"
                                            onclick="openEditModal(<?= (int) $item['id'] ?>, '<?= esc($item['holiday_date'], 'js') ?>', '<?= esc($item['holiday_name'], 'js') ?>', <?= $isNat ? 1 : 0 ?>)"
                                            aria-label="Ubah hari libur <?= esc($item['holiday_name'], 'attr') ?>"
                                            title="Ubah">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </button>
                                        <button type="button"
                                            class="btn btn-outline-danger hl-action-btn"
                                            onclick="confirmDeleteHoliday(<?= (int) $item['id'] ?>, '<?= esc($item['holiday_name'], 'js') ?>', '<?= esc($tglIndo, 'js') ?>')"
                                            aria-label="Hapus hari libur <?= esc($item['holiday_name'], 'attr') ?>"
                                            title="Hapus">
                                            <i class="bi bi-trash" aria-hidden="true"></i>
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        <tr id="noSearchResultDesktop" style="display: none;">
                            <td colspan="5" class="text-center py-4 text-muted">
                                Tidak ada hari libur yang sesuai dengan filter atau pencarian.
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Tampilan Kartu Mobile -->
        <div class="d-md-none d-flex flex-column gap-3" id="mobileHolidayList">
            <?php foreach ($items as $item): ?>
                <?php
                $isNat      = !empty($item['is_national']);
                $tglIndo    = tanggal_indo($item['holiday_date']);
                $hariIndo   = hari_indo($item['holiday_date']);
                $catKey     = $isNat ? 'national' : 'joint';
                $searchText = strtolower($tglIndo . ' ' . $hariIndo . ' ' . $item['holiday_date'] . ' ' . $item['holiday_name'] . ' ' . ($isNat ? 'libur nasional' : 'cuti bersama'));
                ?>
                <div class="hl-mobile-card holiday-mobile-item" data-category="<?= $catKey ?>" data-search="<?= esc($searchText, 'attr') ?>">
                    <div class="d-flex align-items-start justify-content-between gap-2 mb-2">
                        <div>
                            <div class="hl-date-main hl-tabular"><?= esc($tglIndo) ?></div>
                            <div class="hl-date-day"><?= esc($hariIndo) ?></div>
                        </div>
                        <?php if ($isNat): ?>
                            <span class="hl-badge hl-badge-national">Libur Nasional</span>
                        <?php else: ?>
                            <span class="hl-badge hl-badge-joint">Cuti Bersama</span>
                        <?php endif; ?>
                    </div>
                    <p class="mb-3 fw-medium text-dark" style="font-size: 0.875rem;">
                        <?= esc($item['holiday_name']) ?>
                    </p>
                    <div class="d-flex gap-2">
                        <button type="button"
                            class="btn btn-outline-secondary hl-mobile-action flex-fill"
                            onclick="openEditModal(<?= (int) $item['id'] ?>, '<?= esc($item['holiday_date'], 'js') ?>', '<?= esc($item['holiday_name'], 'js') ?>', <?= $isNat ? 1 : 0 ?>)">
                            <i class="bi bi-pencil me-1" aria-hidden="true"></i> Ubah
                        </button>
                        <button type="button"
                            class="btn btn-outline-danger hl-mobile-action flex-fill"
                            onclick="confirmDeleteHoliday(<?= (int) $item['id'] ?>, '<?= esc($item['holiday_name'], 'js') ?>', '<?= esc($tglIndo, 'js') ?>')">
                            <i class="bi bi-trash me-1" aria-hidden="true"></i> Hapus
                        </button>
                    </div>
                </div>
            <?php endforeach; ?>
            <div id="noSearchResultMobile" class="text-center py-4 text-muted border rounded-3" style="display: none; border-color: #e2e8f0 !important;">
                Tidak ada hari libur yang sesuai dengan filter atau pencarian.
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Tambah Hari Libur -->
<div class="modal fade" id="addHolidayModal" tabindex="-1" aria-labelledby="addHolidayModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm rounded-4 overflow-hidden">
            <form action="<?= site_url('master-data/holidays/store') ?>" method="POST">
                <?= csrf_field() ?>
                <input type="hidden" name="filter_tahun" value="<?= $selectedYear ?>">
                <div class="modal-header hl-modal-header">
                    <h5 class="modal-title fs-6 fw-bold text-dark mb-0" id="addHolidayModalLabel">Tambah Hari Libur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body hl-modal-body">
                    <div class="mb-3">
                        <label for="add_holiday_date" class="form-label fw-semibold text-dark small">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="holiday_date" id="add_holiday_date" class="form-control hl-control hl-tabular" value="<?= esc(($showModal === 'addHolidayModal') ? old('holiday_date', $defaultNewDate) : $defaultNewDate, 'attr') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="add_holiday_name" class="form-label fw-semibold text-dark small">Keterangan <span class="text-danger">*</span></label>
                        <input type="text" name="holiday_name" id="add_holiday_name" class="form-control hl-control" maxlength="255" required placeholder="Contoh: Cuti Bersama Tambahan" value="<?= esc(($showModal === 'addHolidayModal') ? old('holiday_name', '') : '', 'attr') ?>">
                    </div>
                    <div>
                        <span class="form-label fw-semibold text-dark small d-block mb-2">Kategori</span>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_national" id="addKategori1" value="1" <?= $oldAddIsNational === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="addKategori1">Libur Nasional</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_national" id="addKategori0" value="0" <?= $oldAddIsNational === '0' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="addKategori0">Cuti Bersama</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer hl-modal-footer">
                    <button type="button" class="btn btn-outline-secondary hl-btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary hl-btn">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Hari Libur -->
<div class="modal fade" id="editHolidayModal" tabindex="-1" aria-labelledby="editHolidayModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow-sm rounded-4 overflow-hidden">
            <form action="<?= $editHolidayId > 0 ? site_url('master-data/holidays/update/' . $editHolidayId) : '' ?>" method="POST" id="formEditHoliday">
                <?= csrf_field() ?>
                <input type="hidden" name="filter_tahun" value="<?= $selectedYear ?>">
                <div class="modal-header hl-modal-header">
                    <h5 class="modal-title fs-6 fw-bold text-dark mb-0" id="editHolidayModalLabel">Ubah Hari Libur</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body hl-modal-body">
                    <div class="mb-3">
                        <label for="edit_holiday_date" class="form-label fw-semibold text-dark small">Tanggal <span class="text-danger">*</span></label>
                        <input type="date" name="holiday_date" id="edit_holiday_date" class="form-control hl-control hl-tabular" value="<?= esc(($showModal === 'editHolidayModal') ? old('holiday_date', '') : '', 'attr') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label for="edit_holiday_name" class="form-label fw-semibold text-dark small">Keterangan <span class="text-danger">*</span></label>
                        <input type="text" name="holiday_name" id="edit_holiday_name" class="form-control hl-control" maxlength="255" required value="<?= esc(($showModal === 'editHolidayModal') ? old('holiday_name', '') : '', 'attr') ?>">
                    </div>
                    <div>
                        <span class="form-label fw-semibold text-dark small d-block mb-2">Kategori</span>
                        <?php $oldEditIsNational = ($showModal === 'editHolidayModal') ? (string) old('is_national', '1') : '1'; ?>
                        <div class="d-flex flex-wrap gap-3">
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_national" id="editKategori1" value="1" <?= $oldEditIsNational === '1' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="editKategori1">Libur Nasional</label>
                            </div>
                            <div class="form-check">
                                <input class="form-check-input" type="radio" name="is_national" id="editKategori0" value="0" <?= $oldEditIsNational === '0' ? 'checked' : '' ?>>
                                <label class="form-check-label small" for="editKategori0">Cuti Bersama</label>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer hl-modal-footer">
                    <button type="button" class="btn btn-outline-secondary hl-btn" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary hl-btn">Simpan Perubahan</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Form Hapus Tersembunyi -->
<form action="" method="POST" id="formHapus">
    <?= csrf_field() ?>
    <input type="hidden" name="filter_tahun" value="<?= $selectedYear ?>">
</form>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    (function () {
        const totalRows = <?= $totalCount ?>;
        const selectedYear = <?= $selectedYear ?>;
        const updateBaseUrl = <?= json_encode(site_url('master-data/holidays/update/')) ?>;
        const deleteBaseUrl = <?= json_encode(site_url('master-data/holidays/delete/')) ?>;

        let activeCategory = 'all';

        const searchInput = document.getElementById('searchHoliday');
        const filterButtons = document.querySelectorAll('.hl-filter-pill');
        const desktopRows = document.querySelectorAll('.holiday-item');
        const mobileCards = document.querySelectorAll('.holiday-mobile-item');
        const noResultDesktop = document.getElementById('noSearchResultDesktop');
        const noResultMobile = document.getElementById('noSearchResultMobile');
        const visibleInfo = document.getElementById('visibleInfo');

        function applyFilters() {
            const query = searchInput ? searchInput.value.toLowerCase().trim() : '';
            let visibleDesktop = 0;
            let visibleMobile = 0;

            desktopRows.forEach(function (row) {
                const matchCat = (activeCategory === 'all') || (row.dataset.category === activeCategory);
                const matchQuery = !query || (row.dataset.search || '').includes(query);
                if (matchCat && matchQuery) {
                    row.style.display = '';
                    visibleDesktop++;
                    const numCell = row.querySelector('.nomor-holiday');
                    if (numCell) {
                        numCell.textContent = String(visibleDesktop);
                    }
                } else {
                    row.style.display = 'none';
                }
            });

            mobileCards.forEach(function (card) {
                const matchCat = (activeCategory === 'all') || (card.dataset.category === activeCategory);
                const matchQuery = !query || (card.dataset.search || '').includes(query);
                if (matchCat && matchQuery) {
                    card.style.display = '';
                    visibleMobile++;
                } else {
                    card.style.display = 'none';
                }
            });

            if (noResultDesktop) {
                noResultDesktop.style.display = (visibleDesktop === 0 && desktopRows.length > 0) ? '' : 'none';
            }
            if (noResultMobile) {
                noResultMobile.style.display = (visibleMobile === 0 && mobileCards.length > 0) ? '' : 'none';
            }
            if (visibleInfo) {
                const shown = desktopRows.length > 0 ? visibleDesktop : visibleMobile;
                visibleInfo.textContent = 'Menampilkan ' + shown + ' dari ' + totalRows + ' hari libur';
            }
        }

        if (searchInput) {
            searchInput.addEventListener('input', applyFilters);
        }

        filterButtons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                filterButtons.forEach(function (b) { b.classList.remove('active'); });
                this.classList.add('active');
                activeCategory = this.dataset.category || 'all';
                applyFilters();
            });
        });

        window.openEditModal = function (id, dateVal, nameVal, isNational) {
            const form = document.getElementById('formEditHoliday');
            const dateInput = document.getElementById('edit_holiday_date');
            const nameInput = document.getElementById('edit_holiday_name');
            const rad1 = document.getElementById('editKategori1');
            const rad0 = document.getElementById('editKategori0');
            if (!form || !dateInput || !nameInput) {
                return;
            }
            form.action = updateBaseUrl + id;
            dateInput.value = dateVal;
            nameInput.value = nameVal;
            if (rad1 && rad0) {
                rad1.checked = Number(isNational) === 1;
                rad0.checked = Number(isNational) !== 1;
            }
            const modalEl = document.getElementById('editHolidayModal');
            if (modalEl && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(modalEl).show();
            }
        };

        window.confirmSync = function () {
            function executeSync() {
                const form = document.getElementById('formSync');
                if (form) {
                    form.submit();
                }
            }

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Perbarui Kalender ' + selectedYear + '?',
                    text: 'Hari libur nasional dan cuti bersama tahun ' + selectedYear + ' yang belum tercatat akan ditambahkan.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Perbarui',
                    cancelButtonText: 'Batal'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        executeSync();
                    }
                });
            } else if (confirm('Tambahkan hari libur nasional dan cuti bersama tahun ' + selectedYear + ' yang belum tercatat?')) {
                executeSync();
            }
        };

        window.confirmDeleteHoliday = function (id, name, formattedDate) {
            function executeDelete() {
                const form = document.getElementById('formHapus');
                if (form) {
                    form.action = deleteBaseUrl + id;
                    form.submit();
                }
            }

            const message = name + ' (' + formattedDate + ') akan dihapus.';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Hapus Hari Libur?',
                    text: message,
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc3545',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Hapus',
                    cancelButtonText: 'Batal'
                }).then(function (result) {
                    if (result.isConfirmed) {
                        executeDelete();
                    }
                });
            } else if (confirm(message)) {
                executeDelete();
            }
        };

        <?php if ($showModal === 'addHolidayModal' || ($showModal === 'editHolidayModal' && $editHolidayId > 0)): ?>
        document.addEventListener('DOMContentLoaded', function () {
            const targetModal = document.getElementById(<?= json_encode($showModal) ?>);
            if (targetModal && typeof bootstrap !== 'undefined') {
                bootstrap.Modal.getOrCreateInstance(targetModal).show();
            }
        });
        <?php endif; ?>
    })();
</script>
<?= $this->endSection() ?>
