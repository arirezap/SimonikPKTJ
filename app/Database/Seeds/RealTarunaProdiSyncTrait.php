<?php

namespace App\Database\Seeds;

use App\Libraries\Ketarunaan\TarunaService;
use CodeIgniter\Database\BaseConnection;

/**
 * Helper bersama yang non-destruktif dan idempoten untuk menyinkronkan data taruna riil
 * per program studi (TRO / TO) dari direktori data taruna/<prodi>/*.xls.
 */
trait RealTarunaProdiSyncTrait
{
    /**
     * @param array<int, array{tingkat: int, kelas: list<string>}> $classPlanByTahun
     * @param list<string>                                         $nonactiveKeepNims
     * @param list<string>                                         $removeNoGradeNims
     */
    protected function syncProdiFromDirectory(
        string $subDir,
        string $kodeProdi,
        array $classPlanByTahun,
        array $nonactiveKeepNims,
        array $removeNoGradeNims,
        string $nomorKeputusanImpor,
        string $nomorKeputusanNonaktif,
        string $auditEntityId,
        string $catatanOperasional = 'Data taruna aktif RSTJ, TRO, & TO Tingkat 1, 2, 3, & 4 bersumber dari sim.pktj.ac.id.'
    ): void {
        helper(['ketarunaan', 'audit']);

        $db  = $this->db;
        $now = date('Y-m-d H:i:s');

        $sourceDir = ROOTPATH . 'data taruna' . DIRECTORY_SEPARATOR . $subDir;
        if (!is_dir($sourceDir)) {
            throw new \RuntimeException("Direktori sumber data taruna {$kodeProdi} tidak ditemukan: " . $sourceDir);
        }

        $files = glob($sourceDir . DIRECTORY_SEPARATOR . '*.xls') ?: [];
        sort($files);
        if (empty($files)) {
            throw new \RuntimeException("Tidak ada berkas .xls ditemukan di {$sourceDir}");
        }

        $tarunaService = new TarunaService($db);
        $rawByNim      = [];
        $fileSummary   = [];

        foreach ($files as $filePath) {
            $parsed = $tarunaService->bacaBerkasImpor($filePath, 'xls');
            $count  = count($parsed['rows'] ?? []);
            $fileSummary[basename($filePath)] = $count;
            foreach ($parsed['rows'] ?? [] as $row) {
                $nim = trim((string) ($row['nomor_taruna'] ?? $row['nim'] ?? ''));
                if ($nim !== '') {
                    $rawByNim[$nim] = $row;
                }
            }
        }

        if (empty($rawByNim)) {
            throw new \RuntimeException("Tidak ada baris data taruna {$kodeProdi} yang valid ditemukan.");
        }

        $prodiRow = $db->table('ref_program_studi')
            ->select('id')
            ->where('kode_prodi', $kodeProdi)
            ->get()
            ->getRowArray();
        if (!$prodiRow) {
            throw new \RuntimeException("Program studi {$kodeProdi} tidak ditemukan di ref_program_studi.");
        }
        $prodiId = (int) $prodiRow['id'];

        $kelasMap = $this->ensureProdiClasses($db, $prodiId, $classPlanByTahun, $now);
        $this->reconcileRemovedAndResigned($db, $kodeProdi, $nonactiveKeepNims, $removeNoGradeNims, $nomorKeputusanNonaktif, $now);
        $updatedExisting = $this->syncExistingProdiTaruna($db, $prodiId, $kelasMap, $rawByNim, $now);

        $preview = $tarunaService->periksaBerkasImpor(array_values($rawByNim), 'sim_pktj_' . strtolower($kodeProdi) . '.xls');
        if ((int) ($preview['perlu_perbaikan'] ?? 0) > 0) {
            throw new \RuntimeException(
                "Pemeriksaan berkas {$kodeProdi} gagal: perlu_perbaikan=" . (int) ($preview['perlu_perbaikan'] ?? 0)
            );
        }

        $imported = 0;
        if (!empty($preview['valid_rows'])) {
            $res = $tarunaService->simpanImporValid($preview['valid_rows'], true, $nomorKeputusanImpor);
            if (empty($res['success'])) {
                throw new \RuntimeException($res['message'] ?? "Gagal mengimpor taruna baru {$kodeProdi}.");
            }
            $imported = (int) ($res['imported'] ?? 0);
        }

        $this->call(Ecc2TarunaLoginSeeder::class);

        if ($db->tableExists('settings')) {
            $db->table('settings')
                ->where('setting_key', 'ecc2_catatan_operasional')
                ->update([
                    'setting_value' => $catatanOperasional,
                    'updated_at'    => $now,
                ]);
        }

        log_audit('CREATE', 'master_taruna', $auditEntityId, null, [
            'berkas'           => $fileSummary,
            'updated_existing' => $updatedExisting,
            'imported_new'     => $imported,
            'total_xls_nims'   => count($rawByNim),
        ]);
    }

