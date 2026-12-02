<?= $this->extend('layouts/ecc2_layout') ?>

<?= $this->section('title') ?>Seleksi Beasiswa Apresiasi<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<?= $this->include('ketarunaan/beasiswa/_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$data          = $data ?? [];
$programs      = $data['programs'] ?? [];
$selProg       = $data['selected_program'] ?? null;
$refs          = $refs ?? [];
$periodeId     = (int) ($data['periode_nilai_id'] ?? ($refs['aktif_tahun_akademik_id'] ?? 0));
$periodeLabel  = (string) ($data['periode_label'] ?? '-');
$kelasOptions  = $data['kelas_options'] ?? [];
$selKelasId    = (int) ($data['selected_kelas_id'] ?? 0);
$pemeringkatan = $data['pemeringkatan'] ?? null;
$rankingRows   = $data['ranking_rows'] ?? [];
$riwayatVersi  = $data['riwayat_versi'] ?? [];
$populasiIp    = (int) ($data['populasi_ip'] ?? 0);
$ipPreview     = $ipPreview ?? null;
$perms         = $perms ?? [];

$canManage    = !empty($perms['can_manage']);
$aturanLabels = ketarunaan_aturan_seri_catalog();
$statusFinal  = (string) ($pemeringkatan['status_finalisasi'] ?? 'belum_dihitung');
$isDitahan    = ($statusFinal === 'ditahan_seri' || (int) ($pemeringkatan['ada_seri_kelima'] ?? 0) === 1);
$selProgId    = $selProg ? (int) $selProg['id'] : 0;
$aturanAktif  = $selProg ? ($aturanLabels[$selProg['aturan_seri'] ?? 'belum_ditetapkan'] ?? 'Belum Ditetapkan') : '-';
?>
<div class="container-fluid px-0">
    <?= $this->include('ketarunaan/beasiswa/_nav_tabs') ?>

    <!-- Filter & Pengendali Seleksi -->
    <div class="ecc-bea-card mb-4">
        <form method="get" action="<?= base_url('ketarunaan/beasiswa/apresiasi') ?>" class="row g-2 align-items-end bea-filter-form">
            <div class="col-12 col-md-4">
                <label for="aprProgram" class="form-label fw-semibold ecc-text-muted-aa mb-1" style="font-size: 0.75rem;">Program Apresiasi</label>
                <select id="aprProgram" name="program_id" class="form-select ecc-control-sm" onchange="this.form.submit()">
                    <?php if (empty($programs)): ?>
                        <option value="0">Belum ada program Apresiasi</option>
                    <?php else: ?>
                        <?php foreach ($programs as $ap): ?>
                            <option value="<?= (int) $ap['id'] ?>" <?= (int) $ap['id'] === $selProgId ? 'selected' : '' ?>>
                                <?= esc($ap['nama_program']) ?>
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label for="aprPeriode" class="form-label fw-semibold ecc-text-muted-aa mb-1" style="font-size: 0.75rem;">Periode Nilai Semester</label>
                <select id="aprPeriode" name="periode_nilai_id" class="form-select ecc-control-sm" onchange="this.form.submit()">
                    <?php foreach (($refs['tahun_akademik'] ?? []) as $ta): ?>
                        <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['id'] === $periodeId ? 'selected' : '' ?>>
                            <?= esc($ta['kode_tahun']) ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label for="aprKelas" class="form-label fw-semibold ecc-text-muted-aa mb-1" style="font-size: 0.75rem;">Kelas Penilaian</label>
                <select id="aprKelas" name="kelas_id" class="form-select ecc-control-sm" onchange="this.form.submit()">
                    <?php if (empty($kelasOptions)): ?>
                        <option value="0">Belum ada nilai IP periode ini</option>
                    <?php else: ?>
                        <?php foreach ($kelasOptions as $ko): ?>
                            <option value="<?= (int) $ko['id'] ?>" <?= (int) $ko['id'] === $selKelasId ? 'selected' : '' ?>>
                                <?= esc((string) ($ko['label_kelas'] ?? $ko['nama_kelas'])) ?> (<?= (int) $ko['total_nilai'] ?> taruna)
                            </option>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </select>
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-outline-primary ecc-control-sm fw-semibold w-100 bea-touch-ctrl btn-tactile">Tampilkan</button>
            </div>
        </form>

        <?php if ($canManage): ?>
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mt-3 pt-3 border-top">
                <div class="ecc-text-muted-aa small">
                    Dasar penilaian: <strong class="text-dark">IP Semester (bukan IPK)</strong> &bull; Pemecah seri program: <strong class="text-dark"><?= esc($aturanAktif) ?></strong>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 btn-tactile bea-touch-ctrl" data-bs-toggle="modal" data-bs-target="#modalImporIp">
                        <i class="bi bi-upload me-1" aria-hidden="true"></i> Impor Nilai (SIAKAD / CSV)
                    </button>
                    <?php if ($selProgId > 0): ?>
                        <a href="<?= base_url('ketarunaan/beasiswa/kelola-program/' . $selProgId) ?>" class="btn btn-outline-secondary btn-sm rounded-pill px-3 bea-touch-ctrl d-inline-flex align-items-center">
                            Atur Pemecah Seri
                        </a>
                        <?php if (!empty($kelasOptions)): ?>
                            <form method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/hitung-semua') ?>" class="d-inline"
                                  onsubmit="return window.eccBeaConfirmSubmit(event, 'Hitung Semua Kelas?', 'Peringkat Beasiswa Apresiasi akan diperbarui untuk seluruh kelas pada periode ini.', 'Ya, Hitung Semua');">
                                <?= csrf_field() ?>
                                <input type="hidden" name="program_id" value="<?= $selProgId ?>">
                                <input type="hidden" name="periode_nilai_id" value="<?= $periodeId ?>">
                                <button type="submit" class="btn btn-outline-primary btn-sm rounded-pill px-3 btn-tactile bea-touch-ctrl">
                                    Hitung Semua Kelas
                                </button>
                            </form>
                        <?php endif; ?>
                        <?php if ($selKelasId > 0): ?>
                            <form method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/hitung') ?>" class="d-inline" data-lock-submit="true">
                                <?= csrf_field() ?>
                                <input type="hidden" name="program_id" value="<?= $selProgId ?>">
                                <input type="hidden" name="periode_nilai_id" value="<?= $periodeId ?>">
                                <input type="hidden" name="kelas_id" value="<?= $selKelasId ?>">
                                <button type="submit" class="btn btn-primary btn-sm rounded-pill px-3 btn-tactile bea-touch-ctrl shadow-sm">
                                    Hitung Ulang Kelas Ini
                                </button>
                            </form>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <?php if (is_array($ipPreview) && !empty($ipPreview['rows'])): ?>
        <!-- Pratinjau Impor CSV IP Semester -->
        <div class="ecc-bea-card mb-4 border-primary">
            <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold text-primary mb-1">Pratinjau Nilai IP Semester Siap Impor</h2>
                    <div class="ecc-text-muted-aa ecc-num small">
                        <?= (int) $ipPreview['valid_count'] ?> baris valid &bull; <?= (int) $ipPreview['invalid_count'] ?> baris perlu diperbaiki
                    </div>
                </div>
                <div class="d-flex flex-wrap gap-2">
                    <form method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/impor-ip/batal') ?>" class="d-inline" data-lock-submit="true">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-light border btn-sm rounded-pill px-3 bea-touch-ctrl">Tutup Pratinjau</button>
                    </form>
                    <?php if ((int) ($ipPreview['valid_count'] ?? 0) > 0 && $canManage): ?>
                        <form method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/impor-ip/simpan') ?>" class="d-inline" data-lock-submit="true">
                            <?= csrf_field() ?>
                            <input type="hidden" name="preview_token" value="<?= esc((string) ($ipPreview['token'] ?? '')) ?>">
                            <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 btn-tactile bea-touch-ctrl">
                                <i class="bi bi-check-lg me-1" aria-hidden="true"></i> Simpan <?= (int) $ipPreview['valid_count'] ?> Baris Valid
                            </button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
            <div class="table-responsive ecc-table-bea-wrap d-none d-md-block">
                <table class="table ecc-table-bea mb-0" data-sortable-table="true">
                    <thead>
                        <tr>
                            <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="0"><span>Baris</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                            <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="1"><span>Nomor Taruna</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                            <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="2"><span>Nama Taruna</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                            <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="3"><span>Kelas</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                            <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="4"><span>IP Semester</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                            <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="5"><span>Status Pemeriksaan</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ipPreview['rows'] as $pr): ?>
                            <tr class="<?= ($pr['status'] ?? '') === 'invalid' ? 'table-danger' : '' ?>">
                                <td class="ecc-num"><?= (int) $pr['baris'] ?></td>
                                <td class="ecc-num"><?= esc((string) $pr['nomor_taruna']) ?></td>
                                <td><?= esc((string) $pr['nama_lengkap']) ?></td>
                                <td><?= esc((string) $pr['nama_kelas']) ?></td>
                                <td class="ecc-num fw-semibold"><?= esc((string) $pr['ip_semester']) ?></td>
                                <td>
                                    <?php if (($pr['status'] ?? '') === 'valid'): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-1">Valid</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-3 py-1">Perlu Diperbaiki</span>
                                        <div class="text-danger mt-1" style="font-size: 0.75rem;"><?= esc((string) $pr['alasan_error']) ?></div>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <!-- Kartu Mobile Pratinjau CSV -->
            <div class="d-md-none d-flex flex-column gap-2">
                <?php foreach ($ipPreview['rows'] as $pr): ?>
                    <div class="border rounded-3 p-3 <?= ($pr['status'] ?? '') === 'invalid' ? 'border-danger bg-danger-subtle' : 'bg-white' ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <div class="fw-bold text-dark ecc-num">Baris #<?= (int) $pr['baris'] ?> &bull; <?= esc((string) $pr['nomor_taruna']) ?></div>
                                <div class="small fw-semibold"><?= esc((string) $pr['nama_lengkap']) ?> (<?= esc((string) $pr['nama_kelas']) ?>)</div>
                            </div>
                            <span class="fw-bold ecc-num text-primary"><?= esc((string) $pr['ip_semester']) ?></span>
                        </div>
                        <?php if (($pr['status'] ?? '') === 'valid'): ?>
                            <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-1">Valid</span>
                        <?php else: ?>
                            <div class="text-danger small fw-semibold"><?= esc((string) $pr['alasan_error']) ?></div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>

    <!-- 3 Kartu Ringkasan Pemeringkatan Kelas -->
    <div class="row g-3 mb-4">
        <div class="col-12 col-md-4">
            <div class="ecc-bea-kpi">
                <div class="ecc-text-muted-aa mb-1" style="font-size: 0.75rem;">Sumber Nilai &amp; Populasi Kelas</div>
                <div class="fw-bold fs-4 text-dark ecc-num"><?= $populasiIp ?> Taruna</div>
                <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">Periode <?= esc($periodeLabel) ?> &bull; IP semester tervalidasi</div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="ecc-bea-kpi">
                <div class="ecc-text-muted-aa mb-1" style="font-size: 0.75rem;">Kandidat Peringkat Kelas</div>
                <div class="fw-bold fs-4 text-primary ecc-num">
                    <?= (int) ($pemeringkatan['jumlah_kandidat'] ?? 0) ?> / <?= (int) ($selProg['jumlah_peringkat'] ?? 5) ?>
                </div>
                <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">
                    Kode versi: <?= esc((string) ($pemeringkatan['kode_versi'] ?? 'Belum Dihitung')) ?>
                </div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="ecc-bea-kpi">
                <div class="ecc-text-muted-aa mb-1" style="font-size: 0.75rem;">Status Pemeringkatan</div>
                <div class="mt-1 mb-1">
                    <?php if ($statusFinal === 'tervalidasi'): ?>
                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-1">Tervalidasi</span>
                    <?php elseif ($statusFinal === 'ditahan_seri'): ?>
                        <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-3 py-1">Ditahan (Seri Peringkat Ke-5)</span>
                    <?php elseif ($statusFinal === 'diajukan'): ?>
                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1">Diajukan ke Verifikasi</span>
                    <?php elseif ($statusFinal === 'draf'): ?>
                        <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle rounded-pill px-3 py-1">Siap Diajukan</span>
                    <?php else: ?>
                        <span class="badge bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle rounded-pill px-3 py-1">Belum Dihitung</span>
                    <?php endif; ?>
                </div>
                <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">
                    Aturan seri: <?= esc($aturanAktif) ?>
                </div>
            </div>
        </div>
    </div>

    <?php if ($isDitahan): ?>
        <!-- Peringatan Resmi Penahanan Kelas Seri -->
        <div class="alert alert-warning border-warning rounded-4 p-3 mb-4" role="alert">
            <div class="fw-bold text-dark mb-1">Finalisasi Pemeringkatan Kelas Ini Ditahan</div>
            <div class="text-dark mb-2 small">
                <?= esc((string) ($pemeringkatan['alasan_ditahan'] ?? 'Terdapat nilai IP semester yang sama pada batas peringkat ke-5 sehingga memerlukan penetapan aturan pemecah seri resmi.')) ?>
            </div>
            <?php if ($canManage && $selProgId > 0): ?>
                <div class="d-flex flex-wrap gap-2">
                    <a href="<?= base_url('ketarunaan/beasiswa/kelola-program/' . $selProgId) ?>" class="btn btn-dark btn-sm rounded-pill px-3 bea-touch-ctrl d-inline-flex align-items-center">
                        Tetapkan Aturan Pemecah Seri
                    </a>
                </div>
            <?php endif; ?>
        </div>
    <?php endif; ?>

    <!-- Tabel Hasil Pemeringkatan IP Semester -->
    <div class="ecc-bea-card mb-4">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-1">Daftar Peringkat IP Semester Kelas</h2>
                <div class="ecc-text-muted-aa small">
                    Pemeringkatan menggunakan IP semester pada periode terpilih, bukan IP kumulatif.
                </div>
            </div>
            <div class="d-flex flex-wrap gap-2">
                <?php if ($statusFinal === 'diajukan'): ?>
                    <a href="<?= base_url('ketarunaan/beasiswa/verifikasi?jenis_beasiswa=apresiasi') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 bea-touch-ctrl d-inline-flex align-items-center">
                        Buka Antrean Verifikasi
                    </a>
                <?php endif; ?>
                <?php if ($canManage && $pemeringkatan && !$isDitahan && in_array($statusFinal, ['draf', 'dikembalikan'], true)): ?>
                    <form method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/ajukan/' . (int) $pemeringkatan['id']) ?>"
                          onsubmit="return window.eccBeaConfirmSubmit(event, 'Ajukan Kandidat Apresiasi?', 'Kandidat terbaik kelas akan dikirim ke antrean verifikasi dan penetapan.', 'Ya, Ajukan');">
                        <?= csrf_field() ?>
                        <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 btn-tactile bea-touch-ctrl">
                            <i class="bi bi-send me-1" aria-hidden="true"></i> Ajukan Kandidat ke Verifikasi
                        </button>
                    </form>
                <?php endif; ?>
            </div>
        </div>

        <div class="table-responsive ecc-table-bea-wrap d-none d-md-block">
            <table class="table ecc-table-bea mb-0" data-sortable-table="true">
                <thead>
                    <tr>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="0"><span>Peringkat</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="1"><span>Nomor Taruna</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="2"><span>Nama Taruna</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="3"><span>Kelas</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="4"><span>IP Semester</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="5"><span>IPK &amp; SKS</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="6"><span>Status Kandidat</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="7"><span>Keterangan</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th class="text-end">KHS</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rankingRows)): ?>
                        <tr>
                            <td colspan="9" class="text-center ecc-text-muted-aa py-4">Belum ada hasil pemeringkatan untuk kelas ini.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($rankingRows as $rr): ?>
                            <?php
                                $stK       = (string) ($rr['status_kandidat'] ?? 'di_luar_5_besar');
                                $akdRr     = $rr['akademik'] ?? [];
                                $ipMetaRr  = $rr['ip_periode_meta'] ?? [];
                                $khsRr     = $rr['khs_periode'] ?? [];
                                $hasIpkRr  = !empty($akdRr['has_nilai']) && ($akdRr['ipk'] ?? null) !== null;
                                $ipkValRr  = $hasIpkRr ? (float) $akdRr['ipk'] : 0.0;
                                $sksSemRr  = (int) ($ipMetaRr['sks_lulus'] ?? 0);
                                $mkDSemRr  = (int) ($ipMetaRr['jumlah_mk_d'] ?? 0);
                                $mkESemRr  = (int) ($ipMetaRr['jumlah_mk_e'] ?? 0);
                                $profilAkdUrl = base_url('ketarunaan/taruna/profil/' . rawurlencode((string) $rr['nomor_taruna']) . '?tab=nilai-akademik');
                            ?>
                            <tr class="<?= !empty($rr['is_seri']) ? 'ecc-tie-row' : '' ?>">
                                <td class="ecc-num fw-bold" data-sort-val="<?= (int) $rr['peringkat'] ?>">#<?= (int) $rr['peringkat'] ?></td>
                                <td class="ecc-num" data-sort-val="<?= esc((string) $rr['nomor_taruna']) ?>"><?= esc((string) $rr['nomor_taruna']) ?></td>
                                <td class="fw-semibold" data-sort-val="<?= esc(strtolower((string) $rr['nama_snapshot'])) ?>">
                                    <a href="<?= esc($profilAkdUrl) ?>" class="text-decoration-none text-dark fw-semibold"><?= esc((string) $rr['nama_snapshot']) ?></a>
                                </td>
                                <td data-sort-val="<?= esc(strtolower((string) $rr['kelas_snapshot'])) ?>"><?= esc((string) $rr['kelas_snapshot']) ?></td>
                                <td class="ecc-num" data-sort-val="<?= number_format((float) $rr['ip_semester'], 2, '.', '') ?>">
                                    <div class="fw-bold text-primary"><?= number_format((float) $rr['ip_semester'], 2, ',', '.') ?></div>
                                    <?php if ($sksSemRr > 0): ?>
                                        <div class="ecc-text-muted-aa" style="font-size: 0.75rem;"><?= $sksSemRr ?> SKS<?= $mkESemRr > 0 ? ' • ' . $mkESemRr . ' E' : ($mkDSemRr > 0 ? ' • ' . $mkDSemRr . ' D' : '') ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="ecc-num" data-sort-val="<?= number_format($ipkValRr, 2, '.', '') ?>">
                                    <?php if ($hasIpkRr): ?>
                                        <div class="fw-semibold text-dark"><?= number_format($ipkValRr, 2, ',', '.') ?></div>
                                        <div class="ecc-text-muted-aa" style="font-size: 0.75rem;"><?= (int) ($akdRr['total_sks_lulus'] ?? 0) ?> SKS total</div>
                                    <?php else: ?>
                                        <span class="ecc-text-muted-aa">-</span>
                                    <?php endif; ?>
                                </td>
                                <td data-sort-val="<?= esc($stK) ?>">
                                    <?php if ($stK === 'kandidat'): ?>
                                        <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-1">Kandidat Terpilih</span>
                                    <?php elseif ($stK === 'seri_kelima'): ?>
                                        <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1">Seri Batas Kuota</span>
                                    <?php else: ?>
                                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1">Di Luar Kuota</span>
                                    <?php endif; ?>
                                </td>
                                <td class="ecc-text-muted-aa small" data-sort-val="<?= esc(strtolower((string) ($rr['catatan'] ?: '-'))) ?>"><?= esc((string) ($rr['catatan'] ?: '-')) ?></td>
                                <td class="text-end text-nowrap">
                                    <?php if (!empty($khsRr)): ?>
                                        <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 js-btn-khs-apr"
                                                data-nama="<?= esc((string) $rr['nama_snapshot']) ?>"
                                                data-nim="<?= esc((string) $rr['nomor_taruna']) ?>"
                                                data-ips="<?= number_format((float) $rr['ip_semester'], 2, ',', '.') ?>"
                                                data-ipk="<?= $hasIpkRr ? number_format($ipkValRr, 2, ',', '.') : '-' ?>"
                                                data-profil-url="<?= esc($profilAkdUrl) ?>"
                                                data-khs="<?= esc(json_encode($khsRr, JSON_UNESCAPED_UNICODE)) ?>">
                                            KHS
                                        </button>
                                    <?php else: ?>
                                        <a href="<?= esc($profilAkdUrl) ?>" class="btn btn-light border btn-sm rounded-pill px-3">Profil</a>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- Kartu Mobile Peringkat Kelas -->
        <div class="d-md-none d-flex flex-column gap-3">
            <?php if (empty($rankingRows)): ?>
                <div class="text-center ecc-text-muted-aa py-3 small">Belum ada hasil pemeringkatan untuk kelas ini.</div>
            <?php else: ?>
                <?php foreach ($rankingRows as $rr): ?>
                    <?php
                        $stK       = (string) ($rr['status_kandidat'] ?? 'di_luar_5_besar');
                        $akdRrMob  = $rr['akademik'] ?? [];
                        $khsRrMob  = $rr['khs_periode'] ?? [];
                        $hasIpkMob = !empty($akdRrMob['has_nilai']) && ($akdRrMob['ipk'] ?? null) !== null;
                        $profilAkdMob = base_url('ketarunaan/taruna/profil/' . rawurlencode((string) $rr['nomor_taruna']) . '?tab=nilai-akademik');
                    ?>
                    <div class="border rounded-3 p-3 <?= !empty($rr['is_seri']) ? 'ecc-tie-row' : 'bg-white' ?>">
                        <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                            <div>
                                <div class="fw-bold text-dark ecc-num">#<?= (int) $rr['peringkat'] ?> &bull; <?= esc((string) $rr['nama_snapshot']) ?></div>
                                <div class="ecc-text-muted-aa ecc-num" style="font-size: 0.75rem;">
                                    <?= esc((string) $rr['nomor_taruna']) ?> &bull; <?= esc((string) $rr['kelas_snapshot']) ?>
                                    <?php if ($hasIpkMob): ?>
                                        &bull; IPK <?= number_format((float) $akdRrMob['ipk'], 2, ',', '.') ?>
                                    <?php endif; ?>
                                </div>
                            </div>
                            <span class="fw-bold text-primary ecc-num fs-5"><?= number_format((float) $rr['ip_semester'], 2, ',', '.') ?></span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mt-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <?php if ($stK === 'kandidat'): ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-1">Kandidat Terpilih</span>
                                <?php elseif ($stK === 'seri_kelima'): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1">Seri Batas Kuota</span>
                                <?php else: ?>
                                    <span class="badge bg-light text-dark border rounded-pill px-3 py-1">Di Luar Kuota</span>
                                <?php endif; ?>
                                <?php if (!empty($rr['catatan'])): ?>
                                    <span class="ecc-text-muted-aa small"><?= esc((string) $rr['catatan']) ?></span>
                                <?php endif; ?>
                            </div>
                            <?php if (!empty($khsRrMob)): ?>
                                <button type="button" class="btn btn-light border btn-sm rounded-pill px-3 bea-touch-ctrl js-btn-khs-apr"
                                        data-nama="<?= esc((string) $rr['nama_snapshot']) ?>"
                                        data-nim="<?= esc((string) $rr['nomor_taruna']) ?>"
                                        data-ips="<?= number_format((float) $rr['ip_semester'], 2, ',', '.') ?>"
                                        data-ipk="<?= $hasIpkMob ? number_format((float) $akdRrMob['ipk'], 2, ',', '.') : '-' ?>"
                                        data-profil-url="<?= esc($profilAkdMob) ?>"
                                        data-khs="<?= esc(json_encode($khsRrMob, JSON_UNESCAPED_UNICODE)) ?>">
                                    Lihat KHS
                                </button>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>

    <?php if (!empty($riwayatVersi)): ?>
        <div class="ecc-bea-card">
            <h2 class="h6 fw-bold text-dark mb-3">Riwayat Versi Pemeringkatan Kelas</h2>
            <div class="d-flex flex-column gap-2">
                <?php foreach ($riwayatVersi as $rv): ?>
                    <div class="p-3 rounded-3 border bg-light d-flex flex-wrap justify-content-between align-items-center gap-2 small">
                        <div>
                            <span class="fw-bold text-dark ecc-num"><?= esc((string) $rv['kode_versi']) ?></span>
                            <span class="ecc-text-muted-aa ms-2">Oleh: <strong><?= esc((string) ($rv['diproses_oleh'] ?: '-')) ?></strong></span>
                        </div>
                        <div class="d-flex flex-wrap align-items-center gap-2 ecc-num">
                            <span class="ecc-text-muted-aa"><?= (int) $rv['jumlah_kandidat'] ?> kandidat / <?= (int) $rv['populasi_kelas'] ?> taruna</span>
                            <span class="badge bg-white text-dark border rounded-pill px-3 py-1"><?= esc(ucwords(str_replace('_', ' ', (string) $rv['status_finalisasi']))) ?></span>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</div>

