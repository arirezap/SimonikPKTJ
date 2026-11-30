<?= $this->extend('layouts/ecc2_layout') ?>

<?= $this->section('title') ?>Peminat Magang Luar Negeri<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<?= view('partials/_wilayah_styles') ?>
<?= $this->include('ketarunaan/magang_luar_negeri/_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$rows         = $rows ?? [];
$filters      = $filters ?? [];
$refs         = $refs ?? [];
$perms        = $perms ?? [];
$isSelfTaruna = !empty($perms['is_self_taruna']);
$canManage    = !empty($perms['can_manage']);
$tingkatCat   = $refs['tingkat_bahasa'] ?? ketarunaan_magang_tingkat_bahasa_catalog();
$statusCat    = $refs['status_peminat'] ?? ketarunaan_magang_status_peminat_catalog();
$programs     = $refs['program_list'] ?? [];
?>
<div class="container-fluid px-0">
    <?= $this->include('ketarunaan/magang_luar_negeri/_nav_tabs') ?>

    <?php if (!$isSelfTaruna): ?>
        <div class="ecc-mln-card mb-4">
            <form method="get" action="<?= base_url('ketarunaan/magang-luar-negeri/peminat') ?>" class="row g-2 align-items-end">
                <div class="col-12 col-md-3">
                    <label class="form-label small fw-semibold ecc-text-muted-aa mb-1">Program Magang</label>
                    <select name="program_id" class="form-select ecc-control-sm">
                        <option value="">Semua Program</option>
                        <?php foreach ($programs as $pr): ?>
                            <option value="<?= (int) $pr['id'] ?>" <?= (string) ($filters['program_id'] ?? '') === (string) $pr['id'] ? 'selected' : '' ?>>
                                <?= esc((string) $pr['nama_negara']) ?> - <?= esc((string) $pr['nama_program']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold ecc-text-muted-aa mb-1">Prodi</label>
                    <select name="prodi_id" class="form-select ecc-control-sm">
                        <option value="">Semua Prodi</option>
                        <?php foreach (($refs['prodi_list'] ?? []) as $pd): ?>
                            <option value="<?= (int) $pd['id'] ?>" <?= (string) ($filters['prodi_id'] ?? '') === (string) $pd['id'] ? 'selected' : '' ?>>
                                <?= esc((string) $pd['kode_prodi']) ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold ecc-text-muted-aa mb-1">Status</label>
                    <select name="status" class="form-select ecc-control-sm">
                        <option value="">Semua Status</option>
                        <?php foreach ($statusCat as $sk => $sm): ?>
                            <option value="<?= esc($sk) ?>" <?= ($filters['status'] ?? '') === $sk ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label small fw-semibold ecc-text-muted-aa mb-1">Kemampuan Bahasa</label>
                    <select name="tingkat_bahasa" class="form-select ecc-control-sm">
                        <option value="">Semua Tingkat</option>
                        <?php foreach ($tingkatCat as $tk => $tm): ?>
                            <option value="<?= esc($tk) ?>" <?= ($filters['tingkat_bahasa'] ?? '') === $tk ? 'selected' : '' ?>><?= esc($tm['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="col-6 col-md-3 d-flex gap-2">
                    <input type="text" name="q" class="form-control ecc-control-sm" value="<?= esc((string) ($filters['q'] ?? '')) ?>" placeholder="Cari nama / notar / bahasa...">
                    <button type="submit" class="btn btn-primary ecc-control-sm px-3 fw-semibold">Filter</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <div class="ecc-mln-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0"><?= $isSelfTaruna ? 'Daftar Pengajuan Magang Saya' : 'Daftar Peminat & Kemampuan Bahasa' ?></h2>
                <p class="ecc-text-muted-aa small mb-0">Total: <strong class="ecc-num text-dark"><?= count($rows) ?></strong> taruna</p>
            </div>
        </div>

        <div class="table-responsive ecc-table-mln-wrap">
            <table class="table ecc-table-mln mb-0">
                <thead>
                    <tr>
                        <th>Taruna/i</th>
                        <th>Negara &amp; Program</th>
                        <th>Kemampuan Bahasa Awal</th>
                        <th>Pelatihan Bahasa</th>
                        <th>Status</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="6" class="text-center ecc-text-muted-aa py-4">Belum ada data peminat magang luar negeri.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $pid      = (int) $r['id'];
                            $tSesi    = (int) ($r['total_sesi'] ?? 0);
                            $tHadir   = (int) ($r['total_hadir'] ?? 0);
                            $pctHadir = $tSesi > 0 ? round(($tHadir / $tSesi) * 100, 1) : 0.0;
                            $rataVal  = $r['rata_nilai'] !== null ? number_format((float) $r['rata_nilai'], 1) : '-';
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc((string) ($r['nama_lengkap'] ?: $r['nomor_taruna'])) ?></div>
                                    <div class="ecc-text-muted-aa small ecc-num">
                                        <?= esc((string) $r['nomor_taruna']) ?>
                                        &bull; <?= esc((string) ($r['kode_prodi'] ?: '-')) ?>
                                        <?php if (!empty($r['tingkat_taruna'])): ?>
                                            <?= esc((string) $r['tingkat_taruna'] . ($r['nama_kelas'] ?? '')) ?>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-primary small"><?= esc((string) ($r['nama_negara'] ?? '-')) ?></div>
                                    <div class="small text-dark"><?= esc((string) ($r['nama_program'] ?? '-')) ?></div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-dark small mb-1"><?= esc((string) ($r['bahasa_dikuasai'] ?? '-')) ?></div>
                                    <div class="d-flex flex-wrap align-items-center gap-1">
                                        <?= ketarunaan_magang_tingkat_bahasa_badge((string) ($r['tingkat_bahasa'] ?? 'dasar')) ?>
                                        <?php if (!empty($r['sertifikat_bahasa'])): ?>
                                            <span class="badge bg-light text-dark border rounded-pill px-2 py-1" style="font-size: 0.7rem;"><?= esc((string) $r['sertifikat_bahasa']) ?></span>
                                        <?php endif; ?>
                                        <?php if (!empty($r['skor_bahasa_awal'])): ?>
                                            <span class="small ecc-text-muted-aa ecc-num">(Skor: <?= esc((string) $r['skor_bahasa_awal']) ?>)</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td class="ecc-num small">
                                    <?php if ($tSesi > 0): ?>
                                        <div>Hadir: <strong><?= $tHadir ?>/<?= $tSesi ?></strong> (<?= number_format($pctHadir, 1) ?>%)</div>
                                        <div class="ecc-text-muted-aa">Rata-rata Tes: <strong class="text-dark"><?= esc($rataVal) ?></strong></div>
                                    <?php else: ?>
                                        <span class="ecc-text-muted-aa">Belum ada sesi</span>
                                    <?php endif; ?>
                                </td>
                                <td><?= ketarunaan_magang_status_peminat_badge((string) ($r['status_peminat'] ?? 'diajukan')) ?></td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('ketarunaan/magang-luar-negeri/peserta/' . $pid) ?>" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                                        Rincian
                                    </a>
                                    <?php if ($canManage): ?>
                                        <button type="button"
                                                class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalStatusPeminat"
                                                onclick="openStatusModal(<?= $pid ?>, '<?= esc((string) ($r['nama_lengkap'] ?: $r['nomor_taruna']), 'js') ?>', '<?= esc((string) $r['status_peminat'], 'js') ?>', '<?= esc((string) ($r['catatan_seleksi'] ?? ''), 'js') ?>')">
                                            Status
                                        </button>
                                    <?php endif; ?>
                                    <?php if ($canManage || ($isSelfTaruna && ($r['status_peminat'] ?? '') === 'diajukan')): ?>
                                        <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/peminat/' . $pid . '/hapus') ?>" class="d-inline" onsubmit="return confirmMlnDelete(event, 'Hapus Pengajuan?', 'Data pengajuan magang ini akan dihapus.');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Hapus</button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canManage): ?>
<!-- Modal Tambah Peminat (PIC) -->
<div class="modal fade" id="modalDaftarPeminat" tabindex="-1" aria-labelledby="modalDaftarPeminatLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/peminat/simpan') ?>">
                <?= csrf_field() ?>
                <div class="modal-header border-bottom px-4 py-3">
                    <h2 class="modal-title h5 fw-bold text-dark" id="modalDaftarPeminatLabel">Tambah Peminat Magang Luar Negeri</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="pmProgram" class="form-label fw-semibold small">Program Magang <span class="text-danger">*</span></label>
                            <select name="program_id" id="pmProgram" class="form-select ecc-control-sm" required onchange="syncPmBahasa(this)">
                                <option value="">-- Pilih Program --</option>
                                <?php foreach ($programs as $pr): ?>
                                    <option value="<?= (int) $pr['id'] ?>" data-bahasa="<?= esc((string) ($pr['bahasa_utama'] ?? '')) ?>">
                                        <?= esc((string) $pr['nama_negara']) ?> &mdash; <?= esc((string) $pr['nama_program']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pmStatusAwal" class="form-label fw-semibold small">Status Awal</label>
                            <select name="status_peminat" id="pmStatusAwal" class="form-select ecc-control-sm">
                                <?php foreach ($statusCat as $sk => $sm): ?>
                                    <option value="<?= esc($sk) ?>" <?= $sk === 'diterima_pelatihan' ? 'selected' : '' ?>><?= esc($sm['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12">
                            <label for="pmTaruna" class="form-label fw-semibold small">Taruna/i <span class="text-danger">*</span></label>
                            <select name="nomor_taruna" id="pmTaruna" class="form-select ecc-control-sm js-mln-select2" required>
                                <option value="">-- Pilih Taruna Aktif --</option>
                                <?php foreach (($refs['taruna_options'] ?? []) as $tr): ?>
                                    <option value="<?= esc((string) $tr['nomor_taruna']) ?>">
                                        <?= esc($tr['nomor_taruna'] . ' - ' . $tr['nama_lengkap'] . ' (' . ($tr['kode_prodi'] ?: '-') . ' ' . ($tr['tingkat'] ?: '') . ($tr['nama_kelas'] ?: '') . ')') ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pmBahasa" class="form-label fw-semibold small">Bahasa yang Dikuasai / Dipelajari <span class="text-danger">*</span></label>
                            <input type="text" name="bahasa_dikuasai" id="pmBahasa" class="form-control ecc-control-sm" required placeholder="Contoh: Bahasa Jepang">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pmTingkat" class="form-label fw-semibold small">Tingkat Kemampuan Bahasa <span class="text-danger">*</span></label>
                            <select name="tingkat_bahasa" id="pmTingkat" class="form-select ecc-control-sm" required>
                                <?php foreach ($tingkatCat as $tk => $tm): ?>
                                    <option value="<?= esc($tk) ?>" <?= $tk === 'dasar' ? 'selected' : '' ?>><?= esc($tm['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pmSertifikat" class="form-label fw-semibold small">Sertifikat Bahasa (Opsional)</label>
                            <input type="text" name="sertifikat_bahasa" id="pmSertifikat" class="form-control ecc-control-sm" placeholder="Contoh: JLPT N5">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="pmSkor" class="form-label fw-semibold small">Skor / Level Awal (Opsional)</label>
                            <input type="text" name="skor_bahasa_awal" id="pmSkor" class="form-control ecc-control-sm ecc-num">
                        </div>
                        <div class="col-12">
                            <label for="pmMotivasi" class="form-label fw-semibold small">Motivasi</label>
                            <textarea name="motivasi" id="pmMotivasi" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Peminat</button>
                </div>
            </form>
        </div>
    </div>
</div>

<!-- Modal Ubah Status Peminat -->
<div class="modal fade" id="modalStatusPeminat" tabindex="-1" aria-labelledby="modalStatusPeminatLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="post" id="formStatusPeminat" action="">
                <?= csrf_field() ?>
                <div class="modal-header border-bottom px-4 py-3">
                    <h2 class="modal-title h5 fw-bold text-dark" id="modalStatusPeminatLabel">Perbarui Status Peserta</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="small ecc-text-muted-aa mb-2">Peserta: <strong class="text-dark" id="stNamaTaruna">-</strong></div>
                    <div class="mb-3">
                        <label for="stStatusSelect" class="form-label fw-semibold small">Status Seleksi / Pelatihan</label>
                        <select name="status_peminat" id="stStatusSelect" class="form-select ecc-control-sm" required>
                            <?php foreach ($statusCat as $sk => $sm): ?>
                                <option value="<?= esc($sk) ?>"><?= esc($sm['label']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div>
                        <label for="stCatatan" class="form-label fw-semibold small">Catatan Seleksi (Opsional)</label>
                        <textarea name="catatan_seleksi" id="stCatatan" class="form-control" rows="2"></textarea>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Status</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= view('partials/_wilayah_scripts') ?>
<script>
function syncPmBahasa(sel) {
    var opt = sel.options[sel.selectedIndex];
    var bhs = document.getElementById('pmBahasa');
    if (opt && bhs) {
        var val = opt.getAttribute('data-bahasa') || '';
        if (val) bhs.value = val;
    }
}
function openStatusModal(pid, nama, status, catatan) {
    var form = document.getElementById('formStatusPeminat');
    if (form) form.action = '<?= base_url('ketarunaan/magang-luar-negeri/peminat') ?>/' + pid + '/status';
    document.getElementById('stNamaTaruna').textContent = nama;
    document.getElementById('stStatusSelect').value = status || 'diajukan';
    document.getElementById('stCatatan').value = catatan || '';
}
function confirmMlnDelete(ev, title, text) {
    if (typeof Swal === 'undefined') {
        return confirm(text);
    }
    ev.preventDefault();
    var form = ev.target;
    Swal.fire({
        title: title,
        text: text,
        icon: 'warning',
        showCancelButton: true,
        confirmButtonText: 'Ya, Hapus',
        cancelButtonText: 'Batal',
        reverseButtons: true
    }).then(function(res) {
        if (res.isConfirmed) form.submit();
    });
    return false;
}
document.addEventListener('DOMContentLoaded', function() {
    if (window.jQuery && jQuery.fn.select2) {
        jQuery('.js-mln-select2').select2({
            theme: 'bootstrap-5',
            width: '100%',
            dropdownParent: jQuery('#modalDaftarPeminat')
        });
    }
});
</script>
<?= $this->endSection() ?>
