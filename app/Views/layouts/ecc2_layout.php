<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover">
    <!-- Cache Control: Paksa browser selalu ambil halaman terbaru dari server -->
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta http-equiv="Expires" content="0">
    <?php 
    $pageTitle = $this->renderSection('title');
    $pageTitle = trim((string)$pageTitle);
    if (empty($pageTitle)) {
        $pageTitle = 'ECC 2.0';
    } else {
        $pageTitle .= ' - ECC 2.0';
    }
    ?>
    <title><?= esc($pageTitle) ?></title>

    <link rel="icon" type="image/svg+xml" href="<?= base_url('favicon.svg?v=ecc4') ?>">
    <link rel="icon" type="image/png" sizes="32x32" href="<?= base_url('favicon-32x32.png?v=ecc4') ?>">
    <link rel="shortcut icon" href="<?= base_url('favicon.ico?v=ecc4') ?>">
    <link rel="apple-touch-icon" sizes="180x180" href="<?= base_url('apple-touch-icon.png?v=ecc4') ?>">
    <link rel="icon" type="image/png" sizes="192x192" href="<?= base_url('android-chrome-192x192.png?v=ecc4') ?>">
    <link rel="icon" type="image/png" sizes="512x512" href="<?= base_url('android-chrome-512x512.png?v=ecc4') ?>">
    <link rel="manifest" href="<?= base_url('site.webmanifest?v=ecc4') ?>">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;700&display=swap" rel="stylesheet">

    <link href="<?= base_url('assets/vendor/bootstrap/bootstrap.min.css') ?>" rel="stylesheet">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/bootstrap-icons/bootstrap-icons.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/vendor/flatpickr/flatpickr.min.css') ?>">
    <link rel="stylesheet" href="<?= base_url('assets/css/style.css?v=2.0.' . (file_exists(FCPATH . 'assets/css/style.css') ? filemtime(FCPATH . 'assets/css/style.css') : time())) ?>">
    <meta name="X-CSRF-TOKEN" content="<?= csrf_hash() ?>">

    <?= $this->renderSection('styles') ?>
</head>

