<?= $this->extend('layouts/main') ?>

<?= $this->section('title') ?>Pengaturan Sistem<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<style>
    .num-tabular {
        font-variant-numeric: tabular-nums;
        font-feature-settings: "tnum";
    }
    .ecc-text-secondary {
        color: #475569;
    }
    .ecc-text-muted {
        color: #64748b;
    }
    .setting-card {
        border: 1px solid #e2e8f0 !important;
        transition: border-color 0.2s cubic-bezier(0.16, 1, 0.3, 1), box-shadow 0.2s cubic-bezier(0.16, 1, 0.3, 1);
    }
    .setting-card.active-deadline {
        border-color: #dc2626 !important;
    }
    .setting-card.active-maintenance {
        border: 2px solid #f59e0b !important;
    }
    .setting-card.active-permission {
        border-color: #10b981 !important;
    }
    .setting-card-icon {
        width: 40px;
        height: 40px;
        border-radius: 12px;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        flex-shrink: 0;
        font-size: 0.95rem;
        font-weight: 700;
    }
    .setting-card-title {
        font-size: 0.95rem;
        font-weight: 600;
        line-height: 1.4;
        color: #0f172a;
    }
    .setting-meta {
        font-size: 0.75rem;
        line-height: 1.4;
        color: #475569;
    }
    .setting-body-text {
        font-size: 0.875rem;
        line-height: 1.5;
        color: #475569;
    }
    .setting-param-box {
        background-color: #f8fafc;
        border: 1px solid #e2e8f0;
        border-radius: 12px;
        padding: 12px 16px;
        transition: opacity 0.2s ease;
    }
    .setting-param-group {
        width: 136px;
    }
    .setting-card .form-control:focus,
    .setting-card .form-select:focus,
    .setting-card .form-check-input:focus {
        border-color: #0d6efd;
        box-shadow: 0 0 0 3px rgba(13, 110, 253, 0.15);
    }
    .setting-switch-wrap {
        min-height: 36px;
        display: inline-flex;
        align-items: center;
    }
    .setting-switch-wrap .form-check-input {
        cursor: pointer;
        width: 44px;
        height: 24px;
        margin-top: 0;
    }
    .year-pill-label {
        min-height: 36px;
        padding: 8px 16px;
        font-size: 0.875rem;
    }
    .settings-select-group {
        width: auto;
    }
    .settings-select-group > .form-select {
        width: auto;
        flex: 0 0 auto;
        min-height: 36px;
        padding-right: 36px;
        font-size: 0.875rem;
    }
    .settings-select-group > .input-group-text {
        min-height: 36px;
        font-size: 0.75rem;
    }
    .settings-link-action {
        min-height: 32px;
        padding: 4px 12px;
        font-size: 0.75rem;
    }
    @media (max-width: 767.98px) {
        .form-control,
        .form-select {
            font-size: var(--bs-body-font-size, 1rem) !important;
        }
        .setting-switch-wrap,
        .year-pill-label,
        .settings-select-group > .form-select,
        .settings-select-group > .input-group-text,
        .setting-param-group > .form-control,
        .setting-param-group > .input-group-text,
        .settings-link-action,
        .setting-action-btn {
            min-height: 44px;
        }
    }
    @media (max-width: 575.98px) {
        .settings-select-group {
            width: 100%;
        }
        .settings-select-group > .form-select {
            flex: 1 1 auto;
            width: 1%;
        }
        .setting-action-btn {
            width: 100%;
            justify-content: center;
        }
    }
    @media (prefers-reduced-motion: reduce) {
        .setting-card,
        .setting-param-box,
        .btn-tactile {
            transition: none !important;
            transform: none !important;
            animation: none !important;
        }
    }
