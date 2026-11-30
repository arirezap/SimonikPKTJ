<?php

namespace App\Controllers\Ketarunaan;

use App\Controllers\BaseController;
use App\Libraries\Ketarunaan\KetarunaanPolicy;
use App\Libraries\Ketarunaan\MagangLuarNegeriService;

/**
 * Controller Modul Magang Luar Negeri (ECC 2.0):
 * 1. Negara Tujuan & Program (Buka/Tutup pendaftaran)
 * 2. Peminat Taruna/i & Kemampuan Bahasa Awal
 * 3. Pelatihan Bahasa (Input Kehadiran & Nilai Tes oleh Pengawas/Pusbangkar/Penyelenggara)
 * 4. Monitoring Pimpinan & Ekspor CSV
 */
class MagangLuarNegeriController extends BaseController
{
    protected MagangLuarNegeriService $service;

    public function __construct(?MagangLuarNegeriService $service = null)
    {
        $this->service = $service ?? new MagangLuarNegeriService();
        helper(['ketarunaan', 'audit']);
    }

    /**
     * Halaman utama: Ringkasan, Rekap Negara Tujuan, dan Daftar Program Magang Luar Negeri.
     */
    public function index()
    {
        if (!KetarunaanPolicy::canAccessMagangLuarNegeriModule()) {
            return $this->denyAccess('Anda tidak memiliki hak akses ke modul Magang Luar Negeri.');
        }

        $isSelfTaruna = KetarunaanPolicy::isSelfTarunaOnly();
        $selfNomor    = $isSelfTaruna ? KetarunaanPolicy::resolveSelfTarunaNomorTaruna() : null;

        return view('ketarunaan/magang_luar_negeri/index', [
            'activeTab' => 'ringkasan',
            'overview'  => $this->service->getOverviewData($isSelfTaruna, $selfNomor),
            'refs'      => $this->service->getReferenceData(!$isSelfTaruna && KetarunaanPolicy::canManageMagangLuarNegeri()),
            'perms'     => $this->getPermissions($isSelfTaruna),
            'selfNomor' => $selfNomor,
        ]);
    }

    /**
     * Daftar Peminat (Taruna/i) & Kemampuan Bahasa Awal.
     */
    public function peminat()
    {
        if (!KetarunaanPolicy::canAccessMagangLuarNegeriModule()) {
            return $this->denyAccess('Anda tidak memiliki hak akses ke modul Magang Luar Negeri.');
        }

        $isSelfTaruna = KetarunaanPolicy::isSelfTarunaOnly();
        $selfNomor    = $isSelfTaruna ? KetarunaanPolicy::resolveSelfTarunaNomorTaruna() : null;

        $filters = [
            'program_id'     => $this->request->getGet('program_id'),
            'negara_id'      => $this->request->getGet('negara_id'),
            'prodi_id'       => $this->request->getGet('prodi_id'),
            'status'         => $this->request->getGet('status'),
            'tingkat_bahasa' => $this->request->getGet('tingkat_bahasa'),
            'q'              => $this->request->getGet('q'),
        ];

        $data = $this->service->getPeminatData($filters, $isSelfTaruna, $selfNomor);

        return view('ketarunaan/magang_luar_negeri/peminat', [
            'activeTab' => 'peminat',
            'rows'      => $data['rows'],
            'filters'   => $filters,
            'refs'      => $this->service->getReferenceData(!$isSelfTaruna && KetarunaanPolicy::canManageMagangLuarNegeri()),
            'perms'     => $this->getPermissions($isSelfTaruna),
            'selfNomor' => $selfNomor,
        ]);
    }

