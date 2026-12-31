<?php

namespace App\Controllers\Kepegawaian;

use App\Controllers\BaseController;
use App\Libraries\Remunerasi\TugasTambahanRemunerasiPolicy;
use App\Libraries\Remunerasi\TugasTambahanRemunerasiService;
use App\Models\TugasTambahanRemunerasiModel;
use App\Models\UnitKerja;
use App\Models\User;
use Config\Services;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class RekapRemunerasiTambahanController extends BaseController
{
    private const BULAN_INDO = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    private TugasTambahanRemunerasiService $service;

    public function __construct()
    {
        $this->service = Services::tugasTambahanRemunerasi();
    }

    private function getCurrentUser(): ?array
    {
        $userId = (int) (session()->get('id') ?? session()->get('user_id') ?? 0);
        if ($userId <= 0) {
            return null;
        }

        return (new User())
            ->select('id, nama_lengkap, nip, username, role, unit, unit_id, jabatan')
            ->find($userId);
    }

    private function checkModuleReady(): bool
    {
        $cfg = $this->service->getConfig();
        return !empty($cfg['enabled']);
    }

    private function redirectModuleDisabled()
    {
        $msg = hasRole('admin')
            ? 'Fitur Tugas Tambahan Remunerasi masih nonaktif. Aktifkan di Pengaturan Sistem untuk mulai menggunakan.'
            : 'Modul Tugas Tambahan Remunerasi belum diaktifkan.';

        return redirect()->to(hasRole('admin') ? 'settings' : 'dashboard')->with('error', $msg);
    }

    public function index()
    {
        $currentUser = $this->getCurrentUser();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canViewMonitoringRekap($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Anda tidak memiliki akses ke halaman ini.');
        }
        if (!$this->checkModuleReady()) {
            return $this->redirectModuleDisabled();
        }

        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $bulan = (int) ($this->request->getGet('bulan') ?? date('n'));
        $unitIdRaw = $this->request->getGet('unit_id');
        $unitId = (!empty($unitIdRaw) && is_numeric($unitIdRaw)) ? (int) $unitIdRaw : null;

        if ($tahun < 2024 || $tahun > 2099) {
            $tahun = (int) date('Y');
        }
        if ($bulan < 1 || $bulan > 12) {
            $bulan = (int) date('n');
        }

        $this->service->maybeTriggerLazyH2Reminders();
        $recap = $this->service->calculateMonthlyRecap($tahun, $bulan, $unitId);

        // Ringkasan status seluruh pengajuan periode ini (untuk kewaspadaan sebelum Cut-Off)
        $statusCounts = [
            'PENDING_UNIT_TUJUAN' => 0,
            'PENDING_ATASAN'      => 0,
            'RETURNED'            => 0,
            'APPROVED'            => 0,
            'REJECTED'            => 0,
            'LOG_HARIAN'          => 0,
        ];

        $stBuilder = (new TugasTambahanRemunerasiModel())
            ->select('tugas_tambahan_remunerasi.status_approval, COUNT(tugas_tambahan_remunerasi.id) AS jml')
            ->join('users AS u', 'u.id = tugas_tambahan_remunerasi.user_id', 'inner')
            ->where('tugas_tambahan_remunerasi.periode_tahun', $tahun)
            ->where('tugas_tambahan_remunerasi.periode_bulan', $bulan);
        if ($unitId !== null && $unitId > 0) {
            $stBuilder->where('COALESCE(tugas_tambahan_remunerasi.unit_asal_id, u.unit_id) =', $unitId, false);
        }
        foreach ($stBuilder->groupBy('tugas_tambahan_remunerasi.status_approval')->findAll() as $sr) {
            $key = (string) ($sr['status_approval'] ?? '');
            if (array_key_exists($key, $statusCounts)) {
                $statusCounts[$key] = (int) $sr['jml'];
            }
        }

        $units = (new UnitKerja())
            ->select('id, nama_unit')
            ->where('(parent_unit IS NULL OR parent_unit != "pimpinan")', null, false)
            ->orderBy('nama_unit', 'ASC')
            ->findAll();

        $data = [
            'title'           => 'Rekap Remunerasi Tugas Tambahan',
            'tahun'           => $tahun,
            'bulan'           => $bulan,
            'unitId'          => $unitId,
            'units'           => $units,
            'recap'           => $recap,
            'statusCounts'    => $statusCounts,
            'canManageCutoff' => TugasTambahanRemunerasiPolicy::canManageCutoff($currentUser),
            'canReopenCutoff' => TugasTambahanRemunerasiPolicy::canReopenCutoff($currentUser),
            'namaBulan'       => self::BULAN_INDO[$bulan] ?? '',
        ];

        return view('kepegawaian/remunerasi_tambahan', $data);
    }

    public function cutoff()
    {
        $currentUser = $this->getCurrentUser();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canManageCutoff($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Hanya Admin atau Kepegawaian yang berwenang menutup buku periode.');
        }
        if (!$this->checkModuleReady()) {
            return $this->redirectModuleDisabled();
        }

        $tahun = (int) ($this->request->getPost('tahun') ?? 0);
        $bulan = (int) ($this->request->getPost('bulan') ?? 0);
        $catatan = trim((string) ($this->request->getPost('catatan') ?? ''));

        if ($tahun < 2024 || $tahun > 2099 || $bulan < 1 || $bulan > 12) {
            return redirect()->back()->with('error', 'Periode yang dipilih tidak valid.');
        }

        $result = $this->service->closePeriodCutoff($currentUser, $tahun, $bulan, $catatan !== '' ? $catatan : null);

        return redirect()->to("kepegawaian/remunerasi-tambahan?tahun={$tahun}&bulan={$bulan}")
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function bukaPeriode()
    {
        $currentUser = $this->getCurrentUser();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canReopenCutoff($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Hanya Admin yang berwenang membuka kembali periode.');
        }
        if (!$this->checkModuleReady()) {
            return $this->redirectModuleDisabled();
        }

        $tahun = (int) ($this->request->getPost('tahun') ?? 0);
        $bulan = (int) ($this->request->getPost('bulan') ?? 0);
        $catatan = trim((string) ($this->request->getPost('catatan') ?? ''));

        if ($tahun < 2024 || $tahun > 2099 || $bulan < 1 || $bulan > 12) {
            return redirect()->back()->with('error', 'Periode yang dipilih tidak valid.');
        }

        $result = $this->service->reopenPeriodCutoff($currentUser, $tahun, $bulan, $catatan !== '' ? $catatan : null);

        return redirect()->to("kepegawaian/remunerasi-tambahan?tahun={$tahun}&bulan={$bulan}")
            ->with($result['success'] ? 'success' : 'error', $result['message']);
    }

    public function exportExcel()
    {
        $currentUser = $this->getCurrentUser();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canViewMonitoringRekap($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak.');
        }
        if (!$this->checkModuleReady()) {
            return $this->redirectModuleDisabled();
        }

        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $bulan = (int) ($this->request->getGet('bulan') ?? date('n'));
        $unitIdRaw = $this->request->getGet('unit_id');
        $unitId = (!empty($unitIdRaw) && is_numeric($unitIdRaw)) ? (int) $unitIdRaw : null;

        $recap = $this->service->calculateMonthlyRecap($tahun, $bulan, $unitId);
        $namaBulan = self::BULAN_INDO[$bulan] ?? (string) $bulan;

        // Ambil peta nama pemeriksa (database-only timestamp: hanya tampil nama pejabat)
        $userNames = [];
        $approverIds = [];
        foreach ($recap['rows'] as $emp) {
            foreach ($emp['items'] as $it) {
                if (!empty($it['approved_1_by'])) $approverIds[] = (int) $it['approved_1_by'];
                if (!empty($it['approved_2_by'])) $approverIds[] = (int) $it['approved_2_by'];
            }
        }
        $approverIds = array_values(array_unique($approverIds));
        if (!empty($approverIds)) {
            foreach ((new User())->select('id, nama_lengkap')->whereIn('id', $approverIds)->findAll() as $uRow) {
                $userNames[(int) $uRow['id']] = (string) $uRow['nama_lengkap'];
            }
        }

        $spreadsheet = new Spreadsheet();
        $spreadsheet->getProperties()
            ->setCreator('Evidence Command Center (ECC) PKTJ')
            ->setTitle("Rekap Remunerasi Tugas Tambahan {$namaBulan} {$tahun}");

        $headerStyle = [
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E3A5F']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ];
        $cellBorder = [
            'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
        ];

        // SHEET 1: REKAP PER PEGAWAI
        $sheet1 = $spreadsheet->getActiveSheet();
        $sheet1->setTitle('Rekap Per Pegawai');
        $sheet1->mergeCells('A1:H1');
        $sheet1->setCellValue('A1', "REKAPITULASI TAMBAHAN REMUNERASI TUGAS TAMBAHAN BLU — {$namaBulan} {$tahun}");
        $sheet1->getStyle('A1')->getFont()->setBold(true)->setSize(13);
        $sheet1->mergeCells('A2:H2');
        $sheet1->setCellValue('A2', 'Politeknik Keselamatan Transportasi Jalan (PKTJ) — Evidence Command Center (ECC) — SK Direktur Nomor KP-PKTJ 467 Tahun 2026');
        $sheet1->getStyle('A2')->getFont()->setItalic(true)->setSize(10);

        $headers1 = ['No', 'NIP', 'Nama Pegawai', 'Jabatan', 'Unit Kerja', 'Jumlah Dokumen', 'Bobot Bruto (%)', 'Bobot Dibayar (%)'];
        $sheet1->fromArray($headers1, null, 'A4');
        $sheet1->getStyle('A4:H4')->applyFromArray($headerStyle);
        $sheet1->getRowDimension(4)->setRowHeight(26);

        $r = 5;
        $no = 1;
        foreach ($recap['rows'] as $emp) {
            $sheet1->setCellValue("A{$r}", $no++);
            $sheet1->setCellValueExplicit("B{$r}", (string) ($emp['nip'] ?? '-'), DataType::TYPE_STRING);
            $sheet1->setCellValue("C{$r}", (string) ($emp['nama_lengkap'] ?? '-'));
            $sheet1->setCellValue("D{$r}", (string) ($emp['jabatan'] ?? '-'));
            $sheet1->setCellValue("E{$r}", (string) ($emp['unit'] ?? '-'));
            $sheet1->setCellValue("F{$r}", (int) $emp['total_dokumen']);
            $sheet1->setCellValue("G{$r}", round((float) $emp['bobot_bruto'], 2));
            $sheet1->setCellValue("H{$r}", round((float) $emp['bobot_dibayar'], 2));
            $sheet1->getStyle("A{$r}:H{$r}")->applyFromArray($cellBorder);
            $sheet1->getStyle("G{$r}:H{$r}")->getNumberFormat()->setFormatCode('0.00');
            $r++;
        }

        foreach (['A' => 6, 'B' => 22, 'C' => 30, 'D' => 26, 'E' => 28, 'F' => 16, 'G' => 16, 'H' => 18] as $col => $w) {
            $sheet1->getColumnDimension($col)->setWidth($w);
        }

        // SHEET 2: RINCIAN DOKUMEN DISETUJUI
        $sheet2 = $spreadsheet->createSheet();
        $sheet2->setTitle('Rincian Dokumen');
        $headers2 = [
            'No', 'Kode Pengajuan', 'NIP', 'Nama Pegawai', 'Unit Asal', 'Judul Kegiatan',
            'Nomor Surat', 'Kategori', 'Tanggal Pelaksanaan', 'Unit Tujuan', 'Level Peran',
            'Capaian (%)', 'Bobot Final (%)', 'Verifikator Tahap 1', 'Penyetuju Akhir',
        ];
        $sheet2->fromArray($headers2, null, 'A1');
        $sheet2->getStyle('A1:O1')->applyFromArray($headerStyle);
        $sheet2->getRowDimension(1)->setRowHeight(26);

        $r2 = 2;
        $no2 = 1;
        foreach ($recap['rows'] as $emp) {
            foreach ($emp['items'] as $it) {
                $rentang = ($it['tanggal_mulai'] === $it['tanggal_selesai'])
                    ? (string) $it['tanggal_mulai']
                    : ($it['tanggal_mulai'] . ' s.d. ' . $it['tanggal_selesai']);
                $sheet2->setCellValue("A{$r2}", $no2++);
                $sheet2->setCellValue("B{$r2}", (string) ($it['kode_pengajuan'] ?? '-'));
                $sheet2->setCellValueExplicit("C{$r2}", (string) ($emp['nip'] ?? '-'), DataType::TYPE_STRING);
                $sheet2->setCellValue("D{$r2}", (string) ($emp['nama_lengkap'] ?? '-'));
                $sheet2->setCellValue("E{$r2}", (string) ($emp['unit'] ?? '-'));
                $sheet2->setCellValue("F{$r2}", (string) ($it['judul_kegiatan'] ?? '-'));
                $sheet2->setCellValueExplicit("G{$r2}", (string) ($it['nomor_surat_tugas'] ?? '-'), DataType::TYPE_STRING);
                $sheet2->setCellValue("H{$r2}", 'Tugas Tambahan');
                $sheet2->setCellValue("I{$r2}", $rentang);
                $sheet2->setCellValue("J{$r2}", (string) ($it['nama_unit_tujuan'] ?? '-'));
                $sheet2->setCellValue("K{$r2}", (string) ($it['nama_level'] ?? '-'));
                $sheet2->setCellValue("L{$r2}", round((float) ($it['persentase_capaian'] ?? 100), 2));
                $sheet2->setCellValue("M{$r2}", round((float) ($it['bobot_final'] ?? 0), 2));
                $sheet2->setCellValue("N{$r2}", !empty($it['approved_1_by']) ? ($userNames[(int) $it['approved_1_by']] ?? '-') : '-');
                $sheet2->setCellValue("O{$r2}", !empty($it['approved_2_by']) ? ($userNames[(int) $it['approved_2_by']] ?? '-') : '-');
                $sheet2->getStyle("A{$r2}:O{$r2}")->applyFromArray($cellBorder);
                $sheet2->getStyle("L{$r2}:M{$r2}")->getNumberFormat()->setFormatCode('0.00');
                $r2++;
            }
        }

        foreach (['A' => 6, 'B' => 18, 'C' => 22, 'D' => 28, 'E' => 24, 'F' => 34, 'G' => 22, 'H' => 20, 'I' => 22, 'J' => 24, 'K' => 14, 'L' => 12, 'M' => 14, 'N' => 24, 'O' => 24] as $col => $w) {
            $sheet2->getColumnDimension($col)->setWidth($w);
        }

        $spreadsheet->setActiveSheetIndex(0);

        if (function_exists('log_audit')) {
            log_audit('EXPORT_EXCEL_REMUNERASI_TUGAS_TAMBAHAN', 'tugas_tambahan_remunerasi', "{$tahun}-{$bulan}", null, [
                'tahun'   => $tahun,
                'bulan'   => $bulan,
                'unit_id' => $unitId,
                'pegawai' => $recap['summary']['total_pegawai'],
            ]);
        }

        $filename = sprintf('Rekap_Remunerasi_Tugas_Tambahan_%s_%04d.xlsx', $namaBulan, $tahun);
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: max-age=0');

        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }

    public function exportPdf()
    {
        $currentUser = $this->getCurrentUser();
        if (!$currentUser || !TugasTambahanRemunerasiPolicy::canViewMonitoringRekap($currentUser)) {
            return redirect()->to('dashboard')->with('error', 'Akses ditolak.');
        }
        if (!$this->checkModuleReady()) {
            return $this->redirectModuleDisabled();
        }

        $tahun = (int) ($this->request->getGet('tahun') ?? date('Y'));
        $bulan = (int) ($this->request->getGet('bulan') ?? date('n'));
        $unitIdRaw = $this->request->getGet('unit_id');
        $unitId = (!empty($unitIdRaw) && is_numeric($unitIdRaw)) ? (int) $unitIdRaw : null;

        $recap = $this->service->calculateMonthlyRecap($tahun, $bulan, $unitId);
        $namaBulan = self::BULAN_INDO[$bulan] ?? (string) $bulan;

        $unitNamaFilter = 'Seluruh Unit Kerja';
        if ($unitId !== null && $unitId > 0) {
            $uRow = (new UnitKerja())->find($unitId);
            if ($uRow && !empty($uRow['nama_unit'])) {
                $unitNamaFilter = (string) $uRow['nama_unit'];
            }
        }

        $logoBase64 = '';
        $logoPath = FCPATH . 'assets/logo_pktj.png';
        if (is_file($logoPath)) {
            $logoBase64 = 'data:image/png;base64,' . base64_encode((string) file_get_contents($logoPath));
        }

        $html = view('kepegawaian/remunerasi_tambahan_pdf', [
            'tahun'          => $tahun,
            'bulan'          => $bulan,
            'namaBulan'      => $namaBulan,
            'unitNamaFilter' => $unitNamaFilter,
            'recap'          => $recap,
            'logoBase64'     => $logoBase64,
        ]);

        if (function_exists('log_audit')) {
            log_audit('EXPORT_PDF_REMUNERASI_TUGAS_TAMBAHAN', 'tugas_tambahan_remunerasi', "{$tahun}-{$bulan}", null, [
                'tahun'   => $tahun,
                'bulan'   => $bulan,
                'unit_id' => $unitId,
                'pegawai' => $recap['summary']['total_pegawai'],
            ]);
        }

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html);
        $dompdf->setPaper('A4', 'landscape');
        $dompdf->render();

        $filename = sprintf('Rekap_Remunerasi_Tugas_Tambahan_%s_%04d.pdf', $namaBulan, $tahun);
        $dompdf->stream($filename, ['Attachment' => true]);
        exit;
    }
}