<!-- Modal Rincian KHS Semester Kandidat -->
<div class="modal fade" id="modalRincianKhsApr" tabindex="-1" aria-labelledby="modalRincianKhsAprLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom px-4 py-3">
                <div>
                    <h2 class="h6 modal-title fw-bold text-dark mb-0" id="modalRincianKhsAprLabel">Rincian Kartu Hasil Studi (KHS)</h2>
                    <div id="khsAprSubtitle" class="ecc-text-muted-aa ecc-num small">-</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="table-responsive ecc-table-bea-wrap">
                    <table class="table ecc-table-bea mb-0" data-sortable-table="true">
                        <thead>
                            <tr>
                                <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="0"><span>Kode MK</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="1"><span>Mata Kuliah</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="2"><span>SKS</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="3"><span>Nilai Akhir</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="4"><span>Huruf</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="5"><span>Mutu</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                            </tr>
                        </thead>
                        <tbody id="khsAprTbody"></tbody>
                    </table>
                </div>
            </div>
            <div class="modal-footer border-top px-4 py-3">
                <a href="#" id="khsAprProfilLink" class="btn btn-outline-primary rounded-pill px-3 bea-touch-ctrl d-inline-flex align-items-center">Buka Transkrip Lengkap</a>
                <button type="button" class="btn btn-light border rounded-pill px-4 bea-touch-ctrl" data-bs-dismiss="modal">Tutup</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal Impor Nilai SIAKAD (.xls/.xlsx) & IP CSV -->