    /**
     * Monitoring Pelatihan Bahasa (untuk Pimpinan) & Input Kehadiran/Nilai Tes (Pengawas/Pusbangkar/Penyelenggara).
     */
    public function pelatihan()
    {
        if (!KetarunaanPolicy::canAccessMagangLuarNegeriModule()) {
            return $this->denyAccess('Anda tidak memiliki hak akses ke modul Magang Luar Negeri.');
        }

        $isSelfTaruna = KetarunaanPolicy::isSelfTarunaOnly();
        $selfNomor    = $isSelfTaruna ? KetarunaanPolicy::resolveSelfTarunaNomorTaruna() : null;

        $filters = [
            'program_id' => $this->request->getGet('program_id'),
            'negara_id'  => $this->request->getGet('negara_id'),
            'prodi_id'   => $this->request->getGet('prodi_id'),
            'q'          => $this->request->getGet('q'),
        ];

        $data = $this->service->getPelatihanMonitoringData($filters, $isSelfTaruna, $selfNomor);

        return view('ketarunaan/magang_luar_negeri/pelatihan', [
            'activeTab'        => 'pelatihan',
            'rows'             => $data['rows'],
            'pesertaByProgram' => $data['peserta_by_program'],
            'filters'          => $filters,
            'refs'             => $this->service->getReferenceData(false),
            'perms'            => $this->getPermissions($isSelfTaruna),
            'selfNomor'        => $selfNomor,
        ]);
    }

    /**
     * Detail riwayat pelatihan bahasa 1 taruna peserta.
     */
    public function detailPeserta(int $peminatId)
    {
        if (!KetarunaanPolicy::canAccessMagangLuarNegeriModule()) {
            return $this->denyAccess('Anda tidak memiliki hak akses ke modul Magang Luar Negeri.');
        }

        $isSelfTaruna = KetarunaanPolicy::isSelfTarunaOnly();
        $selfNomor    = $isSelfTaruna ? KetarunaanPolicy::resolveSelfTarunaNomorTaruna() : null;

        $detail = $this->service->getPesertaPelatihanDetail($peminatId, $isSelfTaruna, $selfNomor);
        if (!$detail) {
            return redirect()->to(base_url('ketarunaan/magang-luar-negeri/pelatihan'))
                ->with('error', 'Data peserta pelatihan tidak ditemukan atau di luar kewenangan Anda.');
        }

        return view('ketarunaan/magang_luar_negeri/detail_peserta', [
            'activeTab' => 'pelatihan',
            'detail'    => $detail,
            'refs'      => $this->service->getReferenceData(false),
            'perms'     => $this->getPermissions($isSelfTaruna),
        ]);
    }

    /**
     * Pengelolaan Master Negara Tujuan Magang Luar Negeri.
     */
    public function negara()
    {
        if (!KetarunaanPolicy::canManageMagangLuarNegeri()) {
            return $this->denyAccess('Hanya pengelola modul Ketarunaan yang dapat mengelola Negara Tujuan.');
        }

        return view('ketarunaan/magang_luar_negeri/negara', [
            'activeTab' => 'negara',
            'refs'      => $this->service->getReferenceData(false),
            'perms'     => $this->getPermissions(false),
        ]);
    }

    /**
     * Ekspor CSV rekap monitoring pelatihan bahasa untuk Pimpinan & Pengelola.
     */
    public function ekspor()
    {
        if (!KetarunaanPolicy::canViewExecutiveMagang()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mengunduh laporan Magang Luar Negeri.');
        }

        $filters = [
            'program_id' => $this->request->getGet('program_id'),
            'negara_id'  => $this->request->getGet('negara_id'),
            'prodi_id'   => $this->request->getGet('prodi_id'),
            'q'          => $this->request->getGet('q'),
        ];

        $csv = $this->service->exportPelatihanCsv($filters);
        if (function_exists('log_audit')) {
            log_audit('EXPORT_MAGANG_LN_PELATIHAN', 'magang_ln_pelatihan', 'csv', null, $filters);
        }

        $filename = 'monitoring_pelatihan_magang_ln_' . date('Ymd_His') . '.csv';
        return $this->response
            ->setHeader('Content-Type', 'text/csv; charset=UTF-8')
            ->setHeader('Content-Disposition', 'attachment; filename="' . $filename . '"')
            ->setBody($csv);
    }