    /**
     * @param array<int, array{tingkat: int, kelas: list<string>}> $classPlanByTahun
     * @return array<string, int>
     */
    private function ensureProdiClasses(BaseConnection $db, int $prodiId, array $classPlanByTahun, string $now): array
    {
        $angkatanRows = $db->table('ref_angkatan')->select('id, tahun_masuk')->get()->getResultArray();
        $angkatanMap  = [];
        foreach ($angkatanRows as $a) {
            $angkatanMap[(int) $a['tahun_masuk']] = (int) $a['id'];
        }

        $result = [];
        foreach ($classPlanByTahun as $tahunMasuk => $cfg) {
            $angkatanId = $angkatanMap[$tahunMasuk] ?? null;
            if ($angkatanId === null) {
                continue;
            }
            $tingkat = (int) $cfg['tingkat'];

            foreach ($cfg['kelas'] as $namaKelas) {
                $existing = $db->table('ref_kelas')
                    ->select('id')
                    ->where('program_studi_id', $prodiId)
                    ->where('tingkat', $tingkat)
                    ->where('nama_kelas', $namaKelas)
                    ->orderBy('angkatan_id', 'DESC')
                    ->get()
                    ->getRowArray();

                if ($existing) {
                    $result["{$tingkat}|{$namaKelas}"] = (int) $existing['id'];
                    continue;
                }

                $db->table('ref_kelas')->insert([
                    'program_studi_id' => $prodiId,
                    'angkatan_id'      => $angkatanId,
                    'tingkat'          => $tingkat,
                    'nama_kelas'       => $namaKelas,
                    'is_aktif'         => 1,
                    'created_at'       => $now,
                ]);
                $result["{$tingkat}|{$namaKelas}"] = (int) $db->insertID();
            }
        }

        return $result;
    }

    /**
     * @param list<string> $nonactiveKeepNims
     * @param list<string> $removeNoGradeNims
     */
    private function reconcileRemovedAndResigned(
        BaseConnection $db,
        string $kodeProdi,
        array $nonactiveKeepNims,
        array $removeNoGradeNims,
        string $nomorKeputusanNonaktif,
        string $now
    ): void {
        $today = date('Y-m-d');

        foreach ($nonactiveKeepNims as $nim) {
            $master = $db->table('master_taruna')
                ->select('nomor_taruna, status_terkini')
                ->where('nomor_taruna', $nim)
                ->get()
                ->getRowArray();

            if ($master && ($master['status_terkini'] ?? '') !== 'mengundurkan_diri') {
                $db->table('master_taruna')
                    ->where('nomor_taruna', $nim)
                    ->update([
                        'status_terkini' => 'mengundurkan_diri',
                        'updated_at'     => $now,
                    ]);

                $db->table('riwayat_status_taruna')
                    ->where('nomor_taruna', $nim)
                    ->where('status_validasi', 'tervalidasi')
                    ->where('akhir_berlaku IS NULL')
                    ->update([
                        'akhir_berlaku' => $today,
                        'updated_at'    => $now,
                    ]);

                $existsResign = $db->table('riwayat_status_taruna')
                    ->where('nomor_taruna', $nim)
                    ->where('kode_status', 'mengundurkan_diri')
                    ->where('nomor_keputusan', $nomorKeputusanNonaktif)
                    ->countAllResults();

                if ($existsResign === 0) {
                    $db->table('riwayat_status_taruna')->insert([
                        'nomor_taruna'     => $nim,
                        'kode_status'      => 'mengundurkan_diri',
                        'mulai_berlaku'    => $today,
                        'alasan_perubahan' => "Tidak tercantum pada data aktif resmi {$kodeProdi} sim.pktj.ac.id; riwayat nilai tetap dipertahankan.",
                        'nomor_keputusan'  => $nomorKeputusanNonaktif,
                        'tanggal_keputusan'=> $today,
                        'status_validasi'  => 'tervalidasi',
                        'divalidasi_oleh'  => 'Sistem Migrasi ECC',
                        'tanggal_validasi' => $today,
                        'created_at'       => $now,
                        'updated_at'       => $now,
                    ]);
                }
            }

            $db->table('users')
                ->where('username', $nim)
                ->where('role', 'taruna')
                ->update(['status_pegawai' => 'nonaktif']);
        }

        if (!empty($removeNoGradeNims)) {
            $removeUsers = $db->table('users')
                ->select('id')
                ->whereIn('username', $removeNoGradeNims)
                ->where('role', 'taruna')
                ->get()
                ->getResultArray();

            if (!empty($removeUsers)) {
                $removeIds = array_map(static fn (array $r): int => (int) $r['id'], $removeUsers);
                $db->table('user_roles')->whereIn('user_id', $removeIds)->delete();
                $db->table('users')->whereIn('id', $removeIds)->delete();
            }

            $db->table('riwayat_status_taruna')->whereIn('nomor_taruna', $removeNoGradeNims)->delete();
            $db->table('riwayat_pendidikan_taruna')->whereIn('nomor_taruna', $removeNoGradeNims)->delete();
            $db->table('pendidikan_taruna')->whereIn('nomor_taruna', $removeNoGradeNims)->delete();
            $db->table('master_taruna')->whereIn('nomor_taruna', $removeNoGradeNims)->delete();
        }
    }

