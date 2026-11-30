<?= $this->extend('layouts/ecc2_layout') ?>

<?= $this->section('title') ?>Magang Luar Negeri<?= $this->endSection() ?>

<?= $this->section('styles') ?>
<?= view('partials/_wilayah_styles') ?>
<?= $this->include('ketarunaan/magang_luar_negeri/_styles') ?>
<?= $this->endSection() ?>

<?= $this->section('content') ?>
<?php
$overview     = $overview ?? [];
$programs     = $overview['programs'] ?? [];
$rekapNegara  = $overview['rekap_negara'] ?? [];
$kpi          = $overview['kpi'] ?? [];
$refs         = $refs ?? [];
$perms        = $perms ?? [];
$isSelfTaruna = !empty($perms['is_self_taruna']);
$canManage    = !empty($perms['can_manage']);
$canExec      = !empty($perms['can_exec']);
$tingkatCat   = $refs['tingkat_bahasa'] ?? ketarunaan_magang_tingkat_bahasa_catalog();
?>
<div class="container-fluid px-0">
    <?= $this->include('ketarunaan/magang_luar_negeri/_nav_tabs') ?>

    <?php if ($canExec): ?>
        <!-- 4 KPI Utama untuk Pimpinan & Pengelola -->
        <div class="row g-3 mb-4">
            <div class="col-6 col-xl-3">
                <div class="ecc-mln-kpi">
                    <div class="ecc-text-muted-aa small fw-semibold mb-1">Program Dibuka</div>
                    <div class="h3 fw-bold text-dark ecc-num mb-1"><?= (int) ($kpi['program_dibuka'] ?? 0) ?></div>
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">Siap menerima peminat taruna</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="ecc-mln-kpi">
                    <div class="ecc-text-muted-aa small fw-semibold mb-1">Total Peminat</div>
                    <div class="h3 fw-bold text-primary ecc-num mb-1"><?= (int) ($kpi['total_peminat'] ?? 0) ?></div>
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">Taruna/i terdaftar magang LN</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="ecc-mln-kpi">
                    <div class="ecc-text-muted-aa small fw-semibold mb-1">Peserta Pelatihan Bahasa</div>
                    <div class="h3 fw-bold text-dark ecc-num mb-1"><?= (int) ($kpi['peserta_pelatihan'] ?? 0) ?></div>
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">Mengikuti pembinaan bahasa</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="ecc-mln-kpi">
                    <div class="ecc-text-muted-aa small fw-semibold mb-1">Rata-rata Kehadiran &amp; Nilai</div>
                    <div class="h3 fw-bold text-dark ecc-num mb-1">
                        <?= number_format((float) ($kpi['rata_kehadiran'] ?? 0), 1) ?>%
                        <span class="fs-6 fw-semibold ecc-text-muted-aa">/ <?= $kpi['rata_nilai_tes'] !== null ? number_format((float) $kpi['rata_nilai_tes'], 1) : '-' ?></span>
                    </div>
                    <div class="ecc-text-muted-aa ecc-num" style="font-size: 0.75rem;"><?= (int) ($kpi['total_sesi_catat'] ?? 0) ?> catatan sesi tercatat</div>
                </div>
            </div>
        </div>

        <!-- Rekap Negara Tujuan -->
        <div class="ecc-mln-card mb-4">
            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-bold text-dark mb-0">Negara Tujuan Magang</h2>
                    <p class="ecc-text-muted-aa small mb-0">Ringkasan negara tujuan beserta bahasa utama yang disyaratkan.</p>
                </div>
                <?php if ($canManage): ?>
                    <a href="<?= base_url('ketarunaan/magang-luar-negeri/negara') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                        Kelola Negara Tujuan
                    </a>
                <?php endif; ?>
            </div>
            <div class="table-responsive ecc-table-mln-wrap">
                <table class="table ecc-table-mln mb-0">
                    <thead>
                        <tr>
                            <th>Negara Tujuan</th>
                            <th>Bahasa Utama</th>
                            <th>Standar Bahasa</th>
                            <th class="text-end">Program</th>
                            <th class="text-end">Peminat</th>
                            <th class="text-end">Pelatihan</th>
                            <th>Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($rekapNegara)): ?>
                            <tr><td colspan="7" class="text-center ecc-text-muted-aa py-4">Belum ada negara tujuan terdaftar.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rekapNegara as $rn): ?>
                                <tr>
                                    <td class="fw-semibold text-dark"><?= esc((string) $rn['nama_negara']) ?> <span class="ecc-text-muted-aa small ecc-num">(<?= esc((string) $rn['kode_negara']) ?>)</span></td>
                                    <td><?= esc((string) $rn['bahasa_utama']) ?></td>
                                    <td class="ecc-text-muted-aa"><?= esc((string) ($rn['standar_bahasa'] ?: '-')) ?></td>
                                    <td class="text-end ecc-num fw-semibold"><?= (int) $rn['total_program'] ?></td>
                                    <td class="text-end ecc-num fw-semibold text-primary"><?= (int) $rn['total_peminat'] ?></td>
                                    <td class="text-end ecc-num"><?= (int) $rn['total_pelatihan'] ?></td>
                                    <td>
                                        <?php if ((int) ($rn['is_aktif'] ?? 1) === 1): ?>
                                            <span class="badge rounded-pill px-3 py-1 bg-success-subtle text-success-emphasis border border-success-subtle" style="font-size: 0.75rem;">Aktif</span>
                                        <?php else: ?>
                                            <span class="badge rounded-pill px-3 py-1 bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle" style="font-size: 0.75rem;">Nonaktif</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>

    <!-- Daftar Program Magang Luar Negeri -->
    <div class="ecc-mln-card">
        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
            <div>
                <h2 class="h6 fw-bold text-dark mb-0">Program Magang Luar Negeri</h2>
                <p class="ecc-text-muted-aa small mb-0">
                    <?= $isSelfTaruna
                        ? 'Ajukan diri Anda pada program yang berstatus Dibuka dan lengkapi kemampuan bahasa awal.'
                        : 'Kontrol pembukaan pendaftaran peminat serta pantau jumlah taruna pada setiap program.' ?>
                </p>
            </div>
            <?php if ($canExec): ?>
                <a href="<?= base_url('ketarunaan/magang-luar-negeri/pelatihan') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                    Pantau Pelatihan Bahasa
                </a>
            <?php endif; ?>
        </div>

        <?php if (empty($programs)): ?>
            <p class="ecc-text-muted-aa small mb-0">Belum ada program magang luar negeri yang dibuat.</p>
        <?php else: ?>
            <div class="row g-3">
                <?php foreach ($programs as $pr): ?>
                    <?php
                    $pid    = (int) $pr['id'];
                    $isOpen = !empty($pr['is_open_now']);
                    $myPem  = $pr['my_peminat'] ?? null;
                    ?>
                    <div class="col-12 col-lg-6">
                        <div class="mln-prog-box d-flex flex-column justify-content-between">
                            <div>
                                <div class="d-flex flex-wrap justify-content-between align-items-start gap-2 mb-2">
                                    <div>
                                        <div class="small fw-semibold text-primary"><?= esc((string) ($pr['nama_negara'] ?? '-')) ?> &bull; <?= esc((string) ($pr['bahasa_utama'] ?? '-')) ?></div>
                                        <h3 class="h6 fw-bold text-dark mb-0"><?= esc((string) $pr['nama_program']) ?></h3>
                                    </div>
                                    <?= ketarunaan_magang_status_program_badge((string) $pr['status_pendaftaran']) ?>
                                </div>

                                <div class="ecc-text-muted-aa small mb-2">
                                    <?php if (!empty($pr['mitra_penyelenggara'])): ?>
                                        Penyelenggara: <strong class="text-dark"><?= esc((string) $pr['mitra_penyelenggara']) ?></strong><br>
                                    <?php endif; ?>
                                    <?php if (!empty($pr['syarat_bahasa'])): ?>
                                        Syarat Bahasa: <?= esc((string) $pr['syarat_bahasa']) ?>
                                    <?php endif; ?>
                                </div>

                                <div class="d-flex flex-wrap gap-3 small ecc-num ecc-text-muted-aa mb-3">
                                    <span>Kuota: <strong class="text-dark"><?= !empty($pr['kuota']) ? (int) $pr['kuota'] : '-' ?></strong></span>
                                    <span>Peminat: <strong class="text-primary"><?= (int) $pr['total_peminat'] ?></strong></span>
                                    <span>Pelatihan: <strong class="text-dark"><?= (int) $pr['total_pelatihan'] ?></strong></span>
                                    <?php if (!empty($pr['tanggal_buka']) || !empty($pr['tanggal_tutup'])): ?>
                                        <span>Jadwal: <?= esc((string) ($pr['tanggal_buka'] ?: '...')) ?> s.d. <?= esc((string) ($pr['tanggal_tutup'] ?: '...')) ?></span>
                                    <?php endif; ?>
                                </div>
                            </div>

                            <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pt-2 border-top">
                                <?php if ($isSelfTaruna): ?>
                                    <?php if ($myPem): ?>
                                        <div class="d-flex align-items-center gap-2">
                                            <?= ketarunaan_magang_status_peminat_badge((string) $myPem['status_peminat']) ?>
                                            <span class="small ecc-text-muted-aa">Terdaftar</span>
                                        </div>
                                        <a href="<?= base_url('ketarunaan/magang-luar-negeri/peserta/' . (int) $myPem['id']) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                            Lihat Progres Saya
                                        </a>
                                    <?php elseif ($isOpen): ?>
                                        <span class="small text-success fw-semibold">Pendaftaran sedang dibuka</span>
                                        <button type="button"
                                                class="btn btn-primary btn-sm rounded-pill px-3 fw-semibold btn-tactile"
                                                data-bs-toggle="modal"
                                                data-bs-target="#modalDaftarPeminat"
                                                onclick="prefillDaftarModal(<?= $pid ?>, '<?= esc((string) ($pr['bahasa_utama'] ?? ''), 'js') ?>')">
                                            Ajukan Diri
                                        </button>
                                    <?php else: ?>
                                        <span class="small ecc-text-muted-aa">Pendaftaran belum/tidak dibuka</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <div class="d-flex flex-wrap gap-2">
                                        <a href="<?= base_url('ketarunaan/magang-luar-negeri/peminat?program_id=' . $pid) ?>" class="btn btn-light border btn-sm rounded-pill px-3 fw-semibold">
                                            Peminat (<?= (int) $pr['total_peminat'] ?>)
                                        </a>
                                        <a href="<?= base_url('ketarunaan/magang-luar-negeri/pelatihan?program_id=' . $pid) ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 fw-semibold">
                                            Pelatihan Bahasa
                                        </a>
                                    </div>
                                    <?php if ($canManage): ?>
                                        <div class="d-flex flex-wrap gap-1">
                                            <button type="button"
                                                    class="btn btn-light border btn-sm rounded-pill px-3"
                                                    data-bs-toggle="modal"
                                                    data-bs-target="#modalProgramMagang"
                                                    onclick='editProgramModal(<?= json_encode($pr, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_HEX_AMP) ?>)'>
                                                Ubah
                                            </button>
                                            <?php if ($pr['status_pendaftaran'] !== 'dibuka'): ?>
                                                <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/program/' . $pid . '/status') ?>" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status_pendaftaran" value="dibuka">
                                                    <button type="submit" class="btn btn-success btn-sm rounded-pill px-3 fw-semibold">Buka</button>
                                                </form>
                                            <?php else: ?>
                                                <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/program/' . $pid . '/status') ?>" class="d-inline">
                                                    <?= csrf_field() ?>
                                                    <input type="hidden" name="status_pendaftaran" value="ditutup">
                                                    <button type="submit" class="btn btn-outline-danger btn-sm rounded-pill px-3 fw-semibold">Tutup</button>
                                                </form>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php if ($canManage): ?>
