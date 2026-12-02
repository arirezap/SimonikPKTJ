<?php

namespace App\Libraries\Ketarunaan;

use CodeIgniter\Database\BaseConnection;
use Config\Database;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date as ExcelDate;

/**
 * Service terpusat pengelolaan Nilai Akademik Taruna (KHS, Transkrip, IPS, IPK,
 * sinkronisasi berkas SIAKAD PKTJ, dan analisis pendukung keputusan Beasiswa).
 */
class NilaiAkademikService
{
    protected BaseConnection $db;

    /** @var array<string, int>|null */
    protected ?array $prodiCodeMap = null;

    /** @var array<string, int>|null */
    protected ?array $tahunAkademikMap = null;

    public function __construct(?BaseConnection $db = null)
    {
        $this->db = $db ?? Database::connect();
    }

    /**
     * Konversi nilai angka mata kuliah (0-100) ke Nilai Huruf & Bobot IP (0,00-4,00)
     * sesuai standar resmi Pedoman Akademik PKTJ:
     * 0-44.9 = E (0.00) | 45-50.9 = D (1.00) | 51-60.9 = C (2.00) |
     * 61-65.9 = BC (2.50) | 66-75.9 = B (3.00) | 76-85.9 = AB (3.50) | 86-100 = A (4.00)
     *
     * @return array{huruf: string, bobot: float, predikat: string, lulus: bool}
     */
    public static function konversiNilaiAngka(float $nilaiAngka): array
    {
        $n = max(0.0, min(100.0, round($nilaiAngka, 2)));

        if ($n >= 86.0) {
            return ['huruf' => 'A', 'bobot' => 4.00, 'predikat' => 'Sangat Baik', 'lulus' => true];
        }
        if ($n >= 76.0) {
            return ['huruf' => 'AB', 'bobot' => 3.50, 'predikat' => 'Lebih dari Baik', 'lulus' => true];
        }
        if ($n >= 66.0) {
            return ['huruf' => 'B', 'bobot' => 3.00, 'predikat' => 'Baik', 'lulus' => true];
        }
        if ($n >= 61.0) {
            return ['huruf' => 'BC', 'bobot' => 2.50, 'predikat' => 'Cukup Baik', 'lulus' => true];
        }
        if ($n >= 51.0) {
            return ['huruf' => 'C', 'bobot' => 2.00, 'predikat' => 'Cukup', 'lulus' => true];
        }
        if ($n >= 45.0) {
            return ['huruf' => 'D', 'bobot' => 1.00, 'predikat' => 'Kurang', 'lulus' => true];
        }

        return ['huruf' => 'E', 'bobot' => 0.00, 'predikat' => 'Tidak Lulus', 'lulus' => false];
    }

    /**
     * Katalog skala konversi nilai resmi PKTJ untuk keterangan antarmuka.
     *
     * @return array<int, array{huruf: string, rentang: string, bobot: string, keterangan: string}>
     */
    public static function getSkalaKonversiCatalog(): array
    {
        return [
            ['huruf' => 'A',  'rentang' => '86,0 – 100',  'bobot' => '4,00', 'keterangan' => 'Sangat Baik'],
            ['huruf' => 'AB', 'rentang' => '76,0 – 85,9', 'bobot' => '3,50', 'keterangan' => 'Lebih dari Baik'],
            ['huruf' => 'B',  'rentang' => '66,0 – 75,9', 'bobot' => '3,00', 'keterangan' => 'Baik'],
            ['huruf' => 'BC', 'rentang' => '61,0 – 65,9', 'bobot' => '2,50', 'keterangan' => 'Cukup Baik'],
            ['huruf' => 'C',  'rentang' => '51,0 – 60,9', 'bobot' => '2,00', 'keterangan' => 'Cukup'],
            ['huruf' => 'D',  'rentang' => '45,0 – 50,9', 'bobot' => '1,00', 'keterangan' => 'Kurang'],
            ['huruf' => 'E',  'rentang' => '0,0 – 44,9',  'bobot' => '0,00', 'keterangan' => 'Tidak Lulus'],
        ];
    }

    /**
     * Menentukan predikat IPK kumulatif.
     */
    public static function predikatIpk(float $ipk): string
    {
        if ($ipk >= 3.51) {
            return 'Dengan Pujian';
        }
        if ($ipk >= 3.01) {
            return 'Sangat Memuaskan';
        }
        if ($ipk >= 2.76) {
            return 'Memuaskan';
        }
        if ($ipk >= 2.00) {
            return 'Cukup';
        }

        return 'Perlu Pembinaan';
    }

    /**
     * Evaluasi kelayakan akademik sebagai pendukung keputusan Beasiswa.
     *
     * @return array{kode: string, label: string, catatan: string, badge_class: string}
     */
    public static function evaluasiKelayakanBeasiswa(float $ipk, int $mkD, int $mkE, bool $hasNilai = true): array
    {
        if (!$hasNilai) {
            return [
                'kode'        => 'belum_ada_nilai',
                'label'       => 'Belum Ada Nilai Semester',
                'catatan'     => 'Taruna belum memiliki nilai semester selesai di transkrip akademik.',
                'badge_class' => 'bg-secondary-subtle text-secondary-emphasis border-secondary-subtle',
            ];
        }

        if ($mkE > 0) {
            return [
                'kode'        => 'perhatian_nilai_e',
                'label'       => 'Perlu Tinjauan (Ada Nilai E)',
                'catatan'     => "Terdapat {$mkE} mata kuliah belum lulus (nilai E) yang perlu dipertimbangkan sebelum penetapan.",
                'badge_class' => 'bg-danger-subtle text-danger-emphasis border-danger-subtle',
            ];
        }

        if ($ipk < 2.75) {
            return [
                'kode'        => 'ipk_di_bawah_standar',
                'label'       => 'Perlu Tinjauan (IPK < 2,75)',
                'catatan'     => 'IPK kumulatif berada di bawah 2,75; periksa ketentuan batas minimum program beasiswa.',
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
            ];
        }

        if ($mkD > 0) {
            return [
                'kode'        => 'catatan_nilai_d',
                'label'       => 'Memenuhi dengan Catatan',
                'catatan'     => "IPK baik tanpa nilai E, namun terdapat {$mkD} mata kuliah bernilai D.",
                'badge_class' => 'bg-warning-subtle text-warning-emphasis border-warning-subtle',
            ];
        }

        if ($ipk >= 3.50) {
            return [
                'kode'        => 'sangat_direkomendasikan',
                'label'       => 'Sangat Direkomendasikan',
                'catatan'     => 'Capaian akademik unggul (IPK >= 3,50) dan seluruh mata kuliah lulus tanpa nilai D maupun E.',
                'badge_class' => 'bg-success-subtle text-success-emphasis border-success-subtle',
            ];
        }

        return [
            'kode'        => 'memenuhi_standar',
            'label'       => 'Memenuhi Standar Akademik',
            'catatan'     => 'Capaian akademik baik (IPK >= 2,75) dan seluruh mata kuliah lulus tanpa nilai D maupun E.',
            'badge_class' => 'bg-primary-subtle text-primary-emphasis border-primary-subtle',
        ];
    }

