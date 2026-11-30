<?= $this->extend('layouts/ecc2_layout') ?>

<?= $this->section('title') ?>Pelatihan Bahasa Magang Luar Negeri<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<?= $this->include('ketarunaan/magang_luar_negeri/_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$rows             = $rows ?? [];
$pesertaByProgram = $pesertaByProgram ?? [];
$filters          = $filters ?? [];
$refs             = $refs ?? [];
$perms            = $perms ?? [];
$isSelfTaruna     = !empty($perms['is_self_taruna']);
$canInputLat      = !empty($perms['can_input_lat']);
$canExec          = !empty($perms['can_exec']);
$programs         = $refs['program_list'] ?? [];
$exportQuery      = http_build_query(array_filter($filters, static fn ($v): bool => $v !== null && $v !== ''));
?>
<div class="container-fluid px-0">
    <?= $this->include('ketarunaan/magang_luar_negeri/_nav_tabs') ?>

    <?php if (!$isSelfTaruna): ?>
        <div class="ecc-mln-card mb-4">
            <form method="get" action="<?= base_url('ketarunaan/magang-luar-negeri/pelatihan') ?>" class="row g-2 align-items-end">
                <div class="col-12 col-md-4">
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
                <div class="col-6 col-md-4">
                    <label class="form-label small fw-semibold ecc-text-muted-aa mb-1">Cari Taruna</label>
                    <input type="text" name="q" class="form-control ecc-control-sm" value="<?= esc((string) ($filters['q'] ?? '')) ?>" placeholder="Nama atau Nomor Taruna...">
                </div>
                <div class="col-12 col-md-2 d-flex gap-2">
                    <button type="submit" class="btn btn-primary ecc-control-sm w-100 fw-semibold">Filter</button>
                    <?php if ($canExec): ?>
                        <a href="<?= base_url('ketarunaan/magang-luar-negeri/ekspor' . ($exportQuery !== '' ? '?' . $exportQuery : '')) ?>" class="btn btn-outline-secondary ecc-control-sm px-3 fw-semibold d-inline-flex align-items-center" title="Unduh CSV">
                            <i class="bi bi-download" aria-hidden="true"></i>
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Monitoring Pelatihan Bahasa (Tampilan Pimpinan & Pengelola) -->
    <div class="ecc-mln-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0">
                    <?= $isSelfTaruna ? 'Progres Pelatihan Bahasa Saya' : 'Monitoring Pelatihan Bahasa Taruna (Pimpinan)' ?>
                </h2>
                <p class="ecc-text-muted-aa small mb-0">
                    Rekap kehadiran dan nilai tes hasil input Pengawas, Pusbangkar, atau Penyelenggara pelatihan bahasa.
                </p>
            </div>
        </div>

        <div class="table-responsive ecc-table-mln-wrap">
            <table class="table ecc-table-mln mb-0">
                <thead>
                    <tr>
                        <th>Taruna/i</th>
                        <th>Negara &amp; Program</th>
                        <th>Status</th>
                        <th>Kehadiran</th>
                        <th class="text-end">Rata-rata Tes</th>
                        <th class="text-end">Nilai Terakhir</th>
                        <th>Capaian &amp; Penginput</th>
                        <th class="text-end">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rows)): ?>
                        <tr><td colspan="8" class="text-center ecc-text-muted-aa py-4">Belum ada peserta pelatihan bahasa pada filter ini.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rows as $r): ?>
                            <?php
                            $pid        = (int) $r['peminat_id'];
                            $totalSesi  = (int) ($r['total_sesi'] ?? 0);
                            $totalHadir = (int) ($r['total_hadir'] ?? 0);
                            $pctHadir   = (float) ($r['persen_hadir'] ?? 0);
                            ?>
                            <tr>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc((string) ($r['nama_lengkap'] ?: $r['nomor_taruna'])) ?></div>
                                    <div class="ecc-text-muted-aa small ecc-num">
                                        <?= esc((string) $r['nomor_taruna']) ?> &bull; <?= esc((string) ($r['kode_prodi'] ?: '-')) ?>
                                        <?= !empty($r['tingkat_taruna']) ? esc((string) $r['tingkat_taruna'] . ($r['nama_kelas'] ?? '')) : '' ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold text-primary small"><?= esc((string) ($r['nama_negara'] ?? '-')) ?></div>
                                    <div class="small text-dark"><?= esc((string) ($r['nama_program'] ?? '-')) ?></div>
                                </td>
                                <td><?= ketarunaan_magang_status_peminat_badge((string) ($r['status_peminat'] ?? 'diajukan')) ?></td>
                                <td style="min-width: 150px;">
                                    <?php if ($totalSesi > 0): ?>
                                        <div class="d-flex justify-content-between small ecc-num mb-1">
                                            <span><strong><?= $totalHadir ?></strong>/<?= $totalSesi ?> sesi</span>
                                            <span class="fw-bold text-dark"><?= number_format($pctHadir, 1) ?>%</span>
                                        </div>
                                        <div class="progress" style="height: 6px;">
                                            <div class="progress-bar <?= $pctHadir >= 80 ? 'bg-success' : ($pctHadir >= 60 ? 'bg-primary' : 'bg-warning') ?>" role="progressbar" style="width: <?= min(100, $pctHadir) ?>%"></div>
                                        </div>
                                    <?php else: ?>
                                        <span class="ecc-text-muted-aa small">Belum ada catatan</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end ecc-num fw-bold text-dark">
                                    <?= $r['rata_nilai_tes'] !== null ? number_format((float) $r['rata_nilai_tes'], 1) : '-' ?>
                                </td>
                                <td class="text-end ecc-num fw-semibold text-primary">
                                    <?= $r['nilai_terakhir'] !== null ? number_format((float) $r['nilai_terakhir'], 1) : '-' ?>
                                </td>
                                <td class="small">
                                    <div class="fw-semibold text-dark"><?= esc((string) ($r['level_terakhir'] ?: '-')) ?></div>
                                    <div class="ecc-text-muted-aa"><?= esc((string) ($r['diinput_oleh'] ?: '-')) ?></div>
                                </td>
                                <td class="text-end text-nowrap">
                                    <a href="<?= base_url('ketarunaan/magang-luar-negeri/peserta/' . $pid) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                        Rincian Sesi
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php if ($canInputLat): ?>
<!-- Modal Input Batch Kehadiran & Nilai Tes (Pengawas / Pusbangkar / Penyelenggara) -->
<div class="modal fade" id="modalBatchPelatihan" tabindex="-1" aria-labelledby="modalBatchPelatihanLabel" aria-hidden="true">
    <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/pelatihan/simpan-batch') ?>">
                <?= csrf_field() ?>
                <div class="modal-header border-bottom px-4 py-3">
                    <h2 class="modal-title h5 fw-bold text-dark" id="modalBatchPelatihanLabel">Input Kehadiran &amp; Nilai Tes Pelatihan Bahasa</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3 mb-4">
                        <div class="col-12 col-md-4">
                            <label for="bpProgram" class="form-label fw-semibold small">Program Magang <span class="text-danger">*</span></label>
                            <select name="program_id" id="bpProgram" class="form-select ecc-control-sm" required onchange="renderBatchPeserta(this.value)">
                                <option value="">-- Pilih Program --</option>
                                <?php foreach ($programs as $pr): ?>
                                    <option value="<?= (int) $pr['id'] ?>" data-bahasa="<?= esc((string) ($pr['bahasa_utama'] ?? '')) ?>">
                                        <?= esc((string) $pr['nama_negara']) ?> - <?= esc((string) $pr['nama_program']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="bpNamaPel" class="form-label fw-semibold small">Nama Pelatihan <span class="text-danger">*</span></label>
                            <input type="text" name="nama_pelatihan" id="bpNamaPel" class="form-control ecc-control-sm" required value="Pelatihan Bahasa Jepang" placeholder="Contoh: Pelatihan Bahasa Jepang">
                        </div>
                        <div class="col-12 col-md-4">
                            <label for="bpPenyelenggara" class="form-label fw-semibold small">Penyelenggara / Pengawas</label>
                            <input type="text" name="penyelenggara" id="bpPenyelenggara" class="form-control ecc-control-sm" value="Pusbangkar PKTJ" placeholder="Contoh: Pusbangkar PKTJ / LPK Mitra">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="bpTanggal" class="form-label fw-semibold small">Tanggal Sesi <span class="text-danger">*</span></label>
                            <input type="date" name="tanggal_sesi" id="bpTanggal" class="form-control ecc-control-sm ecc-num" required value="<?= date('Y-m-d') ?>">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="bpJenis" class="form-label fw-semibold small">Jenis Catatan</label>
                            <select name="jenis_catatan" id="bpJenis" class="form-select ecc-control-sm">
                                <option value="gabungan">Kehadiran &amp; Nilai Tes</option>
                                <option value="kehadiran">Kehadiran Saja</option>
                                <option value="nilai_tes">Nilai Tes Saja</option>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="bpMateri" class="form-label fw-semibold small">Materi / Nama Tes</label>
                            <input type="text" name="materi_atau_tes" id="bpMateri" class="form-control ecc-control-sm" placeholder="Contoh: Hiragana & Katakana / Evaluasi Bab 1-5">
                        </div>
                    </div>

                    <div class="table-responsive border rounded-3" style="max-height: 360px; overflow: auto;">
                        <table class="table ecc-table-mln mb-0">
                            <thead>
                                <tr>
                                    <th style="width: 40px;">
                                        <input type="checkbox" class="form-check-input" id="bpCheckAll" checked onclick="toggleAllBatchPeserta(this.checked)" aria-label="Pilih semua">
                                    </th>
                                    <th>Taruna/i</th>
                                    <th style="width: 140px;">Kehadiran</th>
                                    <th style="width: 120px;">Nilai Tes (0-100)</th>
                                    <th style="width: 150px;">Level Capaian</th>
                                    <th>Catatan Pengawas</th>
                                </tr>
                            </thead>
                            <tbody id="bpPesertaBody">
                                <tr><td colspan="6" class="text-center ecc-text-muted-aa py-4">Pilih program magang di atas untuk memuat daftar taruna peserta.</td></tr>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Catatan Pelatihan</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?php if ($canInputLat): ?>
<script>
var __mlnPesertaByProgram = <?= json_encode($pesertaByProgram, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>;

function escHtml(str) {
    return String(str || '')
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;');
}

function renderBatchPeserta(progId) {
    var body = document.getElementById('bpPesertaBody');
    var sel  = document.getElementById('bpProgram');
    if (sel && sel.options[sel.selectedIndex]) {
        var bhs = sel.options[sel.selectedIndex].getAttribute('data-bahasa') || '';
        var nm  = document.getElementById('bpNamaPel');
        if (nm && bhs) nm.value = 'Pelatihan ' + bhs;
    }
    var list = __mlnPesertaByProgram[String(progId)] || [];
    if (!list.length) {
        body.innerHTML = '<tr><td colspan="6" class="text-center ecc-text-muted-aa py-4">Belum ada taruna peminat pada program ini.</td></tr>';
        return;
    }
    var html = '';
    list.forEach(function(p) {
        var pid = parseInt(p.peminat_id, 10);
        var info = escHtml((p.nomor_taruna || '') + ' • ' + (p.kode_prodi || '-') + ' ' + (p.tingkat || '') + (p.nama_kelas || ''));
        html += '<tr>' +
            '<td><input type="checkbox" class="form-check-input js-bp-check" name="peserta[' + pid + '][include]" value="1" checked></td>' +
            '<td><div class="fw-semibold text-dark">' + escHtml(p.nama_lengkap || p.nomor_taruna) + '</div><div class="small ecc-text-muted-aa ecc-num">' + info + '</div></td>' +
            '<td><select name="peserta[' + pid + '][status_kehadiran]" class="form-select form-select-sm">' +
                '<option value="hadir" selected>Hadir</option>' +
                '<option value="izin">Izin</option>' +
                '<option value="sakit">Sakit</option>' +
                '<option value="alfa">Alfa</option>' +
            '</select></td>' +
            '<td><input type="text" name="peserta[' + pid + '][nilai_tes]" class="form-control form-control-sm ecc-num" placeholder="0 - 100"></td>' +
            '<td><input type="text" name="peserta[' + pid + '][level_capaian]" class="form-control form-control-sm" placeholder="Contoh: N5"></td>' +
            '<td><input type="text" name="peserta[' + pid + '][catatan_pengawas]" class="form-control form-control-sm" placeholder="Catatan singkat..."></td>' +
        '</tr>';
    });
    body.innerHTML = html;
}

function toggleAllBatchPeserta(checked) {
    document.querySelectorAll('.js-bp-check').forEach(function(cb) {
        cb.checked = checked;
    });
}

document.addEventListener('DOMContentLoaded', function() {
    var sel = document.getElementById('bpProgram');
    if (sel && sel.options.length > 1) {
        var preId = '<?= (int) ($filters['program_id'] ?? 0) ?>';
        if (preId !== '0') {
            sel.value = preId;
            renderBatchPeserta(preId);
        } else if (sel.options[1]) {
            sel.value = sel.options[1].value;
            renderBatchPeserta(sel.value);
        }
    }
});
</script>
<?php endif; ?>
<?= $this->endSection() ?>
