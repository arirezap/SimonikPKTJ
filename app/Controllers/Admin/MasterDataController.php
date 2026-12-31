<?php

namespace App\Controllers\Admin;

use App\Controllers\BaseController;
use App\Models\Sasaran;
use App\Models\Indikator;
use App\Models\Satuan;
use App\Models\User;
use App\Models\UnitKerja;
use App\Models\LedCriteria;
use App\Models\LedStandar;
use App\Models\RefBobotTugasTambahanModel;
use App\Models\SettingModel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx as XlsxWriter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx as XlsxReader;

use CodeIgniter\Exceptions\PageNotFoundException;
use CodeIgniter\HTTP\RequestInterface;
use CodeIgniter\HTTP\ResponseInterface;
use Psr\Log\LoggerInterface;

class MasterDataController extends BaseController
{
    private const MASTER_DATA_ROLES = ['admin', 'kepegawaian', 'spm'];

    public function initController(RequestInterface $request, ResponseInterface $response, LoggerInterface $logger)
    {
        parent::initController($request, $response, $logger);

        $router = service('router');
        $method = strtolower((string) ($router ? $router->methodName() : ''));
        if ($method !== 'eccled' && !hasAnyRole(self::MASTER_DATA_ROLES)) {
            log_audit('UNAUTHORIZED_ACCESS', 'master_data', $method, null, [
                'uri' => (string) $request->getUri()->getPath(),
                'ip'  => $request->getIPAddress(),
            ]);
            throw PageNotFoundException::forPageNotFound();
        }

        $bobotMethods = [
            'bobottugastambahan',
            'storebobottugastambahan',
            'updatebobottugastambahan',
            'togglebobottugastambahan',
        ];
        if (in_array($method, $bobotMethods, true)) {
            $isRemunEnabled = ((new SettingModel())->getValue('remun_tt_enabled', '0') === '1');
            $canAccessBobot = hasRole('admin') || ($isRemunEnabled && hasRole('kepegawaian'));
            if (!$canAccessBobot) {
                log_audit('UNAUTHORIZED_ACCESS', 'master_data', $method, null, [
                    'uri' => (string) $request->getUri()->getPath(),
                    'ip'  => $request->getIPAddress(),
                ]);
                throw PageNotFoundException::forPageNotFound();
            }
        }
    }
    // ==========================================================
    // FUNGSI-FUNGSI UNTUK SASARAN PROGRAM
    // ==========================================================

    public function sasaran()
    {
        $sasaranModel = new Sasaran();
        $data = [
            'page_title' => 'Master Sasaran Program',
            'items'      => $sasaranModel->orderBy('nama_sasaran', 'ASC')->findAll(),
            'validation' => \Config\Services::validation()
        ];
        return view('admin/master/sasaran', $data);
    }

    public function storeSasaran()
    {
        $sasaranModel = new Sasaran();
        $namaSasaran = trim($this->request->getPost('nama_sasaran') ?? '');

        if (empty($namaSasaran)) {
            return redirect()->to('master-data/sasaran')->withInput()
                ->with('error', 'Gagal menyimpan. Nama sasaran tidak boleh kosong.');
        }

        // Cek duplikasi nama sasaran
        $existing = $sasaranModel->where('nama_sasaran', $namaSasaran)->first();
        if ($existing) {
            return redirect()->to('master-data/sasaran')->withInput()
                ->with('error', 'Gagal menyimpan. Sasaran dengan nama tersebut sudah ada.');
        }

        $data = ['nama_sasaran' => $namaSasaran];

        if (!$sasaranModel->save($data)) {
            return redirect()->to('master-data/sasaran')->withInput()
                ->with('error', 'Gagal menyimpan data.');
        }
        log_audit('CREATE', 'master_sasaran', $sasaranModel->getInsertID(), null, $data);
        return redirect()->to('master-data/sasaran')->with('success', 'Sasaran baru berhasil ditambahkan.');
    }

    public function updateSasaran($id)
    {
        $sasaranModel = new Sasaran();
        $namaSasaran = trim($this->request->getPost('nama_sasaran') ?? '');

        if (empty($namaSasaran)) {
            return redirect()->to('master-data/sasaran')->withInput()
                ->with('error', 'Gagal memperbarui. Nama sasaran tidak boleh kosong.');
        }

        // Cek duplikasi dengan record lain
        $existing = $sasaranModel->where('nama_sasaran', $namaSasaran)->where('id !=', $id)->first();
        if ($existing) {
            return redirect()->to('master-data/sasaran')->withInput()
                ->with('error', 'Gagal memperbarui. Sasaran dengan nama tersebut sudah ada.');
        }

        $data = ['nama_sasaran' => $namaSasaran];

        if (!$sasaranModel->update($id, $data)) {
            return redirect()->to('master-data/sasaran')->withInput()
                ->with('error', 'Gagal memperbarui data.');
        }
        log_audit('UPDATE', 'master_sasaran', $id, null, $data);
        return redirect()->to('master-data/sasaran')->with('success', 'Sasaran berhasil diperbarui.');
    }

    public function deleteSasaran($id)
    {
        $sasaranModel = new Sasaran();
        if ($sasaranModel->delete($id)) {
            log_audit('DELETE', 'master_sasaran', $id);
            return redirect()->to('master-data/sasaran')->with('success', 'Sasaran berhasil dihapus.');
        }
        return redirect()->to('master-data/sasaran')->with('error', 'Gagal menghapus data.');
    }

    // ==========================================================
    // FUNGSI-FUNGSI UNTUK INDIKATOR KINERJA
    // ==========================================================

    public function indikator()
    {
        $indikatorModel = new Indikator();
        $data = [
            'page_title' => 'Master Indikator Kinerja',
            'items'      => $indikatorModel->orderBy('nama_indikator', 'ASC')->findAll(),
            'validation' => \Config\Services::validation()
        ];
        return view('admin/master/indikator', $data);
    }

    public function storeIndikator()
    {
        $indikatorModel = new Indikator();
        $namaIndikator = trim($this->request->getPost('nama_indikator') ?? '');

        if (empty($namaIndikator)) {
            return redirect()->to('master-data/indikator')->withInput()
                ->with('error', 'Gagal menyimpan. Nama indikator tidak boleh kosong.');
        }

        // Cek duplikasi nama indikator
        $existing = $indikatorModel->where('nama_indikator', $namaIndikator)->first();
        if ($existing) {
            return redirect()->to('master-data/indikator')->withInput()
                ->with('error', 'Gagal menyimpan. Indikator dengan nama tersebut sudah ada.');
        }

        $data = ['nama_indikator' => $namaIndikator];

        if (!$indikatorModel->save($data)) {
            return redirect()->to('master-data/indikator')->withInput()
                ->with('error', 'Gagal menyimpan data.');
        }
        log_audit('CREATE', 'master_indikator', $indikatorModel->getInsertID(), null, $data);
        return redirect()->to('master-data/indikator')->with('success', 'Indikator baru berhasil ditambahkan.');
    }

    public function updateIndikator($id)
    {
        $indikatorModel = new Indikator();
        $namaIndikator = trim($this->request->getPost('nama_indikator') ?? '');

        if (empty($namaIndikator)) {
            return redirect()->to('master-data/indikator')->withInput()
                ->with('error', 'Gagal memperbarui. Nama indikator tidak boleh kosong.');
        }

        // Cek duplikasi dengan record lain
        $existing = $indikatorModel->where('nama_indikator', $namaIndikator)->where('id !=', $id)->first();
        if ($existing) {
            return redirect()->to('master-data/indikator')->withInput()
                ->with('error', 'Gagal memperbarui. Indikator dengan nama tersebut sudah ada.');
        }

        $data = ['nama_indikator' => $namaIndikator];

        if (!$indikatorModel->update($id, $data)) {
            return redirect()->to('master-data/indikator')->withInput()
                ->with('error', 'Gagal memperbarui data.');
        }
        log_audit('UPDATE', 'master_indikator', $id, null, $data);
        return redirect()->to('master-data/indikator')->with('success', 'Indikator berhasil diperbarui.');
    }