</style>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<div class="container-fluid px-2 px-md-3">
    <!-- PAGE HEADER -->
    <div class="d-flex justify-content-between flex-wrap align-items-center pt-2 pb-3 mb-3 border-bottom gap-2">
        <div>
            <h1 class="h3 mb-1 fw-bold text-dark">Pengaturan Sistem</h1>
            <p class="setting-body-text mb-0">Kelola batas waktu pelaporan, izin perubahan laporan harian, pemeliharaan, dan retensi data.</p>
        </div>
        <div>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle rounded-pill px-3 py-1 fw-semibold">
                Khusus Administrator
            </span>
        </div>
    </div>

    <?php if (session()->getFlashdata('success')) : ?>
        <div class="alert alert-success alert-dismissible fade show shadow-sm py-2 px-3 small mb-3 rounded-3" role="alert">
            <?= esc(session()->getFlashdata('success')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <?php if (session()->getFlashdata('error')) : ?>
        <div class="alert alert-danger alert-dismissible fade show shadow-sm py-2 px-3 small mb-3 rounded-3" role="alert">
            <?= esc(session()->getFlashdata('error')) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
        </div>
    <?php endif; ?>

    <!-- PANDUAN RINGKAS SISTEM -->
    <div class="alert alert-info border border-info-subtle bg-info-subtle text-info-emphasis mb-3 shadow-sm py-3 px-3 rounded-4" role="note">
        <div class="setting-body-text text-info-emphasis">
            <strong>Panduan Saklar:</strong> Kartu <strong>1–4</strong> mengatur batas waktu pengisian dan penilaian (<strong>ON</strong> = dibatasi tanggal/hari, <strong>OFF</strong> = bebas). Kartu <strong>5</strong> mengatur izin ubah laporan harian yang sudah dikirim. Klik <strong>Simpan Pengaturan</strong> setelah selesai mengubah.
        </div>
    </div>

    <form action="<?= site_url('settings/store') ?>" method="POST" id="formSettings" autocomplete="off">
        <?= csrf_field() ?>

        <div class="row g-3 g-md-4 mb-4">
            <!-- 0. MODE PEMELIHARAAN SISTEM -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden setting-card <?= $isMaintenanceActive ? 'active-maintenance' : '' ?>" id="cardMaintenance">
                    <div class="card-header <?= $isMaintenanceActive ? 'bg-warning-subtle text-dark' : 'bg-light-subtle' ?> py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon <?= $isMaintenanceActive ? 'bg-warning text-dark border border-warning-subtle' : 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' ?>" id="iconMaintenance" aria-hidden="true">
                                <i class="bi bi-tools" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2 class="setting-card-title mb-0">Mode Pemeliharaan Sistem</h2>
                                <span class="setting-meta d-block">Batasi akses pengguna sementara selama pembaruan sistem berlangsung</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="enable_maintenance_mode" value="1" id="switchMaintenance" aria-label="Saklar mode pemeliharaan sistem" <?= $isMaintenanceActive ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="row g-3 align-items-center">
                            <div class="col-12 col-md-7">
                                <div class="d-flex align-items-center flex-wrap gap-2 mb-2">
                                    <span class="badge <?= $isMaintenanceActive ? 'bg-warning text-dark border border-warning-subtle' : 'bg-success-subtle text-success-emphasis border border-success-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgeMaintenance" role="status">
                                        <?= $isMaintenanceActive ? 'Mode Pemeliharaan Aktif' : 'Sistem Aktif Normal' ?>
                                    </span>
                                    <span class="setting-meta">
                                        Administrator tetap dapat masuk dan mengelola sistem.
                                    </span>
                                </div>
                                <p class="setting-body-text mb-0">
                                    Saat saklar aktif, seluruh pengguna selain Administrator diarahkan ke halaman pemberitahuan pemeliharaan sementara.
                                </p>
                            </div>
                            <div class="col-12 col-md-5">
                                <div class="setting-param-box">
                                    <div class="d-flex align-items-center justify-content-between gap-2 mb-2">
                                        <label class="form-label fw-semibold text-dark small mb-0" for="input_maintenance_message">Pesan untuk Pengguna</label>
                                        <span class="setting-meta">Opsional</span>
                                    </div>
                                    <textarea name="settings[maintenance_message]" id="input_maintenance_message" rows="2" class="form-control form-control-sm setting-body-text" placeholder="Layanan sedang diperbarui sementara..." style="resize: none;"><?= esc($maintenanceMessage) ?></textarea>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 1. TARGET BULANAN -->
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden setting-card <?= $isTargetDeadlineActive ? 'active-deadline' : '' ?>" id="cardTarget">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular" aria-hidden="true">1</span>
                            <div>
                                <h2 class="setting-card-title mb-0">Target Kinerja Bulanan</h2>
                                <span class="setting-meta d-block">Batas waktu penyusunan RHK bulanan</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input toggle-deadline" type="checkbox" role="switch" name="enable_target_deadline" value="1" id="switchTarget" data-target="cardTarget" data-status="badgeTarget" data-input="input_batas_target" data-active-label="Batas Waktu Aktif" aria-label="Saklar batas waktu target bulanan" <?= $isTargetDeadlineActive ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="badge <?= $isTargetDeadlineActive ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-success-subtle text-success-emphasis border border-success-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgeTarget" role="status">
                                    <?= $isTargetDeadlineActive ? 'Batas Waktu Aktif' : 'Mode Bebas' ?>
                                </span>
                                <span class="setting-meta">Menu: Target Kinerja Bulanan</span>
                            </div>
                            <p class="setting-body-text mb-3">
                                Batas tanggal di bulan berjalan bagi pegawai untuk menyusun dan mengajukan target RHK bulanan kepada atasan langsung.
                            </p>
                        </div>

                        <div class="setting-param-box <?= !$isTargetDeadlineActive ? 'opacity-50' : '' ?>">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-0" for="input_batas_target">Tanggal Maksimal</label>
                                    <span class="setting-meta d-block">Setiap bulan berjalan</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group input-group-sm shadow-sm setting-param-group">
                                        <span class="input-group-text bg-white ecc-text-secondary fw-semibold">Tgl</span>
                                        <input type="number" min="1" max="31" name="settings[batas_input_target]" id="input_batas_target" class="form-control text-center fw-bold text-primary num-tabular" value="<?= esc($settingsMap['batas_input_target']['setting_value'] ?? '5') ?>" required>
                                    </div>
                                    <span class="setting-meta fw-medium">tiap bulan</span>
                                </div>
                            </div>
                            <div class="setting-meta mt-2 pt-2 border-top num-tabular">
                                Standar bawaan: Tanggal 5 setiap bulan berjalan.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 2. KUNCI PENGISIAN BULAN LALU -->
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden setting-card <?= $isMonthlyLogDeadlineActive ? 'active-deadline' : '' ?>" id="cardMonthlyLog">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular" aria-hidden="true">2</span>
                            <div>
                                <h2 class="setting-card-title mb-0">Kunci Laporan Bulan Lalu</h2>
                                <span class="setting-meta d-block">Batas pengisian laporan akhir bulan</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input toggle-deadline" type="checkbox" role="switch" name="enable_monthly_log_deadline" value="1" id="switchMonthlyLog" data-target="cardMonthlyLog" data-status="badgeMonthlyLog" data-input="input_toleransi_bulan_lalu" data-active-label="Kunci Aktif" aria-label="Saklar kunci laporan bulan lalu" <?= $isMonthlyLogDeadlineActive ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="badge <?= $isMonthlyLogDeadlineActive ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-success-subtle text-success-emphasis border border-success-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgeMonthlyLog" role="status">
                                    <?= $isMonthlyLogDeadlineActive ? 'Kunci Aktif' : 'Mode Bebas' ?>
                                </span>
                                <span class="setting-meta">Menu: Lapor Kegiatan Harian</span>
                            </div>
                            <p class="setting-body-text mb-3">
                                Seluruh tanggal di bulan berjalan bebas diisi kapan saja. Memasuki bulan berikutnya, pengisian bulan lalu otomatis terkunci sesuai hari tambahan.
                            </p>
                        </div>

                        <div class="setting-param-box <?= !$isMonthlyLogDeadlineActive ? 'opacity-50' : '' ?>">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-0" for="input_toleransi_bulan_lalu">Hari Tambahan</label>
                                    <span class="setting-meta d-block">Setelah tanggal akhir bulan</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group input-group-sm shadow-sm setting-param-group">
                                        <span class="input-group-text bg-white ecc-text-secondary fw-semibold">+</span>
                                        <input type="number" min="0" max="30" name="settings[toleransi_hari_bulan_lalu]" id="input_toleransi_bulan_lalu" class="form-control text-center fw-bold text-primary num-tabular" value="<?= esc($settingsMap['toleransi_hari_bulan_lalu']['setting_value'] ?? '0') ?>" required>
                                    </div>
                                    <span class="setting-meta fw-medium">hari</span>
                                </div>
                            </div>
                            <div class="setting-meta mt-2 pt-2 border-top num-tabular">
                                Nilai 0 berarti terkunci tepat tanggal 1 bulan berikutnya pukul 00:00.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. TOLERANSI HARIAN PELAPORAN -->
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden setting-card <?= $isLogDeadlineActive ? 'active-deadline' : '' ?>" id="cardLog">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular" aria-hidden="true">3</span>
                            <div>
                                <h2 class="setting-card-title mb-0">Toleransi Harian Pelaporan</h2>
                                <span class="setting-meta d-block">Batas hari pengisian per tanggal kegiatan</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input toggle-deadline" type="checkbox" role="switch" name="enable_log_deadline" value="1" id="switchLog" data-target="cardLog" data-status="badgeLog" data-input="input_batas_log" data-active-label="Batas Harian Aktif" aria-label="Saklar batas waktu log harian" <?= $isLogDeadlineActive ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="badge <?= $isLogDeadlineActive ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-success-subtle text-success-emphasis border border-success-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgeLog" role="status">
                                    <?= $isLogDeadlineActive ? 'Batas Harian Aktif' : 'Mode Bebas' ?>
                                </span>
                                <span class="setting-meta">Menu: Lapor Kegiatan Harian</span>
                            </div>
                            <p class="setting-body-text mb-3">
                                Membatasi pengisian laporan harian maksimal sejumlah hari setelah tanggal kegiatan berlangsung.
                            </p>
                        </div>

                        <div class="setting-param-box <?= !$isLogDeadlineActive ? 'opacity-50' : '' ?>">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-0" for="input_batas_log">Batas Hari Pelaporan</label>
                                    <span class="setting-meta d-block">Setelah tanggal kegiatan</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group input-group-sm shadow-sm setting-param-group">
                                        <span class="input-group-text bg-white ecc-text-secondary fw-semibold">Maks</span>
                                        <input type="number" min="1" max="60" name="settings[batas_input_log]" id="input_batas_log" class="form-control text-center fw-bold text-primary num-tabular" value="<?= esc($settingsMap['batas_input_log']['setting_value'] ?? '3') ?>" required>
                                    </div>
                                    <span class="setting-meta fw-medium">hari</span>
                                </div>
                            </div>
                            <div class="setting-meta mt-2 pt-2 border-top num-tabular">
                                Standar bawaan: Maksimal 3 hari setelah tanggal kegiatan.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 4. PENILAIAN KINERJA STAF -->
            <div class="col-12 col-lg-6">
                <div class="card border-0 shadow-sm h-100 rounded-4 overflow-hidden setting-card <?= $isPenilaianDeadlineActive ? 'active-deadline' : '' ?>" id="cardPenilaian">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular" aria-hidden="true">4</span>
                            <div>
                                <h2 class="setting-card-title mb-0">Penilaian Kinerja Staf</h2>
                                <span class="setting-meta d-block">Batas waktu penilaian oleh atasan langsung</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input toggle-deadline" type="checkbox" role="switch" name="enable_penilaian_deadline" value="1" id="switchPenilaian" data-target="cardPenilaian" data-status="badgePenilaian" data-input="input_batas_penilaian" data-active-label="Batas Waktu Aktif" aria-label="Saklar batas waktu penilaian atasan" <?= $isPenilaianDeadlineActive ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4 d-flex flex-column justify-content-between">
                        <div>
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                                <span class="badge <?= $isPenilaianDeadlineActive ? 'bg-danger-subtle text-danger-emphasis border border-danger-subtle' : 'bg-success-subtle text-success-emphasis border border-success-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgePenilaian" role="status">
                                    <?= $isPenilaianDeadlineActive ? 'Batas Waktu Aktif' : 'Mode Bebas' ?>
                                </span>
                                <span class="setting-meta">Menu: Penilaian Staf</span>
                            </div>
                            <p class="setting-body-text mb-3">
                                Batas tanggal di bulan berikutnya bagi atasan langsung untuk memberikan nilai capaian kinerja staf.
                            </p>
                        </div>

                        <div class="setting-param-box <?= !$isPenilaianDeadlineActive ? 'opacity-50' : '' ?>">
                            <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                <div>
                                    <label class="form-label fw-semibold text-dark small mb-0" for="input_batas_penilaian">Tanggal Maksimal</label>
                                    <span class="setting-meta d-block">Di bulan berikutnya</span>
                                </div>
                                <div class="d-flex align-items-center gap-2">
                                    <div class="input-group input-group-sm shadow-sm setting-param-group">
                                        <span class="input-group-text bg-white ecc-text-secondary fw-semibold">Tgl</span>
                                        <input type="number" min="1" max="31" name="settings[batas_penilaian_kinerja]" id="input_batas_penilaian" class="form-control text-center fw-bold text-primary num-tabular" value="<?= esc($settingsMap['batas_penilaian_kinerja']['setting_value'] ?? '10') ?>" required>
                                    </div>
                                    <span class="setting-meta fw-medium">bulan depan</span>
                                </div>
                            </div>
                            <div class="setting-meta mt-2 pt-2 border-top num-tabular">
                                Standar bawaan: Tanggal 10 di bulan berikutnya.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- 5. IZIN UBAH LAPORAN HARIAN TERKIRIM -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden setting-card <?= !empty($isEditSubmittedLogActive) ? 'active-permission' : '' ?>" id="cardEditSubmittedLog">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular" aria-hidden="true">5</span>
                            <div>
                                <h2 class="setting-card-title mb-0">Izin Ubah Laporan Harian Terkirim</h2>
                                <span class="setting-meta d-block">Izinkan semua pegawai mengubah laporan harian setelah dikirim ke atasan langsung masing-masing</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="enable_edit_submitted_log" value="1" id="switchEditSubmittedLog" aria-label="Saklar izin ubah laporan harian terkirim" <?= !empty($isEditSubmittedLogActive) ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-2">
                            <span class="badge <?= !empty($isEditSubmittedLogActive) ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgeEditSubmittedLog" role="status">
                                <?= !empty($isEditSubmittedLogActive) ? 'Aktif (ON) — Pegawai Dapat Ubah' : 'Nonaktif (OFF) — Terkunci Setelah Kirim' ?>
                            </span>
                            <span class="setting-meta">Menu: Lapor Kegiatan Harian</span>
                        </div>
                        <p class="setting-body-text mb-2">
                            Jika <strong>Aktif (ON)</strong>, semua pegawai dapat mengubah, menambah, atau menghapus laporan hariannya meskipun sudah dikirim ke atasan langsung masing-masing. Jika <strong>Nonaktif (OFF)</strong>, laporan harian yang sudah dikirim otomatis terkunci hingga dibuka izin revisi oleh atasan.
                        </p>
                        <div class="setting-meta mt-2 pt-2 border-top">
                            Batas waktu pelaporan (Kunci Laporan Bulan Lalu dan Toleransi Harian) tetap berlaku sesuai pengaturan di atas.
                        </div>
                    </div>
                </div>
            </div>

            <!-- 6. TAMPILAN KALENDER HEATMAP & LAPORAN HARIAN BERBASIS TAHUN -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden setting-card" id="cardHeatmapSettings">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" aria-hidden="true">
                                <i class="bi bi-calendar-x" aria-hidden="true"></i>
                            </span>
                            <div>
                                <h2 class="setting-card-title mb-0">Tampilan Kalender Heatmap &amp; Laporan Harian</h2>
                                <span class="setting-meta d-block">Sembunyikan kalender heatmap dan tampilkan tabel laporan harian pada tahun tertentu</span>
                            </div>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <p class="setting-body-text mb-3">
                            Pilih tahun di bawah ini jika ingin <strong>menyembunyikan kalender heatmap</strong> pada menu Rekap &amp; Penilaian Kinerja untuk seluruh pengguna. Pada tahun yang dipilih, tampilan otomatis digantikan dengan <strong>tabel laporan kegiatan harian</strong>.
                        </p>
                        <div class="d-flex flex-wrap gap-2 align-items-center mb-2">
                            <?php foreach ($availableYears as $yearOpt): ?>
                                <?php $isChecked = in_array((string)$yearOpt, $hiddenHeatmapYears, true); ?>
                                <div>
                                    <input type="checkbox" class="btn-check input-heatmap-year" name="hide_heatmap_years[]" id="year_<?= $yearOpt ?>" value="<?= $yearOpt ?>" <?= $isChecked ? 'checked' : '' ?> autocomplete="off">
                                    <label class="btn btn-outline-primary rounded-pill fw-semibold d-inline-flex align-items-center gap-2 year-pill-label num-tabular" for="year_<?= $yearOpt ?>">
                                        <i class="bi <?= $isChecked ? 'bi-check-circle-fill' : 'bi-calendar' ?>" aria-hidden="true"></i>
                                        <span><?= $yearOpt ?></span>
                                    </label>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <div class="setting-meta mt-2 pt-2 border-top">
                            Klik angka tahun untuk memilih atau membatalkan pilihan. Jika tidak ada tahun yang dipilih, kalender heatmap tetap tampil di semua tahun.
                        </div>
                    </div>
                </div>
            </div>

            <!-- 7. PENILAIAN TUGAS TAMBAHAN REMUNERASI BLU (SK DIREKTUR 2026) -->
            <div class="col-12">
                <div class="card border-0 shadow-sm rounded-4 overflow-hidden setting-card <?= !empty($isRemunTtEnabled) ? 'active-permission' : '' ?>" id="cardRemunTugasTambahan">
                    <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center gap-3">
                        <div class="d-flex align-items-center gap-3">
                            <span class="setting-card-icon bg-primary-subtle text-primary-emphasis border border-primary-subtle num-tabular" aria-hidden="true">7</span>
                            <div>
                                <h2 class="setting-card-title mb-0">Tugas Tambahan Remunerasi BLU</h2>
                                <span class="setting-meta d-block">Batas cut-off bulanan, tenggat revisi, dan batas bobot sesuai SK Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026</span>
                            </div>
                        </div>
                        <div class="form-check form-switch setting-switch-wrap m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="remun_tt_enabled" value="1" id="switchRemunTtEnabled" aria-label="Saklar modul tugas tambahan remunerasi BLU" <?= !empty($isRemunTtEnabled) ? 'checked' : '' ?>>
                        </div>
                    </div>
                    <div class="card-body p-3 p-md-4">
                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                            <span class="badge <?= !empty($isRemunTtEnabled) ? 'bg-success-subtle text-success-emphasis border border-success-subtle' : 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' ?> px-3 py-1 rounded-pill fw-semibold" id="badgeRemunTtEnabled" role="status">
                                <?= !empty($isRemunTtEnabled) ? 'Aktif (ON) — Versi Baru Rilis' : 'Nonaktif (OFF) — Mode Lama Aktif' ?>
                            </span>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <?php if (empty($isRemunTtEnabled)): ?>
                                    <button type="button" class="btn btn-sm btn-primary btn-tactile rounded-pill px-3 py-1 fw-semibold shadow-sm d-inline-flex align-items-center gap-1" id="btnLaunchRemunTt">
                                        <i class="bi bi-rocket-takeoff" aria-hidden="true"></i>
                                        <span>Rilis Sekarang (1 Klik)</span>
                                    </button>
                                <?php else: ?>
                                    <span class="setting-meta">Bukti: Tautan Google Drive / URL</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        <?php if (empty($isRemunTtEnabled)): ?>
                            <div class="alert alert-light border small py-2 px-3 mb-3 rounded-3 text-secondary">
                                Saat nonaktif, seluruh pengguna memakai fitur Tugas Tambahan versi lama. Klik <strong>Rilis Sekarang (1 Klik)</strong> untuk membuka versi baru mulai bulan ini.
                            </div>
                        <?php endif; ?>
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunCutoffDay">Tanggal Cut-Off Bulanan</label>
                                <input type="number" min="0" max="15" name="settings[remun_tt_cutoff_day]" id="inputRemunCutoffDay" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_cutoff_day']['setting_value'] ?? '0') ?>">
                                <div class="setting-meta mt-1">0 = akhir bulan berjalan; 1–15 = tanggal di bulan berikutnya.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunCutoffTime">Jam Cut-Off (WIB)</label>
                                <input type="time" name="settings[remun_tt_cutoff_time]" id="inputRemunCutoffTime" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_cutoff_time']['setting_value'] ?? '23:59') ?>">
                                <div class="setting-meta mt-1">Batas jam akhir revisi &amp; persetujuan pada hari cut-off.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunSlaHari">Batas Revisi (Hari Kerja)</label>
                                <input type="number" min="1" max="5" name="settings[remun_tt_sla_hari_kerja]" id="inputRemunSlaHari" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_sla_hari_kerja']['setting_value'] ?? '1') ?>">
                                <div class="setting-meta mt-1">Otomatis melewati Sabtu, Minggu, dan hari libur nasional.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunMaxRevisi">Maksimal Siklus Revisi</label>
                                <input type="number" min="1" max="3" name="settings[remun_tt_max_revisi]" id="inputRemunMaxRevisi" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_max_revisi']['setting_value'] ?? '1') ?>">
                                <div class="setting-meta mt-1">Kesempatan unggah ulang bukti per dokumen.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunMaxItem">Maks. Bobot per Dokumen (%)</label>
                                <input type="text" inputmode="decimal" name="settings[remun_tt_max_bobot_item]" id="inputRemunMaxItem" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_max_bobot_item']['setting_value'] ?? '1.50') ?>">
                                <div class="setting-meta mt-1">Standar SK Direktur: 1,50% per dokumen.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunMaxBulan">Plafon Total Bulanan (%)</label>
                                <input type="text" inputmode="decimal" name="settings[remun_tt_max_bobot_bulanan]" id="inputRemunMaxBulan" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_max_bobot_bulanan']['setting_value'] ?? '0') ?>">
                                <div class="setting-meta mt-1">Isi 0 jika tanpa batas akumulasi bulanan.</div>
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label fw-semibold text-dark small mb-1" for="inputRemunEffectiveYm">Mulai Berlaku Periode</label>
                                <input type="month" name="settings[remun_tt_effective_ym]" id="inputRemunEffectiveYm" class="form-control form-control-sm num-tabular" value="<?= esc($settingsMap['remun_tt_effective_ym']['setting_value'] ?? date('Y-m')) ?>">
                                <div class="setting-meta mt-1">Sejak bulan ini: RHK maks 100% + bonus bobot Tugas Tambahan. Bulan sebelumnya tetap aman.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <!-- BOTTOM ACTION BAR -->
        <div class="card border-0 shadow-sm rounded-4 mb-4 setting-card">
            <div class="card-body p-3 p-md-4 d-flex flex-column flex-sm-row justify-content-between align-items-center gap-3">
                <div class="setting-body-text">
                    Perubahan saklar dan angka batas waktu langsung berlaku serta dicatat ke dalam log aktivitas.
                </div>
                <button type="submit" class="btn btn-primary btn-tactile rounded-pill px-4 py-2 fw-bold shadow-sm d-inline-flex align-items-center gap-2 flex-shrink-0 setting-action-btn" id="btnSubmitSettings">
                    <i class="bi bi-check-circle-fill" aria-hidden="true"></i>
                    <span>Simpan Pengaturan</span>
                </button>
            </div>
        </div>
    </form>

    <!-- Form tersembunyi untuk Rilis 1-Klik Tugas Tambahan Remunerasi -->
    <form id="formLaunchRemunTt" action="<?= site_url('settings/launch-remun-tt') ?>" method="post" class="d-none">
        <?= csrf_field() ?>
        <input type="hidden" name="effective_ym" id="launchEffectiveYm" value="">
        <input type="hidden" name="settings[remun_tt_cutoff_day]" id="launchCutoffDay" value="">
        <input type="hidden" name="settings[remun_tt_cutoff_time]" id="launchCutoffTime" value="">
        <input type="hidden" name="settings[remun_tt_sla_hari_kerja]" id="launchSlaHari" value="">
        <input type="hidden" name="settings[remun_tt_max_revisi]" id="launchMaxRevisi" value="">
        <input type="hidden" name="settings[remun_tt_max_bobot_item]" id="launchMaxItem" value="">
        <input type="hidden" name="settings[remun_tt_max_bobot_bulanan]" id="launchMaxBulan" value="">
    </form>

    <!-- UTILITAS CADANGAN DATA SISTEM -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 setting-card" id="cardBackupDatabase">
        <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="setting-card-icon bg-primary text-white shadow-sm" aria-hidden="true">
                    <i class="bi bi-database-down" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="setting-card-title mb-0">Cadangan Data Sistem</h2>
                    <span class="setting-meta d-block">Unduh salinan data sistem untuk pemulihan sewaktu-waktu</span>
                </div>
            </div>
            <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle rounded-pill px-3 py-1 fw-semibold">
                Berkas Cadangan (.sql)
            </span>
        </div>
        <div class="card-body p-3 p-md-4">
            <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                <div class="flex-grow-1">
                    <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                        <span class="badge bg-light text-dark border px-3 py-1 rounded-pill">
                            Nama Data: <strong><?= esc($databaseName ?? 'ekinerja_kinerja') ?></strong>
                        </span>
                        <span class="badge bg-light text-dark border px-3 py-1 rounded-pill num-tabular">
                            Total: <strong><?= esc($totalTables ?? 25) ?> Tabel</strong>
                        </span>
                    </div>
                    <p class="setting-body-text mb-0">
                        Unduh salinan struktur dan seluruh data sistem ke dalam satu berkas cadangan yang siap dipulihkan kapan saja.
                    </p>
                </div>
                <div class="flex-shrink-0 align-self-stretch align-self-lg-auto d-flex justify-content-end">
                    <button type="button" class="btn btn-primary btn-tactile rounded-pill px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2 setting-action-btn" id="btnBackupDb">
                        <i class="bi bi-download" aria-hidden="true"></i>
                        <span>Unduh Cadangan (.sql)</span>
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- PEMBERSIHAN & RETENSI LOG SISTEM -->
    <div class="card border-0 shadow-sm rounded-4 overflow-hidden mb-4 setting-card" id="cardHousekeeping">
        <div class="card-header bg-light-subtle py-3 px-3 px-md-4 border-bottom d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div class="d-flex align-items-center gap-3">
                <span class="setting-card-icon bg-danger-subtle text-danger-emphasis border border-danger-subtle" aria-hidden="true">
                    <i class="bi bi-trash3" aria-hidden="true"></i>
                </span>
                <div>
                    <h2 class="setting-card-title mb-0">Pembersihan &amp; Retensi Log Sistem</h2>
                    <span class="setting-meta d-block">Bersihkan catatan log lama agar ruang penyimpanan tetap lega</span>
                </div>
            </div>
            <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-3 py-1 fw-semibold">
                Tindakan Terkendali
            </span>
        </div>
        <div class="card-body p-3 p-md-4">
            <form action="<?= site_url('settings/purge-logs') ?>" method="POST" id="formPurgeLogs">
                <?= csrf_field() ?>
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                            <span class="badge bg-light text-dark border px-3 py-1 rounded-pill num-tabular">
                                Audit Log: <strong><?= number_format($totalAuditLogs ?? 0, 0, ',', '.') ?> Catatan</strong>
                            </span>
                            <span class="badge bg-light text-dark border px-3 py-1 rounded-pill num-tabular">
                                Notifikasi: <strong><?= number_format($totalNotifications ?? 0, 0, ',', '.') ?> Catatan</strong>
                            </span>
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill">
                                Data Aktif Terjaga
                            </span>
                        </div>
                        <p class="setting-body-text mb-3">
                            Pilih batas usia penyimpanan dan sasaran log yang ingin dibersihkan. Catatan yang lebih baru dari batas usia tersebut tetap tersimpan aman.
                        </p>
                        <div class="d-flex flex-wrap align-items-center gap-2">
                            <div class="input-group input-group-sm shadow-sm settings-select-group">
                                <label class="input-group-text bg-white ecc-text-secondary fw-semibold" for="retention_months">Hapus Lebih Dari</label>
                                <select name="retention_months" id="retention_months" class="form-select fw-semibold text-dark num-tabular">
                                    <option value="12" selected>12 Bulan (1 Tahun)</option>
                                    <option value="6">6 Bulan</option>
                                    <option value="3">3 Bulan</option>
                                </select>
                            </div>
                            <div class="input-group input-group-sm shadow-sm settings-select-group">
                                <label class="input-group-text bg-white ecc-text-secondary fw-semibold" for="target_table">Sasaran</label>
                                <select name="target_table" id="target_table" class="form-select fw-semibold text-dark">
                                    <option value="all" selected>Semua (Audit &amp; Notifikasi)</option>
                                    <option value="audit_logs">Audit Log Saja</option>
                                    <option value="notifications">Notifikasi Saja</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    <div class="flex-shrink-0 align-self-stretch align-self-lg-auto d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-danger btn-tactile rounded-pill px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2 setting-action-btn" id="btnPurgeLogs">
                            <i class="bi bi-trash3" aria-hidden="true"></i>
                            <span>Bersihkan Log Lama</span>
                        </button>
                    </div>
                </div>
            </form>

            <hr class="my-4">

            <form action="<?= site_url('settings/purge-app-logs') ?>" method="POST" id="formPurgeAppLogs">
                <?= csrf_field() ?>
                <div class="d-flex flex-column flex-lg-row justify-content-between align-items-start align-items-lg-center gap-3">
                    <div class="flex-grow-1">
                        <div class="d-flex align-items-center gap-2 mb-2 flex-wrap">
                            <span class="badge bg-light text-dark border px-3 py-1 rounded-pill num-tabular">
                                Berkas Log Harian: <strong><?= number_format((int) ($appLogStats['file_count'] ?? 0), 0, ',', '.') ?> Berkas</strong>
                            </span>
                            <span class="badge bg-light text-dark border px-3 py-1 rounded-pill num-tabular">
                                Total Ukuran: <strong><?= number_format((float) ($appLogStats['total_mb'] ?? 0), 2, ',', '.') ?> MB</strong>
                            </span>
                            <a href="<?= site_url('admin/audit-logs/app-errors') ?>" class="btn btn-light text-primary-emphasis border rounded-pill fw-semibold d-inline-flex align-items-center settings-link-action btn-tactile">
                                Lihat Log Gangguan
                            </a>
                        </div>
                        <p class="setting-body-text mb-3">
                            Hapus berkas catatan harian aplikasi yang sudah lama untuk menjaga ruang penyimpanan tetap lega.
                        </p>
                        <div class="input-group input-group-sm shadow-sm settings-select-group">
                            <label class="input-group-text bg-white ecc-text-secondary fw-semibold" for="retention_days">Hapus Lebih Dari</label>
                            <select name="retention_days" id="retention_days" class="form-select fw-semibold text-dark num-tabular">
                                <option value="30" selected>30 Hari</option>
                                <option value="14">14 Hari</option>
                                <option value="7">7 Hari</option>
                                <option value="90">90 Hari</option>
                            </select>
                        </div>
                    </div>
                    <div class="flex-shrink-0 align-self-stretch align-self-lg-auto d-flex justify-content-end">
                        <button type="button" class="btn btn-outline-danger btn-tactile rounded-pill px-4 py-2 fw-semibold shadow-sm d-inline-flex align-items-center gap-2 setting-action-btn" id="btnPurgeAppLogs">
                            <i class="bi bi-file-earmark-minus" aria-hidden="true"></i>
                            <span>Bersihkan Berkas Log</span>
                        </button>
                    </div>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
    function updateSingleCardUI(switchEl) {
        const isChecked = switchEl.checked;
        const targetCard = document.getElementById(switchEl.dataset.target);
        const statusBadge = document.getElementById(switchEl.dataset.status);
        const inputEl = document.getElementById(switchEl.dataset.input);
        const paramBox = inputEl ? inputEl.closest('.setting-param-box') : null;
        const activeLabel = switchEl.dataset.activeLabel || 'Batas Waktu Aktif';

        if (isChecked) {
            if (statusBadge) {
                statusBadge.className = 'badge bg-danger-subtle text-danger-emphasis border border-danger-subtle px-3 py-1 rounded-pill fw-semibold';
                statusBadge.textContent = activeLabel;
            }
            if (targetCard) {
                targetCard.classList.add('active-deadline');
            }
            if (inputEl) {
                inputEl.disabled = false;
            }
            if (paramBox) {
                paramBox.classList.remove('opacity-50');
                paramBox.style.pointerEvents = '';
            }
        } else {
            if (statusBadge) {
                statusBadge.className = 'badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold';
                statusBadge.textContent = 'Mode Bebas';
            }
            if (targetCard) {
                targetCard.classList.remove('active-deadline');
            }
            if (inputEl) {
                inputEl.disabled = true;
            }
            if (paramBox) {
                paramBox.classList.add('opacity-50');
                paramBox.style.pointerEvents = 'none';
            }
        }
    }

    const switchMaint = document.getElementById('switchMaintenance');
    const badgeMaint  = document.getElementById('badgeMaintenance');
    const cardMaint   = document.getElementById('cardMaintenance');
    const iconMaint   = document.getElementById('iconMaintenance');

    if (switchMaint && badgeMaint) {
        switchMaint.addEventListener('change', function() {
            const headerEl = cardMaint ? cardMaint.querySelector('.card-header') : null;
            if (this.checked) {
                badgeMaint.className = 'badge bg-warning text-dark border border-warning-subtle px-3 py-1 rounded-pill fw-semibold';
                badgeMaint.textContent = 'Mode Pemeliharaan Aktif';
                if (cardMaint) {
                    cardMaint.classList.add('active-maintenance');
                }
                if (headerEl) {
                    headerEl.classList.remove('bg-light-subtle');
                    headerEl.classList.add('bg-warning-subtle', 'text-dark');
                }
                if (iconMaint) {
                    iconMaint.className = 'setting-card-icon bg-warning text-dark border border-warning-subtle';
                }
            } else {
                badgeMaint.className = 'badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold';
                badgeMaint.textContent = 'Sistem Aktif Normal';
                if (cardMaint) {
                    cardMaint.classList.remove('active-maintenance');
                }
                if (headerEl) {
                    headerEl.classList.remove('bg-warning-subtle', 'text-dark');
                    headerEl.classList.add('bg-light-subtle');
                }
                if (iconMaint) {
                    iconMaint.className = 'setting-card-icon bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle';
                }
            }
        });
    }

    const switchEditSubmitted = document.getElementById('switchEditSubmittedLog');
    const badgeEditSubmitted  = document.getElementById('badgeEditSubmittedLog');
    const cardEditSubmitted   = document.getElementById('cardEditSubmittedLog');

    if (switchEditSubmitted && badgeEditSubmitted) {
        switchEditSubmitted.addEventListener('change', function() {
            if (this.checked) {
                badgeEditSubmitted.className = 'badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold';
                badgeEditSubmitted.textContent = 'Aktif (ON) — Pegawai Dapat Ubah';
                if (cardEditSubmitted) {
                    cardEditSubmitted.classList.add('active-permission');
                }
            } else {
                badgeEditSubmitted.className = 'badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle px-3 py-1 rounded-pill fw-semibold';
                badgeEditSubmitted.textContent = 'Nonaktif (OFF) — Terkunci Setelah Kirim';
                if (cardEditSubmitted) {
                    cardEditSubmitted.classList.remove('active-permission');
                }
            }
        });
    }

    const switchRemunTt = document.getElementById('switchRemunTtEnabled');
    const badgeRemunTt  = document.getElementById('badgeRemunTtEnabled');
    const cardRemunTt   = document.getElementById('cardRemunTugasTambahan');

    if (switchRemunTt && badgeRemunTt) {
        switchRemunTt.addEventListener('change', function() {
            if (this.checked) {
                badgeRemunTt.className = 'badge bg-success-subtle text-success-emphasis border border-success-subtle px-3 py-1 rounded-pill fw-semibold';
                badgeRemunTt.textContent = 'Aktif (ON) — Versi Baru Rilis';
                if (cardRemunTt) {
                    cardRemunTt.classList.add('active-permission');
                }
            } else {
                badgeRemunTt.className = 'badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle px-3 py-1 rounded-pill fw-semibold';
                badgeRemunTt.textContent = 'Nonaktif (OFF) — Mode Lama Aktif';
                if (cardRemunTt) {
                    cardRemunTt.classList.remove('active-permission');
                }
            }
        });
    }

    const btnLaunchRemunTt = document.getElementById('btnLaunchRemunTt');
    const formLaunchRemunTt = document.getElementById('formLaunchRemunTt');
    if (btnLaunchRemunTt && formLaunchRemunTt) {
        btnLaunchRemunTt.addEventListener('click', function() {
            const currentYm = <?= json_encode(date('Y-m')) ?>;
            const inputYmEl = document.getElementById('inputRemunEffectiveYm');
            const rawYm = inputYmEl ? String(inputYmEl.value || '').trim() : '';
            const targetYm = (/^20\d{2}-(0[1-9]|1[0-2])$/.test(rawYm) && rawYm >= currentYm) ? rawYm : currentYm;

            function submitLaunch() {
                document.getElementById('launchEffectiveYm').value = targetYm;
                document.getElementById('launchCutoffDay').value = document.getElementById('inputRemunCutoffDay')?.value ?? '0';
                document.getElementById('launchCutoffTime').value = document.getElementById('inputRemunCutoffTime')?.value ?? '23:59';
                document.getElementById('launchSlaHari').value = document.getElementById('inputRemunSlaHari')?.value ?? '1';
                document.getElementById('launchMaxRevisi').value = document.getElementById('inputRemunMaxRevisi')?.value ?? '1';
                document.getElementById('launchMaxItem').value = document.getElementById('inputRemunMaxItem')?.value ?? '1.50';
                document.getElementById('launchMaxBulan').value = document.getElementById('inputRemunMaxBulan')?.value ?? '0';
                btnLaunchRemunTt.disabled = true;
                formLaunchRemunTt.submit();
            }

            const msgText = 'Tugas Tambahan Remunerasi akan dibuka untuk seluruh pengguna mulai periode ' + targetYm + '.';
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Rilis Versi Baru?',
                    text: msgText,
                    icon: 'question',
                    showCancelButton: true,
                    reverseButtons: true,
                    confirmButtonText: 'Ya, Rilis Sekarang',
                    cancelButtonText: 'Batal',
                    buttonsStyling: false,
                    customClass: {
                        popup: 'rounded-4 shadow border-0 p-4',
                        title: 'fw-bold text-dark fs-5 mb-2',
                        htmlContainer: 'text-secondary small mb-3',
                        confirmButton: 'btn btn-primary rounded-pill px-4 py-2 fw-semibold ms-2 btn-tactile',
                        cancelButton: 'btn btn-light border rounded-pill px-4 py-2 fw-semibold btn-tactile'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        submitLaunch();
                    }
                });
            } else if (window.confirm(msgText)) {
                submitLaunch();
            }
        });
    }

    document.querySelectorAll('.toggle-deadline').forEach(function(switchEl) {
        updateSingleCardUI(switchEl);
        switchEl.addEventListener('change', function() {
            updateSingleCardUI(this);
        });
    });

    const formSettings = document.getElementById('formSettings');
    if (formSettings) {
        formSettings.addEventListener('submit', function() {
            document.querySelectorAll('.toggle-deadline').forEach(function(switchEl) {
                const inputEl = document.getElementById(switchEl.dataset.input);
                if (inputEl) {
                    inputEl.disabled = false;
                }
            });

            const btn = document.getElementById('btnSubmitSettings');
            if (btn) {
                btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyimpan...</span>';
                btn.disabled = true;
            }
        });
    }

    const btnBackupDb = document.getElementById('btnBackupDb');
    if (btnBackupDb) {
        btnBackupDb.addEventListener('click', function() {
            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Unduh Cadangan?',
                    text: 'Salinan data sistem (.sql) akan diunduh ke perangkat Anda.',
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0d6efd',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Unduh',
                    cancelButtonText: 'Batal',
                    customClass: {
                        popup: 'rounded-4 shadow-sm'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        btnBackupDb.disabled = true;
                        const originalContent = btnBackupDb.innerHTML;
                        btnBackupDb.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Menyiapkan Berkas...</span>';
                        window.location.href = '<?= site_url('settings/backup-db') ?>';
                        setTimeout(function() {
                            btnBackupDb.disabled = false;
                            btnBackupDb.innerHTML = originalContent;
                        }, 4000);
                    }
                });
            } else {
                if (confirm('Unduh Cadangan?\nSalinan data sistem (.sql) akan diunduh ke perangkat Anda.')) {
                    window.location.href = '<?= site_url('settings/backup-db') ?>';
                }
            }
        });
    }

    const btnPurgeLogs = document.getElementById('btnPurgeLogs');
    const formPurgeLogs = document.getElementById('formPurgeLogs');
    if (btnPurgeLogs && formPurgeLogs) {
        btnPurgeLogs.addEventListener('click', function() {
            const monthsSelect = document.getElementById('retention_months');
            const targetSelect = document.getElementById('target_table');
            const monthsText = monthsSelect.options[monthsSelect.selectedIndex].text;
            const targetText = targetSelect.options[targetSelect.selectedIndex].text;

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Bersihkan Log Lama?',
                    text: 'Catatan log (' + targetText + ') yang berusia lebih dari ' + monthsText + ' akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Bersihkan',
                    cancelButtonText: 'Batal',
                    customClass: {
                        popup: 'rounded-4 shadow-sm'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        btnPurgeLogs.disabled = true;
                        btnPurgeLogs.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Membersihkan...</span>';
                        formPurgeLogs.submit();
                    }
                });
            } else {
                if (confirm('Bersihkan Log Lama?\nCatatan log (' + targetText + ') yang berusia lebih dari ' + monthsText + ' akan dihapus.')) {
                    btnPurgeLogs.disabled = true;
                    formPurgeLogs.submit();
                }
            }
        });
    }

    const btnPurgeAppLogs = document.getElementById('btnPurgeAppLogs');
    const formPurgeAppLogs = document.getElementById('formPurgeAppLogs');
    if (btnPurgeAppLogs && formPurgeAppLogs) {
        btnPurgeAppLogs.addEventListener('click', function() {
            const daysSelect = document.getElementById('retention_days');
            const daysText = daysSelect ? daysSelect.options[daysSelect.selectedIndex].text : '30 Hari';

            if (typeof Swal !== 'undefined') {
                Swal.fire({
                    title: 'Bersihkan Berkas Log?',
                    text: 'Berkas log aplikasi yang berusia lebih dari ' + daysText + ' akan dihapus.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#dc2626',
                    cancelButtonColor: '#64748b',
                    confirmButtonText: 'Ya, Bersihkan',
                    cancelButtonText: 'Batal',
                    customClass: {
                        popup: 'rounded-4 shadow-sm'
                    }
                }).then(function(result) {
                    if (result.isConfirmed) {
                        btnPurgeAppLogs.disabled = true;
                        btnPurgeAppLogs.innerHTML = '<span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Membersihkan...</span>';
                        formPurgeAppLogs.submit();
                    }
                });
            } else {
                if (confirm('Bersihkan Berkas Log?\nBerkas log aplikasi yang berusia lebih dari ' + daysText + ' akan dihapus.')) {
                    btnPurgeAppLogs.disabled = true;
                    formPurgeAppLogs.submit();
                }
            }
        });
    }

    document.querySelectorAll('.input-heatmap-year').forEach(function(el) {
        el.addEventListener('change', function() {
            const label = this.nextElementSibling;
            if (label) {
                const icon = label.querySelector('i');
                if (icon) {
                    icon.className = this.checked ? 'bi bi-check-circle-fill' : 'bi bi-calendar';
                }
            }
        });
    });

    window.addEventListener('pageshow', function() {
        const submitBtn = document.getElementById('btnSubmitSettings');
        if (submitBtn) {
            submitBtn.disabled = false;
            submitBtn.innerHTML = '<i class="bi bi-check-circle-fill" aria-hidden="true"></i><span>Simpan Pengaturan</span>';
        }
    });
</script>
<?= $this->endSection() ?>