    /**
     * Resolusi ID Program Studi dari kode PDDIKTI (39301, 21304, 21403) atau kode internal (RSTJ, TRO, TO).
     */
    public function resolveProdiId(string $kodeRaw, string $namaRaw = ''): int
    {
        if ($this->prodiCodeMap === null) {
            $this->prodiCodeMap = [];
            $rows = $this->db->table('ref_program_studi')->select('id, kode_prodi, nama_prodi')->get()->getResultArray();
            foreach ($rows as $r) {
                $kode = strtoupper(trim((string) $r['kode_prodi']));
                $this->prodiCodeMap[$kode] = (int) $r['id'];
            }
        }

        $k = strtoupper(trim($kodeRaw));
        $n = strtolower(trim($namaRaw));

        if (isset($this->prodiCodeMap[$k])) {
            return $this->prodiCodeMap[$k];
        }
        if ($k === '39301' || str_contains($n, 'rekayasa sistem transportasi jalan')) {
            return $this->prodiCodeMap['RSTJ'] ?? 1;
        }
        if ($k === '21304' || str_contains($n, 'teknologi rekayasa otomotif')) {
            return $this->prodiCodeMap['TRO'] ?? 2;
        }
        if ($k === '21403' || str_contains($n, 'teknologi otomotif')) {
            return $this->prodiCodeMap['TO'] ?? 3;
        }

        return $this->prodiCodeMap['RSTJ'] ?? 1;
    }

    /**
     * Memastikan periode Tahun Akademik tersedia berdasarkan tahun ajaran & nomor semester kurikulum (1..8).
     */
    public function ensureTahunAkademik(int $tahunAjaran, int $semesterKurikulum): int
    {
        if ($this->tahunAkademikMap === null) {
            $this->tahunAkademikMap = [];
            $rows = $this->db->table('ref_tahun_akademik')->select('id, kode_tahun, tahun, semester')->get()->getResultArray();
            foreach ($rows as $r) {
                $key = ((int) $r['tahun']) . '|' . strtolower((string) $r['semester']);
                $this->tahunAkademikMap[$key] = (int) $r['id'];
            }
        }

        $semType = ($semesterKurikulum % 2 === 1) ? 'ganjil' : 'genap';
        $mapKey  = $tahunAjaran . '|' . $semType;
        if (isset($this->tahunAkademikMap[$mapKey])) {
            return $this->tahunAkademikMap[$mapKey];
        }

        $nextYear  = $tahunAjaran + 1;
        $kodeTahun = $tahunAjaran . '/' . $nextYear . ' ' . ucfirst($semType);
        $tglMulai  = $semType === 'ganjil' ? "{$tahunAjaran}-09-01" : "{$nextYear}-02-01";
        $tglAkhir  = $semType === 'ganjil' ? "{$nextYear}-01-31" : "{$nextYear}-08-31";

        $this->db->table('ref_tahun_akademik')->insert([
            'kode_tahun'      => $kodeTahun,
            'tahun'           => $tahunAjaran,
            'semester'        => $semType,
            'tanggal_mulai'   => $tglMulai,
            'tanggal_selesai' => $tglAkhir,
            'is_aktif'        => 0,
            'created_at'      => date('Y-m-d H:i:s'),
        ]);

        $newId = (int) $this->db->insertID();
        $this->tahunAkademikMap[$mapKey] = $newId;

        return $newId;
    }