    public function deleteIndikator($id)
    {
        $indikatorModel = new Indikator();
        if ($indikatorModel->delete($id)) {
            log_audit('DELETE', 'master_indikator', $id);
            return redirect()->to('master-data/indikator')->with('success', 'Indikator berhasil dihapus.');
        }
        return redirect()->to('master-data/indikator')->with('error', 'Gagal menghapus data.');
    }
    
    // ==========================================================
    // FUNGSI-FUNGSI UNTUK SATUAN
    // ==========================================================
    
    public function satuan()
    {
        $satuanModel = new Satuan();
        $data = [
            'page_title' => 'Master Satuan',
            'items'      => $satuanModel->orderBy('nama_satuan', 'ASC')->findAll(),
            'validation' => \Config\Services::validation()
        ];
        return view('admin/master/satuan', $data);
    }

    public function storeSatuan()
    {
        $satuanModel = new Satuan();
        $namaSatuan = trim($this->request->getPost('nama_satuan') ?? '');

        if (empty($namaSatuan)) {
            return redirect()->to('master-data/satuan')->withInput()
                ->with('error', 'Gagal menyimpan. Nama satuan tidak boleh kosong.');
        }

        // Cek duplikasi nama satuan
        $existing = $satuanModel->where('nama_satuan', $namaSatuan)->first();
        if ($existing) {
            return redirect()->to('master-data/satuan')->withInput()
                ->with('error', 'Gagal menyimpan. Satuan dengan nama tersebut sudah ada.');
        }

        $data = ['nama_satuan' => $namaSatuan];

        if (!$satuanModel->save($data)) {
            return redirect()->to('master-data/satuan')->withInput()
                ->with('error', 'Gagal menyimpan data.');
        }
        log_audit('CREATE', 'master_satuan', $satuanModel->getInsertID(), null, $data);
        return redirect()->to('master-data/satuan')->with('success', 'Satuan baru berhasil ditambahkan.');
    }

    public function updateSatuan($id)
    {
        $satuanModel = new Satuan();
        $namaSatuan = trim($this->request->getPost('nama_satuan') ?? '');

        if (empty($namaSatuan)) {
            return redirect()->to('master-data/satuan')->withInput()
                ->with('error', 'Gagal memperbarui. Nama satuan tidak boleh kosong.');
        }

        // Cek duplikasi dengan record lain
        $existing = $satuanModel->where('nama_satuan', $namaSatuan)->where('id !=', $id)->first();
        if ($existing) {
            return redirect()->to('master-data/satuan')->withInput()
                ->with('error', 'Gagal memperbarui. Satuan dengan nama tersebut sudah ada.');
        }

        $data = ['nama_satuan' => $namaSatuan];

        if (!$satuanModel->update($id, $data)) {
            return redirect()->to('master-data/satuan')->withInput()
                ->with('error', 'Gagal memperbarui data.');
        }
        log_audit('UPDATE', 'master_satuan', $id, null, $data);
        return redirect()->to('master-data/satuan')->with('success', 'Satuan berhasil diperbarui.');
    }

    public function deleteSatuan($id)
    {
        $satuanModel = new Satuan();
        if ($satuanModel->delete($id)) {
            log_audit('DELETE', 'master_satuan', $id);
            return redirect()->to('master-data/satuan')->with('success', 'Satuan berhasil dihapus.');
        }
        return redirect()->to('master-data/satuan')->with('error', 'Gagal menghapus data.');
    }
    
    // ==========================================================
    // FUNGSI-FUNGSI UNTUK UNIT KERJA
    // ==========================================================

    private function resolveValidApproverUserId($rawId): ?int
    {
        if (empty($rawId) || !is_numeric($rawId)) {
            return null;
        }
        $uid = (int) $rawId;
        if ($uid <= 0) {
            return null;
        }
        $userModel = new User();
        $found = $userModel->select('id, role, status_pegawai')
            ->where('id', $uid)
            ->where('status_pegawai', 'aktif')
            ->whereNotIn('role', ['taruna', 'alumni'])
            ->first();

        return $found ? $uid : null;
    }

    public function unitKerja()
    {
        $unitKerjaModel = new UnitKerja();
        $userModel = new User();
        $items = $unitKerjaModel->getUnitsWithUserCount();
        $approverCandidates = $userModel->select('id, nama_lengkap, jabatan, unit')
            ->where('status_pegawai', 'aktif')
            ->whereNotIn('role', ['taruna', 'alumni'])
            ->orderBy('nama_lengkap', 'ASC')
            ->findAll();

        $data = [
            'page_title'         => 'Master Unit Kerja',
            'items'              => $items,
            'hierarchySummary'   => $unitKerjaModel->getHierarchyOverview($items),
            'potentialParents'   => $unitKerjaModel->getPotentialParentUnits(),
            'approverCandidates' => $approverCandidates,
            'validation'         => \Config\Services::validation()
        ];
        return view('admin/master/unit_kerja', $data);
    }

    public function storeUnitKerja()
    {
        $unitKerjaModel = new UnitKerja();
        $parentUnitIdRaw = $this->request->getPost('parent_unit_id');
        $parentUnitId = (!empty($parentUnitIdRaw) && is_numeric($parentUnitIdRaw)) ? (int) $parentUnitIdRaw : null;
        $parentBagian = $this->request->getPost('parent_unit') ?: null;

        if ($parentUnitId !== null) {
            $parentRow = $unitKerjaModel->find($parentUnitId);
            if (!$parentRow || !empty($parentRow['parent_unit_id']) || UnitKerja::isUnitIndukBagian($parentRow) || ($parentRow['parent_unit'] ?? '') === 'pimpinan') {
                return redirect()->to('master-data/unit-kerja')->withInput()
                    ->with('error', 'Unit induk langsung yang dipilih tidak valid.');
            }
            $parentBagian = $parentRow['parent_unit'] ?? $parentBagian;
        }

        $kepalaUnitRaw = $this->request->getPost('kepala_unit_id');
        $kepalaUnitId  = $this->resolveValidApproverUserId($kepalaUnitRaw);
        if (!empty($kepalaUnitRaw) && $kepalaUnitId === null) {
            return redirect()->to('master-data/unit-kerja')->withInput()
                ->with('error', 'Kepala unit yang dipilih tidak valid.');
        }

        $koordRaw = $this->request->getPost('koordinator_approver_id');
        $koordId  = $this->resolveValidApproverUserId($koordRaw);
        if (!empty($koordRaw) && $koordId === null) {
            return redirect()->to('master-data/unit-kerja')->withInput()
                ->with('error', 'Approver pengganti yang dipilih tidak valid.');
        }

        $isKetarunaan = $this->request->getPost('is_unit_ketarunaan') ? 1 : 0;

        $data = [
            'nama_unit'               => trim((string) $this->request->getPost('nama_unit')),
            'parent_unit'             => $parentBagian,
            'parent_unit_id'          => $parentUnitId,
            'kepala_unit_id'          => $kepalaUnitId,
            'koordinator_approver_id' => $koordId,
            'is_unit_ketarunaan'      => $isKetarunaan,
        ];

        if (!$unitKerjaModel->save($data)) {
            return redirect()->to('master-data/unit-kerja')->withInput()
                ->with('errors', $unitKerjaModel->errors());
        }
        $newId = (int) $unitKerjaModel->getInsertID();
        if ($isKetarunaan === 1) {
            \Config\Database::connect()->table('unit_kerja')
                ->where('id !=', $newId)
                ->update(['is_unit_ketarunaan' => 0]);
        }

        log_audit('CREATE', 'master_unit_kerja', $newId, null, $data);
        return redirect()->to('master-data/unit-kerja')->with('success', 'Unit Kerja baru berhasil ditambahkan.');
    }

