<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Rekap Remunerasi Tugas Tambahan <?= esc($namaBulan) ?> <?= (int) $tahun ?></title>
    <style>
        body {
            font-family: "DejaVu Sans", sans-serif;
            font-size: 9pt;
            color: #1e293b;
            margin: 16px;
        }
        .kop {
            width: 100%;
            border-bottom: 2px solid #0f172a;
            padding-bottom: 8px;
            margin-bottom: 14px;
        }
        .kop td {
            vertical-align: middle;
        }
        .kop-title {
            font-size: 11pt;
            font-weight: bold;
            text-transform: uppercase;
        }
        .kop-sub {
            font-size: 9pt;
            color: #334155;
        }
        .doc-title {
            text-align: center;
            font-size: 11pt;
            font-weight: bold;
            margin: 8px 0 4px 0;
            text-transform: uppercase;
        }
        .doc-meta {
            text-align: center;
            font-size: 8.5pt;
            color: #475569;
            margin-bottom: 12px;
        }
        table.rekap {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 16px;
        }
        table.rekap th,
        table.rekap td {
            border: 1px solid #cbd5e1;
            padding: 6px 8px;
            vertical-align: top;
        }
        table.rekap th {
            background-color: #1e3a5f;
            color: #ffffff;
            font-size: 8pt;
            text-transform: uppercase;
            text-align: center;
        }
        .text-center { text-align: center; }
        .text-right { text-align: right; }
        .fw-bold { font-weight: bold; }
        .muted { color: #64748b; font-size: 8pt; }
        .ttd-wrap {
            width: 100%;
            margin-top: 20px;
        }
        .ttd-wrap td {
            width: 50%;
            vertical-align: top;
            text-align: center;
        }
    </style>
</head>
<body>
<?php
$rows    = $recap['rows'] ?? [];
$summary = $recap['summary'] ?? ['total_pegawai' => 0, 'total_dokumen' => 0, 'total_bobot_dibayar' => 0];
$fmtPct  = static fn ($v): string => number_format((float) $v, 2, ',', '.') . '%';
?>
    <table class="kop">
        <tr>
            <td style="width: 58px;">
                <?php if (!empty($logoBase64)): ?>
                    <img src="<?= $logoBase64 ?>" alt="Logo PKTJ" style="width: 48px; height: 48px;">
                <?php endif; ?>
            </td>
            <td>
                <div class="kop-title">Politeknik Keselamatan Transportasi Jalan (PKTJ) Tegal</div>
                <div class="kop-sub">Evidence Command Center (ECC) &mdash; Rekapitulasi Penilaian Tugas Tambahan Remunerasi BLU (SK Direktur Nomor KP-PKTJ 467 Tahun 2026)</div>
            </td>
        </tr>
    </table>

    <div class="doc-title">Daftar Akumulasi Tambahan Remunerasi Tugas Tambahan (Jenis 3)</div>
    <div class="doc-meta">
        Periode: <strong><?= esc($namaBulan) ?> <?= (int) $tahun ?></strong> &middot;
        Unit Kerja: <strong><?= esc($unitNamaFilter) ?></strong> &middot;
        Pegawai Penerima: <strong><?= (int) $summary['total_pegawai'] ?></strong> &middot;
        Dokumen Disetujui: <strong><?= (int) $summary['total_dokumen'] ?></strong>
    </div>

    <table class="rekap">
        <thead>
            <tr>
                <th style="width: 4%;">No</th>
                <th style="width: 16%;">NIP</th>
                <th style="width: 18%;">Nama Pegawai</th>
                <th style="width: 16%;">Unit Kerja</th>
                <th style="width: 28%;">Rincian Dokumen Disetujui</th>
                <th style="width: 9%;">Bruto</th>
                <th style="width: 9%;">Dibayar</th>
            </tr>
        </thead>
        <tbody>
            <?php if (!empty($rows)): ?>
                <?php foreach ($rows as $i => $emp): ?>
                    <tr>
                        <td class="text-center"><?= $i + 1 ?></td>
                        <td><?= esc($emp['nip']) ?></td>
                        <td>
                            <div class="fw-bold"><?= esc($emp['nama_lengkap']) ?></div>
                            <div class="muted"><?= esc($emp['jabatan']) ?></div>
                        </td>
                        <td><?= esc($emp['unit']) ?></td>
                        <td>
                            <?php foreach (($emp['items'] ?? []) as $it): ?>
                                <div style="margin-bottom: 3px;">
                                    &bull; <?= esc($it['judul_kegiatan']) ?>
                                    <span class="muted">(<?= esc($it['nama_level'] ?? '-') ?>, <?= number_format((float) ($it['persentase_capaian'] ?? 100), 0, ',', '.') ?>% = <?= $fmtPct($it['bobot_final'] ?? 0) ?>)</span>
                                </div>
                            <?php endforeach; ?>
                        </td>
                        <td class="text-right"><?= $fmtPct($emp['bobot_bruto']) ?></td>
                        <td class="text-right fw-bold"><?= $fmtPct($emp['bobot_dibayar']) ?></td>
                    </tr>
                <?php endforeach; ?>
            <?php else: ?>
                <tr>
                    <td colspan="7" class="text-center">Belum ada Tugas Tambahan Jenis 3 yang disetujui pada periode ini.</td>
                </tr>
            <?php endif; ?>
        </tbody>
    </table>

    <table class="ttd-wrap">
        <tr>
            <td>
                Mengetahui,<br>
                Kepala Bagian Keuangan, Umum, dan Kerjasama
                <br><br><br><br>
                <strong>______________________________</strong>
            </td>
            <td>
                Tegal, <?= esc($namaBulan) ?> <?= (int) $tahun ?><br>
                Ketua Tim Substansi Bidang Umum / Pengelola Remunerasi
                <br><br><br><br>
                <strong>______________________________</strong>
            </td>
        </tr>
    </table>
</body>
</html>