    /**
     * Sinkronisasi data master taruna aktif dari berkas QDatamahasiswa.xls secara non-destruktif.
     * Taruna yang belum terdaftar dimasukkan ke Kelas A sesuai Prodi-Angkatan;
     * taruna yang sudah ada tetap mempertahankan kelas resminya.
     *
     * @return array<string, mixed>
     */
    public function imporDataMahasiswaXls(string $filePath, string $actorLabel = 'Sistem'): array
    {
        if (!is_file($filePath)) {
            return ['status' => false, 'message' => 'Berkas data taruna tidak ditemukan.'];
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $rows        = $spreadsheet->getSheet(0)->toArray(null, true, false, true);

        if (count($rows) <= 1) {
            return ['status' => false, 'message' => 'Berkas data taruna tidak memiliki baris data.'];
        }
        unset($rows[1]); // baris header

        $now = date('Y-m-d H:i:s');

        // Peta angkatan
        $angkatanMap = [];
        foreach ($this->db->table('ref_angkatan')->get()->getResultArray() as $ar) {
            $angkatanMap[(int) $ar['tahun_masuk']] = (int) $ar['id'];
        }

        // Tahun akademik aktif
        $activeTaRow = $this->db->table('ref_tahun_akademik')
            ->select('id, tahun, semester')
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('tahun', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $activeTaId   = (int) ($activeTaRow['id'] ?? 1);
        $activeTaYear = (int) ($activeTaRow['tahun'] ?? 2026);
        $isGenapAktif = strtolower((string) ($activeTaRow['semester'] ?? 'ganjil')) === 'genap';

        // Peta kelas Kelas A per (prodi_id|angkatan_id|tingkat)
        $kelasAMap = [];
        foreach ($this->db->table('ref_kelas')->where('nama_kelas', 'A')->get()->getResultArray() as $kr) {
            $kKey = ((int) $kr['program_studi_id']) . '|' . ((int) $kr['angkatan_id']) . '|' . ((int) $kr['tingkat']);
            $kelasAMap[$kKey] = (int) $kr['id'];
        }

        $ensureKelasA = function (int $prodiId, int $angkatanId, int $tingkat) use (&$kelasAMap, $now): int {
            $kKey = "{$prodiId}|{$angkatanId}|{$tingkat}";
            if (isset($kelasAMap[$kKey])) {
                return $kelasAMap[$kKey];
            }
            $this->db->table('ref_kelas')->insert([
                'program_studi_id' => $prodiId,
                'angkatan_id'      => $angkatanId,
                'tingkat'          => $tingkat,
                'nama_kelas'       => 'A',
                'is_aktif'         => 1,
                'created_at'       => $now,
            ]);
            $newKid           = (int) $this->db->insertID();
            $kelasAMap[$kKey] = $newKid;

            return $newKid;
        };

        // Peta taruna eksisting
        $existingMap = [];
        $existingRows = $this->db->table('master_taruna mt')
            ->select('mt.nomor_taruna, mt.nik, mt.tempat_lahir, mt.tanggal_lahir, mt.nomor_hp, mt.email, mt.alamat_asal, mt.nama_wali, pt.id AS pt_id, pt.kelas_id')
            ->join('pendidikan_taruna pt', 'pt.nomor_taruna = mt.nomor_taruna', 'left')
            ->get()
            ->getResultArray();
        foreach ($existingRows as $er) {
            $existingMap[(string) $er['nomor_taruna']] = $er;
        }

        $insertedCount = 0;
        $enrichedCount = 0;

        $this->db->transStart();
        try {
            foreach ($rows as $r) {
                $nim = preg_replace('/\s+/', '', trim((string) ($r['P'] ?? '')));
                if ($nim === '') {
                    continue;
                }

                $nama        = trim((string) ($r['D'] ?? ''));
                $kodeProdi   = trim((string) ($r['B'] ?? ''));
                $namaProdi   = trim((string) ($r['C'] ?? ''));
                $prodiId     = $this->resolveProdiId($kodeProdi, $namaProdi);
                $tahunMasuk  = (int) ($r['U'] ?? 2026);
                $angkatanId  = $angkatanMap[$tahunMasuk] ?? ($angkatanMap[2026] ?? 1);

                // Hitung tingkat & semester aktif berdasarkan tahun akademik berjalan
                $maxTingkat  = ($prodiId === ($this->prodiCodeMap['TO'] ?? 3)) ? 3 : 4;
                $tingkat     = max(1, min($maxTingkat, ($activeTaYear - $tahunMasuk) + 1));
                $semAktif    = ($tingkat * 2) - ($isGenapAktif ? 0 : 1);

                // Parse tanggal lahir (serial Excel atau string YYYY-MM-DD)
                $rawDob   = $r['F'] ?? null;
                $tglLahir = null;
                if ($rawDob !== null && $rawDob !== '') {
                    if (is_numeric($rawDob) && (float) $rawDob > 1000) {
                        try {
                            $tglLahir = ExcelDate::excelToDateTimeObject((float) $rawDob)->format('Y-m-d');
                        } catch (\Throwable $e) {
                            $tglLahir = null;
                        }
                    } else {
                        $ts = strtotime((string) $rawDob);
                        if ($ts !== false) {
                            $tglLahir = date('Y-m-d', $ts);
                        }
                    }
                }

                $jkRaw  = strtoupper(trim((string) ($r['M'] ?? 'L')));
                $jk     = (str_contains($jkRaw, 'WANITA') || $jkRaw === 'P' || str_contains($jkRaw, 'PEREMPUAN')) ? 'P' : 'L';
                $agama  = ucwords(strtolower(trim((string) ($r['L'] ?? 'Islam')))) ?: 'Islam';
                $telp   = preg_replace('/[^0-9+]/', '', trim((string) ($r['N'] ?? '')));
                $email  = strtolower(trim((string) ($r['O'] ?? '')));
                if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
                    $email = strtolower($nim) . '@student.pktj.ac.id';
                }
                $nikDigits = preg_replace('/\D/', '', (string) ($r['Q'] ?? ''));
                $nik       = strlen($nikDigits) === 16 ? $nikDigits : null;

                $alamatParts = array_filter([
                    trim((string) ($r['I'] ?? '')),
                    (trim((string) ($r['J'] ?? '')) !== '' && trim((string) ($r['J'] ?? '')) !== '00') ? ('RT ' . trim((string) $r['J'])) : '',
                    (trim((string) ($r['K'] ?? '')) !== '' && trim((string) ($r['K'] ?? '')) !== '000') ? ('RW ' . trim((string) $r['K'])) : '',
                    trim((string) ($r['H'] ?? '')),
                    trim((string) ($r['G'] ?? '')),
                ]);
                $alamatLengkap = !empty($alamatParts) ? implode(', ', $alamatParts) : null;

                $ayah     = trim((string) ($r['S'] ?? ''));
                $ibu      = trim((string) ($r['T'] ?? ''));
                $namaWali = $ayah !== '' ? $ayah : ($ibu !== '' ? $ibu : null);
                $hubWali  = $ayah !== '' ? 'Ayah' : ($ibu !== '' ? 'Ibu' : null);

                // Deteksi jalur penerimaan dari digit ke-5 NIM (1/2 = Pola Pembibitan, 3 = Mandiri/Reguler)
                $digitJalur = strlen($nim) >= 5 ? substr($nim, 4, 1) : '1';
                $jalur      = ($digitJalur === '3') ? 'Mandiri' : 'Pola Pembibitan';

                if (isset($existingMap[$nim])) {
                    $ex          = $existingMap[$nim];
                    $patchMaster = [];
                    if (empty($ex['nik']) && $nik !== null) {
                        $patchMaster['nik'] = $nik;
                    }
                    if (empty($ex['tempat_lahir']) && trim((string) ($r['E'] ?? '')) !== '') {
                        $patchMaster['tempat_lahir'] = trim((string) $r['E']);
                    }
                    if (empty($ex['tanggal_lahir']) && $tglLahir !== null) {
                        $patchMaster['tanggal_lahir'] = $tglLahir;
                    }
                    if (empty($ex['nomor_hp']) && $telp !== '') {
                        $patchMaster['nomor_hp'] = $telp;
                    }
                    if (empty($ex['alamat_asal']) && $alamatLengkap !== null) {
                        $patchMaster['alamat_asal'] = $alamatLengkap;
                    }
                    if (empty($ex['nama_wali']) && $namaWali !== null) {
                        $patchMaster['nama_wali']     = $namaWali;
                        $patchMaster['hubungan_wali'] = $hubWali;
                    }
                    if (!empty($patchMaster)) {
                        $patchMaster['updated_at'] = $now;
                        $this->db->table('master_taruna')->where('nomor_taruna', $nim)->update($patchMaster);
                        $enrichedCount++;
                    }
                    if (!empty($ex['pt_id']) && empty($ex['kelas_id'])) {
                        $kelasId = $ensureKelasA($prodiId, $angkatanId, $tingkat);
                        $this->db->table('pendidikan_taruna')->where('id', (int) $ex['pt_id'])->update([
                            'kelas_id'   => $kelasId,
                            'updated_at' => $now,
                        ]);
                    }
                    continue;
                }

                $kelasId    = $ensureKelasA($prodiId, $angkatanId, $tingkat);
                $firstToken = explode(' ', $nama)[0] ?? $nama;

                $this->db->table('master_taruna')->insert([
                    'nomor_taruna'    => $nim,
                    'nama_lengkap'    => $nama,
                    'nik'             => $nik,
                    'nama_panggilan'  => mb_substr($firstToken, 0, 60),
                    'jenis_kelamin'   => $jk,
                    'tempat_lahir'    => ($tl = trim((string) ($r['E'] ?? ''))) !== '' ? $tl : null,
                    'tanggal_lahir'   => $tglLahir,
                    'agama'           => $agama,
                    'nomor_hp'        => $telp !== '' ? $telp : null,
                    'email'           => $email,
                    'alamat_domisili' => $alamatLengkap,
                    'alamat_asal'     => $alamatLengkap,
                    'nama_wali'       => $namaWali,
                    'hubungan_wali'   => $hubWali,
                    'status_terkini'  => 'aktif',
                    'created_at'      => $now,
                    'updated_at'      => $now,
                ]);

                $this->db->table('pendidikan_taruna')->insert([
                    'nomor_taruna'      => $nim,
                    'program_studi_id'  => $prodiId,
                    'angkatan_id'       => $angkatanId,
                    'kelas_id'          => $kelasId,
                    'tingkat'           => $tingkat,
                    'semester_aktif'    => $semAktif,
                    'jalur_penerimaan'  => $jalur,
                    'asal_formasi'      => $jalur === 'Pola Pembibitan' ? 'Pusat / Daerah' : 'Reguler Mandiri',
                    'tahun_akademik_id' => $activeTaId,
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);

                $this->db->table('riwayat_status_taruna')->insert([
                    'nomor_taruna'      => $nim,
                    'kode_status'       => 'aktif',
                    'mulai_berlaku'     => "{$tahunMasuk}-09-01",
                    'alasan_perubahan'  => 'Registrasi taruna aktif SIAKAD PKTJ',
                    'nomor_keputusan'   => "IMPOR/SIAKAD-PKTJ/{$tahunMasuk}",
                    'tanggal_keputusan' => "{$tahunMasuk}-09-01",
                    'status_validasi'   => 'tervalidasi',
                    'divalidasi_oleh'   => $actorLabel,
                    'tanggal_validasi'  => date('Y-m-d'),
                    'created_at'        => $now,
                    'updated_at'        => $now,
                ]);

                $existingMap[$nim] = ['nomor_taruna' => $nim, 'kelas_id' => $kelasId];
                $insertedCount++;
            }

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return ['status' => false, 'message' => 'Gagal menyinkronkan data taruna dari berkas XLS.'];
            }

            return [
                'status'   => true,
                'inserted' => $insertedCount,
                'enriched' => $enrichedCount,
                'message'  => "Sinkronisasi taruna selesai: {$insertedCount} taruna baru ditambahkan, {$enrichedCount} profil dilengkapi.",
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[NilaiAkademikService::imporDataMahasiswaXls] ' . $e->getMessage());

            return ['status' => false, 'message' => 'Gagal memproses berkas data taruna.'];
        }
    }

    /**
     * Mengimpor rincian nilai mata kuliah dari berkas SIAKAD (QNilaimhs.xls / .xlsx)
     * ke tabel taruna_nilai_matakuliah, lalu menyinkronkan otomatis taruna_nilai_ip.
     *
     * @return array<string, mixed>
     */
    public function imporNilaiMatakuliahXls(string $filePath, string $actorLabel = 'Sistem'): array
    {
        if (!is_file($filePath)) {
            return ['status' => false, 'message' => 'Berkas nilai mata kuliah tidak ditemukan.'];
        }

        $reader = IOFactory::createReaderForFile($filePath);
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($filePath);
        $rows        = $spreadsheet->getSheet(0)->toArray(null, true, false, true);

        if (count($rows) <= 1) {
            return ['status' => false, 'message' => 'Berkas nilai mata kuliah kosong.'];
        }

        $header = array_map(static fn ($v): string => strtolower(trim((string) $v)), $rows[1] ?? []);
        // Validasi struktur kolom dasar SIAKAD (nim di D, kode_matakuliah di G, nilai_total di N)
        if (($header['D'] ?? '') !== 'nim' || ($header['N'] ?? '') !== 'nilai_total') {
            return [
                'status'  => false,
                'message' => 'Format kolom berkas tidak sesuai ekspor nilai SIAKAD PKTJ (kolom nim / nilai_total tidak ditemukan).',
            ];
        }
        unset($rows[1]);

        $registeredNims = [];
        foreach ($this->db->table('master_taruna')->select('nomor_taruna')->get()->getResultArray() as $tr) {
            $registeredNims[(string) $tr['nomor_taruna']] = true;
        }

        $now          = date('Y-m-d H:i:s');
        $dedupedBatch = [];
        $skippedNim   = 0;

        foreach ($rows as $r) {
            $nim = preg_replace('/\s+/', '', trim((string) ($r['D'] ?? '')));
            if ($nim === '' || !isset($registeredNims[$nim])) {
                $skippedNim++;
                continue;
            }

            $kodeProdi   = trim((string) ($r['A'] ?? ''));
            $namaProdi   = trim((string) ($r['B'] ?? ''));
            $prodiId     = $this->resolveProdiId($kodeProdi, $namaProdi);
            $tahunAjaran = max(2018, (int) trim((string) ($r['E'] ?? date('Y'))));
            $semester    = max(1, min(10, (int) trim((string) ($r['F'] ?? 1))));
            $taId        = $this->ensureTahunAkademik($tahunAjaran, $semester);

            $kodeMk = trim((string) ($r['G'] ?? ''));
            $namaMk = trim((string) ($r['H'] ?? ''));
            if ($kodeMk === '' && $namaMk === '') {
                continue;
            }
            $sks = max(1, (int) ($r['I'] ?? 2));

            $parseNum = static function ($v): float {
                $s = str_replace(',', '.', trim((string) ($v ?? '0')));
                return is_numeric($s) ? round(max(0.0, min(100.0, (float) $s)), 2) : 0.0;
            };

            $nTugas   = $parseNum($r['J'] ?? 0);
            $nPraktek = $parseNum($r['K'] ?? 0);
            $nUts     = $parseNum($r['L'] ?? 0);
            $nUas     = $parseNum($r['M'] ?? 0);
            $nAngka   = $parseNum($r['N'] ?? 0);

            $konv = self::konversiNilaiAngka($nAngka);
            $mutu = round($sks * $konv['bobot'], 2);

            $uniqKey = "{$nim}|{$tahunAjaran}|{$semester}|" . mb_strtolower($kodeMk) . '|' . mb_strtolower($namaMk);
            $dedupedBatch[$uniqKey] = [
                'nomor_taruna'      => $nim,
                'tahun_akademik_id' => $taId,
                'program_studi_id'  => $prodiId,
                'tahun_ajaran'      => $tahunAjaran,
                'semester'          => $semester,
                'kode_matakuliah'   => mb_substr($kodeMk, 0, 30),
                'nama_matakuliah'   => mb_substr($namaMk, 0, 180),
                'sks'               => $sks,
                'nilai_tugas'       => $nTugas,
                'nilai_praktek'     => $nPraktek,
                'nilai_uts'         => $nUts,
                'nilai_uas'         => $nUas,
                'nilai_angka'       => $nAngka,
                'nilai_huruf'       => $konv['huruf'],
                'bobot_nilai'       => $konv['bobot'],
                'mutu'              => $mutu,
                'sumber_data'       => 'SIAKAD PKTJ',
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
        }

        if (empty($dedupedBatch)) {
            return ['status' => false, 'message' => 'Tidak ada baris nilai mata kuliah yang cocok dengan Nomor Taruna terdaftar.'];
        }

        $records = array_values($dedupedBatch);
        $chunks  = array_chunk($records, 400);

        $this->db->transStart();
        try {
            foreach ($chunks as $chunk) {
                $valuesSql = [];
                $binds     = [];
                foreach ($chunk as $item) {
                    $valuesSql[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                    $binds[]     = $item['nomor_taruna'];
                    $binds[]     = $item['tahun_akademik_id'];
                    $binds[]     = $item['program_studi_id'];
                    $binds[]     = $item['tahun_ajaran'];
                    $binds[]     = $item['semester'];
                    $binds[]     = $item['kode_matakuliah'];
                    $binds[]     = $item['nama_matakuliah'];
                    $binds[]     = $item['sks'];
                    $binds[]     = $item['nilai_tugas'];
                    $binds[]     = $item['nilai_praktek'];
                    $binds[]     = $item['nilai_uts'];
                    $binds[]     = $item['nilai_uas'];
                    $binds[]     = $item['nilai_angka'];
                    $binds[]     = $item['nilai_huruf'];
                    $binds[]     = $item['bobot_nilai'];
                    $binds[]     = $item['mutu'];
                    $binds[]     = $item['sumber_data'];
                    $binds[]     = $item['created_at'];
                    $binds[]     = $item['updated_at'];
                }

                $sql = 'INSERT INTO `taruna_nilai_matakuliah` '
                    . '(`nomor_taruna`, `tahun_akademik_id`, `program_studi_id`, `tahun_ajaran`, `semester`, '
                    . '`kode_matakuliah`, `nama_matakuliah`, `sks`, `nilai_tugas`, `nilai_praktek`, `nilai_uts`, '
                    . '`nilai_uas`, `nilai_angka`, `nilai_huruf`, `bobot_nilai`, `mutu`, `sumber_data`, `created_at`, `updated_at`) '
                    . 'VALUES ' . implode(', ', $valuesSql)
                    . ' ON DUPLICATE KEY UPDATE '
                    . '`tahun_akademik_id` = VALUES(`tahun_akademik_id`), '
                    . '`program_studi_id` = VALUES(`program_studi_id`), '
                    . '`sks` = VALUES(`sks`), '
                    . '`nilai_tugas` = VALUES(`nilai_tugas`), '
                    . '`nilai_praktek` = VALUES(`nilai_praktek`), '
                    . '`nilai_uts` = VALUES(`nilai_uts`), '
                    . '`nilai_uas` = VALUES(`nilai_uas`), '
                    . '`nilai_angka` = VALUES(`nilai_angka`), '
                    . '`nilai_huruf` = VALUES(`nilai_huruf`), '
                    . '`bobot_nilai` = VALUES(`bobot_nilai`), '
                    . '`mutu` = VALUES(`mutu`), '
                    . '`sumber_data` = VALUES(`sumber_data`), '
                    . '`updated_at` = VALUES(`updated_at`)';

                $this->db->query($sql, $binds);
            }

            $rekapIpCount = $this->sinkronkanRekapNilaiIp($actorLabel);

            $this->db->transComplete();
            if ($this->db->transStatus() === false) {
                return ['status' => false, 'message' => 'Gagal menyimpan rincian nilai mata kuliah.'];
            }

            return [
                'status'         => true,
                'course_count'   => count($records),
                'semester_count' => $rekapIpCount,
                'skipped_nim'    => $skippedNim,
                'message'        => number_format(count($records), 0, ',', '.') . ' nilai mata kuliah dan '
                    . number_format($rekapIpCount, 0, ',', '.') . ' rekap IP semester berhasil disinkronkan.',
            ];
        } catch (\Throwable $e) {
            $this->db->transRollback();
            log_message('error', '[NilaiAkademikService::imporNilaiMatakuliahXls] ' . $e->getMessage());

            return ['status' => false, 'message' => 'Gagal memproses berkas nilai mata kuliah.'];
        }
    }

    /**
     * Menghitung dan menyinkronkan rekap IP Semester (taruna_nilai_ip)
     * secara otomatis dari tabel taruna_nilai_matakuliah.
     */
    public function sinkronkanRekapNilaiIp(string $actorLabel = 'Sistem'): int
    {
        if (!$this->db->tableExists('taruna_nilai_matakuliah') || !$this->db->tableExists('taruna_nilai_ip')) {
            return 0;
        }

        $aggSql = "
            SELECT
                mk.nomor_taruna,
                mk.tahun_akademik_id,
                COALESCE(pt.program_studi_id, mk.program_studi_id) AS program_studi_id,
                pt.kelas_id,
                GREATEST(1, CEIL(mk.semester / 2)) AS tingkat_semester,
                mk.semester,
                COUNT(*) AS jumlah_mk,
                SUM(mk.sks) AS sks_tempuh,
                SUM(CASE WHEN mk.bobot_nilai >= 1.00 THEN mk.sks ELSE 0 END) AS sks_lulus,
                SUM(mk.mutu) AS total_mutu,
                SUM(CASE WHEN mk.nilai_huruf = 'D' THEN 1 ELSE 0 END) AS jumlah_mk_d,
                SUM(CASE WHEN mk.nilai_huruf = 'E' THEN 1 ELSE 0 END) AS jumlah_mk_e
            FROM taruna_nilai_matakuliah mk
            INNER JOIN master_taruna mt ON mt.nomor_taruna = mk.nomor_taruna
            LEFT JOIN pendidikan_taruna pt ON pt.nomor_taruna = mk.nomor_taruna
            WHERE mk.tahun_akademik_id IS NOT NULL
            GROUP BY mk.nomor_taruna, mk.tahun_akademik_id, COALESCE(pt.program_studi_id, mk.program_studi_id), pt.kelas_id, mk.semester
        ";

        $aggRows = $this->db->query($aggSql)->getResultArray();
        if (empty($aggRows)) {
            return 0;
        }

        // Fallback kelas pertama per prodi jika ada taruna lama tanpa kelas_id
        $defaultKelasByProdi = [];
        foreach ($this->db->table('ref_kelas')->orderBy('id', 'ASC')->get()->getResultArray() as $kr) {
            $pid = (int) $kr['program_studi_id'];
            if (!isset($defaultKelasByProdi[$pid])) {
                $defaultKelasByProdi[$pid] = (int) $kr['id'];
            }
        }

        $now     = date('Y-m-d H:i:s');
        $upserts = [];

        foreach ($aggRows as $ar) {
            $sksTempuh = max(1, (int) ($ar['sks_tempuh'] ?? 0));
            $sksLulus  = max(0, (int) ($ar['sks_lulus'] ?? 0));
            $mutu      = (float) ($ar['total_mutu'] ?? 0.0);
            $ips       = min(4.00, max(0.00, round($mutu / $sksTempuh, 2)));
            $prodiId   = (int) ($ar['program_studi_id'] ?? 1);
            $kelasId   = !empty($ar['kelas_id']) ? (int) $ar['kelas_id'] : ($defaultKelasByProdi[$prodiId] ?? 1);

            $upserts[] = [
                'nomor_taruna'      => (string) $ar['nomor_taruna'],
                'tahun_akademik_id' => (int) $ar['tahun_akademik_id'],
                'program_studi_id'  => $prodiId,
                'kelas_id'          => $kelasId,
                'tingkat'           => (int) ($ar['tingkat_semester'] ?? 1),
                'semester'          => (int) ($ar['semester'] ?? 1),
                'ip_semester'       => $ips,
                'sks_tempuh'        => $sksTempuh,
                'sks_lulus'         => $sksLulus,
                'jumlah_mk'         => (int) ($ar['jumlah_mk'] ?? 0),
                'jumlah_mk_d'       => (int) ($ar['jumlah_mk_d'] ?? 0),
                'jumlah_mk_e'       => (int) ($ar['jumlah_mk_e'] ?? 0),
                'sumber_data'       => 'Transkrip Akademik SIAKAD PKTJ',
                'versi'             => 1,
                'status_validasi'   => 'tervalidasi',
                'diimpor_oleh'      => $actorLabel,
                'created_at'        => $now,
                'updated_at'        => $now,
            ];
        }

        foreach (array_chunk($upserts, 400) as $chunk) {
            $valuesSql = [];
            $binds     = [];
            foreach ($chunk as $item) {
                $valuesSql[] = '(?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)';
                $binds[]     = $item['nomor_taruna'];
                $binds[]     = $item['tahun_akademik_id'];
                $binds[]     = $item['program_studi_id'];
                $binds[]     = $item['kelas_id'];
                $binds[]     = $item['tingkat'];
                $binds[]     = $item['semester'];
                $binds[]     = $item['ip_semester'];
                $binds[]     = $item['sks_tempuh'];
                $binds[]     = $item['sks_lulus'];
                $binds[]     = $item['jumlah_mk'];
                $binds[]     = $item['jumlah_mk_d'];
                $binds[]     = $item['jumlah_mk_e'];
                $binds[]     = $item['sumber_data'];
                $binds[]     = $item['versi'];
                $binds[]     = $item['status_validasi'];
                $binds[]     = $item['diimpor_oleh'];
                $binds[]     = $item['created_at'];
                $binds[]     = $item['updated_at'];
            }

            $sql = 'INSERT INTO `taruna_nilai_ip` '
                . '(`nomor_taruna`, `tahun_akademik_id`, `program_studi_id`, `kelas_id`, `tingkat`, `semester`, '
                . '`ip_semester`, `sks_tempuh`, `sks_lulus`, `jumlah_mk`, `jumlah_mk_d`, `jumlah_mk_e`, '
                . '`sumber_data`, `versi`, `status_validasi`, `diimpor_oleh`, `created_at`, `updated_at`) '
                . 'VALUES ' . implode(', ', $valuesSql)
                . ' ON DUPLICATE KEY UPDATE '
                . '`program_studi_id` = VALUES(`program_studi_id`), '
                . '`kelas_id` = VALUES(`kelas_id`), '
                . '`tingkat` = VALUES(`tingkat`), '
                . '`semester` = VALUES(`semester`), '
                . '`ip_semester` = VALUES(`ip_semester`), '
                . '`sks_tempuh` = VALUES(`sks_tempuh`), '
                . '`sks_lulus` = VALUES(`sks_lulus`), '
                . '`jumlah_mk` = VALUES(`jumlah_mk`), '
                . '`jumlah_mk_d` = VALUES(`jumlah_mk_d`), '
                . '`jumlah_mk_e` = VALUES(`jumlah_mk_e`), '
                . '`sumber_data` = VALUES(`sumber_data`), '
                . '`status_validasi` = VALUES(`status_validasi`), '
                . '`diimpor_oleh` = VALUES(`diimpor_oleh`), '
                . '`updated_at` = VALUES(`updated_at`)';

            $this->db->query($sql, $binds);
        }

        return count($upserts);
    }

    /**
     * Mengambil ringkasan akademik massal (IPK, IPS terakhir, SKS lulus, nilai D/E, rekomendasi beasiswa)
     * dalam kueri batch efisien tanpa N+1 query.
     *
     * @param list<string> $nomorTarunas
     * @return array<string, array<string, mixed>>
     */
    public function getBulkRingkasanAkademik(array $nomorTarunas): array
    {
        $cleanNims = array_values(array_unique(array_filter(array_map('strval', $nomorTarunas), static fn ($v) => trim($v) !== '')));
        if (empty($cleanNims)) {
            return [];
        }

        $result = [];
        foreach ($cleanNims as $nim) {
            $result[$nim] = [
                'has_nilai'               => false,
                'ipk'                     => null,
                'predikat_ipk'            => '-',
                'ips_terakhir'            => null,
                'semester_terakhir'       => null,
                'periode_terakhir_label'  => '-',
                'total_sks_tempuh'        => 0,
                'total_sks_lulus'         => 0,
                'total_mk'                => 0,
                'jumlah_mk_d'             => 0,
                'jumlah_mk_e'             => 0,
                'rekomendasi_beasiswa'    => self::evaluasiKelayakanBeasiswa(0.0, 0, 0, false),
            ];
        }

        if ($this->db->tableExists('taruna_nilai_matakuliah')) {
            // Ambil nilai terbaik per mata kuliah unik untuk perhitungan IPK kumulatif akurat
            $mkRows = $this->db->table('taruna_nilai_matakuliah')
                ->select('nomor_taruna, kode_matakuliah, nama_matakuliah, sks, bobot_nilai, nilai_huruf')
                ->whereIn('nomor_taruna', $cleanNims)
                ->orderBy('semester', 'ASC')
                ->orderBy('bobot_nilai', 'ASC')
                ->get()
                ->getResultArray();

            $bestMkByTaruna = [];
            foreach ($mkRows as $m) {
                $nim  = (string) $m['nomor_taruna'];
                $mKey = mb_strtolower(trim((string) $m['kode_matakuliah'])) . '|' . mb_strtolower(trim((string) $m['nama_matakuliah']));
                $prev = $bestMkByTaruna[$nim][$mKey] ?? null;
                if ($prev === null || (float) $m['bobot_nilai'] >= (float) $prev['bobot_nilai']) {
                    $bestMkByTaruna[$nim][$mKey] = $m;
                }
            }

            foreach ($bestMkByTaruna as $nim => $courses) {
                $sumSksTempuh = 0;
                $sumSksLulus  = 0;
                $sumMutu      = 0.0;
                $cntD         = 0;
                $cntE         = 0;

                foreach ($courses as $c) {
                    $sks   = (int) $c['sks'];
                    $bobot = (float) $c['bobot_nilai'];
                    $huruf = strtoupper((string) $c['nilai_huruf']);

                    $sumSksTempuh += $sks;
                    $sumMutu      += ($sks * $bobot);
                    if ($bobot >= 1.00) {
                        $sumSksLulus += $sks;
                    }
                    if ($huruf === 'D') {
                        $cntD++;
                    } elseif ($huruf === 'E') {
                        $cntE++;
                    }
                }

                $ipk = $sumSksTempuh > 0 ? round($sumMutu / $sumSksTempuh, 2) : 0.0;
                $result[$nim]['has_nilai']            = true;
                $result[$nim]['ipk']                  = $ipk;
                $result[$nim]['predikat_ipk']         = self::predikatIpk($ipk);
                $result[$nim]['total_sks_tempuh']     = $sumSksTempuh;
                $result[$nim]['total_sks_lulus']      = $sumSksLulus;
                $result[$nim]['total_mk']             = count($courses);
                $result[$nim]['jumlah_mk_d']          = $cntD;
                $result[$nim]['jumlah_mk_e']          = $cntE;
                $result[$nim]['rekomendasi_beasiswa'] = self::evaluasiKelayakanBeasiswa($ipk, $cntD, $cntE, true);
            }
        }

        if ($this->db->tableExists('taruna_nilai_ip')) {
            $ipRows = $this->db->table('taruna_nilai_ip nip')
                ->select('nip.nomor_taruna, nip.semester, nip.ip_semester, nip.sks_lulus, ta.kode_tahun')
                ->join('ref_tahun_akademik ta', 'ta.id = nip.tahun_akademik_id', 'left')
                ->whereIn('nip.nomor_taruna', $cleanNims)
                ->where('nip.status_validasi', 'tervalidasi')
                ->orderBy('nip.semester', 'DESC')
                ->orderBy('nip.tahun_akademik_id', 'DESC')
                ->orderBy('nip.versi', 'DESC')
                ->get()
                ->getResultArray();

            $ipFallbackAcc = [];
            foreach ($ipRows as $ir) {
                $nim = (string) $ir['nomor_taruna'];
                if ($result[$nim]['ips_terakhir'] === null) {
                    $result[$nim]['ips_terakhir']           = round((float) $ir['ip_semester'], 2);
                    $result[$nim]['semester_terakhir']      = (int) $ir['semester'];
                    $result[$nim]['periode_terakhir_label'] = (string) ($ir['kode_tahun'] ?? '-');
                }
                $ipFallbackAcc[$nim][] = $ir;
            }

            // Fallback bila taruna hanya punya entri di taruna_nilai_ip tanpa rincian mata kuliah
            foreach ($ipFallbackAcc as $nim => $semRows) {
                if (!$result[$nim]['has_nilai'] && !empty($semRows)) {
                    $ipsVals = array_map(static fn ($x): float => (float) $x['ip_semester'], $semRows);
                    $sksVals = array_map(static fn ($x): int => (int) ($x['sks_lulus'] ?? 0), $semRows);
                    $avgIp   = round(array_sum($ipsVals) / count($ipsVals), 2);
                    $result[$nim]['has_nilai']            = true;
                    $result[$nim]['ipk']                  = $avgIp;
                    $result[$nim]['predikat_ipk']         = self::predikatIpk($avgIp);
                    $result[$nim]['total_sks_lulus']      = array_sum($sksVals);
                    $result[$nim]['total_sks_tempuh']     = array_sum($sksVals);
                    $result[$nim]['rekomendasi_beasiswa'] = self::evaluasiKelayakanBeasiswa($avgIp, 0, 0, true);
                }
            }
        }

        return $result;
    }

    /**
     * Mengambil Transkrip & KHS lengkap satu taruna beserta riwayat IPS, peringkat di kelas,
     * distribusi huruf mutu, dan evaluasi kelayakan akademik beasiswa.
     *
     * @return array<string, mixed>
     */
    public function getTranskripLengkap(string $nomorTaruna): array
    {
        $nim  = trim($nomorTaruna);
        $bulk = $this->getBulkRingkasanAkademik([$nim]);
        $base = $bulk[$nim] ?? [
            'has_nilai'              => false,
            'ipk'                    => null,
            'predikat_ipk'           => '-',
            'ips_terakhir'           => null,
            'semester_terakhir'      => null,
            'periode_terakhir_label' => '-',
            'total_sks_tempuh'       => 0,
            'total_sks_lulus'        => 0,
            'total_mk'               => 0,
            'jumlah_mk_d'            => 0,
            'jumlah_mk_e'            => 0,
            'rekomendasi_beasiswa'   => self::evaluasiKelayakanBeasiswa(0.0, 0, 0, false),
        ];

        $distribusiHuruf = [
            'A'  => 0,
            'AB' => 0,
            'B'  => 0,
            'BC' => 0,
            'C'  => 0,
            'D'  => 0,
            'E'  => 0,
        ];

        $mkRows = [];
        if ($this->db->tableExists('taruna_nilai_matakuliah')) {
            $mkRows = $this->db->table('taruna_nilai_matakuliah mk')
                ->select('mk.*, ta.kode_tahun AS periode_label')
                ->join('ref_tahun_akademik ta', 'ta.id = mk.tahun_akademik_id', 'left')
                ->where('mk.nomor_taruna', $nim)
                ->orderBy('mk.semester', 'ASC')
                ->orderBy('mk.kode_matakuliah', 'ASC')
                ->orderBy('mk.nama_matakuliah', 'ASC')
                ->get()
                ->getResultArray();
        }

        // Hitung peringkat di kelas per tahun_akademik_id dari taruna_nilai_ip
        $peringkatPerTa = [];
        if ($this->db->tableExists('taruna_nilai_ip')) {
            $myIpRows = $this->db->table('taruna_nilai_ip')
                ->select('tahun_akademik_id, kelas_id, versi')
                ->where('nomor_taruna', $nim)
                ->where('status_validasi', 'tervalidasi')
                ->orderBy('versi', 'DESC')
                ->get()
                ->getResultArray();

            $targetTaKelas = [];
            foreach ($myIpRows as $mir) {
                $taId = (int) $mir['tahun_akademik_id'];
                if (!isset($targetTaKelas[$taId])) {
                    $targetTaKelas[$taId] = (int) $mir['kelas_id'];
                }
            }

            foreach ($targetTaKelas as $taId => $klsId) {
                if ($klsId <= 0) {
                    continue;
                }
                $peerRows = $this->db->table('taruna_nilai_ip')
                    ->select('nomor_taruna, ip_semester, sks_lulus, versi')
                    ->where('tahun_akademik_id', $taId)
                    ->where('kelas_id', $klsId)
                    ->where('status_validasi', 'tervalidasi')
                    ->orderBy('versi', 'DESC')
                    ->get()
                    ->getResultArray();

                $peersLatest = [];
                foreach ($peerRows as $pr) {
                    $pNim = (string) $pr['nomor_taruna'];
                    if (!isset($peersLatest[$pNim])) {
                        $peersLatest[$pNim] = $pr;
                    }
                }
                $peerList = array_values($peersLatest);
                usort($peerList, static function (array $a, array $b): int {
                    $cmp = ((float) $b['ip_semester']) <=> ((float) $a['ip_semester']);
                    if ($cmp !== 0) {
                        return $cmp;
                    }
                    $cmpSks = ((int) $b['sks_lulus']) <=> ((int) $a['sks_lulus']);
                    if ($cmpSks !== 0) {
                        return $cmpSks;
                    }

                    return strcmp((string) $a['nomor_taruna'], (string) $b['nomor_taruna']);
                });

                foreach ($peerList as $idx => $pl) {
                    if ((string) $pl['nomor_taruna'] === $nim) {
                        $peringkatPerTa[$taId] = [
                            'peringkat' => $idx + 1,
                            'populasi'  => count($peerList),
                        ];
                        break;
                    }
                }
            }
        }

        $semesterBuckets = [];
        $runningCourses  = [];
        $totalMutuBest   = 0.0;

        foreach ($mkRows as $row) {
            $sem   = (int) $row['semester'];
            $taId  = (int) ($row['tahun_akademik_id'] ?? 0);
            $huruf = strtoupper((string) $row['nilai_huruf']);
            if (isset($distribusiHuruf[$huruf])) {
                $distribusiHuruf[$huruf]++;
            }

            if (!isset($semesterBuckets[$sem])) {
                $semesterBuckets[$sem] = [
                    'semester'          => $sem,
                    'tahun_ajaran'      => (int) $row['tahun_ajaran'],
                    'tahun_akademik_id' => $taId,
                    'periode_label'     => (string) ($row['periode_label'] ?? ($row['tahun_ajaran'] . '/' . ((int) $row['tahun_ajaran'] + 1))),
                    'jumlah_mk'         => 0,
                    'sks_tempuh'        => 0,
                    'sks_lulus'         => 0,
                    'total_mutu'        => 0.0,
                    'ips'               => 0.0,
                    'ipk_kumulatif'     => 0.0,
                    'jumlah_mk_d'       => 0,
                    'jumlah_mk_e'       => 0,
                    'peringkat_kelas'   => $peringkatPerTa[$taId]['peringkat'] ?? null,
                    'populasi_kelas'    => $peringkatPerTa[$taId]['populasi'] ?? null,
                    'courses'           => [],
                ];
            }

            $sks   = (int) $row['sks'];
            $bobot = (float) $row['bobot_nilai'];
            $mutu  = (float) $row['mutu'];

            $semesterBuckets[$sem]['jumlah_mk']++;
            $semesterBuckets[$sem]['sks_tempuh'] += $sks;
            if ($bobot >= 1.00) {
                $semesterBuckets[$sem]['sks_lulus'] += $sks;
            }
            $semesterBuckets[$sem]['total_mutu'] += $mutu;
            if ($huruf === 'D') {
                $semesterBuckets[$sem]['jumlah_mk_d']++;
            } elseif ($huruf === 'E') {
                $semesterBuckets[$sem]['jumlah_mk_e']++;
            }
            $semesterBuckets[$sem]['courses'][] = $row;
        }

        ksort($semesterBuckets);

        foreach ($semesterBuckets as $sem => &$sb) {
            $sb['total_mutu'] = round($sb['total_mutu'], 2);
            $sb['ips']        = $sb['sks_tempuh'] > 0 ? round($sb['total_mutu'] / $sb['sks_tempuh'], 2) : 0.0;

            foreach ($sb['courses'] as $c) {
                $mKey = mb_strtolower(trim((string) $c['kode_matakuliah'])) . '|' . mb_strtolower(trim((string) $c['nama_matakuliah']));
                $prev = $runningCourses[$mKey] ?? null;
                if ($prev === null || (float) $c['bobot_nilai'] >= (float) $prev['bobot_nilai']) {
                    $runningCourses[$mKey] = $c;
                }
            }

            $cumSks  = 0;
            $cumMutu = 0.0;
            foreach ($runningCourses as $rc) {
                $cumSks  += (int) $rc['sks'];
                $cumMutu += ((int) $rc['sks'] * (float) $rc['bobot_nilai']);
            }
            $sb['ipk_kumulatif'] = $cumSks > 0 ? round($cumMutu / $cumSks, 2) : 0.0;
            $totalMutuBest       = round($cumMutu, 2);
        }
        unset($sb);

        $semesterList = array_values($semesterBuckets);
        $lastSemInfo  = !empty($semesterList) ? $semesterList[count($semesterList) - 1] : null;

        $base['total_mutu']               = $totalMutuBest;
        $base['distribusi_huruf']         = $distribusiHuruf;
        $base['peringkat_kelas_terakhir'] = $lastSemInfo['peringkat_kelas'] ?? null;
        $base['populasi_kelas_terakhir']  = $lastSemInfo['populasi_kelas'] ?? null;
        $base['jumlah_semester']          = count($semesterList);

        return [
            'summary'         => $base,
            'semester_list'   => $semesterList,
            'matakuliah_rows' => $mkRows,
            'skala_konversi'  => self::getSkalaKonversiCatalog(),
        ];
    }

    /**
     * Mengambil rincian KHS untuk pasangan (nomor_taruna, tahun_akademik_id) pada satu kelas
     * untuk modal rincian nilai di halaman Seleksi Beasiswa Apresiasi.
     *
     * @param list<string> $nomorTarunas
     * @return array<string, list<array<string, mixed>>>
     */
    public function getKhsMapByPeriode(array $nomorTarunas, int $tahunAkademikId): array
    {
        $cleanNims = array_values(array_unique(array_filter(array_map('strval', $nomorTarunas), static fn ($v) => trim($v) !== '')));
        if (empty($cleanNims) || $tahunAkademikId <= 0 || !$this->db->tableExists('taruna_nilai_matakuliah')) {
            return [];
        }

        $rows = $this->db->table('taruna_nilai_matakuliah')
            ->select('nomor_taruna, semester, kode_matakuliah, nama_matakuliah, sks, nilai_angka, nilai_huruf, bobot_nilai, mutu')
            ->where('tahun_akademik_id', $tahunAkademikId)
            ->whereIn('nomor_taruna', $cleanNims)
            ->orderBy('kode_matakuliah', 'ASC')
            ->orderBy('nama_matakuliah', 'ASC')
            ->get()
            ->getResultArray();

        $map = [];
        foreach ($rows as $r) {
            $map[(string) $r['nomor_taruna']][] = $r;
        }

        return $map;
    }
}