<body>
    <div class="main-wrapper">
        <!-- SIDEBAR ECC 2.0 (MODUL KETARUNAAN & ALUMNI) -->
        <?= $this->include('layouts/ecc2_sidebar') ?>

        <div class="content-wrapper">
            <?php 
                $isMaintenanceModeOn = false;
                try {
                    $settingMdl = new \App\Models\SettingModel();
                    $isMaintenanceModeOn = ($settingMdl->getValue('enable_maintenance_mode', '0') === '1');
                } catch (\Throwable $e) {}
            ?>
            <?php if ($isMaintenanceModeOn && hasRole('admin')): ?>
                <div class="alert alert-warning border-0 rounded-0 py-2 px-3 mb-0 d-flex flex-wrap align-items-center justify-content-between text-dark shadow-sm" style="background: linear-gradient(90deg, #fef3c7, #fde68a); border-bottom: 2px solid #f59e0b !important; font-size: 0.82rem; z-index: 1040;">
                    <div class="d-flex align-items-center gap-2">
                        <span class="spinner-grow spinner-grow-sm text-warning" role="status"></span>
                        <span><strong>Mode Pemeliharaan AKTIF:</strong> Pengguna biasa dialihkan ke halaman pemeliharaan. Anda memiliki akses penuh Administrator.</span>
                    </div>
                    <a href="<?= site_url('settings') ?>" class="btn btn-warning btn-sm rounded-pill px-3 py-1 fw-bold btn-tactile text-dark shadow-sm border border-warning-subtle" style="font-size: 0.75rem;">
                        <i class="bi bi-sliders me-1"></i> Kelola Pengaturan
                    </a>
                </div>
            <?php endif; ?>
            
            <!-- TOPBAR HEADER (PERSIS ECC 1.0) -->
            <header class="navbar navbar-expand header-promax mb-2 px-3 px-md-4 py-2">
                <div class="container-fluid px-0">
                    <div class="d-flex align-items-center">
                        <button class="btn btn-link text-primary d-lg-none me-2 p-0 text-decoration-none btn-tactile topbar-touch-target" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" aria-controls="sidebarOffcanvas" aria-label="Buka navigasi menu">
                            <i class="bi bi-list fs-1 text-primary"></i>
                        </button>
                        
                        <?php
                            $rawName = session()->get('nama') ?? session()->get('nama_lengkap') ?? 'Pengguna';
                            $nameParts = explode(',', $rawName);
                            $mainName = trim($nameParts[0]);
                            $formattedName = ucwords(strtolower($mainName));
                            
                            if (count($nameParts) > 1) {
                                unset($nameParts[0]);
                                $formattedName .= ', ' . implode(', ', array_map('trim', $nameParts));
                            }
                            
                            $nameWords = explode(' ', $mainName);
                            $initials = strtoupper(substr($nameWords[0] ?? 'U', 0, 1));
                            if (count($nameWords) > 1) {
                                $initials .= strtoupper(substr($nameWords[1], 0, 1));
                            }
                        ?>

                        <div class="d-flex flex-column">
                            <div class="d-flex align-items-center gap-2">
                                <span class="text-muted fw-medium" style="font-size: 0.75rem;">
                                    Selamat datang,
                                </span>
                                <span class="badge bg-primary text-white rounded-pill fw-bold px-2" style="font-size: 0.65rem; letter-spacing: 0.04em; padding-top: 2px; padding-bottom: 2px;">
                                    ECC 2.0
                                </span>
                            </div>
                            <div class="d-flex align-items-center gap-2 mt-1">
                                <span class="user-name fw-bold text-dark" style="font-size: 1.15rem; line-height: 1;">
                                    <?= esc($formattedName) ?>
                                </span>
                                <span class="badge bg-primary bg-opacity-10 text-primary px-2 py-1 rounded-pill fw-bold border border-primary-subtle d-none d-sm-inline-block" style="font-size: 0.6875rem; letter-spacing: 0.04em;">
                                    <?= str_replace('_', ' ', strtoupper(esc(session()->get('role') ?? 'GUEST'))) ?>
                                </span>
                            </div>
                        </div>
                    </div>

                    <?php helper('tanggal'); ?>
                    <div class="ms-auto d-flex align-items-center gap-3">
                        <div class="date-text text-muted fw-medium d-none d-md-block" style="font-size: 0.85rem; font-variant-numeric: tabular-nums;">
                            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i> <?= esc(function_exists('tanggal_indo') ? tanggal_indo(date('Y-m-d'), true) : date('d M Y')) ?>
                        </div>
                        
                        <?php $isSelfAccount = \App\Libraries\Ketarunaan\KetarunaanPolicy::isSelfAccountOnly(); ?>
                        <?php if (!$isSelfAccount): ?>
                        <!-- NOTIFICATION BELL -->
                        <div class="dropdown" id="notifDropdownContainer">
                            <button type="button" class="btn p-0 border-0 bg-transparent position-relative d-inline-flex align-items-center justify-content-center btn-tactile topbar-touch-target notif-bell-btn" data-bs-toggle="dropdown" data-bs-auto-close="outside" aria-haspopup="true" aria-expanded="false" id="notifDropdownToggle" aria-label="Buka notifikasi">
                                <span class="bg-light rounded-circle d-flex align-items-center justify-content-center shadow-subtle position-relative notif-bell-circle">
                                    <i class="bi bi-bell-fill text-muted fs-5" aria-hidden="true"></i>
                                    <span id="notifBadge" class="position-absolute badge rounded-pill bg-danger d-none notif-count-badge" aria-live="polite">
                                        0
                                    </span>
                                </span>
                            </button>
                            <div class="dropdown-menu dropdown-menu-end mt-2 p-0 rounded-4 overflow-hidden notif-dropdown-menu" aria-labelledby="notifDropdownToggle">
                                <div class="notif-header">
                                    <div class="d-flex align-items-center gap-2">
                                        <h6 class="m-0 fw-bold text-dark notif-header-title">
                                            Notifikasi
                                        </h6>
                                        <span id="notifHeaderBadge" class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill fw-semibold d-none notif-header-count">0 Baru</span>
                                    </div>
                                    <button type="button" class="btn btn-mark-all-read btn-tactile d-none" id="markAllReadBtn" onclick="markAllNotificationsRead(event)" aria-label="Tandai semua notifikasi sudah dibaca">
                                        <i class="bi bi-check2-all" aria-hidden="true"></i> <span>Tandai Dibaca</span>
                                    </button>
                                </div>
                                <div id="notifFilterBar" class="notif-filter-bar d-none" role="tablist" aria-label="Filter notifikasi">
                                    <button type="button" class="notif-filter-tab active" data-notif-filter="all" role="tab" aria-selected="true">Semua</button>
                                    <button type="button" class="notif-filter-tab" data-notif-filter="unread" role="tab" aria-selected="false">Belum Dibaca</button>
                                </div>
                                <div id="notifList" class="list-group list-group-flush">
                                    <div class="p-4 text-center text-muted small">
                                        <div class="spinner-border spinner-border-sm text-primary" role="status"></div>
                                        <div class="mt-2">Memuat notifikasi...</div>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endif; ?>

                        <!-- USER PROFILE AVATAR & DROPDOWN -->
                        <div class="dropdown">
                            <a href="#" class="text-decoration-none d-inline-block btn-tactile topbar-touch-target" data-bs-toggle="dropdown" aria-expanded="false" aria-label="Menu profil pengguna">
                                <div class="bg-primary bg-opacity-10 rounded-circle d-flex align-items-center justify-content-center shadow-sm profile-avatar" style="width: 40px; height: 40px; border: 2px solid #ffffff;">
                                    <?php
                                        $foto_session = session()->get('foto');
                                        $foto_header_path = 'assets/uploads/profile/' . $foto_session;
                                        if (!empty($foto_session) && file_exists(FCPATH . $foto_header_path)) :
                                    ?>
                                        <img src="<?= base_url($foto_header_path) ?>" alt="Foto Profil" class="rounded-circle" style="width: 100%; height: 100%; object-fit: cover;" width="40" height="40" decoding="async">
                                    <?php else : ?>
                                        <span class="text-primary fw-bold" style="font-size: 1.05rem; letter-spacing: 0.5px;"><?= $initials ?></span>
                                    <?php endif; ?>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2 rounded-3" style="min-width: 200px;">
                                <li><h6 class="dropdown-header text-primary"><?= esc($formattedName) ?></h6></li>
                                <li><hr class="dropdown-divider"></li>
                                <?php if ($isSelfAccount): ?>
                                    <?php $selfPortalHref = site_url(ltrim(\App\Libraries\Ketarunaan\KetarunaanPolicy::getSelfPortalUrl(), '/')); ?>
                                    <li>
                                        <a class="dropdown-item btn-tactile" href="<?= esc($selfPortalHref) ?>">
                                            <i class="bi bi-person-circle me-2" aria-hidden="true"></i> Profil Saya
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item btn-tactile" href="<?= site_url('ketarunaan/keamanan-akun') ?>">
                                            <i class="bi bi-key me-2" aria-hidden="true"></i> Ubah Kata Sandi
                                        </a>
                                    </li>
                                <?php else: ?>
                                    <li>
                                        <a class="dropdown-item btn-tactile" href="<?= site_url('profile') ?>">
                                            <i class="bi bi-person-circle me-2" aria-hidden="true"></i> Profil Saya
                                        </a>
                                    </li>
                                <?php endif; ?>
                                <li>
                                    <button type="button" class="dropdown-item text-danger btn-tactile" onclick="confirmLogout(event)">
                                        <i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i> Keluar
                                    </button>
                                </li>
                            </ul>
                            <!-- Form Tersembunyi untuk Logout via POST (Anti-CSRF Protection) -->
                            <form id="logoutPostForm" action="<?= site_url('logout') ?>" method="post" class="d-none">
                                <?= csrf_field() ?>
                            </form>
                        </div>
                    </div>
                </div>
            </header>

            <!-- CONTENT AREA (PERSIS ECC 1.0) -->
            <div class="content-area">
                <?= $this->renderSection('content') ?>
            </div>
            
            <!-- FOOTER APLIKASI -->
            <footer class="footer-promax py-3 mt-auto d-flex justify-content-between px-3 px-md-4 align-items-center">
                <span class="footer-text">&copy; <?= date('Y') ?> Evidence Command Center (ECC 2.0) - PKTJ Tegal</span>
                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill version-badge px-3 py-1 fw-semibold" style="font-size: 0.75rem; font-variant-numeric: tabular-nums;">ECC 2.0</span>
            </footer>

            <?= $this->renderSection('footer_bar') ?>
        </div>
    </div>

    <!-- Scripts -->
    <script src="<?= base_url('assets/vendor/bootstrap/bootstrap.bundle.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/vendor/sweetalert2/sweetalert2.all.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/vendor/flatpickr/flatpickr.min.js') ?>" defer></script>
    <script src="<?= base_url('assets/vendor/flatpickr/l10n/id.js') ?>" defer></script>

    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const sidebarToggle = document.getElementById('sidebarToggle');
        const mainWrapper = document.querySelector('.main-wrapper');

        function setSidebarState(isMini) {
            if (isMini) {
                mainWrapper.classList.add('sidebar-toggled');
            } else {
                mainWrapper.classList.remove('sidebar-toggled');
            }
            if (sidebarToggle) {
                sidebarToggle.setAttribute('aria-expanded', isMini ? 'false' : 'true');
            }
        }

        const isToggled = localStorage.getItem('sidebarToggled') === 'true';
        if (window.innerWidth >= 992) {
            setSidebarState(isToggled);
        }

        if (sidebarToggle) {
            sidebarToggle.addEventListener('click', function() {
                const willBeToggled = !mainWrapper.classList.contains('sidebar-toggled');
                setSidebarState(willBeToggled);
                localStorage.setItem('sidebarToggled', willBeToggled);
            });
        }

        // Smart Scroll Topbar Logic
        const topbar = document.querySelector('.header-promax');
        const contentWrapper = document.querySelector('.content-wrapper');
        let lastScrollY = contentWrapper ? contentWrapper.scrollTop : 0;
        let scrollRafPending = false;

        if (topbar && contentWrapper) {
            contentWrapper.addEventListener('scroll', () => {
                if (scrollRafPending) return;
                scrollRafPending = true;
                window.requestAnimationFrame(() => {
                    const currentScrollY = contentWrapper.scrollTop;
                    if (currentScrollY > lastScrollY && currentScrollY > 60) {
                        topbar.classList.add('header-hidden');
                    } else {
                        topbar.classList.remove('header-hidden');
                    }
                    lastScrollY = currentScrollY;
                    scrollRafPending = false;
                });
            }, { passive: true });
        }
    });

    function confirmLogout(event) {
        if (event) event.preventDefault();
        const executeLogout = function() {
            const logoutForm = document.getElementById('logoutPostForm');
            if (logoutForm) {
                logoutForm.submit();
            }
        };

        if (typeof Swal !== 'undefined') {
            Swal.fire({
                title: 'Keluar dari ECC 2.0?',
                text: 'Sesi Anda saat ini akan diakhiri.',
                icon: 'question',
                showCancelButton: true,
                confirmButtonText: '<i class="bi bi-box-arrow-right me-2" aria-hidden="true"></i> Ya, Keluar',
                cancelButtonText: 'Batal',
                reverseButtons: true,
                customClass: {
                    popup: 'rounded-4 shadow-lg border-0 p-4',
                    title: 'fw-bold text-dark fs-5 mb-2',
                    htmlContainer: 'text-muted small mb-4',
                    confirmButton: 'btn btn-danger btn-tactile rounded-pill px-4 py-2 fw-semibold shadow-sm',
                    cancelButton: 'btn btn-secondary btn-tactile rounded-pill px-4 py-2 fw-semibold shadow-sm'
                },
                buttonsStyling: false
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.showLoading();
                    executeLogout();
                }
            });
        } else if (confirm('Keluar dari ECC 2.0?')) {
            executeLogout();
        }
    }
    </script>

    <?php if (!$isSelfAccount): ?>
    <?= $this->include('layouts/_notification_script') ?>
    <?php endif; ?>

    <?= $this->renderSection('scripts') ?>
</body>
</html>