<!-- Modal Tambah/Ubah Program Magang -->
<div class="modal fade" id="modalProgramMagang" tabindex="-1" aria-labelledby="modalProgramMagangLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/program/simpan') ?>">
                <?= csrf_field() ?>
                <input type="hidden" name="id" id="progId" value="0">
                <div class="modal-header border-bottom px-4 py-3">
                    <h2 class="modal-title h5 fw-bold text-dark" id="modalProgramMagangLabel">Buat Program Magang Luar Negeri</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12 col-md-6">
                            <label for="progNegara" class="form-label fw-semibold small">Negara Tujuan <span class="text-danger">*</span></label>
                            <select name="negara_id" id="progNegara" class="form-select ecc-control-sm" required>
                                <option value="">-- Pilih Negara --</option>
                                <?php foreach (($refs['negara_list'] ?? []) as $ng): ?>
                                    <option value="<?= (int) $ng['id'] ?>"><?= esc((string) $ng['nama_negara']) ?> (<?= esc((string) $ng['bahasa_utama']) ?>)</option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="progKode" class="form-label fw-semibold small">Kode Program</label>
                            <input type="text" name="kode_program" id="progKode" class="form-control ecc-control-sm" placeholder="Otomatis jika dikosongkan (mis. MLN-JP-2026)">
                        </div>
                        <div class="col-12">
                            <label for="progNama" class="form-label fw-semibold small">Nama Program <span class="text-danger">*</span></label>
                            <input type="text" name="nama_program" id="progNama" class="form-control ecc-control-sm" required placeholder="Contoh: Program Magang Luar Negeri Jepang 2026">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="progMitra" class="form-label fw-semibold small">Mitra / Penyelenggara Pelatihan</label>
                            <input type="text" name="mitra_penyelenggara" id="progMitra" class="form-control ecc-control-sm" placeholder="Contoh: Pusbangkar & LPK Mitra Jepang">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="progKuota" class="form-label fw-semibold small">Kuota</label>
                            <input type="number" name="kuota" id="progKuota" class="form-control ecc-control-sm ecc-num" min="1" placeholder="30">
                        </div>
                        <div class="col-6 col-md-3">
                            <label for="progStatus" class="form-label fw-semibold small">Status Pendaftaran</label>
                            <select name="status_pendaftaran" id="progStatus" class="form-select ecc-control-sm">
                                <option value="dibuka">Dibuka</option>
                                <option value="draf">Draf</option>
                                <option value="ditutup">Ditutup</option>
                            </select>
                        </div>
                        <div class="col-6">
                            <label for="progBuka" class="form-label fw-semibold small">Tanggal Buka (Opsional)</label>
                            <input type="date" name="tanggal_buka" id="progBuka" class="form-control ecc-control-sm ecc-num">
                        </div>
                        <div class="col-6">
                            <label for="progTutup" class="form-label fw-semibold small">Tanggal Tutup (Opsional)</label>
                            <input type="date" name="tanggal_tutup" id="progTutup" class="form-control ecc-control-sm ecc-num">
                        </div>
                        <div class="col-12">
                            <label for="progSyarat" class="form-label fw-semibold small">Syarat / Target Bahasa</label>
                            <input type="text" name="syarat_bahasa" id="progSyarat" class="form-control ecc-control-sm" placeholder="Contoh: Target JLPT N4 atau JFT-Basic A2">
                        </div>
                        <div class="col-12">
                            <label for="progKet" class="form-label fw-semibold small">Keterangan Tambahan</label>
                            <textarea name="keterangan" id="progKet" class="form-control" rows="2"></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Simpan Program</button>
                </div>
            </form>
        </div>
    </div>
