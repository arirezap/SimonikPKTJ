<?php
// app/Views/layouts/sidebar.php

$uri = service('uri');
$segment1 = $uri->getSegment(1); // Cth: 'admin', 'user', 'ecc'
$segment2 = $uri->getSegment(2); // Cth: 'dashboard', 'led', 'users'

$current_uri = uri_string();
$role = session()->get('role');

// Helper untuk status aktif submenu
$isMasterDataActive = str_starts_with($current_uri, 'master-data');
$isEccActive = str_starts_with($current_uri, 'ecc');

// Definisi Peran Helper (menggunakan multi-role helper)
$isAdmin = hasRole('admin');
$isTimLeader = hasAnyRole(['manajemen', 'kabag', 'kabag_aak', 'kabag_kuk', 'kanit', 'katim', 'kapokja', 'admin']);
$isDirektur = hasRole('direktur');
$isKepegawaian = hasRole('kepegawaian');
$isSelfServiceAccount = \App\Libraries\Ketarunaan\KetarunaanPolicy::isSelfAccountOnly();
$showRemunTugasTambahanMenu = false;
if (!$isSelfServiceAccount) {
    try {
        $showRemunTugasTambahanMenu = ((new \App\Models\SettingModel())->getValue('remun_tt_enabled', '0') === '1');
    } catch (\Throwable $e) {
        $showRemunTugasTambahanMenu = false;
    }
}
$remunReturnedCount        = 0;
$remunPendingApprovalCount = 0;
$targetPendingStafCount    = 0;
if (!$isSelfServiceAccount) {
    $sidebarUserId = (int) (session()->get('id') ?? session()->get('user_id') ?? 0);
    if ($sidebarUserId > 0) {
        if ($showRemunTugasTambahanMenu) {
            try {
                $remunBadgeData = \Config\Services::tugasTambahanRemunerasi()->getUserActionSummary([
                    'id'   => $sidebarUserId,
                    'role' => (string) ($role ?? ''),
                ]);
                $remunReturnedCount        = (int) ($remunBadgeData['returned_count'] ?? 0);
                $remunPendingApprovalCount = (int) ($remunBadgeData['pending_approvals'] ?? 0);
            } catch (\Throwable $e) {
                $remunReturnedCount        = 0;
                $remunPendingApprovalCount = 0;
            }
        }

        // Hitung jumlah staf langsung yang sudah mengajukan target bulan berjalan namun belum disetujui
        try {
            $sidebarUserModel = new \App\Models\User();
            $stafRows = $sidebarUserModel->getStaf($sidebarUserId, date('Y-m-d'));
            $stafIds  = array_values(array_filter(array_map(static fn (array $s): int => (int) ($s['id'] ?? 0), $stafRows)));
            if (!empty($stafIds)) {
                $rowPendingTarget = \Config\Database::connect()
                    ->table('target_kinerja_bulanan')
                    ->select('COUNT(DISTINCT user_id) AS jml')
                    ->whereIn('user_id', $stafIds)
                    ->where('bulan', (int) date('n'))
                    ->where('tahun', (int) date('Y'))
                    ->where('status', 'terkirim')
                    ->where('status_approval !=', 'disetujui')
                    ->get()
                    ->getRowArray();
                $targetPendingStafCount = (int) ($rowPendingTarget['jml'] ?? 0);
            }
        } catch (\Throwable $e) {
            $targetPendingStafCount = 0;
        }
    }
}
?>


