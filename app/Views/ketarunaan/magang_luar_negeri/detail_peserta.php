<?= $this->extend('layouts/ecc2_layout') ?>

<?= $this->section('title') ?>Rincian Pelatihan Bahasa<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<?= $this->include('ketarunaan/magang_luar_negeri/_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$detail       = $detail ?? [];
$pm           = $detail['peminat'] ?? [];
$logs         = $detail['logs'] ?? [];
$summary      = $detail['summary'] ?? [];
$perms        = $perms ?? [];
$canInputLat  = !empty($perms['can_input_lat']);
$peminatId    = (int) ($pm['id'] ?? 0);
?>
<div class="container-fluid px-0">
    <?= $this->include('ketarunaan/magang_luar_negeri/_nav_tabs') ?>

    <div class="mb-3">
        <a href="<?= base_url('ketarunaan/magang-luar-negeri/pelatihan') ?>" class="btn btn-light border btn-sm rounded-pill px-3 d-inline-flex align-items-center gap-2">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> Kembali ke Monitoring Pelatihan
        </a>
    </div>

    <!-- Profil Peserta & Kemampuan Bahasa Awal -->
    <div class="ecc-mln-card mb-4">
        <div class="d-flex flex-column flex-lg-row justify-content-between align-items-lg-center gap-3 pb-3 mb-3 border-bottom">
            <div>
                <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                    <h2 class="h5 fw-bold text-dark mb-0"><?= esc((string) ($pm['nama_lengkap'] ?: $pm['nomor_taruna'])) ?></h2>
                    <?= ketarunaan_magang_status_peminat_badge((string) ($pm['status_peminat'] ?? 'diajukan')) ?>
                </div>
                <div class="ecc-text-muted-aa small ecc-num">
                    No. Taruna: <strong class="text-dark"><?= esc((string) $pm['nomor_taruna']) ?></strong>
                    &bull; <?= esc((string) ($pm['kode_prodi'] ?: '-')) ?>
                    <?= !empty($pm['tingkat_taruna']) ? esc((string) $pm['tingkat_taruna'] . ($pm['nama_kelas'] ?? '')) : '' ?>
                    &bull; Tujuan: <strong class="text-primary"><?= esc((string) ($pm['nama_negara'] ?? '-')) ?></strong> (<?= esc((string) ($pm['nama_program'] ?? '-')) ?>)
                </div>
            </div>
            <div class="text-lg-end small">
                <div class="ecc-text-muted-aa">Kemampuan Bahasa Awal</div>
                <div class="fw-semibold text-dark">
                    <?= esc((string) ($pm['bahasa_dikuasai'] ?? '-')) ?> &bull;
                    <?= ketarunaan_magang_tingkat_bahasa_badge((string) ($pm['tingkat_bahasa'] ?? 'dasar')) ?>
                </div>
                <?php if (!empty($pm['sertifikat_bahasa']) || !empty($pm['skor_bahasa_awal'])): ?>
                    <div class="ecc-text-muted-aa ecc-num mt-1">
                        Sertifikat: <?= esc((string) ($pm['sertifikat_bahasa'] ?: '-')) ?>
                        <?php if (!empty($pm['skor_bahasa_awal'])): ?> | Skor: <?= esc((string) $pm['skor_bahasa_awal']) ?><?php endif; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="row g-3">
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="ecc-text-muted-aa small">Total Sesi</div>
                    <div class="h4 fw-bold text-dark ecc-num mb-0"><?= (int) ($summary['total_sesi'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="ecc-text-muted-aa small">Persentase Kehadiran</div>
                    <div class="h4 fw-bold text-success ecc-num mb-0">
                        <?= number_format((float) ($summary['persen_hadir'] ?? 0), 1) ?>%
                        <span class="fs-6 fw-normal ecc-text-muted-aa">(<?= (int) ($summary['total_hadir'] ?? 0) ?> hadir)</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="ecc-text-muted-aa small">Rata-rata Nilai Tes</div>
                    <div class="h4 fw-bold text-primary ecc-num mb-0">
                        <?= $summary['rata_nilai_tes'] !== null ? number_format((float) $summary['rata_nilai_tes'], 1) : '-' ?>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="p-3 rounded-3 bg-light border">
                    <div class="ecc-text-muted-aa small">Nilai Tes Terakhir</div>
                    <div class="h4 fw-bold text-dark ecc-num mb-0">
                        <?= $summary['nilai_terakhir'] !== null ? number_format((float) $summary['nilai_terakhir'], 1) : '-' ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <?php if ($canInputLat): ?>
        <!-- Form Tambah Catatan Sesi Tunggal (Pengawas / Pusbangkar / Penyelenggara) -->
        <div class="ecc-mln-card mb-4">
            <h3 class="h6 fw-bold text-dark mb-3">Tambah Catatan Kehadiran / Nilai Tes</h3>
            <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/peserta/' . $peminatId . '/pelatihan/simpan') ?>" class="row g-3">
                <?= csrf_field() ?>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Nama Pelatihan <span class="text-danger">*</span></label>
                    <input type="text" name="nama_pelatihan" class="form-control ecc-control-sm" required value="Pelatihan <?= esc((string) ($pm['bahasa_utama'] ?? 'Bahasa')) ?>">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Penyelenggara / Pengawas</label>
                    <input type="text" name="penyelenggara" class="form-control ecc-control-sm" value="Pusbangkar PKTJ">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small">Tanggal Sesi <span class="text-danger">*</span></label>
                    <input type="date" name="tanggal_sesi" class="form-control ecc-control-sm ecc-num" required value="<?= date('Y-m-d') ?>">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small">Kehadiran</label>
                    <select name="status_kehadiran" class="form-select ecc-control-sm">
                        <option value="hadir">Hadir</option>
                        <option value="izin">Izin</option>
                        <option value="sakit">Sakit</option>
                        <option value="alfa">Alfa</option>
                    </select>
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Materi / Nama Tes</label>
                    <input type="text" name="materi_atau_tes" class="form-control ecc-control-sm" placeholder="Contoh: Tes Kosakata & Bunpou">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small">Nilai Tes (0-100)</label>
                    <input type="text" name="nilai_tes" class="form-control ecc-control-sm ecc-num" placeholder="85.5">
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label fw-semibold small">Level Capaian</label>
                    <input type="text" name="level_capaian" class="form-control ecc-control-sm" placeholder="Contoh: Setara N5">
                </div>
                <div class="col-12 col-md-4">
                    <label class="form-label fw-semibold small">Catatan Pengawas</label>
                    <input type="text" name="catatan_pengawas" class="form-control ecc-control-sm" placeholder="Catatan perkembangan taruna...">
                </div>
                <div class="col-12 text-end">
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Catatan Sesi</button>
                </div>
            </form>
        </div>
    <?php endif; ?>

    <!-- Riwayat Sesi Pelatihan Bahasa -->
    <div class="ecc-mln-card">
        <h3 class="h6 fw-bold text-dark mb-3">Riwayat Kehadiran &amp; Nilai Tes Pelatihan Bahasa</h3>
        <div class="table-responsive ecc-table-mln-wrap">
            <table class="table ecc-table-mln mb-0">
                <thead>
                    <tr>
                        <th>Tanggal</th>
                        <th>Pelatihan &amp; Penyelenggara</th>
                        <th>Materi / Tes</th>
                        <th>Kehadiran</th>
                        <th class="text-end">Nilai Tes</th>
                        <th>Level Capaian</th>
                        <th>Diinput Oleh</th>
                        <?php if ($canInputLat): ?><th class="text-end">Aksi</th><?php endif; ?>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($logs)): ?>
                        <tr><td colspan="<?= $canInputLat ? 8 : 7 ?>" class="text-center ecc-text-muted-aa py-4">Belum ada catatan sesi pelatihan bahasa.</td></tr>
                    <?php else: ?>
                        <?php foreach ($logs as $lg): ?>
                            <tr>
                                <td class="ecc-num text-nowrap"><?= esc((string) $lg['tanggal_sesi']) ?></td>
                                <td>
                                    <div class="fw-semibold text-dark"><?= esc((string) $lg['nama_pelatihan']) ?></div>
                                    <div class="small ecc-text-muted-aa"><?= esc((string) ($lg['penyelenggara'] ?: '-')) ?></div>
                                </td>
                                <td>
                                    <div><?= esc((string) ($lg['materi_atau_tes'] ?: '-')) ?></div>
                                    <?php if (!empty($lg['catatan_pengawas'])): ?>
                                        <div class="small ecc-text-muted-aa"><?= esc((string) $lg['catatan_pengawas']) ?></div>
                                    <?php endif; ?>
                                </td>
                                <td><?= ketarunaan_magang_kehadiran_badge((string) ($lg['status_kehadiran'] ?? '')) ?></td>
                                <td class="text-end ecc-num fw-bold text-dark">
                                    <?= $lg['nilai_tes'] !== null ? number_format((float) $lg['nilai_tes'], 1) : '-' ?>
                                </td>
                                <td><?= esc((string) ($lg['level_capaian'] ?: '-')) ?></td>
                                <td class="small ecc-text-muted-aa"><?= esc((string) ($lg['diinput_oleh'] ?: '-')) ?></td>
                                <?php if ($canInputLat): ?>
                                    <td class="text-end">
                                        <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/pelatihan/' . (int) $lg['id'] . '/hapus') ?>" class="d-inline" onsubmit="return confirm('Hapus catatan sesi ini?');">
                                            <?= csrf_field() ?>
                                            <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3">Hapus</button>
                                        </form>
                                    </td>
                                <?php endif; ?>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?= $this->endSection() ?>
