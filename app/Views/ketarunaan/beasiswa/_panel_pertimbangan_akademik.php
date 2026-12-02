<?php
/**
 * Panel Pertimbangan Nilai & Transkrip Akademik Taruna
 * Digunakan bersama pada halaman Verifikasi Kelayakan & Detail Penetapan SK Beasiswa.
 */
$transkripBea   = $detail['transkrip_akademik'] ?? [];
$ringkasanBea   = $transkripBea['summary'] ?? [];
$semesterBea    = $transkripBea['semester_list'] ?? [];
$mkBea          = $transkripBea['matakuliah_rows'] ?? [];
$rekBea         = $ringkasanBea['rekomendasi_beasiswa'] ?? [];
$hasNilaiBea    = !empty($ringkasanBea['has_nilai']) && ($ringkasanBea['ipk'] ?? null) !== null;
$nimBea         = (string) (($detail['penerima']['nomor_taruna'] ?? '') ?: '');
$selfViewBea    = !empty($isSelfTaruna);
$rankLastBea    = $ringkasanBea['peringkat_kelas_terakhir'] ?? null;
$popLastBea     = $ringkasanBea['populasi_kelas_terakhir'] ?? null;
$mkDBea         = (int) ($ringkasanBea['jumlah_mk_d'] ?? 0);
$mkEBea         = (int) ($ringkasanBea['jumlah_mk_e'] ?? 0);
?>
<div class="ecc-bea-card mb-4">
    <div class="d-flex flex-column flex-md-row justify-content-between align-items-md-center gap-2 mb-3">
        <div>
            <div class="d-flex flex-wrap align-items-center gap-2 mb-1">
                <h2 class="h6 fw-bold text-dark mb-0">Pertimbangan Nilai &amp; Transkrip Akademik</h2>
                <?php if (!empty($rekBea['label'])): ?>
                    <span class="badge border rounded-pill px-3 py-1 fw-semibold <?= esc($rekBea['badge_class'] ?? 'bg-secondary-subtle text-secondary-emphasis') ?>" style="font-size: 0.75rem;">
                        <?= esc($rekBea['label']) ?>
                    </span>
                <?php endif; ?>
            </div>
            <?php if (!empty($rekBea['catatan'])): ?>
                <div class="ecc-text-muted-aa small"><?= esc($rekBea['catatan']) ?></div>
            <?php endif; ?>
        </div>
        <?php if ($nimBea !== ''): ?>
            <div class="flex-shrink-0">
                <a href="<?= base_url('ketarunaan/taruna/profil/' . rawurlencode($nimBea) . '?tab=nilai-akademik') ?>" class="btn btn-outline-primary btn-sm rounded-pill px-3 bea-touch-ctrl d-inline-flex align-items-center">
                    <?= $selfViewBea ? 'Lihat Transkrip Saya' : 'Buka Profil Akademik' ?>
                </a>
            </div>
        <?php endif; ?>
    </div>

    <?php if (!$hasNilaiBea): ?>
        <div class="p-3 rounded-3 border bg-light ecc-text-muted-aa small">
            Taruna belum memiliki rekap nilai semester selesai pada transkrip akademik (misalnya semester pertama yang sedang berjalan).
        </div>
    <?php else: ?>
        <div class="row g-2 mb-3">
            <div class="col-6 col-xl-3">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">IPK Kumulatif</div>
                    <div class="fw-bold text-dark ecc-num my-1" style="font-size: 1.15rem;">
                        <?= number_format((float) $ringkasanBea['ipk'], 2, ',', '.') ?>
                    </div>
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;"><?= esc($ringkasanBea['predikat_ipk'] ?? '-') ?></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">IPS Terakhir</div>
                    <div class="fw-bold text-primary ecc-num my-1" style="font-size: 1.15rem;">
                        <?= ($ringkasanBea['ips_terakhir'] ?? null) !== null ? number_format((float) $ringkasanBea['ips_terakhir'], 2, ',', '.') : '-' ?>
                    </div>
                    <div class="ecc-text-muted-aa ecc-num" style="font-size: 0.75rem;">Sem <?= (int) ($ringkasanBea['semester_terakhir'] ?? 0) ?></div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">SKS Lulus / Tempuh</div>
                    <div class="fw-bold text-dark ecc-num my-1" style="font-size: 1.15rem;">
                        <?= (int) ($ringkasanBea['total_sks_lulus'] ?? 0) ?> / <?= (int) ($ringkasanBea['total_sks_tempuh'] ?? 0) ?>
                    </div>
                    <div class="ecc-text-muted-aa ecc-num" style="font-size: 0.75rem;"><?= (int) ($ringkasanBea['total_mk'] ?? 0) ?> mata kuliah</div>
                </div>
            </div>
            <div class="col-6 col-xl-3">
                <div class="p-3 rounded-3 border bg-light h-100">
                    <div class="ecc-text-muted-aa" style="font-size: 0.75rem;">Peringkat &amp; Nilai D/E</div>
                    <div class="fw-bold text-dark ecc-num my-1" style="font-size: 1.15rem;">
                        <?= ($rankLastBea !== null && $popLastBea !== null) ? ('#' . (int) $rankLastBea . ' / ' . (int) $popLastBea) : '-' ?>
                    </div>
                    <div class="ecc-num <?= $mkEBea > 0 ? 'text-danger fw-semibold' : ($mkDBea > 0 ? 'text-warning-emphasis fw-semibold' : 'ecc-text-muted-aa') ?>" style="font-size: 0.75rem;">
                        Nilai D: <?= $mkDBea ?> &bull; Nilai E: <?= $mkEBea ?>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tabel Tren IPS per Semester -->
        <div class="table-responsive ecc-table-bea-wrap d-none d-md-block mb-3">
            <table class="table ecc-table-bea mb-0" data-sortable-table="true">
                <thead>
                    <tr>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="0"><span>Sem</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="1"><span>Periode</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="2"><span>SKS Lulus</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="3"><span>IP Semester</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="4"><span>IPK Kumulatif</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="5"><span>Peringkat</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                        <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="6"><span>Catatan</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($semesterBea as $sb): ?>
                        <?php
                            $sbD = (int) ($sb['jumlah_mk_d'] ?? 0);
                            $sbE = (int) ($sb['jumlah_mk_e'] ?? 0);
                        ?>
                        <tr>
                            <td class="ecc-num fw-semibold" data-sort-val="<?= (int) $sb['semester'] ?>">Sem <?= (int) $sb['semester'] ?></td>
                            <td data-sort-val="<?= esc($sb['periode_label']) ?>"><?= esc($sb['periode_label']) ?></td>
                            <td class="ecc-num" data-sort-val="<?= (int) $sb['sks_lulus'] ?>"><?= (int) $sb['sks_lulus'] ?> / <?= (int) $sb['sks_tempuh'] ?></td>
                            <td class="ecc-num fw-bold text-primary" data-sort-val="<?= number_format((float) $sb['ips'], 2, '.', '') ?>"><?= number_format((float) $sb['ips'], 2, ',', '.') ?></td>
                            <td class="ecc-num fw-semibold" data-sort-val="<?= number_format((float) $sb['ipk_kumulatif'], 2, '.', '') ?>"><?= number_format((float) $sb['ipk_kumulatif'], 2, ',', '.') ?></td>
                            <td class="ecc-num" data-sort-val="<?= !empty($sb['peringkat_kelas']) ? (int) $sb['peringkat_kelas'] : 9999 ?>">
                                <?= (!empty($sb['peringkat_kelas']) && !empty($sb['populasi_kelas'])) ? ('#' . (int) $sb['peringkat_kelas'] . ' / ' . (int) $sb['populasi_kelas']) : '-' ?>
                            </td>
                            <td data-sort-val="<?= ($sbE * 100) + $sbD ?>">
                                <?php if ($sbE > 0): ?>
                                    <span class="badge bg-danger-subtle text-danger-emphasis border border-danger-subtle rounded-pill px-3 py-1"><?= $sbE ?> E</span>
                                <?php elseif ($sbD > 0): ?>
                                    <span class="badge bg-warning-subtle text-warning-emphasis border border-warning-subtle rounded-pill px-3 py-1"><?= $sbD ?> D</span>
                                <?php else: ?>
                                    <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle rounded-pill px-3 py-1">Lulus</span>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Kartu Mobile Tren IPS -->
        <div class="d-md-none d-flex flex-column gap-2 mb-3">
            <?php foreach ($semesterBea as $sb): ?>
                <div class="border rounded-3 p-3 bg-white">
                    <div class="d-flex justify-content-between align-items-center gap-2 mb-1">
                        <span class="fw-bold text-dark ecc-num small">Sem <?= (int) $sb['semester'] ?> &bull; <?= esc($sb['periode_label']) ?></span>
                        <span class="fw-bold text-primary ecc-num">IPS <?= number_format((float) $sb['ips'], 2, ',', '.') ?></span>
                    </div>
                    <div class="ecc-text-muted-aa ecc-num" style="font-size: 0.75rem;">
                        IPK <?= number_format((float) $sb['ipk_kumulatif'], 2, ',', '.') ?> &bull; <?= (int) $sb['sks_lulus'] ?>/<?= (int) $sb['sks_tempuh'] ?> SKS
                        <?php if (!empty($sb['peringkat_kelas']) && !empty($sb['populasi_kelas'])): ?>
                            &bull; Peringkat #<?= (int) $sb['peringkat_kelas'] ?>/<?= (int) $sb['populasi_kelas'] ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <?php if (!empty($mkBea)): ?>
            <div>
                <button class="btn btn-light border btn-sm rounded-pill px-3 bea-touch-ctrl d-inline-flex align-items-center gap-2" type="button" data-bs-toggle="collapse" data-bs-target="#collapseTranskripBea" aria-expanded="false" aria-controls="collapseTranskripBea">
                    <span class="ecc-num">Lihat Rincian <?= count($mkBea) ?> Mata Kuliah</span>
                    <i class="bi bi-chevron-down" aria-hidden="true"></i>
                </button>
                <div class="collapse mt-3" id="collapseTranskripBea">
                    <div class="table-responsive ecc-table-bea-wrap d-none d-md-block">
                        <table class="table ecc-table-bea mb-0" data-sortable-table="true">
                            <thead>
                                <tr>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="0"><span>Sem</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="1"><span>Kode</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="2"><span>Mata Kuliah</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="3"><span>SKS</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="4"><span>Angka</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="5"><span>Huruf</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                    <th aria-sort="none"><button type="button" class="bea-sort-btn" data-sort-col="6"><span>Mutu</span><i class="bi bi-arrow-down-up text-muted opacity-50 sort-indicator" aria-hidden="true"></i></button></th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($mkBea as $mk): ?>
                                    <?php
                                        $hMk = strtoupper((string) $mk['nilai_huruf']);
                                        $bMkCls = match ($hMk) {
                                            'A', 'AB' => 'bg-success-subtle text-success-emphasis border-success-subtle',
                                            'B', 'BC' => 'bg-primary-subtle text-primary-emphasis border-primary-subtle',
                                            'C'       => 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle',
                                            'D'       => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
                                            default   => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
                                        };
                                    ?>
                                    <tr>
                                        <td class="ecc-num" data-sort-val="<?= (int) $mk['semester'] ?>"><?= (int) $mk['semester'] ?></td>
                                        <td class="ecc-num fw-semibold text-primary" data-sort-val="<?= esc($mk['kode_matakuliah']) ?>"><?= esc($mk['kode_matakuliah']) ?></td>
                                        <td data-sort-val="<?= esc(strtolower($mk['nama_matakuliah'])) ?>"><?= esc($mk['nama_matakuliah']) ?></td>
                                        <td class="ecc-num" data-sort-val="<?= (int) $mk['sks'] ?>"><?= (int) $mk['sks'] ?></td>
                                        <td class="ecc-num fw-semibold" data-sort-val="<?= number_format((float) $mk['nilai_angka'], 2, '.', '') ?>"><?= number_format((float) $mk['nilai_angka'], 2, ',', '.') ?></td>
                                        <td data-sort-val="<?= number_format((float) $mk['bobot_nilai'], 2, '.', '') ?>">
                                            <span class="badge border rounded-pill px-3 py-1 fw-semibold <?= $bMkCls ?>"><?= esc($hMk) ?></span>
                                        </td>
                                        <td class="ecc-num" data-sort-val="<?= number_format((float) $mk['mutu'], 2, '.', '') ?>"><?= number_format((float) $mk['mutu'], 2, ',', '.') ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>

                    <div class="d-md-none d-flex flex-column gap-2">
                        <?php foreach ($mkBea as $mk): ?>
                            <div class="border rounded-3 p-3 bg-white">
                                <div class="d-flex justify-content-between align-items-start gap-2">
                                    <div>
                                        <div class="fw-bold text-dark small"><?= esc($mk['nama_matakuliah']) ?></div>
                                        <div class="ecc-text-muted-aa ecc-num" style="font-size: 0.75rem;"><?= esc($mk['kode_matakuliah']) ?> &bull; Sem <?= (int) $mk['semester'] ?> &bull; <?= (int) $mk['sks'] ?> SKS</div>
                                    </div>
                                    <span class="fw-bold ecc-num text-dark"><?= esc((string) $mk['nilai_huruf']) ?> (<?= number_format((float) $mk['nilai_angka'], 1, ',', '.') ?>)</span>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            </div>
        <?php endif; ?>
    <?php endif; ?>
</div>