<?php if ($canManage): ?>
<div class="modal fade" id="modalImporIp" tabindex="-1" aria-labelledby="modalImporIpLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <div class="modal-header border-bottom pb-3">
                <div>
                    <h2 class="h5 modal-title fw-bold mb-0" id="modalImporIpLabel">Impor Nilai Akademik Taruna</h2>
                    <span class="ecc-text-muted-aa small">Sinkronisasi nilai mata kuliah SIAKAD atau rekap IP CSV</span>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <ul class="nav nav-pills gap-2 mb-3" role="tablist">
                    <li class="nav-item" role="presentation">
                        <button class="nav-link active rounded-pill px-3 py-1 small fw-semibold bea-touch-ctrl" id="tab-impor-siakad-btn" data-bs-toggle="pill" data-bs-target="#pane-impor-siakad" type="button" role="tab" aria-controls="pane-impor-siakad" aria-selected="true">
                            Ekspor SIAKAD (.xls / .xlsx)
                        </button>
                    </li>
                    <li class="nav-item" role="presentation">
                        <button class="nav-link rounded-pill px-3 py-1 small fw-semibold bea-touch-ctrl" id="tab-impor-csv-btn" data-bs-toggle="pill" data-bs-target="#pane-impor-csv" type="button" role="tab" aria-controls="pane-impor-csv" aria-selected="false">
                            Rekap IP (.csv)
                        </button>
                    </li>
                </ul>

                <div class="tab-content">
                    <div class="tab-pane fade show active" id="pane-impor-siakad" role="tabpanel" aria-labelledby="tab-impor-siakad-btn">
                        <form id="formImporNilaiSiakad" method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/impor-siakad') ?>" enctype="multipart/form-data" data-lock-submit="true">
                            <?= csrf_field() ?>
                            <p class="ecc-text-muted-aa mb-3 small">
                                Unggah berkas nilai mata kuliah dari SIAKAD PKTJ (seperti <code>QNilaimhs.xls</code>). Nilai akhir dikonversi otomatis ke skala resmi PKTJ (A s.d. E) dan rekap IP semester diperbarui.
                            </p>
                            <div class="mb-3">
                                <label for="berkas_nilai_siakad" class="form-label fw-semibold">Berkas Nilai SIAKAD (.xls / .xlsx) <span class="text-danger">*</span></label>
                                <input type="file" id="berkas_nilai_siakad" name="berkas_nilai_siakad" class="form-control ecc-control-sm" accept=".xls,.xlsx" required>
                                <div class="form-text">Maksimal 10 MB. Kolom wajib memuat NIM, kode mata kuliah, SKS, dan nilai akhir.</div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                <button type="button" class="btn btn-light border rounded-pill px-3 bea-touch-ctrl" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary rounded-pill px-4 btn-tactile bea-touch-ctrl">Impor &amp; Sinkronkan</button>
                            </div>
                        </form>
                    </div>

                    <div class="tab-pane fade" id="pane-impor-csv" role="tabpanel" aria-labelledby="tab-impor-csv-btn">
                        <form id="formImporIpCsv" method="post" action="<?= base_url('ketarunaan/beasiswa/apresiasi/impor-ip/preview') ?>" enctype="multipart/form-data" data-lock-submit="true">
                            <?= csrf_field() ?>
                            <p class="ecc-text-muted-aa mb-3 small">
                                Sistem memeriksa setiap baris terlebih dahulu. Nilai di luar rentang 0,00 sampai 4,00 atau taruna tidak terdaftar akan ditandai sebelum disimpan.
                            </p>
                            <div class="mb-3">
                                <label for="modal_periode_nilai_id" class="form-label fw-semibold">Periode Semester Nilai <span class="text-danger">*</span></label>
                                <select id="modal_periode_nilai_id" name="periode_nilai_id" class="form-select ecc-control-sm" required>
                                    <?php foreach (($refs['tahun_akademik'] ?? []) as $ta): ?>
                                        <option value="<?= (int) $ta['id'] ?>" <?= (int) $ta['id'] === $periodeId ? 'selected' : '' ?>>
                                            <?= esc($ta['kode_tahun']) ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            <div class="mb-3">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <label for="csv_nilai_ip" class="form-label fw-semibold mb-0">Pilih Berkas CSV <span class="text-danger">*</span></label>
                                    <a href="<?= base_url('ketarunaan/beasiswa/apresiasi/impor-ip/templat') ?>" class="small fw-semibold text-decoration-none">
                                        <i class="bi bi-download me-1" aria-hidden="true"></i>Unduh Contoh CSV
                                    </a>
                                </div>
                                <input type="file" id="csv_nilai_ip" name="csv_nilai_ip" class="form-control ecc-control-sm" accept=".csv,.txt" required>
                                <div class="form-text">Format kolom: <code>nomor_taruna,ip_semester,sks_lulus</code> (maksimal 2 MB).</div>
                            </div>
                            <div class="d-flex justify-content-end gap-2 pt-2 border-top">
                                <button type="button" class="btn btn-light border rounded-pill px-3 bea-touch-ctrl" data-bs-dismiss="modal">Batal</button>
                                <button type="submit" class="btn btn-primary rounded-pill px-4 btn-tactile bea-touch-ctrl">Periksa &amp; Pratinjau</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