</div>
<?php endif; ?>

<?php if (!empty($perms['can_apply'])): ?>
<!-- Modal Pengajuan Minat & Kemampuan Bahasa -->
<div class="modal fade" id="modalDaftarPeminat" tabindex="-1" aria-labelledby="modalDaftarPeminatLabel" aria-hidden="true">
    <div class="modal-dialog modal-lg modal-dialog-centered">
        <div class="modal-content rounded-4 border-0 shadow">
            <form method="post" action="<?= base_url('ketarunaan/magang-luar-negeri/peminat/simpan') ?>">
                <?= csrf_field() ?>
                <div class="modal-header border-bottom px-4 py-3">
                    <h2 class="modal-title h5 fw-bold text-dark" id="modalDaftarPeminatLabel">Ajukan Minat Magang Luar Negeri</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>
                <div class="modal-body p-4">
                    <div class="row g-3">
                        <div class="col-12">
                            <label for="dfProgram" class="form-label fw-semibold small">Program &amp; Negara Tujuan <span class="text-danger">*</span></label>
                            <select name="program_id" id="dfProgram" class="form-select ecc-control-sm" required onchange="syncDaftarBahasa(this)">
                                <option value="">-- Pilih Program --</option>
                                <?php foreach ($programs as $pr): ?>
                                    <?php if ($isSelfTaruna && empty($pr['is_open_now'])) continue; ?>
                                    <option value="<?= (int) $pr['id'] ?>" data-bahasa="<?= esc((string) ($pr['bahasa_utama'] ?? '')) ?>">
                                        <?= esc((string) $pr['nama_negara']) ?> &mdash; <?= esc((string) $pr['nama_program']) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>

                        <?php if (!$isSelfTaruna): ?>
                            <div class="col-12">
                                <label for="dfTaruna" class="form-label fw-semibold small">Taruna/i <span class="text-danger">*</span></label>
                                <select name="nomor_taruna" id="dfTaruna" class="form-select ecc-control-sm js-mln-select2" required>
                                    <option value="">-- Pilih Taruna Aktif --</option>
                                    <?php foreach (($refs['taruna_options'] ?? []) as $tr): ?>
                                        <option value="<?= esc((string) $tr['nomor_taruna']) ?>">
                                            <?= esc($tr['nomor_taruna'] . ' - ' . $tr['nama_lengkap'] . ' (' . ($tr['kode_prodi'] ?: '-') . ' ' . ($tr['tingkat'] ?: '') . ($tr['nama_kelas'] ?: '') . ')') ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                        <?php endif; ?>

                        <div class="col-12 col-md-6">
                            <label for="dfBahasa" class="form-label fw-semibold small">Bahasa yang Dikuasai / Dipelajari <span class="text-danger">*</span></label>
                            <input type="text" name="bahasa_dikuasai" id="dfBahasa" class="form-control ecc-control-sm" required placeholder="Contoh: Bahasa Jepang">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="dfTingkat" class="form-label fw-semibold small">Tingkat Kemampuan Bahasa <span class="text-danger">*</span></label>
                            <select name="tingkat_bahasa" id="dfTingkat" class="form-select ecc-control-sm" required>
                                <?php foreach ($tingkatCat as $tk => $tm): ?>
                                    <option value="<?= esc($tk) ?>" <?= $tk === 'dasar' ? 'selected' : '' ?>><?= esc($tm['label']) ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="dfSertifikat" class="form-label fw-semibold small">Sertifikat Bahasa (Opsional)</label>
                            <input type="text" name="sertifikat_bahasa" id="dfSertifikat" class="form-control ecc-control-sm" placeholder="Contoh: JLPT N5 / JFT-Basic / Belum Ada">
                        </div>
                        <div class="col-12 col-md-6">
                            <label for="dfSkor" class="form-label fw-semibold small">Skor / Level Awal (Opsional)</label>
                            <input type="text" name="skor_bahasa_awal" id="dfSkor" class="form-control ecc-control-sm ecc-num" placeholder="Contoh: 110 / Pemula">
                        </div>
                        <div class="col-12">
                            <label for="dfMotivasi" class="form-label fw-semibold small">Motivasi &amp; Kesiapan</label>
                            <textarea name="motivasi" id="dfMotivasi" class="form-control" rows="2" placeholder="Tuliskan kesiapan Anda mengikuti pelatihan bahasa dan magang luar negeri..."></textarea>
                        </div>
                    </div>
                </div>
                <div class="modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-light border rounded-pill px-4" data-bs-dismiss="modal">Batal</button>
                    <button type="submit" class="btn btn-primary rounded-pill px-4 fw-semibold">Kirim Pengajuan</button>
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
function resetProgramModal() {
    document.getElementById('modalProgramMagangLabel').textContent = 'Buat Program Magang Luar Negeri';
    document.getElementById('progId').value = '0';
    document.getElementById('progNegara').value = '';
    document.getElementById('progKode').value = '';
    document.getElementById('progNama').value = '';
    document.getElementById('progMitra').value = '';
    document.getElementById('progKuota').value = '';
    document.getElementById('progStatus').value = 'dibuka';
    document.getElementById('progBuka').value = '';
    document.getElementById('progTutup').value = '';
    document.getElementById('progSyarat').value = '';
    document.getElementById('progKet').value = '';
}
function editProgramModal(pr) {
    document.getElementById('modalProgramMagangLabel').textContent = 'Ubah Program Magang Luar Negeri';
    document.getElementById('progId').value = pr.id || 0;
    document.getElementById('progNegara').value = pr.negara_id || '';
    document.getElementById('progKode').value = pr.kode_program || '';
    document.getElementById('progNama').value = pr.nama_program || '';
    document.getElementById('progMitra').value = pr.mitra_penyelenggara || '';
    document.getElementById('progKuota').value = pr.kuota || '';
    document.getElementById('progStatus').value = pr.status_pendaftaran || 'dibuka';
    document.getElementById('progBuka').value = pr.tanggal_buka ? String(pr.tanggal_buka).substring(0, 10) : '';
    document.getElementById('progTutup').value = pr.tanggal_tutup ? String(pr.tanggal_tutup).substring(0, 10) : '';
    document.getElementById('progSyarat').value = pr.syarat_bahasa || '';
    document.getElementById('progKet').value = pr.keterangan || '';
}
function prefillDaftarModal(progId, bahasa) {
    var sel = document.getElementById('dfProgram');
    var bhs = document.getElementById('dfBahasa');
    if (sel) sel.value = String(progId);
    if (bhs && bahasa) bhs.value = bahasa;
}
function syncDaftarBahasa(sel) {
    var opt = sel.options[sel.selectedIndex];
    var bhs = document.getElementById('dfBahasa');
    if (opt && bhs) {
        var val = opt.getAttribute('data-bahasa') || '';
        if (val) bhs.value = val;
    }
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