    public function updateUnitKerja($id)
    {
        $unitKerjaModel = new UnitKerja();
        $namaUnitBaru = trim((string) $this->request->getPost('nama_unit'));
        $parentUnitIdRaw = $this->request->getPost('parent_unit_id');
        $parentUnitId = (!empty($parentUnitIdRaw) && is_numeric($parentUnitIdRaw)) ? (int) $parentUnitIdRaw : null;
        $parentBagian = $this->request->getPost('parent_unit') ?: null;

        if ($parentUnitId !== null) {
            if ($parentUnitId === (int) $id) {
                return redirect()->to('master-data/unit-kerja')->withInput()
                    ->with('error', 'Unit kerja tidak dapat menjadi induk bagi dirinya sendiri.');
            }
            $hasChildren = !empty($unitKerjaModel->getSubUnitIds((int) $id));
            if ($hasChildren) {
                return redirect()->to('master-data/unit-kerja')->withInput()
                    ->with('error', 'Unit kerja yang sudah memiliki Kelompok Kerja (Pokja) tidak dapat dijadikan Pokja.');
            }
            $parentRow = $unitKerjaModel->find($parentUnitId);
            if (!$parentRow || !empty($parentRow['parent_unit_id']) || UnitKerja::isUnitIndukBagian($parentRow) || ($parentRow['parent_unit'] ?? '') === 'pimpinan') {
                return redirect()->to('master-data/unit-kerja')->withInput()
                    ->with('error', 'Unit induk langsung yang dipilih tidak valid.');
            }
            $parentBagian = $parentRow['parent_unit'] ?? $parentBagian;
        }

        $kepalaUnitRaw = $this->request->getPost('kepala_unit_id');
        $kepalaUnitId  = $this->resolveValidApproverUserId($kepalaUnitRaw);
        if (!empty($kepalaUnitRaw) && $kepalaUnitId === null) {
            return redirect()->to('master-data/unit-kerja')->withInput()
                ->with('error', 'Kepala unit yang dipilih tidak valid.');
        }

        $koordRaw = $this->request->getPost('koordinator_approver_id');
        $koordId  = $this->resolveValidApproverUserId($koordRaw);
        if (!empty($koordRaw) && $koordId === null) {
            return redirect()->to('master-data/unit-kerja')->withInput()
                ->with('error', 'Approver pengganti yang dipilih tidak valid.');
        }

        $isKetarunaan = $this->request->getPost('is_unit_ketarunaan') ? 1 : 0;

        $data = [
            'nama_unit'               => $namaUnitBaru,
            'parent_unit'             => $parentBagian,
            'parent_unit_id'          => $parentUnitId,
            'kepala_unit_id'          => $kepalaUnitId,
            'koordinator_approver_id' => $koordId,
            'is_unit_ketarunaan'      => $isKetarunaan,
        ];

        if (!$unitKerjaModel->update($id, $data)) {
            return redirect()->to('master-data/unit-kerja')->withInput()
                ->with('errors', $unitKerjaModel->errors());
        }

        // Sinkronisasi nama unit kerja ke seluruh profil pegawai terkait
        // serta selaraskan penanggung jawab (AAK/KUK) pada sub-unit di bawahnya jika ada
        $db = \Config\Database::connect();
        $db->table('users')->where('unit_id', $id)->set(['unit' => $namaUnitBaru])->update();
        if (in_array($parentBagian, ['aak', 'kuk'], true)) {
            $db->table('unit_kerja')->where('parent_unit_id', $id)->set(['parent_unit' => $parentBagian])->update();
        }
        if ($isKetarunaan === 1) {
            $db->table('unit_kerja')->where('id !=', (int) $id)->update(['is_unit_ketarunaan' => 0]);
        }

        log_audit('UPDATE', 'master_unit_kerja', $id, null, $data);
        return redirect()->to('master-data/unit-kerja')->with('success', 'Unit Kerja berhasil diperbarui dan profil pegawai telah disinkronkan.');
    }

    public function deleteUnitKerja($id)
    {
        $db = \Config\Database::connect();
        $unitKerjaModel = new UnitKerja();
        $unit = $unitKerjaModel->find($id);

        if (!$unit) {
            return redirect()->to('master-data/unit-kerja')->with('error', 'Unit Kerja tidak ditemukan.');
        }

        $userCount = $db->table('users')->where('unit_id', $id)->countAllResults();
        if ($userCount > 0) {
            return redirect()->to('master-data/unit-kerja')->with('error', "Unit Kerja ini masih memiliki {$userCount} pegawai terdaftar. Pindahkan pegawai terlebih dahulu.");
        }

        $directSubCount = count($unitKerjaModel->getSubUnitIds((int) $id));
        if ($directSubCount > 0) {
            return redirect()->to('master-data/unit-kerja')->with('error', "Unit Kerja ini masih membawahi {$directSubCount} Kelompok Kerja (Pokja). Pindahkan Pokja terlebih dahulu.");
        }

        if (UnitKerja::isUnitIndukBagian($unit)) {
            $parentKey = strtolower(trim((string) ($unit['parent_unit'] ?? '')));
            $subCount = $db->table('unit_kerja')
                ->where('parent_unit', $parentKey)
                ->where('id !=', $id)
                ->countAllResults();
            if ($subCount > 0) {
                return redirect()->to('master-data/unit-kerja')->with('error', "Unit induk ini masih membawahi {$subCount} unit pelaksana.");
            }
        }

        if ($unitKerjaModel->delete($id)) {
            log_audit('DELETE', 'master_unit_kerja', $id);
            return redirect()->to('master-data/unit-kerja')->with('success', 'Unit Kerja berhasil dihapus.');
        }
        return redirect()->to('master-data/unit-kerja')->with('error', 'Gagal menghapus data.');
    }

    // ==========================================================
    // FUNGSI-FUNGSI UNTUK KRITERIA LED (DENGAN STANDAR)
    // ==========================================================

    public function led()
    {
        $ledModel = new LedCriteria();
        $standarModel = new LedStandar(); 

        $selectedProdi = $this->request->getGet('prodi') ?? config('Ecc')->prodiList[0];

        $all_items = $ledModel
            ->select('led_criteria.*, led_standar.nama_standar') 
            ->join('led_standar', 'led_standar.id = led_criteria.id_standar', 'left') 
            ->where('led_criteria.prodi', $selectedProdi) 
            ->orderBy('led_criteria.id', 'ASC') 
            ->findAll();

        $data = [
            'page_title' => 'Master Kriteria LED',
            'items'      => $all_items,
            'standar_list' => $standarModel->orderBy('nama_standar', 'ASC')->findAll(), 
            'validation' => \Config\Services::validation(),
            'selectedProdi' => $selectedProdi
        ];
        return view('admin/master/led', $data);
    }

    public function storeLed()
    {
        $ledModel = new LedCriteria();
        $data = [
            'prodi'           => $this->request->getPost('prodi'),
            'nama_kriteria'   => $this->request->getPost('nama_kriteria'),
            'id_standar'     => $this->request->getPost('id_standar') ?: null,
            'role_assignment' => $this->request->getPost('role_assignment'),
        ];

        if (!$ledModel->save($data)) {
            return redirect()->to('master-data/led?prodi=' . $data['prodi'])->withInput()
                ->with('error', 'Gagal menyimpan data. Silakan periksa error di bawah.')
                ->with('show_modal', 'addModal');
        }

        $newId = $ledModel->getInsertID();
        log_audit('CREATE', 'master_led_criteria', $newId, null, $data);

        return redirect()->to('master-data/led?prodi=' . $data['prodi'] . '#kriteria-' . $newId)
                         ->with('success', 'Kriteria LED baru berhasil ditambahkan.');
    }

    public function updateLed($id)
    {
        $ledModel = new LedCriteria();
        
        $data = [
            'prodi'           => $this->request->getPost('prodi'),
            'nama_kriteria'   => $this->request->getPost('nama_kriteria'),
            'id_standar'     => $this->request->getPost('id_standar') ?: null,
            'role_assignment' => $this->request->getPost('role_assignment'),
        ];

        if (!$ledModel->update($id, $data)) {
            return redirect()->to('master-data/led?prodi=' . $data['prodi'])->withInput()
                ->with('error', 'Gagal memperbarui data. Silakan periksa error di bawah.')
                ->with('show_modal', 'editModal-' . $id);
        }

        log_audit('UPDATE', 'master_led_criteria', $id, null, $data);

        return redirect()->to('master-data/led?prodi=' . $data['prodi'] . '#kriteria-' . $id)
                         ->with('success', 'Kriteria LED berhasil diperbarui.');
    }
    