    /**
     * @param array<string, int>                  $kelasMap
     * @param array<string, array<string, mixed>> $rawByNim
     */
    private function syncExistingProdiTaruna(
        BaseConnection $db,
        int $prodiId,
        array $kelasMap,
        array $rawByNim,
        string $now
    ): int {
        $existingRows = $db->table('master_taruna mt')
            ->select('mt.nomor_taruna, mt.alamat_asal, mt.nomor_hp_wali, mt.nama_wali, mt.hubungan_wali, mt.nik, mt.nomor_hp, pt.kelas_id, pt.tingkat')
            ->join('pendidikan_taruna pt', 'pt.nomor_taruna = mt.nomor_taruna', 'inner')
            ->where('pt.program_studi_id', $prodiId)
            ->where('mt.status_terkini', 'aktif')
            ->get()
            ->getResultArray();

        $updated = 0;
        foreach ($existingRows as $dbRow) {
            $nim = (string) ($dbRow['nomor_taruna'] ?? '');
            if (!isset($rawByNim[$nim])) {
                continue;
            }
            $xls = $rawByNim[$nim];

            $tingkat       = max(1, min(4, (int) ($xls['kelas'] ?? $dbRow['tingkat'] ?? 1)));
            $namaKelas     = strtoupper(trim((string) ($xls['golongan'] ?? 'A')));
            $targetKelasId = $kelasMap["{$tingkat}|{$namaKelas}"] ?? null;

            $pendidikanPatch = [];
            if ($targetKelasId !== null && (int) ($dbRow['kelas_id'] ?? 0) !== $targetKelasId) {
                $pendidikanPatch['kelas_id'] = $targetKelasId;
            }
            if ((int) ($dbRow['tingkat'] ?? 0) !== $tingkat) {
                $pendidikanPatch['tingkat'] = $tingkat;
            }

            if (!empty($pendidikanPatch)) {
                $pendidikanPatch['updated_at'] = $now;
                $db->table('pendidikan_taruna')
                    ->where('nomor_taruna', $nim)
                    ->where('program_studi_id', $prodiId)
                    ->update($pendidikanPatch);

                if (isset($pendidikanPatch['kelas_id'])) {
                    $latestRiwayat = $db->table('riwayat_pendidikan_taruna')
                        ->select('id')
                        ->where('nomor_taruna', $nim)
                        ->orderBy('id', 'DESC')
                        ->limit(1)
                        ->get()
                        ->getRowArray();
                    if ($latestRiwayat) {
                        $db->table('riwayat_pendidikan_taruna')
                            ->where('id', (int) $latestRiwayat['id'])
                            ->update(['kelas_id' => $pendidikanPatch['kelas_id']]);
                    }
                }
            }

            $masterPatch = [];
            $xlsAlamat   = trim((string) ($xls['alamat'] ?? ''));
            $dbAlamat    = trim((string) ($dbRow['alamat_asal'] ?? ''));
            if ($xlsAlamat !== '' && ($dbAlamat === '' || str_contains($dbAlamat, 'Perintis Kemerdekaan'))) {
                $masterPatch['alamat_asal'] = $xlsAlamat;
            }

            $xlsHpWali = $this->cleanSyncPhone((string) ($xls['notelp_ortu'] ?? ''));
            if ($xlsHpWali !== null && trim((string) ($dbRow['nomor_hp_wali'] ?? '')) === '') {
                $masterPatch['nomor_hp_wali'] = $xlsHpWali;
            }

            if (trim((string) ($dbRow['nama_wali'] ?? '')) === '') {
                $ayah = trim((string) ($xls['ayah'] ?? ''));
                $ibu  = trim((string) ($xls['ibu'] ?? ''));
                if ($ayah !== '') {
                    $masterPatch['nama_wali']     = $ayah;
                    $masterPatch['hubungan_wali'] = 'Ayah';
                } elseif ($ibu !== '') {
                    $masterPatch['nama_wali']     = $ibu;
                    $masterPatch['hubungan_wali'] = 'Ibu';
                }
            }

            $xlsNik = preg_replace('/\D/', '', (string) ($xls['nik'] ?? ''));
            if (is_string($xlsNik) && strlen($xlsNik) >= 12 && trim((string) ($dbRow['nik'] ?? '')) === '') {
                $masterPatch['nik'] = $xlsNik;
            }

            if (!empty($masterPatch)) {
                $masterPatch['updated_at'] = $now;
                $db->table('master_taruna')->where('nomor_taruna', $nim)->update($masterPatch);
            }

            if (!empty($pendidikanPatch) || !empty($masterPatch)) {
                $updated++;
            }
        }

        return $updated;
    }

    private function cleanSyncPhone(string $raw): ?string
    {
        $digits = preg_replace('/\D/', '', trim($raw));
        if (!is_string($digits) || $digits === '' || strlen($digits) < 7) {
            return null;
        }
        if (str_starts_with($digits, '62')) {
            $digits = '0' . substr($digits, 2);
        } elseif (!str_starts_with($digits, '0')) {
            $digits = '0' . $digits;
        }
        return $digits;
    }
}