<?php endif; ?>
<?= $this->endSection() ?>

<?= $this->section('scripts') ?>
<?= $this->include('ketarunaan/beasiswa/_scripts_common') ?>
<script>
document.addEventListener('DOMContentLoaded', function() {
    var formCsv = document.getElementById('formImporIpCsv');
    var fileCsv = document.getElementById('csv_nilai_ip');
    if (formCsv && fileCsv) {
        formCsv.addEventListener('submit', function(e) {
            var file = fileCsv.files && fileCsv.files[0];
            if (!file) {
                e.preventDefault();
                window.eccBeaShowMessage('Berkas Wajib Dipilih', 'Pilih berkas CSV terlebih dahulu.');
                return;
            }
            if (file.size > 2 * 1024 * 1024) {
                e.preventDefault();
                window.eccBeaShowMessage('Berkas Terlalu Besar', 'Ukuran berkas CSV maksimal 2 MB.');
                return;
            }
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            if (ext !== 'csv' && ext !== 'txt') {
                e.preventDefault();
                window.eccBeaShowMessage('Format Tidak Sesuai', 'Berkas harus berformat .csv atau .txt.');
            }
        });
    }

    var formSiakad = document.getElementById('formImporNilaiSiakad');
    var fileSiakad = document.getElementById('berkas_nilai_siakad');
    if (formSiakad && fileSiakad) {
        formSiakad.addEventListener('submit', function(e) {
            var file = fileSiakad.files && fileSiakad.files[0];
            if (!file) {
                e.preventDefault();
                window.eccBeaShowMessage('Berkas Wajib Dipilih', 'Pilih berkas nilai SIAKAD terlebih dahulu.');
                return;
            }
            if (file.size > 10 * 1024 * 1024) {
                e.preventDefault();
                window.eccBeaShowMessage('Berkas Terlalu Besar', 'Ukuran berkas maksimal 10 MB.');
                return;
            }
            var ext = (file.name.split('.').pop() || '').toLowerCase();
            if (ext !== 'xls' && ext !== 'xlsx') {
                e.preventDefault();
                window.eccBeaShowMessage('Format Tidak Sesuai', 'Berkas harus berformat .xls atau .xlsx.');
            }
        });
    }

    var modalKhsEl   = document.getElementById('modalRincianKhsApr');
    var khsTbody     = document.getElementById('khsAprTbody');
    var khsSub       = document.getElementById('khsAprSubtitle');
    var khsProfilBtn = document.getElementById('khsAprProfilLink');
    var khsModalInst = (modalKhsEl && typeof bootstrap !== 'undefined') ? new bootstrap.Modal(modalKhsEl) : null;

    document.querySelectorAll('.js-btn-khs-apr').forEach(function(btn) {
        btn.addEventListener('click', function() {
            if (!khsTbody || !khsModalInst) return;
            var nama      = btn.getAttribute('data-nama') || '-';
            var nim       = btn.getAttribute('data-nim') || '-';
            var ips       = btn.getAttribute('data-ips') || '-';
            var ipk       = btn.getAttribute('data-ipk') || '-';
            var profilUrl = btn.getAttribute('data-profil-url') || '#';
            var rawJson   = btn.getAttribute('data-khs') || '[]';
            var items     = [];
            try { items = JSON.parse(rawJson) || []; } catch (err) { items = []; }

            if (khsSub) {
                khsSub.textContent = nama + ' (' + nim + ') • IPS ' + ips + ' • IPK ' + ipk;
            }
            if (khsProfilBtn) {
                khsProfilBtn.setAttribute('href', profilUrl);
            }

            khsTbody.replaceChildren();
            items.forEach(function(it) {
                var tr = document.createElement('tr');
                var cols = [
                    { text: String(it.kode_matakuliah || '-'), cls: 'ecc-num fw-semibold text-primary' },
                    { text: String(it.nama_matakuliah || '-'), cls: 'fw-medium text-dark' },
                    { text: String(it.sks || 0), cls: 'ecc-num' },
                    { text: Number(it.nilai_angka || 0).toFixed(2).replace('.', ','), cls: 'ecc-num fw-semibold' },
                    { text: String(it.nilai_huruf || '-'), cls: 'fw-bold' },
                    { text: Number(it.mutu || 0).toFixed(2).replace('.', ','), cls: 'ecc-num' }
                ];
                cols.forEach(function(c) {
                    var td = document.createElement('td');
                    td.className = c.cls;
                    td.textContent = c.text;
                    tr.appendChild(td);
                });
                khsTbody.appendChild(tr);
            });
            khsModalInst.show();
        });
    });
});
</script>
<?= $this->endSection() ?>