    public function deleteLed($id)
    {
        $ledModel = new LedCriteria();
        $prodi = $this->request->getGet('prodi') ?? config('Ecc')->prodiList[0];
        
        if ($ledModel->delete($id)) {
            log_audit('DELETE', 'master_led_criteria', $id);
            return redirect()->to('master-data/led?prodi=' . $prodi)->with('success', 'Kriteria LED berhasil dihapus.');
        }
        return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'Gagal menghapus kriteria.');
    }

    public function deleteLedBatch()
    {
        $ledModel = new LedCriteria();
        $prodi = $this->request->getPost('prodi_filter') ?? config('Ecc')->prodiList[0];
        $ids = $this->request->getPost('ids');
        
        if (!empty($ids)) {
            $ledModel->delete($ids);
            log_audit('DELETE', 'master_led_criteria', 'batch', null, $ids);
            return redirect()->to('master-data/led?prodi=' . $prodi)->with('success', 'Data kriteria yang terpilih berhasil dihapus.');
        }
        return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'Tidak ada data yang dipilih untuk dihapus.');
    }

    public function batchUpdateLed()
    {
        $ledModel = new \App\Models\LedCriteria();
        $prodi = $this->request->getPost('prodi_filter') ?? config('Ecc')->prodiList[0];
        $ids = $this->request->getPost('ids');
        
        $standarId = $this->request->getPost('id_standar');
        $role = $this->request->getPost('role_assignment');

        if (empty($ids)) {
            return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'Tidak ada data yang dipilih untuk diubah.');
        }

        $dataToUpdate = [];

        if ($standarId !== null && $standarId !== '') {
            $dataToUpdate['id_standar'] = ($standarId === 'null') ? null : $standarId;
        }

        if ($role !== null && $role !== '') {
            $dataToUpdate['role_assignment'] = ($role === 'null') ? null : $role;
        }

        if (empty($dataToUpdate)) {
            return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'Tidak ada perubahan yang dipilih (Standar atau Role).');
        }

        if ($ledModel->whereIn('id', $ids)->set($dataToUpdate)->update()) {
            log_audit('UPDATE', 'master_led_criteria', 'batch', null, $dataToUpdate);
            return redirect()->to('master-data/led?prodi=' . $prodi)->with('success', 'Data kriteria yang terpilih berhasil diperbarui.');
        }

        return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'Gagal memperbarui data kriteria.');
    }

    public function exportLed()
    {
        $ledModel = new LedCriteria();
        
        $selectedProdi = $this->request->getGet('prodi');

        if (empty($selectedProdi)) {
            return redirect()->to('master-data/led')->with('error', 'Silakan pilih prodi terlebih dahulu.');
        }

        $items = $ledModel
            ->select('led_criteria.*, led_standar.nama_standar') 
            ->join('led_standar', 'led_standar.id = led_criteria.id_standar', 'left') 
            ->where('led_criteria.prodi', $selectedProdi) 
            ->orderBy('led_criteria.id', 'ASC') 
            ->findAll();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setTitle($selectedProdi);

        $sheet->setCellValue('A1', 'ID (JANGAN DIUBAH)');
        $sheet->setCellValue('B1', 'Nama Kriteria/Elemen/Indikator');
        $sheet->setCellValue('C1', 'Standar');
        $sheet->setCellValue('D1', 'Penanggung Jawab (aak, kuk, all)');
        $sheet->getStyle('A1:D1')->getFont()->setBold(true);

        $rowNumber = 2;
        foreach ($items as $item) {
            $sheet->setCellValue('A' . $rowNumber, $item['id']);
            $sheet->setCellValue('B' . $rowNumber, $item['nama_kriteria']);
            $sheet->setCellValue('C' . $rowNumber, $item['nama_standar']);
            $sheet->setCellValue('D' . $rowNumber, $item['role_assignment']);
            $rowNumber++;
        }

        $sheet->getColumnDimension('A')->setAutoSize(true);
        $sheet->getColumnDimension('B')->setWidth(80);
        $sheet->getColumnDimension('C')->setAutoSize(true);
        $sheet->getColumnDimension('D')->setAutoSize(true);
        
        $sheet->getStyle('B2:B'.$rowNumber)->getAlignment()->setWrapText(true);

        $writer = new XlsxWriter($spreadsheet);
        $fileName = 'Export_LED_' . $selectedProdi . '_' . date('Y-m-d') . '.xlsx';
        
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . urlencode($fileName) . '"');
        $writer->save('php://output');
        exit();
    }

    public function importLed()
    {
        $file = $this->request->getFile('file_excel');
        $prodi = $this->request->getPost('prodi');
        $ledModel = new LedCriteria();

        if (empty($prodi)) {
            return redirect()->to('master-data/led')->with('error', 'Harap pilih Program Studi tujuan import.');
        }
        
        if (!$file->isValid() || !in_array($file->getMimeType(), ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/vnd.ms-excel'])) {
             return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'File tidak valid. Harap unggah file .xlsx');
        }

        $reader = new XlsxReader();
        $spreadsheet = $reader->load($file->getTempName());
        $sheet = $spreadsheet->getActiveSheet()->toArray(null, true, true, true); 

        $standarModel = new LedStandar(); 
        $standarList = $standarModel->findAll(); 
        $standarMap = array_column($standarList, 'id', 'nama_standar'); 

        $dataToInsert = [];
        $dataToUpdate = [];
        $updatedCount = 0;
        $insertedCount = 0;
        $skippedCount = 0;
        $excelRowNames = []; 

        $allCriteriaForProdi = $ledModel->where('prodi', $prodi)
                                        ->select('id, nama_kriteria')
                                        ->findAll();
        $criteriaNameMap = array_column($allCriteriaForProdi, 'id', 'nama_kriteria');
        $criteriaIdMap = array_column($allCriteriaForProdi, 'id', 'id');

        foreach (array_slice($sheet, 1, null, true) as $rowIndex => $row) {
            
            $id = trim($row['A'] ?? '');
            $namaKriteria = trim($row['B'] ?? '');
            $namaStandar = trim($row['C'] ?? '');
            $roleAssignment = trim($row['D'] ?? '');

            if (empty($namaKriteria)) {
                continue; 
            }

            if (isset($excelRowNames[$namaKriteria])) {
                $skippedCount++;
                continue;
            }
            $excelRowNames[$namaKriteria] = true;

            $idStandar = ($namaStandar && isset($standarMap[$namaStandar])) ? $standarMap[$namaStandar] : null; 

            $rowData = [
                'prodi'           => $prodi, 
                'nama_kriteria'   => $namaKriteria,
                'id_standar'     => $idStandar, 
                'role_assignment' => $roleAssignment
            ];

            $foundById = false;
            if (!empty($id) && is_numeric($id)) {
                if (isset($criteriaIdMap[$id])) {
                    $rowData['id'] = $id;
                    $dataToUpdate[] = $rowData;
                    $foundById = true;
                }
            }

            if (!$foundById) {
                if (isset($criteriaNameMap[$namaKriteria])) {
                    $rowData['id'] = $criteriaNameMap[$namaKriteria];
                    $dataToUpdate[] = $rowData;
                } else {
                    $dataToInsert[] = $rowData;
                }
            }
        }

        if (!empty($dataToUpdate)) {
            $ledModel->updateBatch($dataToUpdate, 'id');
            $updatedCount = count($dataToUpdate);
        }
        if (!empty($dataToInsert)) {
            $ledModel->insertBatch($dataToInsert);
            $insertedCount = count($dataToInsert);
        }

        if ($updatedCount > 0 || $insertedCount > 0 || $skippedCount > 0) {
            $message = "Import berhasil: {$insertedCount} data baru ditambahkan, {$updatedCount} data diperbarui.";
            if ($skippedCount > 0) {
                $message .= " {$skippedCount} baris duplikat (berdasarkan nama) di file Excel dilewati.";
            }
            return redirect()->to('master-data/led?prodi=' . $prodi)->with('success', $message);
        }

        return redirect()->to('master-data/led?prodi=' . $prodi)->with('error', 'Gagal mengimpor data atau file kosong (tidak ada baris yang diproses).');
    }

    // ==========================================================
    // FUNGSI-FUNGSI BARU UNTUK STANDAR LED
    // ==========================================================

    public function ledStandar()
    {
        $standarModel = new LedStandar();
        $data = [
            'page_title' => 'Master Standar LED',
            'items'      => $standarModel->orderBy('nama_standar', 'ASC')->findAll(),
            'validation' => \Config\Services::validation()
        ];
        return view('admin/master/led_standar', $data);
    }

    public function storeStandar()
    {
        $standarModel = new LedStandar();
        $namaStandar = trim($this->request->getPost('nama_standar') ?? '');

        if (empty($namaStandar)) {
            return redirect()->to('master-data/led-standar')->withInput()
                ->with('error', 'Gagal menyimpan. Nama standar tidak boleh kosong.');
        }

        // Cek duplikasi
        $existing = $standarModel->where('nama_standar', $namaStandar)->first();
        if ($existing) {
            return redirect()->to('master-data/led-standar')->withInput()
                ->with('error', 'Gagal menyimpan. Standar dengan nama tersebut sudah ada.');
        }

        $data = ['nama_standar' => $namaStandar];

        if (!$standarModel->save($data)) {
            return redirect()->to('master-data/led-standar')->withInput()
                ->with('error', 'Gagal menyimpan data.');
        }
        log_audit('CREATE', 'master_led_standar', $standarModel->getInsertID(), null, $data);
        return redirect()->to('master-data/led-standar')->with('success', 'Standar baru berhasil ditambahkan.');
    }

    public function updateStandar($id)
    {
        $standarModel = new LedStandar();
        $namaStandar = trim($this->request->getPost('nama_standar') ?? '');

        if (empty($namaStandar)) {
            return redirect()->to('master-data/led-standar')->withInput()
                ->with('error', 'Gagal memperbarui. Nama standar tidak boleh kosong.');
        }

        // Cek duplikasi dengan record lain
        $existing = $standarModel->where('nama_standar', $namaStandar)->where('id !=', $id)->first();
        if ($existing) {
            return redirect()->to('master-data/led-standar')->withInput()
                ->with('error', 'Gagal memperbarui. Standar dengan nama tersebut sudah ada.');
        }

        $data = ['nama_standar' => $namaStandar];

        if (!$standarModel->update($id, $data)) {
            return redirect()->to('master-data/led-standar')->withInput()
                ->with('error', 'Gagal memperbarui data.');
        }
        log_audit('UPDATE', 'master_led_standar', $id, null, $data);
        return redirect()->to('master-data/led-standar')->with('success', 'Standar berhasil diperbarui.');
    }

    public function deleteStandar($id)
    {
        $standarModel = new LedStandar();
        
        if ($standarModel->delete($id)) {
            log_audit('DELETE', 'master_led_standar', $id);
            return redirect()->to('master-data/led-standar')->with('success', 'Standar berhasil dihapus. Kriteria terkait kini tidak dikategorikan.');
        }
        return redirect()->to('master-data/led-standar')->with('error', 'Gagal menghapus data.');
    }

    public function eccLed()
    {
        // Models
        $ledModel = new LedCriteria();
        $submissionModel = new \App\Models\LedSubmission(); // Asumsi model ini ada
        $userModel = new User();
        $unitKerjaModel = new UnitKerja();

        // Gunakan query builder untuk memastikan semua kolom terbaca, menghindari masalah pada Model.
        $db = \Config\Database::connect();

        // 1. Get filters from URL
        $selectedTahun = $this->request->getGet('tahun') ?? date('Y');
        $selectedProdi = $this->request->getGet('prodi') ?? config('Ecc')->prodiList[0];

        // 2. Get current user info
        $user_id = session()->get('id');
        $currentRole = session()->get('role');
        $currentUser = $db->table('users')->where('id', $user_id)->get()->getRowArray();
        if (!$currentUser) {
            return redirect()->to('/login')->with('error', 'Sesi tidak valid, silakan login kembali.');
        }

        // 3. Get all criteria for the selected prodi
        $all_criteria = $ledModel
            ->select('led_criteria.*, led_standar.nama_standar')
            ->join('led_standar', 'led_standar.id = led_criteria.id_standar', 'left')
            ->where('led_criteria.prodi', $selectedProdi)
            ->orderBy('led_criteria.id', 'ASC')
            ->findAll();

        // 4. Determine the user's "Unit Kabag" (aak/kuk) for filtering
        $userUnitKabag = null;

        // Coba cari dari unit kerja pengguna terlebih dahulu (paling akurat)
        if (!empty($currentUser['unit'])) {
            $unitName = trim($currentUser['unit']);
            $unitKerja = $unitKerjaModel->where('nama_unit', $unitName)->first();
            if ($unitKerja && !empty($unitKerja['parent_unit'])) {
                $userUnitKabag = strtolower(trim($unitKerja['parent_unit']));
            }
        }

        // Jika tidak ketemu dari unit, cek dari role langsung
        if (empty($userUnitKabag)) {
            if (in_array($currentRole, ['aak', 'kabag_aak'])) {
                $userUnitKabag = 'aak';
            } elseif (in_array($currentRole, ['kuk', 'kabag_kuk'])) {
                $userUnitKabag = 'kuk';
            }
        }

        // Jika masih tidak ketemu, telusuri atasan (hingga 2 level ke atas)
        if (empty($userUnitKabag) && !empty($currentUser['atasan_id'])) {
            $atasan = $db->table('users')->where('id', $currentUser['atasan_id'])->get()->getRowArray();
            if ($atasan) {
                if (in_array(strtolower($atasan['role']), ['aak', 'kabag_aak'])) {
                    $userUnitKabag = 'aak';
                } elseif (in_array(strtolower($atasan['role']), ['kuk', 'kabag_kuk'])) {
                    $userUnitKabag = 'kuk';
                } elseif (!empty($atasan['atasan_id'])) {
                    // Level 2 (misal dari Kanit -> Kabag)
                    $atasan2 = $db->table('users')->where('id', $atasan['atasan_id'])->get()->getRowArray();
                    if ($atasan2) {
                        if (in_array(strtolower($atasan2['role']), ['aak', 'kabag_aak'])) {
                            $userUnitKabag = 'aak';
                        } elseif (in_array(strtolower($atasan2['role']), ['kuk', 'kabag_kuk'])) {
                            $userUnitKabag = 'kuk';
                        }
                    }
                }
            }
        }

        // 5. Filter criteria based on role
        $unfilteredRoles = ['admin', 'spm', 'direktur', 'wadir', 'manajemen']; // Roles that see everything

        if (hasAnyRole($unfilteredRoles)) {
            // For super-viewer roles, show all criteria
            $filtered_criteria = $all_criteria;
        } else {
            // For all other roles, filter based on their determined unit
            $filtered_criteria = array_filter($all_criteria, function($criteria) use ($userUnitKabag) {
                return in_array($criteria['role_assignment'], [$userUnitKabag, 'all', null, '']);
            });
        }

        // 6. Get submitted data
        $submitted_data = [];
        if (!empty($filtered_criteria)) {
            $criteria_ids = array_column($filtered_criteria, 'id');
            $submitted_data_raw = $submissionModel->where('tahun', $selectedTahun)->where('prodi', $selectedProdi)->whereIn('led_criteria_id', $criteria_ids)->findAll();
            $submitted_data = array_column($submitted_data_raw, null, 'led_criteria_id');
        }

        // 7. Define role groups for the view
        $data = [
            'page_title'        => 'Laporan Evaluasi Diri (LED)',
            'selectedTahun'     => $selectedTahun,
            'selectedProdi'     => $selectedProdi,
            'prodiList'         => config('Ecc')->prodiList,
            'all_criteria'      => $all_criteria,
            'filtered_criteria' => array_values($filtered_criteria),
            'submitted_data'    => $submitted_data,
            'currentRole'       => $currentRole,
            'is_staf'           => !hasAnyRole(['manajemen', 'direktur', 'wadir', 'admin', 'spm', 'kabag_aak', 'kabag_kuk']),
            'is_kabag'          => !hasAnyRole(['manajemen', 'direktur', 'wadir', 'admin', 'spm']) && hasAnyRole(['kabag_aak', 'kabag_kuk']),
            'is_wadir'          => hasAnyRole(['manajemen', 'direktur', 'wadir', 'admin', 'spm']),
        ];

        return view('ecc/led_index', $data);
    }
    
    // ==========================================================
    // FUNGSI-FUNGSI UNTUK HARI LIBUR (HOLIDAYS)
    // ==========================================================

    public function holidays()
    {
        helper('tanggal');

        $holidayModel = new \App\Models\HolidayModel();
        $currentYear  = (int) date('Y');
        $rawYear      = $this->request->getGet('tahun');
        $selectedYear = (is_numeric($rawYear) && (int) $rawYear >= 2024 && (int) $rawYear <= 2035)
            ? (int) $rawYear
            : $currentYear;

        $db           = \Config\Database::connect();
        $existingRows = $db->table('holidays')
            ->select('YEAR(holiday_date) AS thn')
            ->groupBy('YEAR(holiday_date)')
            ->orderBy('thn', 'ASC')
            ->get()
            ->getResultArray();

        $yearOptions = range(min(2025, $currentYear), max(2028, $currentYear + 2));
        foreach ($existingRows as $row) {
            $y = (int) ($row['thn'] ?? 0);
            if ($y >= 2024 && $y <= 2035 && !in_array($y, $yearOptions, true)) {
                $yearOptions[] = $y;
            }
        }
        if (!in_array($selectedYear, $yearOptions, true)) {
            $yearOptions[] = $selectedYear;
        }
        sort($yearOptions);

        $items = $holidayModel
            ->where('holiday_date >=', sprintf('%04d-01-01', $selectedYear))
            ->where('holiday_date <=', sprintf('%04d-12-31', $selectedYear))
            ->orderBy('holiday_date', 'ASC')
            ->findAll();

        $nationalCount   = 0;
        $jointLeaveCount = 0;
        foreach ($items as $item) {
            if (!empty($item['is_national'])) {
                $nationalCount++;
            } else {
                $jointLeaveCount++;
            }
        }

        $officialConfig = new \Config\IndonesianHolidays();

        return view('admin/master/holidays', [
            'page_title'         => 'Master Hari Libur Nasional',
            'items'              => $items,
            'selectedYear'       => $selectedYear,
            'yearOptions'        => $yearOptions,
            'totalCount'         => count($items),
            'nationalCount'      => $nationalCount,
            'jointLeaveCount'    => $jointLeaveCount,
            'hasOfficialCatalog' => $officialConfig->hasYear($selectedYear),
            'validation'         => \Config\Services::validation(),
        ]);
    }

    public function syncHolidays()
    {
        $rawYear = $this->request->getPost('tahun');
        $year    = (is_numeric($rawYear) && (int) $rawYear >= 2024 && (int) $rawYear <= 2035)
            ? (int) $rawYear
            : (int) date('Y');

        $officialConfig = new \Config\IndonesianHolidays();
        $holidays       = [];
        $source         = 'official_skb';

        $catalogItems = $officialConfig->getByYear($year);
        if (is_array($catalogItems) && !empty($catalogItems)) {
            $holidays = $catalogItems;
        } else {
            $source   = 'online_fallback';
            $holidays = $this->fetchOnlineHolidays($year);
        }

        if (empty($holidays)) {
            return redirect()->to('master-data/holidays?tahun=' . $year)
                ->with('error', "Data kalender libur tahun {$year} belum tersedia. Silakan coba lagi nanti atau tambahkan secara manual.");
        }

        $holidayModel  = new \App\Models\HolidayModel();
        $existingDates = array_column(
            $holidayModel
                ->select('holiday_date')
                ->where('holiday_date >=', sprintf('%04d-01-01', $year))
                ->where('holiday_date <=', sprintf('%04d-12-31', $year))
                ->findAll(),
            'holiday_date'
        );
        $existingMap = array_flip($existingDates);

        $toInsert = [];
        foreach ($holidays as $h) {
            $date = $this->normalizeHolidayDate((string) ($h['date'] ?? ''));
            $name = trim((string) ($h['name'] ?? ''));
            if ($date === null || $name === '' || !str_starts_with($date, sprintf('%04d-', $year))) {
                continue;
            }
            if (isset($existingMap[$date])) {
                continue;
            }
            $existingMap[$date] = true;
            $toInsert[]         = [
                'holiday_date' => $date,
                'holiday_name' => mb_substr($name, 0, 255),
                'is_national'  => !empty($h['is_national']) ? 1 : 0,
            ];
        }

        $countAdded = 0;
        if (!empty($toInsert)) {
            $db = \Config\Database::connect();
            try {
                $db->transStart();
                $holidayModel->insertBatch($toInsert);
                $db->transComplete();

                if ($db->transStatus() === false) {
                    return redirect()->to('master-data/holidays?tahun=' . $year)
                        ->with('error', 'Gagal memperbarui kalender libur. Silakan coba lagi.');
                }
                $countAdded = count($toInsert);
            } catch (\Throwable $e) {
                return redirect()->to('master-data/holidays?tahun=' . $year)
                    ->with('error', 'Gagal memperbarui kalender libur. Silakan coba lagi.');
            }
        }

        log_audit('SYNC', 'master_holidays', null, null, [
            'year'   => $year,
            'source' => $source,
            'added'  => $countAdded,
        ]);

        if ($countAdded > 0) {
            return redirect()->to('master-data/holidays?tahun=' . $year)
                ->with('success', "Kalender {$year} diperbarui: {$countAdded} hari libur baru ditambahkan.");
        }

        return redirect()->to('master-data/holidays?tahun=' . $year)
            ->with('success', "Kalender {$year} sudah lengkap. Tidak ada tanggal baru yang ditambahkan.");
    }

    /**
     * Mengambil data hari libur dari layanan daring aktif untuk tahun di luar katalog resmi bawaan.
     *
     * @return array<int, array{date: string, name: string, is_national: int}>
     */
    private function fetchOnlineHolidays(int $year): array
    {
        $urls = [
            "https://api-hari-libur.vercel.app/api?year={$year}",
            "https://dayoffapi.vercel.app/api?year={$year}",
            "https://date.nager.at/api/v3/PublicHolidays/{$year}/ID",
        ];

        $client = \Config\Services::curlrequest();
        foreach ($urls as $url) {
            try {
                $response = $client->request('GET', $url, [
                    'headers'     => [
                        'User-Agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64)',
                        'Accept'     => 'application/json',
                    ],
                    'timeout'     => 10,
                    'http_errors' => false,
                ]);

                if ($response->getStatusCode() !== 200) {
                    continue;
                }

                $parsed = json_decode((string) $response->getBody(), true);
                if (!is_array($parsed)) {
                    continue;
                }

                $rawList = (isset($parsed['data']) && is_array($parsed['data'])) ? $parsed['data'] : $parsed;
                if (empty($rawList) || !is_array($rawList)) {
                    continue;
                }

                $normalized = [];
                foreach ($rawList as $h) {
                    if (!is_array($h)) {
                        continue;
                    }
                    $rawDate = (string) ($h['date'] ?? $h['holiday_date'] ?? $h['tanggal'] ?? '');
                    $rawName = (string) ($h['description'] ?? $h['holiday_name'] ?? $h['keterangan'] ?? $h['localName'] ?? $h['name'] ?? '');
                    $date    = $this->normalizeHolidayDate($rawDate);
                    $name    = trim($rawName);

                    if ($date === null || $name === '') {
                        continue;
                    }

                    $isNational = 1;
                    if (isset($h['is_national_holiday'])) {
                        $isNational = $h['is_national_holiday'] ? 1 : 0;
                    } elseif (isset($h['is_cuti'])) {
                        $isNational = $h['is_cuti'] ? 0 : 1;
                    } elseif (stripos($name, 'cuti bersama') !== false) {
                        $isNational = 0;
                    }

                    $normalized[] = [
                        'date'        => $date,
                        'name'        => $name,
                        'is_national' => $isNational,
                    ];
                }

                if (!empty($normalized)) {
                    return $normalized;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return [];
    }

    /**
     * Memvalidasi dan menormalkan string tanggal ke format YYYY-MM-DD.
     */
    private function normalizeHolidayDate(string $rawDate): ?string
    {
        $rawDate = trim($rawDate);
        if ($rawDate === '' || !preg_match('/^(\d{4})-(\d{1,2})-(\d{1,2})$/', $rawDate, $m)) {
            return null;
        }
        $y = (int) $m[1];
        $mo = (int) $m[2];
        $d = (int) $m[3];

        if (!checkdate($mo, $d, $y)) {
            return null;
        }

        return sprintf('%04d-%02d-%02d', $y, $mo, $d);
    }

    public function storeHoliday()
    {
        $holidayModel = new \App\Models\HolidayModel();
        $rawDate      = (string) ($this->request->getPost('holiday_date') ?? '');
        $date         = $this->normalizeHolidayDate($rawDate);
        $name         = trim((string) ($this->request->getPost('holiday_name') ?? ''));
        $isNational   = ((string) $this->request->getPost('is_national') === '1') ? 1 : 0;
        $fallbackYear = (int) ($this->request->getPost('filter_tahun') ?: date('Y'));
        $targetYear   = $date !== null ? (int) substr($date, 0, 4) : $fallbackYear;

        if ($date === null || $name === '') {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Tanggal yang valid dan keterangan hari libur wajib diisi.')
                ->with('show_modal', 'addHolidayModal');
        }

        if (mb_strlen($name) > 255) {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Keterangan hari libur maksimal 255 karakter.')
                ->with('show_modal', 'addHolidayModal');
        }

        $existing = $holidayModel->where('holiday_date', $date)->first();
        if ($existing) {
            helper('tanggal');
            return redirect()->to('master-data/holidays?tahun=' . $targetYear)->withInput()
                ->with('error', 'Tanggal ' . tanggal_indo($date) . ' sudah terdaftar (' . $existing['holiday_name'] . ').')
                ->with('show_modal', 'addHolidayModal');
        }

        $data = [
            'holiday_date' => $date,
            'holiday_name' => $name,
            'is_national'  => $isNational,
        ];

        if (!$holidayModel->save($data)) {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Gagal menyimpan hari libur. Silakan coba lagi.')
                ->with('show_modal', 'addHolidayModal');
        }

        log_audit('CREATE', 'master_holidays', $holidayModel->getInsertID(), null, $data);
        return redirect()->to('master-data/holidays?tahun=' . $targetYear)
            ->with('success', 'Hari libur berhasil ditambahkan.');
    }

    public function updateHoliday($id)
    {
        $holidayModel = new \App\Models\HolidayModel();
        $existingRow  = $holidayModel->find((int) $id);
        $fallbackYear = (int) ($this->request->getPost('filter_tahun') ?: date('Y'));

        if (!$existingRow) {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)
                ->with('error', 'Data hari libur tidak ditemukan.');
        }

        $rawDate    = (string) ($this->request->getPost('holiday_date') ?? '');
        $date       = $this->normalizeHolidayDate($rawDate);
        $name       = trim((string) ($this->request->getPost('holiday_name') ?? ''));
        $isNational = ((string) $this->request->getPost('is_national') === '1') ? 1 : 0;
        $targetYear = $date !== null ? (int) substr($date, 0, 4) : $fallbackYear;

        if ($date === null || $name === '') {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Tanggal yang valid dan keterangan hari libur wajib diisi.')
                ->with('show_modal', 'editHolidayModal')
                ->with('edit_holiday_id', (int) $id);
        }

        if (mb_strlen($name) > 255) {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Keterangan hari libur maksimal 255 karakter.')
                ->with('show_modal', 'editHolidayModal')
                ->with('edit_holiday_id', (int) $id);
        }

        $duplicate = $holidayModel
            ->where('holiday_date', $date)
            ->where('id !=', (int) $id)
            ->first();
        if ($duplicate) {
            helper('tanggal');
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Tanggal ' . tanggal_indo($date) . ' sudah dipakai oleh "' . $duplicate['holiday_name'] . '".')
                ->with('show_modal', 'editHolidayModal')
                ->with('edit_holiday_id', (int) $id);
        }

        $data = [
            'holiday_date' => $date,
            'holiday_name' => $name,
            'is_national'  => $isNational,
        ];

        if (!$holidayModel->update((int) $id, $data)) {
            return redirect()->to('master-data/holidays?tahun=' . $fallbackYear)->withInput()
                ->with('error', 'Gagal memperbarui hari libur. Silakan coba lagi.')
                ->with('show_modal', 'editHolidayModal')
                ->with('edit_holiday_id', (int) $id);
        }

        log_audit('UPDATE', 'master_holidays', (int) $id, $existingRow, $data);
        return redirect()->to('master-data/holidays?tahun=' . $targetYear)
            ->with('success', 'Hari libur berhasil diperbarui.');
    }

    public function deleteHoliday($id)
    {
        $holidayModel = new \App\Models\HolidayModel();
        $existing     = $holidayModel->find((int) $id);
        $fallbackYear = (int) ($this->request->getPost('filter_tahun') ?: date('Y'));
        $targetYear   = (!empty($existing['holiday_date']))
            ? (int) substr((string) $existing['holiday_date'], 0, 4)
            : $fallbackYear;

        if ($existing && $holidayModel->delete((int) $id)) {
            log_audit('DELETE', 'master_holidays', (int) $id, $existing);
            return redirect()->to('master-data/holidays?tahun=' . $targetYear)
                ->with('success', 'Hari libur berhasil dihapus.');
        }

        return redirect()->to('master-data/holidays?tahun=' . $targetYear)
            ->with('error', 'Gagal menghapus hari libur.');
    }

    // ==========================================================
    // MASTER SKALA BOBOT TUGAS TAMBAHAN REMUNERASI BLU
    // ==========================================================

    /**
     * Halaman pengelolaan skala bobot tugas tambahan (ref_bobot_tugas_tambahan).
     */
    public function bobotTugasTambahan()
    {
        $bobotModel = new RefBobotTugasTambahanModel();
        $items      = $bobotModel->orderBy('urutan_level', 'ASC')->orderBy('id', 'ASC')->findAll();

        $usageCounts = [];
        try {
            $db   = \Config\Database::connect();
            $rows = $db->table('tugas_tambahan_remunerasi')
                ->select('kode_level, COUNT(*) AS total')
                ->groupBy('kode_level')
                ->get()
                ->getResultArray();
            foreach ($rows as $row) {
                $usageCounts[(string) $row['kode_level']] = (int) $row['total'];
            }
        } catch (\Throwable $e) {
            $usageCounts = [];
        }

        $maxItemCeiling = 1.50;
        try {
            $rawCeiling     = (new SettingModel())->getValue('remun_tt_max_bobot_item', '1.50');
            $parsedCeiling  = (float) str_replace(',', '.', trim((string) $rawCeiling));
            if ($parsedCeiling > 0) {
                $maxItemCeiling = $parsedCeiling;
            }
        } catch (\Throwable $e) {
            $maxItemCeiling = 1.50;
        }

        $activeItems       = array_values(array_filter($items, static fn(array $r): bool => (int) ($r['is_aktif'] ?? 0) === 1));
        $activeBobots      = array_map(static fn(array $r): float => (float) ($r['bobot_maksimal'] ?? 0), $activeItems);
        $defaultPiketItem  = null;
        $exceedCeilingCount = 0;

        foreach ($items as $item) {
            if ((int) ($item['is_default_piket'] ?? 0) === 1) {
                $defaultPiketItem = $item;
            }
            if ((int) ($item['is_aktif'] ?? 0) === 1 && (float) ($item['bobot_maksimal'] ?? 0) > $maxItemCeiling + 0.0001) {
                $exceedCeilingCount++;
            }
        }

        return view('admin/master/bobot_tugas_tambahan', [
            'page_title'         => 'Master Skala Bobot Remunerasi',
            'items'              => $items,
            'usageCounts'        => $usageCounts,
            'maxItemCeiling'     => $maxItemCeiling,
            'activeCount'        => count($activeItems),
            'totalCount'         => count($items),
            'defaultPiketItem'   => $defaultPiketItem,
            'minActiveBobot'     => !empty($activeBobots) ? min($activeBobots) : 0.0,
            'maxActiveBobot'     => !empty($activeBobots) ? max($activeBobots) : 0.0,
            'exceedCeilingCount' => $exceedCeilingCount,
            'isSystemAdmin'      => hasRole('admin'),
        ]);
    }

    /**
     * Menyimpan level skala bobot tugas tambahan baru.
     */
    public function storeBobotTugasTambahan()
    {
        $parsed = $this->parseBobotInput($this->request->getPost(), true);
        if (!empty($parsed['errors'])) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->withInput()
                ->with('errors', $parsed['errors'])
                ->with('show_modal', 'addBobotModal');
        }

        $data       = $parsed['data'];
        $bobotModel = new RefBobotTugasTambahanModel();

        if ($bobotModel->where('kode_level', $data['kode_level'])->first()) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->withInput()
                ->with('errors', ['Kode level "' . $data['kode_level'] . '" sudah terdaftar. Gunakan kode lain.'])
                ->with('show_modal', 'addBobotModal');
        }

        if ((int) $data['is_default_piket'] === 1) {
            $data['is_aktif'] = 1;
        }

        $db = \Config\Database::connect();
        try {
            $db->transStart();
            if ((int) $data['is_default_piket'] === 1) {
                $db->table('ref_bobot_tugas_tambahan')->update(['is_default_piket' => 0]);
            }
            $bobotModel->insert($data);
            $newId = (int) $bobotModel->getInsertID();
            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->to('master-data/bobot-tugas-tambahan')
                    ->withInput()
                    ->with('error', 'Gagal menyimpan level skala bobot. Silakan coba lagi.');
            }

            log_audit('CREATE', 'ref_bobot_tugas_tambahan', $newId, null, $data);
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->with('success', 'Level skala bobot "' . $data['nama_level'] . '" berhasil ditambahkan.');
        } catch (\Throwable $e) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->withInput()
                ->with('error', 'Gagal menyimpan level skala bobot. Silakan coba lagi.');
        }
    }

    /**
     * Memperbarui level skala bobot yang sudah ada (kode_level bersifat tetap).
     */
    public function updateBobotTugasTambahan($id)
    {
        $bobotModel = new RefBobotTugasTambahanModel();
        $existing   = $bobotModel->find((int) $id);
        if (!$existing) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->with('error', 'Data level skala bobot tidak ditemukan.');
        }

        $parsed = $this->parseBobotInput($this->request->getPost(), false);
        if (!empty($parsed['errors'])) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->withInput()
                ->with('errors', $parsed['errors'])
                ->with('edit_bobot_id', (int) $id)
                ->with('show_modal', 'editBobotModal');
        }

        $data = $parsed['data'];
        if ((int) $data['is_default_piket'] === 1) {
            $data['is_aktif'] = 1;
        }

        if ((int) $data['is_aktif'] === 0) {
            $otherActiveCount = $bobotModel->where('is_aktif', 1)->where('id !=', (int) $id)->countAllResults();
            if ($otherActiveCount < 1) {
                return redirect()->to('master-data/bobot-tugas-tambahan')
                    ->withInput()
                    ->with('error', 'Minimal harus ada 1 level skala bobot yang aktif.');
            }
        }

        $db = \Config\Database::connect();
        try {
            $db->transStart();
            if ((int) $data['is_default_piket'] === 1) {
                $db->table('ref_bobot_tugas_tambahan')
                    ->where('id !=', (int) $id)
                    ->update(['is_default_piket' => 0]);
            }
            $bobotModel->update((int) $id, $data);
            $db->transComplete();

            if ($db->transStatus() === false) {
                return redirect()->to('master-data/bobot-tugas-tambahan')
                    ->withInput()
                    ->with('error', 'Gagal memperbarui level skala bobot. Silakan coba lagi.');
            }

            log_audit('UPDATE', 'ref_bobot_tugas_tambahan', (int) $id, $existing, $data);
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->with('success', 'Level skala bobot "' . $data['nama_level'] . '" berhasil diperbarui.');
        } catch (\Throwable $e) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->withInput()
                ->with('error', 'Gagal memperbarui level skala bobot. Silakan coba lagi.');
        }
    }

    /**
     * Mengaktifkan atau menonaktifkan level skala bobot tanpa menghapus riwayat historis.
     */
    public function toggleBobotTugasTambahan($id)
    {
        $bobotModel = new RefBobotTugasTambahanModel();
        $existing   = $bobotModel->find((int) $id);
        if (!$existing) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->with('error', 'Data level skala bobot tidak ditemukan.');
        }

        $newStatus = ((int) ($existing['is_aktif'] ?? 0) === 1) ? 0 : 1;

        if ($newStatus === 0) {
            $otherActiveCount = $bobotModel->where('is_aktif', 1)->where('id !=', (int) $id)->countAllResults();
            if ($otherActiveCount < 1) {
                return redirect()->to('master-data/bobot-tugas-tambahan')
                    ->with('error', 'Minimal harus ada 1 level skala bobot yang aktif.');
            }
        }

        try {
            $bobotModel->update((int) $id, ['is_aktif' => $newStatus]);
            log_audit('UPDATE', 'ref_bobot_tugas_tambahan', (int) $id, ['is_aktif' => (int) $existing['is_aktif']], ['is_aktif' => $newStatus]);
            $labelStatus = $newStatus === 1 ? 'diaktifkan' : 'dinonaktifkan';
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->with('success', 'Level "' . $existing['nama_level'] . '" berhasil ' . $labelStatus . '.');
        } catch (\Throwable $e) {
            return redirect()->to('master-data/bobot-tugas-tambahan')
                ->with('error', 'Gagal mengubah status level skala bobot. Silakan coba lagi.');
        }
    }

    /**
     * Memvalidasi dan menormalkan input form skala bobot (termasuk angka desimal koma Indonesia).
     */
    private function parseBobotInput(array $post, bool $requireKode): array
    {
        $errors          = [];
        $urutan          = (int) ($post['urutan_level'] ?? 0);
        $namaLevel       = trim((string) ($post['nama_level'] ?? ''));
        $kategoriPeran   = trim((string) ($post['kategori_peran'] ?? ''));
        $contohPenugasan = trim((string) ($post['contoh_penugasan'] ?? ''));
        $bobotRaw        = str_replace(',', '.', trim((string) ($post['bobot_maksimal'] ?? '')));
        $isDefaultPiket  = !empty($post['is_default_piket']) ? 1 : 0;
        $isAktif         = !empty($post['is_aktif']) ? 1 : 0;

        $data = [];
        if ($requireKode) {
            $kodeLevel = strtoupper(trim((string) ($post['kode_level'] ?? '')));
            if (!preg_match('/^[A-Z0-9_]{2,10}$/', $kodeLevel)) {
                $errors[] = 'Kode level wajib berisi 2–10 karakter huruf kapital, angka, atau garis bawah (contoh: LVL_7).';
            }
            $data['kode_level'] = $kodeLevel;
        }

        if ($urutan < 1 || $urutan > 99) {
            $errors[] = 'Urutan level harus berupa angka antara 1 sampai 99.';
        }

        if ($namaLevel === '' || mb_strlen($namaLevel) > 60) {
            $errors[] = 'Nama level wajib diisi (maksimal 60 karakter).';
        }

        if ($kategoriPeran === '' || mb_strlen($kategoriPeran) > 100) {
            $errors[] = 'Kategori peran wajib diisi (maksimal 100 karakter).';
        }

        if ($bobotRaw === '' || !is_numeric($bobotRaw)) {
            $errors[] = 'Bobot maksimal wajib berupa angka yang valid.';
        } else {
            $bobotVal = round((float) $bobotRaw, 2);
            if ($bobotVal < 0.05 || $bobotVal > 5.00) {
                $errors[] = 'Bobot maksimal harus berada di antara 0,05% sampai 5,00%.';
            }
            $data['bobot_maksimal'] = number_format($bobotVal, 2, '.', '');
        }

        $data['urutan_level']     = $urutan;
        $data['nama_level']       = $namaLevel;
        $data['kategori_peran']   = $kategoriPeran;
        $data['contoh_penugasan'] = $contohPenugasan !== '' ? $contohPenugasan : null;
        $data['is_default_piket'] = $isDefaultPiket;
        $data['is_aktif']         = $isAktif;

        return [
            'errors' => $errors,
            'data'   => $data,
        ];
    }
}