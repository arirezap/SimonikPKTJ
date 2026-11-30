<?= $this->extend('layouts/ecc2_layout') ?>

<?= $this->section('title') ?>Negara Tujuan Magang Luar Negeri<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<?= $this->include('ketarunaan/magang_luar_negeri/_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$refs       = $refs ?? [];
$negaraList = $refs['negara_list'] ?? [];
?>
<div class="container-fluid px-0">
    <?= $this->include('ketarunaan/magang_luar_negeri/_nav_tabs') ?>

    <div class="ecc-mln-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0">Master Negara Tujuan Magang Luar Negeri</h2>
                <p class="ecc-text-muted-aa small mb-0">Tambahkan negara tujuan baru beserta bahasa utama dan standar kelulusannya.</p>
            </div>
            <button type="button" class="btn btn-primary ecc-control-sm px-3 fw-semibold rounded-pill" data-bs-toggle="modal" data-bs-target="#modalNegara" onclick="resetNegaraModal()">
                <i class="bi bi-plus-lg me-1" aria-hidden="true"></i> Tambah Negara
            </button>
        </div>

        <div class="table-responsive ecc-table-mln-wrap">
            <table class="table ecc-table-mln mb-0">
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Nama Negara</th>
                        <th>Bahasa Utama</th>
                        <th>Standar Bahasa</th>
                        <th class="text-end">Program</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($negaraList)): ?>
                        <tr><td colspan="7" class="text-center ecc-text-muted-aa py-4">Belum ada negara tujuan terdaftar.</td></tr>
                    <?php else: ?>
                        <?php foreach ($negaraList as $ng): ?>
                            <?php $nid = (int) $ng['id']; ?>
                            <tr>
                                <td class="ecc-num fw-bold text-dark"><?= esc((string) $ng['kode_negara']) ?></td>
                                <td class="fw-semibold text-dark"><?= esc((string) $ng['nama_negara']) ?></td>
                                <td><?= esc((string) $ng['bahasa_utama']) ?></td>
                                <td class="ecc-text-muted-aa"><?= esc((string) ($ng['standar_bahasa'] ?: '-')) ?></td>
                                <td class="text-end ecc-num fw-semibold"><?= (int) ($ng['jumlah_program'] ?? 0) ?></td>
                                <td>
                                    <?php if ((int) ($ng['is_aktif'] ?? 1) === 1): ?>
                                        <span class="badge rounded-pill px-3 py-1 bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.75rem;">Aktif</span>
                                    <?php else: ?>
                                        <span class="badge rounded-pill px-3 py-1 bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.75rem;">Nonaktif</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end text-nowrap">
                                    <button type="button"
                                            class="btn btn-light border btn-sm rounded-pill px-3"
                                            data-bs-toggle="modal"
                                            data-bs-target="#modalNegara"
                                            onclick='editNegaraModal(<?= json_encode($ng, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                        Ubah
                                    </button>
                                    <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/negara/' . $nid . '/toggle') ?>" class="d-inline">
                                        <?= csrf_field() ?>
                                        <button type="submit" class="btn btn-outline-secondary btn-sm rounded-pill px-3">
                                            <?= (int) ($ng['is_aktif'] ?? 1) === 1 ? 'Nonaktifkan' : 'Aktifkan' ?>
                                        </button>
                                    </form>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="modalNegara" tabindex="-1" aria-labelledby="modalNegaraLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/negara/simpan') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="ngId" value="0">
                <div class="modal-header border-bottom px-4 py-3">
                    <h2 class="modal-title h5 fw-bold text-dark" id="modalNegaraLabel">Tambah Negara Tujuan</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-4">
                            <label for="ngKode" class="form-label fw-semibold small">Kode <span class="text-danger">*</span></label>
                            <input type="text" name="kode_negara" id="ngKode" class="form-control ecc-control-sm text-uppercase" required maxlength="16" placeholder="JP / DE">
                        </div>
                        <div class="col-8">
                            <label for="ngNama" class="form-label fw-semibold small">Nama Negara <span class="text-danger">*</span></label>
                            <input type="text" name="nama_negara" id="ngNama" class="form-control ecc-control-sm" required placeholder="Contoh: Jepang / Jerman">
                        </div>
                        <div class="col-12">
                            <label for="ngBahasa" class="form-label fw-semibold small">Bahasa Utama <span class="text-danger">*</span></label>
                            <input type="text" name="bahasa_utama" id="ngBahasa" class="form-control ecc-control-sm" required placeholder="Contoh: Bahasa Jepang">
                        </div>
                        <div class="col-12">
                            <label for="ngStandar" class="form-label fw-semibold small">Standar Bahasa (Opsional)</label>
                            <input type="text" name="standar_bahasa" id="ngStandar" class="form-control ecc-control-sm" placeholder="Contoh: JLPT N4 / JFT-Basic A2">
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Negara</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<script>
function resetNegaraModal() {
    document.getElementById('modalNegaraLabel').textContent = 'Tambah Negara Tujuan';
    document.getElementById('ngId').value = '0';
    document.getElementById('ngKode').value = '';
    document.getElementById('ngNama').value = '';
    document.getElementById('ngBahasa').value = '';
    document.getElementById('ngStandar').value = '';
}
function editNegaraModal(ng) {
    document.getElementById('modalNegaraLabel').textContent = 'Ubah Negara Tujuan';
    document.getElementById('ngId').value = ng.id || 0;
    document.getElementById('ngKode').value = ng.kode_negara || '';
    document.getElementById('ngNama').value = ng.nama_negara || '';
    document.getElementById('ngBahasa').value = ng.bahasa_utama || '';
    document.getElementById('ngStandar').value = ng.standar_bahasa || '';
}
</script>
<?= $this->endSection() ?>