<div class="sidebar bg-white offcanvas-lg offcanvas-start border-end" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
    <button type="button" class="sidebar-toggle d-none d-lg-flex btn-tactile" id="sidebarToggle" title="Ciutkan / Lebarkan Navigasi" aria-label="Ciutkan atau lebarkan navigasi" aria-expanded="true">
        <i class="bi bi-list" aria-hidden="true"></i>
    </button>

    <div class="sidebar-header d-none d-lg-flex">
        <a href="<?= $isSelfServiceAccount ? site_url(ltrim(\App\Libraries\Ketarunaan\KetarunaanPolicy::getSelfPortalUrl(), '/')) : site_url('dashboard') ?>" title="Evidence Command Center (ECC) PKTJ" class="brand-lockup-sidebar">
            <img src="<?= base_url('assets/logo_pktj.png') ?>" alt="Logo PKTJ Tegal" class="brand-lockup-pktj" width="36" height="36" loading="eager" decoding="async">
            <span class="brand-lockup-divider" aria-hidden="true"></span>
            <img src="<?= base_url('android-chrome-192x192.png?v=ecc4') ?>" alt="Ikon ECC" class="brand-lockup-ecc" width="36" height="36" loading="eager" decoding="async">
            <span class="brand-lockup-text">
                <span class="brand-lockup-title">ECC</span>
                <span class="brand-lockup-sub">PKTJ Tegal</span>
            </span>
        </a>
    </div>
    
    <!-- Header Sidebar Mobile (Offcanvas) -->
    <div class="offcanvas-header d-lg-none border-bottom px-3 py-2">
        <div class="brand-lockup-mobile">
            <img src="<?= base_url('assets/logo_pktj.png') ?>" alt="Logo PKTJ Tegal" class="brand-lockup-pktj" width="32" height="32" loading="eager" decoding="async">
            <span class="brand-lockup-divider" aria-hidden="true"></span>
            <img src="<?= base_url('android-chrome-192x192.png?v=ecc4') ?>" alt="Ikon ECC" class="brand-lockup-ecc" width="32" height="32" loading="eager" decoding="async">
            <span class="fw-bold text-dark fs-6" id="sidebarOffcanvasLabel">ECC PKTJ</span>
        </div>
        <button type="button" class="btn-close text-reset btn-tactile" data-bs-dismiss="offcanvas" data-bs-target="#sidebarOffcanvas" aria-label="Tutup navigasi"></button>
    </div>

    <div class="sidebar-menu offcanvas-body p-0 d-block">
        <ul class="nav flex-column">
            <?php if ($isSelfServiceAccount): ?>
                <li class="nav-item">
                    <a class="nav-link active text-primary fw-semibold" href="<?= site_url(ltrim(\App\Libraries\Ketarunaan\KetarunaanPolicy::getSelfPortalUrl(), '/')) ?>">
                        <i class="bi bi-mortarboard-fill text-primary"></i>
                        <span>Portal Ketarunaan (ECC 2.0)</span>
                    </a>
                </li>
            <?php else: ?>
            <li class="nav-item">
                <a class="nav-link <?= ($segment1 == 'dashboard') ? 'active' : '' ?>"
                    href="<?= site_url('dashboard') ?>">
                    <i class="bi bi-grid-fill"></i>
                    <span>Dashboard</span>
                </a>
            </li>



            <li class="nav-item">
                <a class="nav-link <?= $isEccActive ? 'active' : 'collapsed' ?>" href="#eccSubmenu" role="button" data-bs-toggle="collapse" aria-expanded="<?= $isEccActive ? 'true' : 'false' ?>" aria-controls="eccSubmenu">
                    <i class="bi bi-display-fill"></i><span>ECC</span>
                    <i class="bi bi-chevron-down sidebar-toggle-icon ms-auto"></i>
                </a>
                <div class="collapse <?= $isEccActive ? 'show' : '' ?>" id="eccSubmenu">
                    <ul class="nav flex-column ps-3 mb-1">
                        <li class="nav-item"><a href="<?= site_url('ecc/led') ?>" class="nav-link sub-link <?= ($segment2 == 'led') ? 'active' : '' ?>"><span>LED</span></a></li>

                        <?php if (hasAnyRole(['spm', 'admin'])): ?>
                            <li class="nav-item"><a href="<?= site_url('ecc/simulasi') ?>" class="nav-link sub-link <?= ($segment2 == 'simulasi') ? 'active' : '' ?>"><span>Simulasi Penilaian</span></a></li>
                        <?php endif; ?>
                    </ul>
                </div>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($current_uri, 'laporan-harian') ? 'active' : '' ?>" href="<?= site_url('laporan-harian') ?>" <?= $targetPendingStafCount > 0 ? 'title="' . esc($targetPendingStafCount . ' staf menunggu persetujuan target bulan ini') . '"' : '' ?>>
                    <i class="bi bi-bullseye"></i><span>Target Kinerja Bulanan</span>
                    <?php if ($targetPendingStafCount > 0): ?>
                        <span class="badge rounded-pill ms-auto num-tabular bg-primary text-white" style="font-size: 0.7rem; padding: 4px 8px;" aria-label="<?= esc($targetPendingStafCount . ' staf menunggu persetujuan target bulan ini') ?>">
                            <?= $targetPendingStafCount > 99 ? '99+' : $targetPendingStafCount ?>
                        </span>
                    <?php endif; ?>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($current_uri, 'log-kegiatan') ? 'active' : '' ?>" href="<?= site_url('log-kegiatan') ?>">
                    <i class="bi bi-calendar-check-fill"></i><span>Lapor Kegiatan Harian</span>
                </a>
            </li>

            <?php if ($showRemunTugasTambahanMenu): ?>
                <?php
                    $remunTotalBadge   = $remunReturnedCount + $remunPendingApprovalCount;
                    $remunBadgeHasRet  = ($remunReturnedCount > 0);
                    $remunTipParts     = [];
                    if ($remunReturnedCount > 0) {
                        $remunTipParts[] = "{$remunReturnedCount} perlu perbaikan";
                    }
                    if ($remunPendingApprovalCount > 0) {
                        $remunTipParts[] = "{$remunPendingApprovalCount} menunggu persetujuan";
                    }
                    $remunTipText = implode(', ', $remunTipParts);
                ?>
                <li class="nav-item">
                    <a class="nav-link d-flex align-items-center <?= str_starts_with($current_uri, 'tugas-tambahan-remunerasi') ? 'active' : '' ?>" href="<?= site_url('tugas-tambahan-remunerasi') ?>" <?= $remunTipText !== '' ? 'title="' . esc($remunTipText) . '"' : '' ?>>
                        <i class="bi bi-award-fill"></i><span>Tugas Tambahan Remunerasi</span>
                        <?php if ($remunTotalBadge > 0): ?>
                            <span class="badge rounded-pill ms-auto num-tabular <?= $remunBadgeHasRet ? 'bg-danger text-white' : 'bg-primary text-white' ?>" style="font-size: 0.7rem; padding: 4px 8px;" aria-label="<?= esc($remunTipText) ?>">
                                <?= $remunTotalBadge > 99 ? '99+' : $remunTotalBadge ?>
                            </span>
                        <?php endif; ?>
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($current_uri, 'penilaian-kinerja') ? 'active' : '' ?>" href="<?= site_url('penilaian-kinerja') ?>">
                    <i class="bi bi-star-fill"></i><span>Rekap & Penilaian Kinerja</span>
                </a>
            </li>

            <?php if (hasAnyRole(['kepegawaian', 'admin', 'direktur', 'wadir', 'kabag', 'kabag_aak', 'kabag_kuk'])): ?>
                <?php $isKepegawaianActive = str_starts_with($current_uri, 'kepegawaian'); ?>
                <li class="nav-item">
                    <a class="nav-link <?= $isKepegawaianActive ? 'active' : 'collapsed' ?>" href="#kepegawaianSubmenu" role="button" data-bs-toggle="collapse" aria-expanded="<?= $isKepegawaianActive ? 'true' : 'false' ?>" aria-controls="kepegawaianSubmenu">
                        <i class="bi bi-briefcase-fill"></i><span>Kepegawaian</span>
                        <i class="bi bi-chevron-down sidebar-toggle-icon ms-auto"></i>
                    </a>
                    <div class="collapse <?= $isKepegawaianActive ? 'show' : '' ?>" id="kepegawaianSubmenu">
                        <ul class="nav flex-column ps-3 mb-1">
                            <li class="nav-item">
                                <a href="<?= site_url('kepegawaian/target-kinerja') ?>" class="nav-link sub-link <?= (str_starts_with($current_uri, 'kepegawaian/target-kinerja')) ? 'active' : '' ?>">
                                    <span>Monitoring Target Kinerja</span>
                                </a>
                            </li>
                            <li class="nav-item">
                                <a href="<?= site_url('kepegawaian') ?>" class="nav-link sub-link <?= ($current_uri === 'kepegawaian' || str_starts_with($current_uri, 'kepegawaian/monitoring-penilaian') || (str_starts_with($current_uri, 'kepegawaian') && !str_starts_with($current_uri, 'kepegawaian/target-kinerja') && !str_starts_with($current_uri, 'kepegawaian/survei-pemetaan') && !str_starts_with($current_uri, 'kepegawaian/remunerasi-tambahan'))) ? 'active' : '' ?>">
                                    <span>Monitoring Penilaian Kinerja</span>
                                </a>
                            </li>
                            <?php if ($showRemunTugasTambahanMenu): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('kepegawaian/remunerasi-tambahan') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'kepegawaian/remunerasi-tambahan') ? 'active' : '' ?>">
                                        <span>Remunerasi Tugas Tambahan</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                            <?php if (\App\Libraries\SurveiPemetaanPolicy::canViewResults()): ?>
                                <li class="nav-item">
                                    <a href="<?= site_url('kepegawaian/survei-pemetaan') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'kepegawaian/survei-pemetaan') ? 'active' : '' ?>">
                                        <span>Hasil Survei SDM</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </div>
                </li>
            <?php elseif (\App\Libraries\SurveiPemetaanPolicy::canViewResults()): ?>
                <li class="nav-item">
                    <a class="nav-link <?= str_starts_with($current_uri, 'kepegawaian/survei-pemetaan') ? 'active' : '' ?>" href="<?= site_url('kepegawaian/survei-pemetaan') ?>">
                        <i class="bi bi-clipboard-data-fill"></i><span>Hasil Survei SDM</span>
                    </a>
                </li>
            <?php endif; ?>

            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($current_uri, 'kontrak') ? 'active' : '' ?>" href="<?= site_url('kontrak') ?>">
                    <i class="bi bi-file-earmark-text-fill"></i><span>Kontrak Kinerja</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($current_uri, 'pakta') ? 'active' : '' ?>" href="<?= site_url('pakta') ?>">
                    <i class="bi bi-file-earmark-check-fill"></i><span>Pakta Integritas</span>
                </a>
            </li>

            <li class="nav-item">
                <a class="nav-link <?= str_starts_with($current_uri, 'panduan') ? 'active' : '' ?>" href="<?= site_url('panduan') ?>">
                    <i class="bi bi-book-half"></i><span>Panduan Penggunaan</span>
                </a>
            </li>

            <?php if ($isTimLeader): ?>
                <li class="nav-item">
                    <a class="nav-link <?= (str_starts_with($current_uri, 'user/tim') || str_starts_with($current_uri, 'tim')) ? 'active' : '' ?>" href="<?= site_url('tim') ?>">
                        <i class="bi bi-people-fill"></i><span>Kelola Tim</span>
                    </a>
                </li>
            <?php endif; ?>

            <?php if (hasAnyRole(['admin', 'kepegawaian', 'spm'])): ?>
                <li class="nav-item">
                    <a class="nav-link <?= $isMasterDataActive ? 'active' : 'collapsed' ?>" href="#masterDataSubmenu" role="button" data-bs-toggle="collapse" aria-expanded="<?= $isMasterDataActive ? 'true' : 'false' ?>" aria-controls="masterDataSubmenu">
                        <i class="bi bi-database-fill-gear"></i><span>Master Data</span>
                        <i class="bi bi-chevron-down sidebar-toggle-icon ms-auto"></i>
                    </a>
                    <div class="collapse <?= $isMasterDataActive ? 'show' : '' ?>" id="masterDataSubmenu">
                        <ul class="nav flex-column ps-3 mb-1">
                            <li class="nav-item"><a href="<?= site_url('master-data/sasaran') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/sasaran') ? 'active' : '' ?>"><span>Sasaran Program</span></a></li>
                            <li class="nav-item"><a href="<?= site_url('master-data/indikator') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/indikator') ? 'active' : '' ?>"><span>Indikator Kinerja</span></a></li>
                            <li class="nav-item"><a href="<?= site_url('master-data/satuan') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/satuan') ? 'active' : '' ?>"><span>Satuan</span></a></li>
                            <li class="nav-item"><a href="<?= site_url('master-data/unit-kerja') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/unit-kerja') ? 'active' : '' ?>"><span>Unit Kerja</span></a></li>
                            <?php if ($isAdmin || ($showRemunTugasTambahanMenu && $isKepegawaian)): ?>
                                <li class="nav-item"><a href="<?= site_url('master-data/bobot-tugas-tambahan') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/bobot-tugas-tambahan') ? 'active' : '' ?>"><span>Skala Bobot Remunerasi</span></a></li>
                            <?php endif; ?>
                            <li class="menu-divider"></li>
                            <li class="nav-item"><a href="<?= site_url('master-data/led') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/led') ? 'active' : '' ?>"><span>Kriteria LED</span></a></li>
                            <li class="nav-item"><a href="<?= site_url('master-data/led-standar') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/led-standar') ? 'active' : '' ?>"><span>Standar LED</span></a></li>
                            <li class="nav-item"><a href="<?= site_url('master-data/holidays') ?>" class="nav-link sub-link <?= str_starts_with($current_uri, 'master-data/holidays') ? 'active' : '' ?>"><span>Hari Libur Nasional</span></a></li>
                        </ul>
                    </div>
                </li>
            <?php endif; ?>

            <?php if (hasAnyRole(['admin', 'kepegawaian'])): ?>
                <li class="nav-item"><a href="<?= site_url('users') ?>" class="nav-link <?= (str_starts_with($current_uri, 'admin/users') || str_starts_with($current_uri, 'users')) ? 'active' : '' ?>"><i class="bi bi-people-fill"></i><span>Kelola Pengguna</span></a></li>
            <?php endif; ?>

            <?php if ($isAdmin || !hasRole('kepegawaian')): ?>
                <li class="nav-item"><a href="<?= site_url('daftar-pegawai') ?>" class="nav-link <?= str_starts_with($current_uri, 'daftar-pegawai') ? 'active' : '' ?>"><i class="bi bi-person-lines-fill"></i><span>Daftar Pegawai</span></a></li>
            <?php endif; ?>

            <?php if ($isAdmin): ?>
                <li class="nav-item"><a href="<?= site_url('admin/audit-logs') ?>" class="nav-link <?= (str_starts_with($current_uri, 'admin/audit-logs')) ? 'active' : '' ?>"><i class="bi bi-shield-check"></i><span>Log Aktivitas Sistem</span></a></li>
                <li class="nav-item"><a href="<?= site_url('settings') ?>" class="nav-link <?= (str_starts_with($current_uri, 'admin/settings') || str_starts_with($current_uri, 'settings')) ? 'active' : '' ?>"><i class="bi bi-gear-fill"></i><span>Pengaturan Sistem</span></a></li>
            <?php endif; ?>

            <?php if (\App\Libraries\Ketarunaan\KetarunaanPolicy::canAccessModule()): ?>
                <li class="menu-divider my-2"></li>
                <li class="nav-item">
                    <a class="nav-link text-primary fw-semibold" href="<?= site_url('ketarunaan/dashboard') ?>">
                        <i class="bi bi-mortarboard-fill text-primary"></i>
                        <span>Modul Ketarunaan (ECC 2.0)</span>
                    </a>
                </li>
            <?php endif; ?>
            <?php endif; ?>

        </ul>
    </div>
</div>