    /**
     * Simpan atau perbarui Negara Tujuan (POST).
     */
    public function simpanNegara()
    {
        if (!KetarunaanPolicy::canManageMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mengelola Negara Tujuan.');
        }

        $id  = (int) ($this->request->getPost('id') ?? 0);
        $res = $this->service->saveNegara([
            'kode_negara'    => $this->request->getPost('kode_negara'),
            'nama_negara'    => $this->request->getPost('nama_negara'),
            'bahasa_utama'   => $this->request->getPost('bahasa_utama'),
            'standar_bahasa' => $this->request->getPost('standar_bahasa'),
            'is_aktif'       => $this->request->getPost('is_aktif') ?? 1,
        ], $id > 0 ? $id : null);

        if (!$res['status']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit($id > 0 ? 'UPDATE_MAGANG_NEGARA' : 'CREATE_MAGANG_NEGARA', 'magang_ln_negara', (string) ($res['id'] ?? $id));
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri/negara'))->with('success', $res['message']);
    }

    /**
     * Aktifkan/Nonaktifkan Negara Tujuan (POST).
     */
    public function toggleNegara(int $id)
    {
        if (!KetarunaanPolicy::canManageMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mengelola Negara Tujuan.');
        }

        $res = $this->service->toggleNegara($id);
        if (!$res['status']) {
            return redirect()->back()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('TOGGLE_MAGANG_NEGARA', 'magang_ln_negara', (string) $id);
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri/negara'))->with('success', $res['message']);
    }

    /**
     * Simpan atau perbarui Program Magang Luar Negeri (POST).
     */
    public function simpanProgram()
    {
        if (!KetarunaanPolicy::canManageMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mengelola Program Magang.');
        }

        $id  = (int) ($this->request->getPost('id') ?? 0);
        $res = $this->service->saveProgram([
            'negara_id'           => $this->request->getPost('negara_id'),
            'kode_program'        => $this->request->getPost('kode_program'),
            'nama_program'        => $this->request->getPost('nama_program'),
            'mitra_penyelenggara' => $this->request->getPost('mitra_penyelenggara'),
            'kuota'               => $this->request->getPost('kuota'),
            'tanggal_buka'        => $this->request->getPost('tanggal_buka'),
            'tanggal_tutup'       => $this->request->getPost('tanggal_tutup'),
            'status_pendaftaran'  => $this->request->getPost('status_pendaftaran'),
            'syarat_bahasa'       => $this->request->getPost('syarat_bahasa'),
            'keterangan'          => $this->request->getPost('keterangan'),
        ], $this->getActorName(), $id > 0 ? $id : null);

        if (!$res['status']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit($id > 0 ? 'UPDATE_MAGANG_PROGRAM' : 'CREATE_MAGANG_PROGRAM', 'magang_ln_program', (string) ($res['id'] ?? $id));
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri'))->with('success', $res['message']);
    }

    /**
     * Ubah status pendaftaran program: Draf / Dibuka / Ditutup (POST).
     */
    public function ubahStatusProgram(int $id)
    {
        if (!KetarunaanPolicy::canManageMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mengubah status pendaftaran.');
        }

        $status = (string) ($this->request->getPost('status_pendaftaran') ?? '');
        $res    = $this->service->changeProgramStatus($id, $status);

        if (!$res['status']) {
            return redirect()->back()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('STATUS_MAGANG_PROGRAM', 'magang_ln_program', (string) $id, null, ['status_pendaftaran' => $status]);
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri'))->with('success', $res['message']);
    }

    /**
     * Pendaftaran peminat magang luar negeri beserta kemampuan bahasa awal (POST).
     */
    public function simpanPeminat()
    {
        if (!KetarunaanPolicy::canApplyMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mendaftar Magang Luar Negeri.');
        }

        $isSelfTaruna = KetarunaanPolicy::isSelfTarunaOnly();
        $selfNomor    = $isSelfTaruna ? KetarunaanPolicy::resolveSelfTarunaNomorTaruna() : null;

        $res = $this->service->savePeminat([
            'program_id'        => $this->request->getPost('program_id'),
            'nomor_taruna'      => $this->request->getPost('nomor_taruna'),
            'bahasa_dikuasai'   => $this->request->getPost('bahasa_dikuasai'),
            'tingkat_bahasa'    => $this->request->getPost('tingkat_bahasa'),
            'sertifikat_bahasa' => $this->request->getPost('sertifikat_bahasa'),
            'skor_bahasa_awal'  => $this->request->getPost('skor_bahasa_awal'),
            'motivasi'          => $this->request->getPost('motivasi'),
            'status_peminat'    => $this->request->getPost('status_peminat'),
        ], $this->getActorName(), $isSelfTaruna, $selfNomor);

        if (!$res['status']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('CREATE_MAGANG_PEMINAT', 'magang_ln_peminat', (string) ($res['id'] ?? '0'), null, [
                'program_id' => (int) $this->request->getPost('program_id'),
            ]);
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri/peminat'))->with('success', $res['message']);
    }

    /**
     * Perbarui status seleksi peminat (POST).
     */
    public function ubahStatusPeminat(int $peminatId)
    {
        if (!KetarunaanPolicy::canManageMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses mengubah status peminat.');
        }

        $status  = (string) ($this->request->getPost('status_peminat') ?? '');
        $catatan = $this->request->getPost('catatan_seleksi');
        $res     = $this->service->updateStatusPeminat($peminatId, $status, is_string($catatan) ? $catatan : null, $this->getActorName());

        if (!$res['status']) {
            return redirect()->back()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('STATUS_MAGANG_PEMINAT', 'magang_ln_peminat', (string) $peminatId, null, ['status_peminat' => $status]);
        }

        return redirect()->back()->with('success', $res['message']);
    }

    /**
     * Hapus pengajuan peminat (POST).
     */
    public function hapusPeminat(int $peminatId)
    {
        if (!KetarunaanPolicy::canApplyMagangLuarNegeri()) {
            return $this->denyAccess('Anda tidak memiliki hak akses menghapus pengajuan.');
        }

        $isSelfTaruna = KetarunaanPolicy::isSelfTarunaOnly();
        $selfNomor    = $isSelfTaruna ? KetarunaanPolicy::resolveSelfTarunaNomorTaruna() : null;

        $res = $this->service->deletePeminat($peminatId, $isSelfTaruna, $selfNomor);
        if (!$res['status']) {
            return redirect()->back()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('DELETE_MAGANG_PEMINAT', 'magang_ln_peminat', (string) $peminatId);
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri/peminat'))->with('success', $res['message']);
    }

    /**
     * Input batch kehadiran & nilai tes per sesi oleh Pengawas / Pusbangkar / Penyelenggara (POST).
     */
    public function simpanPelatihanBatch()
    {
        if (!KetarunaanPolicy::canInputPelatihanMagang()) {
            return $this->denyAccess('Hanya Pengawas, Pusbangkar, atau Penyelenggara yang dapat menginput pelatihan bahasa.');
        }

        $res = $this->service->savePelatihanBatch([
            'program_id'      => $this->request->getPost('program_id'),
            'nama_pelatihan'  => $this->request->getPost('nama_pelatihan'),
            'penyelenggara'   => $this->request->getPost('penyelenggara'),
            'tanggal_sesi'    => $this->request->getPost('tanggal_sesi'),
            'materi_atau_tes' => $this->request->getPost('materi_atau_tes'),
            'jenis_catatan'   => $this->request->getPost('jenis_catatan'),
            'peserta'         => $this->request->getPost('peserta'),
        ], $this->getActorName());

        if (!$res['status']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('CREATE_MAGANG_PELATIHAN_BATCH', 'magang_ln_pelatihan', (string) $this->request->getPost('program_id'), null, [
                'count' => $res['count'] ?? 0,
            ]);
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri/pelatihan'))->with('success', $res['message']);
    }

    /**
     * Tambah 1 catatan sesi pelatihan untuk 1 taruna peserta (POST).
     */
    public function simpanPelatihanSingle(int $peminatId)
    {
        if (!KetarunaanPolicy::canInputPelatihanMagang()) {
            return $this->denyAccess('Hanya Pengawas, Pusbangkar, atau Penyelenggara yang dapat menginput pelatihan bahasa.');
        }

        $res = $this->service->savePelatihanSingle($peminatId, [
            'nama_pelatihan'   => $this->request->getPost('nama_pelatihan'),
            'penyelenggara'    => $this->request->getPost('penyelenggara'),
            'tanggal_sesi'     => $this->request->getPost('tanggal_sesi'),
            'jenis_catatan'    => $this->request->getPost('jenis_catatan'),
            'status_kehadiran' => $this->request->getPost('status_kehadiran'),
            'materi_atau_tes'  => $this->request->getPost('materi_atau_tes'),
            'nilai_tes'        => $this->request->getPost('nilai_tes'),
            'level_capaian'    => $this->request->getPost('level_capaian'),
            'catatan_pengawas' => $this->request->getPost('catatan_pengawas'),
        ], $this->getActorName());

        if (!$res['status']) {
            return redirect()->back()->withInput()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('CREATE_MAGANG_PELATIHAN', 'magang_ln_pelatihan', (string) $peminatId);
        }

        return redirect()->to(base_url('ketarunaan/magang-luar-negeri/peserta/' . $peminatId))->with('success', $res['message']);
    }

    /**
     * Hapus 1 catatan sesi pelatihan bahasa (POST).
     */
    public function hapusPelatihan(int $pelatihanId)
    {
        if (!KetarunaanPolicy::canInputPelatihanMagang()) {
            return $this->denyAccess('Hanya Pengawas, Pusbangkar, atau Penyelenggara yang dapat menghapus catatan pelatihan.');
        }

        $res = $this->service->deletePelatihan($pelatihanId);
        if (!$res['status']) {
            return redirect()->back()->with('error', $res['message']);
        }

        if (function_exists('log_audit')) {
            log_audit('DELETE_MAGANG_PELATIHAN', 'magang_ln_pelatihan', (string) $pelatihanId);
        }

        $pid = (int) ($res['peminat_id'] ?? 0);
        $url = $pid > 0 ? base_url('ketarunaan/magang-luar-negeri/peserta/' . $pid) : base_url('ketarunaan/magang-luar-negeri/pelatihan');
        return redirect()->to($url)->with('success', $res['message']);
    }

    /**
     * @return array<string, bool>
     */
    private function getPermissions(bool $isSelfTaruna): array
    {
        return [
            'is_self_taruna' => $isSelfTaruna,
            'can_manage'     => !$isSelfTaruna && KetarunaanPolicy::canManageMagangLuarNegeri(),
            'can_input_lat'  => !$isSelfTaruna && KetarunaanPolicy::canInputPelatihanMagang(),
            'can_apply'      => KetarunaanPolicy::canApplyMagangLuarNegeri(),
            'can_exec'       => KetarunaanPolicy::canViewExecutiveMagang(),
        ];
    }

    private function getActorName(): string
    {
        $nama = trim((string) (session()->get('nama') ?? session()->get('nama_lengkap') ?? session()->get('username') ?? 'Pengguna'));
        return $nama !== '' ? $nama : 'Pengguna';
    }

    private function denyAccess(string $message)
    {
        if (KetarunaanPolicy::isSelfAccountOnly()) {
            return redirect()->to(ketarunaan_home_url())->with('error', $message);
        }
        return redirect()->to(base_url('ketarunaan/dashboard'))->with('error', $message);
    }
}
