<?php
$activeTab    = $activeTab ?? 'ringkasan';
$perms        = $perms ?? [];
$isSelfTaruna = !empty($perms['is_self_taruna']);
$canManage    = !empty($perms['can_manage']);
$canInputLat  = !empty($perms['can_input_lat']);

$tabs = [
    'ringkasan' => ['label' => $isSelfTaruna ? 'Program Dibuka' : 'Ringkasan & Program', 'url' => base_url('ketarunaan/magang-luar-negeri')],
    'peminat'   => ['label' => $isSelfTaruna ? 'Pengajuan Saya' : 'Peminat & Bahasa', 'url' => base_url('ketarunaan/magang-luar-negeri/peminat')],
    'pelatihan' => ['label' => $isSelfTaruna ? 'Pelatihan Bahasa Saya' : 'Pelatihan Bahasa', 'url' => base_url('ketarunaan/magang-luar-negeri/pelatihan')],
];
if ($canManage) {
    $tabs['negara'] = ['label' => 'Negara Tujuan', 'url' => base_url('ketarunaan/magang-luar-negeri/negara')];
}

$activeLabel = $tabs[$activeTab]['label'] ?? 'Ringkasan';
?>

<div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-3 mb-3">
    <div>
        <nav aria-label="breadcrumb" class="mb-1">
            <ol class="breadcrumb mb-0" style="font-size: 0.75rem;">
                <li class="breadcrumb-item"><a href="<?= esc(ketarunaan_home_url()) ?>" class="text-decoration-none fw-semibold text-primary">ECC 2.0 &bull; Ketarunaan</a></li>
                <li class="breadcrumb-item"><a href="<?= base_url('ketarunaan/magang-luar-negeri') ?>" class="text-decoration-none ecc-text-muted-aa">Magang Luar Negeri</a></li>
                <li class="breadcrumb-item active text-dark fw-semibold" aria-current="page"><?= esc($activeLabel) ?></li>
            </ol>
        </nav>
        <h1 class="h3 fw-bold text-dark mb-1 d-flex flex-wrap align-items-center gap-2">
            <span>Magang Luar Negeri</span>
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1 fw-semibold" style="font-size: 0.75rem;">ECC 2.0</span>
        </h1>
        <p class="ecc-text-muted-aa mb-0 small">
            <?= $isSelfTaruna
                ? 'Pengajuan minat magang luar negeri, pencatatan kemampuan bahasa, serta pantauan kehadiran dan nilai pelatihan bahasa.'
                : 'Pengelolaan negara tujuan, pendaftaran peminat beserta kemampuan bahasa, dan pemantauan kehadiran serta nilai tes pelatihan bahasa.' ?>
        </p>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 flex-shrink-0">
        <?php if ($canInputLat && $activeTab === 'pelatihan'): ?>
            <button type="button" class="btn btn-primary ecc-control-sm px-3 fw-semibold d-inline-flex align-items-center gap-2 btn-tactile mln-touch-ctrl shadow-sm" data-bs-toggle="modal" data-bs-target="#modalBatchPelatihan">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Catat Pelatihan Bahasa
            </button>
        <?php endif; ?>
        <?php if ($canManage && $activeTab === 'ringkasan'): ?>
            <button type="button" class="btn btn-primary ecc-control-sm px-3 fw-semibold d-inline-flex align-items-center gap-2 btn-tactile mln-touch-ctrl shadow-sm" data-bs-toggle="modal" data-bs-target="#modalProgramMagang" onclick="resetProgramModal()">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Buat Program
            </button>
        <?php endif; ?>
        <?php if (!$isSelfTaruna && $canManage && $activeTab === 'peminat'): ?>
            <button type="button" class="btn btn-primary ecc-control-sm px-3 fw-semibold d-inline-flex align-items-center gap-2 btn-tactile mln-touch-ctrl shadow-sm" data-bs-toggle="modal" data-bs-target="#modalDaftarPeminat">
                <i class="bi bi-plus-lg" aria-hidden="true"></i> Tambah Peminat
            </button>
        <?php endif; ?>
    </div>
</div>

<?php if (session()->getFlashdata('success')): ?>
    <div class="alert alert-success border-0 rounded-3 mb-3 py-2 px-3 d-flex align-items-center justify-content-between" role="alert">
        <span class="small"><?= esc((string) session()->getFlashdata('success')) ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>
<?php if (session()->getFlashdata('error')): ?>
    <div class="alert alert-danger border-0 rounded-3 mb-3 py-2 px-3 d-flex align-items-center justify-content-between" role="alert">
        <span class="small"><?= esc((string) session()->getFlashdata('error')) ?></span>
        <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Tutup"></button>
    </div>
<?php endif; ?>

<nav class="ecc-tab-nav" aria-label="Navigasi Magang Luar Negeri">
    <?php foreach ($tabs as $key => $t): ?>
        <a href="<?= esc($t['url']) ?>" class="ecc-tab-link <?= $activeTab === $key ? 'active' : '' ?>">
            <?= esc($t['label']) ?>
        </a>
    <?php endforeach; ?>
</nav>
