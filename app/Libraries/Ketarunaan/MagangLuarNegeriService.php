<?php

namespace App\Libraries\Ketarunaan;

use CodeIgniter\Database\BaseConnection;
use Config\Database;

/**
 * Service terpusat Modul Magang Luar Negeri (ECC 2.0).
 * Mengelola:
 * 1. Master Negara Tujuan (dapat ditambah kapan saja oleh pengelola Ketarunaan)
 * 2. Program Magang & kontrol Buka/Tutup Pendaftaran
 * 3. Pendaftaran Peminat Taruna/i beserta Kemampuan Bahasa Awal
 * 4. Input Pelatihan Bahasa (Kehadiran & Nilai Tes) oleh Pengawas/Pusbangkar/Penyelenggara
 *    serta Monitoring Pimpinan.
 */
class MagangLuarNegeriService
{
    protected BaseConnection $db;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
        helper('ketarunaan');
    }

    /**
     * Data referensi untuk filter, modal, dan form.
     *
     * @return array<string, mixed>
     */
    public function getReferenceData(bool $includeTarunaOptions = false): array
    {
        $negaraList = $this->db->table('magang_ln_negara n')
            ->select('n.*, (SELECT COUNT(*) FROM magang_ln_program p WHERE p.negara_id = n.id) AS jumlah_program', false)
            ->orderBy('n.is_aktif', 'DESC')
            ->orderBy('n.nama_negara', 'ASC')
            ->get()
            ->getResultArray();

        $programList = $this->db->table('magang_ln_program p')
            ->select('p.*, n.kode_negara, n.nama_negara, n.bahasa_utama, n.standar_bahasa')
            ->join('magang_ln_negara n', 'n.id = p.negara_id', 'left')
            ->orderBy("FIELD(p.status_pendaftaran, 'dibuka', 'draf', 'ditutup')", '', false)
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        foreach ($programList as $i => $pr) {
            $programList[$i]['is_open_now'] = ketarunaan_is_magang_program_open($pr);
        }

        $prodiList = $this->db->table('ref_program_studi')
            ->select('id, kode_prodi, nama_prodi, jenjang')
            ->where('is_aktif', 1)
            ->orderBy('id', 'ASC')
            ->get()
            ->getResultArray();

        $tarunaOptions = [];
        if ($includeTarunaOptions) {
            $tarunaOptions = $this->db->table('master_taruna mt')
                ->select('mt.nomor_taruna, mt.nama_lengkap, ps.kode_prodi, pt.tingkat, k.nama_kelas')
                ->join('pendidikan_taruna pt', 'pt.nomor_taruna = mt.nomor_taruna', 'left')
                ->join('ref_program_studi ps', 'ps.id = pt.program_studi_id', 'left')
                ->join('ref_kelas k', 'k.id = pt.kelas_id', 'left')
                ->where('mt.status_terkini', 'aktif')
                ->orderBy('pt.tingkat', 'DESC')
                ->orderBy('mt.nama_lengkap', 'ASC')
                ->get()
                ->getResultArray();
        }

        return [
            'negara_list'     => $negaraList,
            'program_list'    => $programList,
            'prodi_list'      => $prodiList,
            'taruna_options'  => $tarunaOptions,
            'status_program'  => ketarunaan_magang_status_program_catalog(),
            'tingkat_bahasa'  => ketarunaan_magang_tingkat_bahasa_catalog(),
            'status_peminat'  => ketarunaan_magang_status_peminat_catalog(),
            'status_hadir'    => ketarunaan_magang_kehadiran_catalog(),
        ];
    }

    /**
     * Ringkasan KPI, rekap negara tujuan, dan daftar program untuk halaman utama.
     *
     * @return array<string, mixed>
     */
    public function getOverviewData(bool $isSelfTaruna = false, ?string $selfNomor = null): array
    {
        $programs = $this->db->table('magang_ln_program p')
            ->select('p.*, n.kode_negara, n.nama_negara, n.bahasa_utama, n.standar_bahasa')
            ->join('magang_ln_negara n', 'n.id = p.negara_id', 'left')
            ->orderBy("FIELD(p.status_pendaftaran, 'dibuka', 'draf', 'ditutup')", '', false)
            ->orderBy('p.id', 'DESC')
            ->get()
            ->getResultArray();

        $peminatStats = $this->db->table('magang_ln_peminat')
            ->select("program_id, COUNT(*) AS total_peminat,
                SUM(CASE WHEN status_peminat IN ('diterima_pelatihan','lulus_seleksi','berangkat','selesai') THEN 1 ELSE 0 END) AS total_pelatihan,
                SUM(CASE WHEN status_peminat IN ('lulus_seleksi','berangkat','selesai') THEN 1 ELSE 0 END) AS total_lolos", false)
            ->groupBy('program_id')
            ->get()
            ->getResultArray();

        $statByProg = [];
        foreach ($peminatStats as $st) {
            $statByProg[(int) $st['program_id']] = $st;
        }

        $myMap = [];
        if ($isSelfTaruna && $selfNomor !== null && $selfNomor !== '') {
            $myRows = $this->db->table('magang_ln_peminat')
                ->where('nomor_taruna', $selfNomor)
                ->get()
                ->getResultArray();
            foreach ($myRows as $mr) {
                $myMap[(int) $mr['program_id']] = $mr;
            }
        }

        $openPrograms = 0;
        foreach ($programs as $i => $pr) {
            $pid    = (int) $pr['id'];
            $isOpen = ketarunaan_is_magang_program_open($pr);
            if ($isOpen) {
                $openPrograms++;
            }
            $programs[$i]['is_open_now']     = $isOpen;
            $programs[$i]['total_peminat']   = (int) ($statByProg[$pid]['total_peminat'] ?? 0);
            $programs[$i]['total_pelatihan'] = (int) ($statByProg[$pid]['total_pelatihan'] ?? 0);
            $programs[$i]['total_lolos']     = (int) ($statByProg[$pid]['total_lolos'] ?? 0);
            $programs[$i]['my_peminat']      = $myMap[$pid] ?? null;
        }

        // Rekap per negara tujuan
        $rekapNegara = $this->db->table('magang_ln_negara n')
            ->select("n.id, n.kode_negara, n.nama_negara, n.bahasa_utama, n.standar_bahasa, n.is_aktif,
                COUNT(DISTINCT p.id) AS total_program,
                COUNT(DISTINCT pm.id) AS total_peminat,
                SUM(CASE WHEN pm.status_peminat IN ('diterima_pelatihan','lulus_seleksi','berangkat','selesai') THEN 1 ELSE 0 END) AS total_pelatihan", false)
            ->join('magang_ln_program p', 'p.negara_id = n.id', 'left')
            ->join('magang_ln_peminat pm', 'pm.program_id = p.id', 'left')
            ->groupBy('n.id')
            ->orderBy('n.is_aktif', 'DESC')
            ->orderBy('total_peminat', 'DESC')
            ->orderBy('n.nama_negara', 'ASC')
            ->get()
            ->getResultArray();

        $totalPeminatAll   = (int) $this->db->table('magang_ln_peminat')->countAllResults();
        $totalPelatihanAll = (int) $this->db->table('magang_ln_peminat')
            ->whereIn('status_peminat', ['diterima_pelatihan', 'lulus_seleksi', 'berangkat', 'selesai'])
            ->countAllResults();

        $pelAgg = $this->db->table('magang_ln_pelatihan')
            ->select("COUNT(*) AS total_sesi,
                SUM(CASE WHEN status_kehadiran = 'hadir' THEN 1 ELSE 0 END) AS total_hadir,
                AVG(nilai_tes) AS rata_nilai", false)
            ->get()
            ->getRowArray();

        $totalSesi  = (int) ($pelAgg['total_sesi'] ?? 0);
        $totalHadir = (int) ($pelAgg['total_hadir'] ?? 0);
        $avgHadir   = $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100, 1) : 0.0;
        $avgNilai   = ($pelAgg['rata_nilai'] !== null) ? round((float) $pelAgg['rata_nilai'], 1) : null;

        return [
            'programs'     => $programs,
            'rekap_negara' => $rekapNegara,
            'kpi'          => [
                'program_dibuka'    => $openPrograms,
                'total_peminat'     => $totalPeminatAll,
                'peserta_pelatihan' => $totalPelatihanAll,
                'rata_kehadiran'    => $avgHadir,
                'rata_nilai_tes'    => $avgNilai,
                'total_sesi_catat'  => $totalSesi,
            ],
        ];
    }

    /**
     * Tambah atau ubah Negara Tujuan Magang Luar Negeri.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveNegara(array $input, ?int $id = null): array
    {
        $kode   = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string) ($input['kode_negara'] ?? ''))) ?? '');
        $nama   = trim((string) ($input['nama_negara'] ?? ''));
        $bahasa = trim((string) ($input['bahasa_utama'] ?? ''));
        $std    = trim((string) ($input['standar_bahasa'] ?? ''));
        $aktif  = isset($input['is_aktif']) ? ((int) $input['is_aktif'] === 1 ? 1 : 0) : 1;

        if ($kode === '' || $nama === '' || $bahasa === '') {
            return ['status' => false, 'message' => 'Kode negara, nama negara, dan bahasa utama wajib diisi.'];
        }

        $dup = $this->db->table('magang_ln_negara')->where('kode_negara', $kode);
        if ($id !== null && $id > 0) {
            $dup->where('id !=', $id);
        }
        if ($dup->get()->getRowArray()) {
            return ['status' => false, 'message' => 'Kode negara sudah terdaftar. Gunakan kode lain.'];
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'kode_negara'    => substr($kode, 0, 16),
            'nama_negara'    => substr($nama, 0, 100),
            'bahasa_utama'   => substr($bahasa, 0, 100),
            'standar_bahasa' => $std !== '' ? substr($std, 0, 120) : null,
            'is_aktif'       => $aktif,
            'updated_at'     => $now,
        ];

        try {
            if ($id !== null && $id > 0) {
                $this->db->table('magang_ln_negara')->where('id', $id)->update($data);
                return ['status' => true, 'id' => $id, 'message' => 'Data negara tujuan berhasil diperbarui.'];
            }
            $data['created_at'] = $now;
            $this->db->table('magang_ln_negara')->insert($data);
            return ['status' => true, 'id' => (int) $this->db->insertID(), 'message' => 'Negara tujuan berhasil ditambahkan.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => 'Gagal menyimpan negara tujuan.'];
        }
    }

    /**
     * Aktifkan / nonaktifkan Negara Tujuan.
     *
     * @return array<string, mixed>
     */
    public function toggleNegara(int $id): array
    {
        $row = $this->db->table('magang_ln_negara')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            return ['status' => false, 'message' => 'Negara tujuan tidak ditemukan.'];
        }
        $next = ((int) ($row['is_aktif'] ?? 1) === 1) ? 0 : 1;
        $this->db->table('magang_ln_negara')->where('id', $id)->update([
            'is_aktif'   => $next,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);
        return [
            'status'  => true,
            'message' => $next === 1 ? 'Negara tujuan diaktifkan.' : 'Negara tujuan dinonaktifkan.',
        ];
    }

    /**
     * Simpan atau perbarui Program Magang Luar Negeri.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function saveProgram(array $input, string $actor, ?int $id = null): array
    {
        $negaraId = (int) ($input['negara_id'] ?? 0);
        $nama     = trim((string) ($input['nama_program'] ?? ''));
        $kode     = strtoupper(preg_replace('/[^A-Za-z0-9_\-]/', '', trim((string) ($input['kode_program'] ?? ''))) ?? '');
        $mitra    = trim((string) ($input['mitra_penyelenggara'] ?? ''));
        $kuotaRaw = trim((string) ($input['kuota'] ?? ''));
        $kuota    = ($kuotaRaw !== '' && is_numeric($kuotaRaw) && (int) $kuotaRaw > 0) ? (int) $kuotaRaw : null;
        $tglBuka  = trim((string) ($input['tanggal_buka'] ?? ''));
        $tglTutup = trim((string) ($input['tanggal_tutup'] ?? ''));
        $status   = strtolower(trim((string) ($input['status_pendaftaran'] ?? 'dibuka')));
        $syarat   = trim((string) ($input['syarat_bahasa'] ?? ''));
        $ket      = trim((string) ($input['keterangan'] ?? ''));

        if ($negaraId <= 0 || $nama === '') {
            return ['status' => false, 'message' => 'Negara tujuan dan nama program wajib diisi.'];
        }
        if (!in_array($status, ['draf', 'dibuka', 'ditutup'], true)) {
            $status = 'dibuka';
        }
        if ($tglBuka !== '' && $tglTutup !== '' && $tglTutup < $tglBuka) {
            return ['status' => false, 'message' => 'Tanggal tutup tidak boleh lebih awal dari tanggal buka.'];
        }

        $negara = $this->db->table('magang_ln_negara')->where('id', $negaraId)->get()->getRowArray();
        if (!$negara) {
            return ['status' => false, 'message' => 'Negara tujuan tidak valid.'];
        }

        if ($kode === '') {
            $kode = 'MLN-' . strtoupper((string) $negara['kode_negara']) . '-' . date('Ymd');
        }

        $dup = $this->db->table('magang_ln_program')->where('kode_program', $kode);
        if ($id !== null && $id > 0) {
            $dup->where('id !=', $id);
        }
        if ($dup->get()->getRowArray()) {
            return ['status' => false, 'message' => 'Kode program sudah digunakan. Gunakan kode lain.'];
        }

        $now  = date('Y-m-d H:i:s');
        $data = [
            'kode_program'        => substr($kode, 0, 40),
            'negara_id'           => $negaraId,
            'nama_program'        => substr($nama, 0, 180),
            'mitra_penyelenggara' => $mitra !== '' ? substr($mitra, 0, 180) : null,
            'kuota'               => $kuota,
            'tanggal_buka'        => $tglBuka !== '' ? substr($tglBuka, 0, 10) : null,
            'tanggal_tutup'       => $tglTutup !== '' ? substr($tglTutup, 0, 10) : null,
            'status_pendaftaran'  => $status,
            'syarat_bahasa'       => $syarat !== '' ? substr($syarat, 0, 255) : null,
            'keterangan'          => $ket !== '' ? $ket : null,
            'updated_at'          => $now,
        ];

        try {
            if ($id !== null && $id > 0) {
                $this->db->table('magang_ln_program')->where('id', $id)->update($data);
                return ['status' => true, 'id' => $id, 'message' => 'Program magang berhasil diperbarui.'];
            }
            $data['dibuat_oleh'] = $actor;
            $data['created_at']  = $now;
            $this->db->table('magang_ln_program')->insert($data);
            return ['status' => true, 'id' => (int) $this->db->insertID(), 'message' => 'Program magang berhasil dibuat.'];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => 'Gagal menyimpan program magang.'];
        }
    }

    /**
     * Ubah status pendaftaran program (Draf / Dibuka / Ditutup).
     *
     * @return array<string, mixed>
     */
    public function changeProgramStatus(int $id, string $status): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, ['draf', 'dibuka', 'ditutup'], true)) {
            return ['status' => false, 'message' => 'Status pendaftaran tidak valid.'];
        }
        $row = $this->db->table('magang_ln_program')->where('id', $id)->get()->getRowArray();
        if (!$row) {
            return ['status' => false, 'message' => 'Program magang tidak ditemukan.'];
        }
        $this->db->table('magang_ln_program')->where('id', $id)->update([
            'status_pendaftaran' => $status,
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);
        $lbl = ['draf' => 'Draf', 'dibuka' => 'Dibuka', 'ditutup' => 'Ditutup'][$status];
        return ['status' => true, 'message' => "Status pendaftaran program diubah menjadi $lbl."];
    }

    /**
     * Daftar Peminat (Taruna/i) beserta kemampuan bahasa awal dan ringkasan pelatihan.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getPeminatData(array $filters, bool $isSelfTaruna, ?string $selfNomor): array
    {
        $programId = (int) ($filters['program_id'] ?? 0);
        $negaraId  = (int) ($filters['negara_id'] ?? 0);
        $prodiId   = (int) ($filters['prodi_id'] ?? 0);
        $status    = trim((string) ($filters['status'] ?? ''));
        $tingkat   = trim((string) ($filters['tingkat_bahasa'] ?? ''));
        $q         = trim((string) ($filters['q'] ?? ''));

        $builder = $this->db->table('magang_ln_peminat pm')
            ->select("pm.*, p.kode_program, p.nama_program, p.status_pendaftaran,
                n.kode_negara, n.nama_negara, n.bahasa_utama,
                mt.nama_lengkap, mt.jenis_kelamin, mt.nomor_hp,
                pt.program_studi_id, pt.tingkat AS tingkat_taruna,
                ps.kode_prodi, ps.nama_prodi, k.nama_kelas,
                (SELECT COUNT(*) FROM magang_ln_pelatihan pl WHERE pl.peminat_id = pm.id) AS total_sesi,
                (SELECT SUM(CASE WHEN pl.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) FROM magang_ln_pelatihan pl WHERE pl.peminat_id = pm.id) AS total_hadir,
                (SELECT AVG(pl.nilai_tes) FROM magang_ln_pelatihan pl WHERE pl.peminat_id = pm.id) AS rata_nilai", false)
            ->join('magang_ln_program p', 'p.id = pm.program_id', 'inner')
            ->join('magang_ln_negara n', 'n.id = p.negara_id', 'left')
            ->join('master_taruna mt', 'mt.nomor_taruna = pm.nomor_taruna', 'left')
            ->join('pendidikan_taruna pt', 'pt.nomor_taruna = pm.nomor_taruna', 'left')
            ->join('ref_program_studi ps', 'ps.id = pt.program_studi_id', 'left')
            ->join('ref_kelas k', 'k.id = pt.kelas_id', 'left');

        if ($isSelfTaruna) {
            if ($selfNomor !== null && $selfNomor !== '') {
                $builder->where('pm.nomor_taruna', $selfNomor);
            } else {
                $builder->where('1 = 0');
            }
        } else {
            if ($programId > 0) {
                $builder->where('pm.program_id', $programId);
            }
            if ($negaraId > 0) {
                $builder->where('p.negara_id', $negaraId);
            }
            if ($prodiId > 0) {
                $builder->where('pt.program_studi_id', $prodiId);
            }
            if ($status !== '') {
                $builder->where('pm.status_peminat', $status);
            }
            if ($tingkat !== '') {
                $builder->where('pm.tingkat_bahasa', $tingkat);
            }
            if ($q !== '') {
                $builder->groupStart()
                    ->like('pm.nomor_taruna', $q)
                    ->orLike('mt.nama_lengkap', $q)
                    ->orLike('pm.bahasa_dikuasai', $q)
                    ->orLike('pm.sertifikat_bahasa', $q)
                    ->groupEnd();
            }
        }

        $rows = $builder
            ->orderBy('pm.tanggal_daftar', 'DESC')
            ->orderBy('pm.id', 'DESC')
            ->get()
            ->getResultArray();

        return ['rows' => $rows];
    }

    /**
     * Pendaftaran peminat baru (oleh taruna/i saat pendaftaran dibuka, atau oleh pengelola).
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function savePeminat(array $input, string $actor, bool $isSelfTaruna, ?string $selfNomor): array
    {
        $programId = (int) ($input['program_id'] ?? 0);
        $notar     = $isSelfTaruna
            ? trim((string) $selfNomor)
            : trim((string) ($input['nomor_taruna'] ?? ''));

        if ($programId <= 0 || $notar === '') {
            return ['status' => false, 'message' => 'Program tujuan dan taruna wajib dipilih.'];
        }

        $program = $this->db->table('magang_ln_program p')
            ->select('p.*, n.bahasa_utama, n.nama_negara')
            ->join('magang_ln_negara n', 'n.id = p.negara_id', 'left')
            ->where('p.id', $programId)
            ->get()
            ->getRowArray();

        if (!$program) {
            return ['status' => false, 'message' => 'Program magang tidak ditemukan.'];
        }
        if ($isSelfTaruna && !ketarunaan_is_magang_program_open($program)) {
            return ['status' => false, 'message' => 'Pendaftaran untuk program ini sedang tidak dibuka.'];
        }

        $taruna = $this->db->table('master_taruna')
            ->select('nomor_taruna, nama_lengkap, status_terkini')
            ->where('nomor_taruna', $notar)
            ->get()
            ->getRowArray();

        if (!$taruna) {
            return ['status' => false, 'message' => 'Data taruna tidak ditemukan.'];
        }
        if ($isSelfTaruna && strtolower((string) ($taruna['status_terkini'] ?? '')) !== 'aktif') {
            return ['status' => false, 'message' => 'Hanya taruna berstatus aktif yang dapat mendaftar.'];
        }

        $existing = $this->db->table('magang_ln_peminat')
            ->where('program_id', $programId)
            ->where('nomor_taruna', $notar)
            ->get()
            ->getRowArray();
        if ($existing) {
            return ['status' => false, 'message' => 'Taruna sudah terdaftar pada program ini.'];
        }

        $bahasa = trim((string) ($input['bahasa_dikuasai'] ?? ''));
        if ($bahasa === '') {
            $bahasa = trim((string) ($program['bahasa_utama'] ?? 'Bahasa Asing'));
        }
        $tingkat = strtolower(trim((string) ($input['tingkat_bahasa'] ?? 'dasar')));
        if (!in_array($tingkat, ['belum_bisa', 'dasar', 'menengah', 'mahir'], true)) {
            $tingkat = 'dasar';
        }
        $sertifikat = trim((string) ($input['sertifikat_bahasa'] ?? ''));
        $skorAwal   = trim((string) ($input['skor_bahasa_awal'] ?? ''));
        $motivasi   = trim((string) ($input['motivasi'] ?? ''));

        $statusAwal = 'diajukan';
        if (!$isSelfTaruna && !empty($input['status_peminat'])) {
            $cand = strtolower(trim((string) $input['status_peminat']));
            if (in_array($cand, ['diajukan', 'diterima_pelatihan', 'lulus_seleksi', 'berangkat', 'selesai', 'ditolak'], true)) {
                $statusAwal = $cand;
            }
        }

        $now = date('Y-m-d H:i:s');
        try {
            $this->db->table('magang_ln_peminat')->insert([
                'program_id'         => $programId,
                'nomor_taruna'       => $notar,
                'bahasa_dikuasai'    => substr($bahasa, 0, 120),
                'tingkat_bahasa'     => $tingkat,
                'sertifikat_bahasa'  => $sertifikat !== '' ? substr($sertifikat, 0, 150) : null,
                'skor_bahasa_awal'   => $skorAwal !== '' ? substr($skorAwal, 0, 50) : null,
                'motivasi'           => $motivasi !== '' ? $motivasi : null,
                'status_peminat'     => $statusAwal,
                'tanggal_daftar'     => $now,
                'diverifikasi_oleh'  => $statusAwal !== 'diajukan' ? $actor : null,
                'tanggal_verifikasi' => $statusAwal !== 'diajukan' ? date('Y-m-d') : null,
                'created_at'         => $now,
                'updated_at'         => $now,
            ]);
            return [
                'status'  => true,
                'id'      => (int) $this->db->insertID(),
                'message' => $isSelfTaruna
                    ? 'Pengajuan minat magang luar negeri Anda berhasil dikirim.'
                    : 'Peminat magang luar negeri berhasil ditambahkan.',
            ];
        } catch (\Throwable $e) {
            return ['status' => false, 'message' => 'Gagal menyimpan pengajuan magang.'];
        }
    }

    /**
     * Perbarui status seleksi peminat (terima ke pelatihan bahasa, lulus, berangkat, dll).
     *
     * @return array<string, mixed>
     */
    public function updateStatusPeminat(int $peminatId, string $status, ?string $catatan, string $actor): array
    {
        $status = strtolower(trim($status));
        if (!in_array($status, ['diajukan', 'diterima_pelatihan', 'lulus_seleksi', 'berangkat', 'selesai', 'ditolak'], true)) {
            return ['status' => false, 'message' => 'Status peminat tidak valid.'];
        }
        $row = $this->db->table('magang_ln_peminat')->where('id', $peminatId)->get()->getRowArray();
        if (!$row) {
            return ['status' => false, 'message' => 'Data peminat tidak ditemukan.'];
        }

        $this->db->table('magang_ln_peminat')->where('id', $peminatId)->update([
            'status_peminat'     => $status,
            'catatan_seleksi'    => ($catatan !== null && trim($catatan) !== '') ? trim($catatan) : ($row['catatan_seleksi'] ?? null),
            'diverifikasi_oleh'  => $actor,
            'tanggal_verifikasi' => date('Y-m-d'),
            'updated_at'         => date('Y-m-d H:i:s'),
        ]);

        return ['status' => true, 'message' => 'Status peserta magang berhasil diperbarui.'];
    }

    /**
     * Hapus pengajuan peminat (taruna hanya boleh membatalkan saat status masih 'diajukan').
     *
     * @return array<string, mixed>
     */
    public function deletePeminat(int $peminatId, bool $isSelfTaruna, ?string $selfNomor): array
    {
        $row = $this->db->table('magang_ln_peminat')->where('id', $peminatId)->get()->getRowArray();
        if (!$row) {
            return ['status' => false, 'message' => 'Data peminat tidak ditemukan.'];
        }

        if ($isSelfTaruna) {
            if ($selfNomor === null || strcasecmp((string) $row['nomor_taruna'], $selfNomor) !== 0) {
                return ['status' => false, 'message' => 'Anda tidak berhak membatalkan pengajuan taruna lain.'];
            }
            if (($row['status_peminat'] ?? '') !== 'diajukan') {
                return ['status' => false, 'message' => 'Pengajuan yang sudah diproses tidak dapat dibatalkan sendiri.'];
            }
        }

        $this->db->transStart();
        try {
            $this->db->table('magang_ln_pelatihan')->where('peminat_id', $peminatId)->delete();
            $this->db->table('magang_ln_peminat')->where('id', $peminatId)->delete();
            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return ['status' => false, 'message' => 'Gagal menghapus data peminat.'];
            }
            return ['status' => true, 'message' => 'Data pengajuan magang berhasil dihapus.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['status' => false, 'message' => 'Gagal menghapus data peminat.'];
        }
    }

    /**
     * Data Monitoring Pelatihan Bahasa untuk Pimpinan & Pengawas/Pusbangkar/Penyelenggara.
     *
     * @param array<string, mixed> $filters
     * @return array<string, mixed>
     */
    public function getPelatihanMonitoringData(array $filters, bool $isSelfTaruna, ?string $selfNomor): array
    {
        $programId = (int) ($filters['program_id'] ?? 0);
        $negaraId  = (int) ($filters['negara_id'] ?? 0);
        $prodiId   = (int) ($filters['prodi_id'] ?? 0);
        $q         = trim((string) ($filters['q'] ?? ''));

        $builder = $this->db->table('magang_ln_peminat pm')
            ->select("pm.id AS peminat_id, pm.program_id, pm.nomor_taruna, pm.bahasa_dikuasai, pm.tingkat_bahasa,
                pm.sertifikat_bahasa, pm.status_peminat,
                p.kode_program, p.nama_program, n.nama_negara, n.bahasa_utama,
                mt.nama_lengkap, ps.kode_prodi, pt.tingkat AS tingkat_taruna, k.nama_kelas,
                COUNT(pl.id) AS total_sesi,
                SUM(CASE WHEN pl.status_kehadiran = 'hadir' THEN 1 ELSE 0 END) AS total_hadir,
                SUM(CASE WHEN pl.status_kehadiran = 'izin' THEN 1 ELSE 0 END) AS total_izin,
                SUM(CASE WHEN pl.status_kehadiran = 'sakit' THEN 1 ELSE 0 END) AS total_sakit,
                SUM(CASE WHEN pl.status_kehadiran = 'alfa' THEN 1 ELSE 0 END) AS total_alfa,
                COUNT(pl.nilai_tes) AS jumlah_tes,
                AVG(pl.nilai_tes) AS rata_nilai_tes,
                MAX(pl.tanggal_sesi) AS tanggal_sesi_terakhir", false)
            ->join('magang_ln_program p', 'p.id = pm.program_id', 'inner')
            ->join('magang_ln_negara n', 'n.id = p.negara_id', 'left')
            ->join('master_taruna mt', 'mt.nomor_taruna = pm.nomor_taruna', 'left')
            ->join('pendidikan_taruna pt', 'pt.nomor_taruna = pm.nomor_taruna', 'left')
            ->join('ref_program_studi ps', 'ps.id = pt.program_studi_id', 'left')
            ->join('ref_kelas k', 'k.id = pt.kelas_id', 'left')
            ->join('magang_ln_pelatihan pl', 'pl.peminat_id = pm.id', 'left')
            ->where('pm.status_peminat !=', 'ditolak');

        if ($isSelfTaruna) {
            if ($selfNomor !== null && $selfNomor !== '') {
                $builder->where('pm.nomor_taruna', $selfNomor);
            } else {
                $builder->where('1 = 0');
            }
        } else {
            if ($programId > 0) {
                $builder->where('pm.program_id', $programId);
            }
            if ($negaraId > 0) {
                $builder->where('p.negara_id', $negaraId);
            }
            if ($prodiId > 0) {
                $builder->where('pt.program_studi_id', $prodiId);
            }
            if ($q !== '') {
                $builder->groupStart()
                    ->like('pm.nomor_taruna', $q)
                    ->orLike('mt.nama_lengkap', $q)
                    ->groupEnd();
            }
        }

        $rows = $builder
            ->groupBy('pm.id')
            ->orderBy('total_sesi', 'DESC')
            ->orderBy('mt.nama_lengkap', 'ASC')
            ->get()
            ->getResultArray();

        // Ambil nilai tes terakhir, level capaian terakhir, & penginput terakhir per peminat
        $peminatIds = array_map(static fn (array $r): int => (int) $r['peminat_id'], $rows);
        $latestMap  = [];
        if (!empty($peminatIds)) {
            $logRows = $this->db->table('magang_ln_pelatihan')
                ->whereIn('peminat_id', $peminatIds)
                ->orderBy('tanggal_sesi', 'DESC')
                ->orderBy('id', 'DESC')
                ->get()
                ->getResultArray();

            foreach ($logRows as $lr) {
                $pid = (int) $lr['peminat_id'];
                if (!isset($latestMap[$pid])) {
                    $latestMap[$pid] = [
                        'nama_pelatihan' => $lr['nama_pelatihan'],
                        'penyelenggara'  => $lr['penyelenggara'],
                        'diinput_oleh'   => $lr['diinput_oleh'],
                        'nilai_terakhir' => null,
                        'level_terakhir' => null,
                    ];
                }
                if ($latestMap[$pid]['nilai_terakhir'] === null && $lr['nilai_tes'] !== null) {
                    $latestMap[$pid]['nilai_terakhir'] = (float) $lr['nilai_tes'];
                }
                if ($latestMap[$pid]['level_terakhir'] === null && !empty($lr['level_capaian'])) {
                    $latestMap[$pid]['level_terakhir'] = (string) $lr['level_capaian'];
                }
            }
        }

        foreach ($rows as $i => $r) {
            $pid        = (int) $r['peminat_id'];
            $totalSesi  = (int) ($r['total_sesi'] ?? 0);
            $totalHadir = (int) ($r['total_hadir'] ?? 0);
            $rows[$i]['persen_hadir']   = $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100, 1) : 0.0;
            $rows[$i]['rata_nilai_tes'] = ($r['rata_nilai_tes'] !== null) ? round((float) $r['rata_nilai_tes'], 1) : null;
            $rows[$i]['nilai_terakhir'] = $latestMap[$pid]['nilai_terakhir'] ?? null;
            $rows[$i]['level_terakhir'] = $latestMap[$pid]['level_terakhir'] ?? null;
            $rows[$i]['nama_pelatihan'] = $latestMap[$pid]['nama_pelatihan'] ?? null;
            $rows[$i]['penyelenggara']  = $latestMap[$pid]['penyelenggara'] ?? null;
            $rows[$i]['diinput_oleh']   = $latestMap[$pid]['diinput_oleh'] ?? null;
        }

        // Daftar peserta per program (untuk form batch input Pengawas/Pusbangkar)
        $pesertaByProgram = [];
        if (!$isSelfTaruna) {
            $allPeserta = $this->db->table('magang_ln_peminat pm')
                ->select('pm.id AS peminat_id, pm.program_id, pm.nomor_taruna, pm.status_peminat, mt.nama_lengkap, ps.kode_prodi, pt.tingkat, k.nama_kelas')
                ->join('master_taruna mt', 'mt.nomor_taruna = pm.nomor_taruna', 'left')
                ->join('pendidikan_taruna pt', 'pt.nomor_taruna = pm.nomor_taruna', 'left')
                ->join('ref_program_studi ps', 'ps.id = pt.program_studi_id', 'left')
                ->join('ref_kelas k', 'k.id = pt.kelas_id', 'left')
                ->where('pm.status_peminat !=', 'ditolak')
                ->orderBy('mt.nama_lengkap', 'ASC')
                ->get()
                ->getResultArray();
            foreach ($allPeserta as $ap) {
                $pesertaByProgram[(int) $ap['program_id']][] = $ap;
            }
        }

        return [
            'rows'               => $rows,
            'peserta_by_program' => $pesertaByProgram,
        ];
    }

    /**
     * Detail riwayat pelatihan bahasa 1 taruna peminat.
     *
     * @return array<string, mixed>|null
     */
    public function getPesertaPelatihanDetail(int $peminatId, bool $isSelfTaruna, ?string $selfNomor): ?array
    {
        $peminat = $this->db->table('magang_ln_peminat pm')
            ->select('pm.*, p.kode_program, p.nama_program, n.nama_negara, n.bahasa_utama, n.standar_bahasa,
                mt.nama_lengkap, mt.jenis_kelamin, mt.nomor_hp,
                ps.kode_prodi, ps.nama_prodi, pt.tingkat AS tingkat_taruna, k.nama_kelas')
            ->join('magang_ln_program p', 'p.id = pm.program_id', 'inner')
            ->join('magang_ln_negara n', 'n.id = p.negara_id', 'left')
            ->join('master_taruna mt', 'mt.nomor_taruna = pm.nomor_taruna', 'left')
            ->join('pendidikan_taruna pt', 'pt.nomor_taruna = pm.nomor_taruna', 'left')
            ->join('ref_program_studi ps', 'ps.id = pt.program_studi_id', 'left')
            ->join('ref_kelas k', 'k.id = pt.kelas_id', 'left')
            ->where('pm.id', $peminatId)
            ->get()
            ->getRowArray();

        if (!$peminat) {
            return null;
        }
        if ($isSelfTaruna && ($selfNomor === null || strcasecmp((string) $peminat['nomor_taruna'], $selfNomor) !== 0)) {
            return null;
        }

        $logs = $this->db->table('magang_ln_pelatihan')
            ->where('peminat_id', $peminatId)
            ->orderBy('tanggal_sesi', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getResultArray();

        $totalSesi  = count($logs);
        $totalHadir = 0;
        $nilaiList  = [];
        foreach ($logs as $lg) {
            if (($lg['status_kehadiran'] ?? '') === 'hadir') {
                $totalHadir++;
            }
            if ($lg['nilai_tes'] !== null) {
                $nilaiList[] = (float) $lg['nilai_tes'];
            }
        }

        return [
            'peminat' => $peminat,
            'logs'    => $logs,
            'summary' => [
                'total_sesi'     => $totalSesi,
                'total_hadir'    => $totalHadir,
                'persen_hadir'   => $totalSesi > 0 ? round(($totalHadir / $totalSesi) * 100, 1) : 0.0,
                'jumlah_tes'     => count($nilaiList),
                'rata_nilai_tes' => !empty($nilaiList) ? round(array_sum($nilaiList) / count($nilaiList), 1) : null,
                'nilai_terakhir' => $nilaiList[0] ?? null,
            ],
        ];
    }

    /**
     * Input batch kehadiran & nilai tes per sesi oleh Pengawas / Pusbangkar / Penyelenggara.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function savePelatihanBatch(array $input, string $actor): array
    {
        $programId     = (int) ($input['program_id'] ?? 0);
        $namaPelatihan = trim((string) ($input['nama_pelatihan'] ?? ''));
        $penyelenggara = trim((string) ($input['penyelenggara'] ?? ''));
        $tanggalSesi   = trim((string) ($input['tanggal_sesi'] ?? date('Y-m-d')));
        $materiTes     = trim((string) ($input['materi_atau_tes'] ?? ''));
        $jenis         = strtolower(trim((string) ($input['jenis_catatan'] ?? 'gabungan')));
        $entries       = is_array($input['peserta'] ?? null) ? $input['peserta'] : [];

        if ($programId <= 0 || $namaPelatihan === '' || $tanggalSesi === '') {
            return ['status' => false, 'message' => 'Program, nama pelatihan, dan tanggal sesi wajib diisi.'];
        }
        if (!in_array($jenis, ['kehadiran', 'nilai_tes', 'gabungan'], true)) {
            $jenis = 'gabungan';
        }
        if (empty($entries)) {
            return ['status' => false, 'message' => 'Pilih minimal 1 taruna peserta pelatihan.'];
        }

        $now       = date('Y-m-d H:i:s');
        $toInsert  = [];
        $promoteIds = [];

        foreach ($entries as $peminatIdRaw => $rowInput) {
            if (!is_array($rowInput) || empty($rowInput['include'])) {
                continue;
            }
            $peminatId = (int) $peminatIdRaw;
            $pm = $this->db->table('magang_ln_peminat')
                ->where('id', $peminatId)
                ->where('program_id', $programId)
                ->get()
                ->getRowArray();
            if (!$pm) {
                continue;
            }

            $hadir = strtolower(trim((string) ($rowInput['status_kehadiran'] ?? 'hadir')));
            if (!in_array($hadir, ['hadir', 'izin', 'sakit', 'alfa'], true)) {
                $hadir = 'hadir';
            }

            $nilaiVal = $this->sanitizeNilaiTes($rowInput['nilai_tes'] ?? null);
            if ($nilaiVal === false) {
                return ['status' => false, 'message' => 'Nilai tes harus berupa angka antara 0 sampai 100.'];
            }

            $level   = trim((string) ($rowInput['level_capaian'] ?? ''));
            $catatan = trim((string) ($rowInput['catatan_pengawas'] ?? ''));

            $toInsert[] = [
                'peminat_id'       => $peminatId,
                'nomor_taruna'     => (string) $pm['nomor_taruna'],
                'program_id'       => $programId,
                'nama_pelatihan'   => substr($namaPelatihan, 0, 180),
                'penyelenggara'    => $penyelenggara !== '' ? substr($penyelenggara, 0, 180) : null,
                'tanggal_sesi'     => substr($tanggalSesi, 0, 10),
                'jenis_catatan'    => $jenis,
                'status_kehadiran' => $hadir,
                'materi_atau_tes'  => $materiTes !== '' ? substr($materiTes, 0, 180) : null,
                'nilai_tes'        => $nilaiVal,
                'level_capaian'    => $level !== '' ? substr($level, 0, 80) : null,
                'catatan_pengawas' => $catatan !== '' ? $catatan : null,
                'diinput_oleh'     => $actor,
                'created_at'       => $now,
                'updated_at'       => $now,
            ];

            if (($pm['status_peminat'] ?? '') === 'diajukan') {
                $promoteIds[] = $peminatId;
            }
        }

        if (empty($toInsert)) {
            return ['status' => false, 'message' => 'Tidak ada peserta valid yang dicentang untuk disimpan.'];
        }

        $this->db->transStart();
        try {
            $this->db->table('magang_ln_pelatihan')->insertBatch($toInsert);
            if (!empty($promoteIds)) {
                $this->db->table('magang_ln_peminat')
                    ->whereIn('id', $promoteIds)
                    ->update([
                        'status_peminat'     => 'diterima_pelatihan',
                        'diverifikasi_oleh'  => $actor,
                        'tanggal_verifikasi' => date('Y-m-d'),
                        'updated_at'         => $now,
                    ]);
            }
            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return ['status' => false, 'message' => 'Gagal menyimpan catatan pelatihan bahasa.'];
            }
            return [
                'status'  => true,
                'count'   => count($toInsert),
                'message' => 'Catatan kehadiran & nilai tes untuk ' . count($toInsert) . ' taruna berhasil disimpan.',
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['status' => false, 'message' => 'Gagal menyimpan catatan pelatihan bahasa.'];
        }
    }

    /**
     * Input 1 catatan pelatihan bahasa untuk 1 taruna peminat.
     *
     * @param array<string, mixed> $input
     * @return array<string, mixed>
     */
    public function savePelatihanSingle(int $peminatId, array $input, string $actor): array
    {
        $pm = $this->db->table('magang_ln_peminat')->where('id', $peminatId)->get()->getRowArray();
        if (!$pm) {
            return ['status' => false, 'message' => 'Data peserta tidak ditemukan.'];
        }

        $namaPelatihan = trim((string) ($input['nama_pelatihan'] ?? ''));
        $tanggalSesi   = trim((string) ($input['tanggal_sesi'] ?? date('Y-m-d')));
        if ($namaPelatihan === '' || $tanggalSesi === '') {
            return ['status' => false, 'message' => 'Nama pelatihan dan tanggal sesi wajib diisi.'];
        }

        $nilaiVal = $this->sanitizeNilaiTes($input['nilai_tes'] ?? null);
        if ($nilaiVal === false) {
            return ['status' => false, 'message' => 'Nilai tes harus berupa angka antara 0 sampai 100.'];
        }

        $hadir = strtolower(trim((string) ($input['status_kehadiran'] ?? 'hadir')));
        if (!in_array($hadir, ['hadir', 'izin', 'sakit', 'alfa'], true)) {
            $hadir = 'hadir';
        }
        $jenis = strtolower(trim((string) ($input['jenis_catatan'] ?? 'gabungan')));
        if (!in_array($jenis, ['kehadiran', 'nilai_tes', 'gabungan'], true)) {
            $jenis = 'gabungan';
        }

        $penyelenggara = trim((string) ($input['penyelenggara'] ?? ''));
        $materiTes     = trim((string) ($input['materi_atau_tes'] ?? ''));
        $level         = trim((string) ($input['level_capaian'] ?? ''));
        $catatan       = trim((string) ($input['catatan_pengawas'] ?? ''));
        $now           = date('Y-m-d H:i:s');

        $this->db->transStart();
        try {
            $this->db->table('magang_ln_pelatihan')->insert([
                'peminat_id'       => $peminatId,
                'nomor_taruna'     => (string) $pm['nomor_taruna'],
                'program_id'       => (int) $pm['program_id'],
                'nama_pelatihan'   => substr($namaPelatihan, 0, 180),
                'penyelenggara'    => $penyelenggara !== '' ? substr($penyelenggara, 0, 180) : null,
                'tanggal_sesi'     => substr($tanggalSesi, 0, 10),
                'jenis_catatan'    => $jenis,
                'status_kehadiran' => $hadir,
                'materi_atau_tes'  => $materiTes !== '' ? substr($materiTes, 0, 180) : null,
                'nilai_tes'        => $nilaiVal,
                'level_capaian'    => $level !== '' ? substr($level, 0, 80) : null,
                'catatan_pengawas' => $catatan !== '' ? $catatan : null,
                'diinput_oleh'     => $actor,
                'created_at'       => $now,
                'updated_at'       => $now,
            ]);

            if (($pm['status_peminat'] ?? '') === 'diajukan') {
                $this->db->table('magang_ln_peminat')->where('id', $peminatId)->update([
                    'status_peminat'     => 'diterima_pelatihan',
                    'diverifikasi_oleh'  => $actor,
                    'tanggal_verifikasi' => date('Y-m-d'),
                    'updated_at'         => $now,
                ]);
            }

            $this->db->transComplete();
            return ['status' => true, 'message' => 'Catatan sesi pelatihan berhasil ditambahkan.'];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            return ['status' => false, 'message' => 'Gagal menyimpan catatan sesi pelatihan.'];
        }
    }

    /**
     * Hapus 1 catatan sesi pelatihan bahasa.
     *
     * @return array<string, mixed>
     */
    public function deletePelatihan(int $pelatihanId): array
    {
        $row = $this->db->table('magang_ln_pelatihan')->where('id', $pelatihanId)->get()->getRowArray();
        if (!$row) {
            return ['status' => false, 'message' => 'Catatan pelatihan tidak ditemukan.'];
        }
        $this->db->table('magang_ln_pelatihan')->where('id', $pelatihanId)->delete();
        return ['status' => true, 'peminat_id' => (int) $row['peminat_id'], 'message' => 'Catatan sesi pelatihan berhasil dihapus.'];
    }

    /**
     * Ekspor CSV rekap monitoring pelatihan bahasa untuk Pimpinan.
     *
     * @param array<string, mixed> $filters
     */
    public function exportPelatihanCsv(array $filters): string
    {
        $data = $this->getPelatihanMonitoringData($filters, false, null);
        $rows = $data['rows'] ?? [];

        $fh = fopen('php://temp', 'r+');
        fwrite($fh, "\xEF\xBB\xBF");
        fputcsv($fh, [
            'Nomor Taruna',
            'Nama Taruna',
            'Prodi',
            'Negara Tujuan',
            'Program',
            'Bahasa Awal',
            'Tingkat Awal',
            'Status Peserta',
            'Total Sesi',
            'Total Hadir',
            'Kehadiran (%)',
            'Jumlah Tes',
            'Rata-rata Nilai Tes',
            'Nilai Tes Terakhir',
            'Level Capaian Terakhir',
            'Diinput Oleh',
        ]);

        $tingkatCat = ketarunaan_magang_tingkat_bahasa_catalog();
        $statusCat  = ketarunaan_magang_status_peminat_catalog();

        foreach ($rows as $r) {
            $tKey = (string) ($r['tingkat_bahasa'] ?? '');
            $sKey = (string) ($r['status_peminat'] ?? '');
            fputcsv($fh, [
                (string) ($r['nomor_taruna'] ?? ''),
                (string) ($r['nama_lengkap'] ?? ''),
                (string) ($r['kode_prodi'] ?? ''),
                (string) ($r['nama_negara'] ?? ''),
                (string) ($r['nama_program'] ?? ''),
                (string) ($r['bahasa_dikuasai'] ?? ''),
                $tingkatCat[$tKey]['label'] ?? $tKey,
                $statusCat[$sKey]['label'] ?? $sKey,
                (int) ($r['total_sesi'] ?? 0),
                (int) ($r['total_hadir'] ?? 0),
                number_format((float) ($r['persen_hadir'] ?? 0), 1, '.', ''),
                (int) ($r['jumlah_tes'] ?? 0),
                $r['rata_nilai_tes'] !== null ? number_format((float) $r['rata_nilai_tes'], 1, '.', '') : '-',
                $r['nilai_terakhir'] !== null ? number_format((float) $r['nilai_terakhir'], 1, '.', '') : '-',
                (string) ($r['level_terakhir'] ?? '-'),
                (string) ($r['diinput_oleh'] ?? '-'),
            ]);
        }

        rewind($fh);
        $csv = (string) stream_get_contents($fh);
        fclose($fh);
        return $csv;
    }

    /**
     * Sanitasi input nilai tes (mendukung koma Indonesia). Mengembalikan null jika kosong, false jika di luar 0-100.
     *
     * @param mixed $raw
     * @return float|null|false
     */
    private function sanitizeNilaiTes($raw)
    {
        $val = trim((string) ($raw ?? ''));
        if ($val === '') {
            return null;
        }
        $normalized = str_replace(',', '.', $val);
        if (!is_numeric($normalized)) {
            return false;
        }
        $num = round((float) $normalized, 2);
        if ($num < 0 || $num > 100) {
            return false;
        }
        return $num;
    }
}
