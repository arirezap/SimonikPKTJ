<?php

namespace App\Database\Seeds;

use App\Libraries\Ketarunaan\BeasiswaService;
use App\Libraries\Ketarunaan\NilaiAkademikService;
use CodeIgniter\Database\Seeder;

/**
 * Seeder idempoten untuk menyinkronkan data taruna aktif (QDatamahasiswa.xls),
 * mengimpor rincian nilai mata kuliah & rekap IP semester (QNilaimhs.xls),
 * serta menyiapkan program & pemeringkatan awal Beasiswa Apresiasi.
 */
class Ecc2NilaiTarunaSeeder extends Seeder
{
    public function run(): void
    {
        helper(['ketarunaan', 'audit']);

        $nilaiService = new NilaiAkademikService($this->db);

        // 1. Sinkronisasi data taruna aktif dari QDatamahasiswa.xls
        $mhsCandidates = [
            ROOTPATH . 'ECC 2.0' . DIRECTORY_SEPARATOR . 'data nilai' . DIRECTORY_SEPARATOR . 'QDatamahasiswa.xls',
            ROOTPATH . 'QDatamahasiswa.xls',
        ];
        $mhsPath = null;
        foreach ($mhsCandidates as $cand) {
            if (is_file($cand)) {
                $mhsPath = $cand;
                break;
            }
        }

        $mhsResult = ['inserted' => 0, 'enriched' => 0];
        if ($mhsPath !== null) {
            $mhsResult = $nilaiService->imporDataMahasiswaXls($mhsPath, 'Seeder SIAKAD PKTJ');
            if (empty($mhsResult['status'])) {
                throw new \RuntimeException($mhsResult['message'] ?? 'Gagal mengimpor QDatamahasiswa.xls');
            }
            $this->call(Ecc2TarunaLoginSeeder::class);
        }

        // 2. Impor rincian nilai mata kuliah & rekap IPS dari QNilaimhs.xls
        $nilaiCandidates = [
            ROOTPATH . 'ECC 2.0' . DIRECTORY_SEPARATOR . 'data nilai' . DIRECTORY_SEPARATOR . 'QNilaimhs.xls',
            ROOTPATH . 'QNilaimhs.xls',
        ];
        $nilaiPath = null;
        foreach ($nilaiCandidates as $cand) {
            if (is_file($cand)) {
                $nilaiPath = $cand;
                break;
            }
        }

        if ($nilaiPath === null) {
            throw new \RuntimeException('Berkas QNilaimhs.xls tidak ditemukan.');
        }

        $nilaiResult = $nilaiService->imporNilaiMatakuliahXls($nilaiPath, 'Seeder SIAKAD PKTJ');
        if (empty($nilaiResult['status'])) {
            throw new \RuntimeException($nilaiResult['message'] ?? 'Gagal mengimpor QNilaimhs.xls');
        }

        // 3. Pastikan 4 program dasar Beasiswa PKTJ tersedia bila tabel masih kosong
        $now = date('Y-m-d H:i:s');
        $taAktifRow = $this->db->table('ref_tahun_akademik')
            ->select('id, tahun')
            ->orderBy('is_aktif', 'DESC')
            ->orderBy('tahun', 'DESC')
            ->orderBy('id', 'DESC')
            ->get()
            ->getRowArray();
        $taAktifId   = (int) ($taAktifRow['id'] ?? 1);
        $taAktifYear = (int) ($taAktifRow['tahun'] ?? 2026);

        $taNilaiTerakhirRow = $this->db->table('taruna_nilai_ip nip')
            ->select('nip.tahun_akademik_id')
            ->join('ref_tahun_akademik ta', 'ta.id = nip.tahun_akademik_id', 'inner')
            ->orderBy('ta.tahun', 'DESC')
            ->orderBy("FIELD(ta.semester, 'genap', 'ganjil')", '', false)
            ->limit(1)
            ->get()
            ->getRowArray();
        $periodeNilaiId = (int) ($taNilaiTerakhirRow['tahun_akademik_id'] ?? $taAktifId);

        $existingProgramCount = (int) $this->db->table('taruna_program_beasiswa')->countAllResults();
        if ($existingProgramCount === 0) {
            $baselinePrograms = [
                [
                    'nama_program'     => 'Beasiswa Apresiasi Akademik PKTJ',
                    'jenis_beasiswa'   => 'apresiasi',
                    'pemberi'          => 'PKTJ Tegal (DIPA Internal)',
                    'tahun'            => $taAktifYear,
                    'tahun_akademik_id'=> $taAktifId,
                    'periode_mulai'    => "{$taAktifYear}-09-01",
                    'periode_selesai'  => ($taAktifYear + 1) . '-02-28',
                    'kuota'            => 70,
                    'nominal'          => 1500000,
                    'persyaratan'      => 'Peringkat 5 besar IP Semester tertinggi di setiap kelas tanpa nilai E pada periode penilaian.',
                    'penanggung_jawab' => 'Pusat Pembangunan Karakter & Ketarunaan',
                    'dasar_penilaian'  => 'ip_semester',
                    'periode_nilai_id' => $periodeNilaiId,
                    'basis_kelas'      => 'kelas_periode_penilaian',
                    'jumlah_peringkat' => 5,
                    'aturan_seri'      => 'ipk',
                    'status_program'   => 'seleksi',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'nama_program'     => 'Beasiswa Prestasi Akademik & Non-Akademik',
                    'jenis_beasiswa'   => 'prestasi',
                    'pemberi'          => 'PKTJ Tegal & Mitra',
                    'tahun'            => $taAktifYear,
                    'tahun_akademik_id'=> $taAktifId,
                    'periode_mulai'    => "{$taAktifYear}-09-01",
                    'periode_selesai'  => ($taAktifYear + 1) . '-02-28',
                    'kuota'            => 25,
                    'nominal'          => 2000000,
                    'persyaratan'      => 'Memiliki capaian juara/penghargaan tervalidasi selama menjadi taruna serta memenuhi standar akademik (IPK >= 2,75 tanpa nilai E).',
                    'penanggung_jawab' => 'Pusat Pembangunan Karakter & Ketarunaan',
                    'dasar_penilaian'  => 'verifikasi_klaim',
                    'periode_nilai_id' => $periodeNilaiId,
                    'basis_kelas'      => 'lintas_kelas',
                    'jumlah_peringkat' => 0,
                    'aturan_seri'      => 'belum_ditetapkan',
                    'status_program'   => 'dibuka',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'nama_program'     => 'Beasiswa Afirmasi Daerah 3TP',
                    'jenis_beasiswa'   => 'daerah_3tp',
                    'pemberi'          => 'Kementerian Perhubungan RI',
                    'tahun'            => $taAktifYear,
                    'tahun_akademik_id'=> $taAktifId,
                    'periode_mulai'    => "{$taAktifYear}-09-01",
                    'periode_selesai'  => ($taAktifYear + 1) . '-02-28',
                    'kuota'            => 20,
                    'nominal'          => 2500000,
                    'persyaratan'      => 'Berasal dari kabupaten/kota Daerah Tertinggal, Terdepan, Terluar, atau Perbatasan (3TP) terverifikasi dan berstatus aktif.',
                    'penanggung_jawab' => 'Pusat Pembangunan Karakter & Ketarunaan',
                    'dasar_penilaian'  => 'verifikasi_klaim',
                    'periode_nilai_id' => $periodeNilaiId,
                    'basis_kelas'      => 'lintas_kelas',
                    'jumlah_peringkat' => 0,
                    'aturan_seri'      => 'belum_ditetapkan',
                    'status_program'   => 'dibuka',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
                [
                    'nama_program'     => 'Beasiswa Bantuan Biaya Pendidikan',
                    'jenis_beasiswa'   => 'tidak_mampu',
                    'pemberi'          => 'PKTJ Tegal',
                    'tahun'            => $taAktifYear,
                    'tahun_akademik_id'=> $taAktifId,
                    'periode_mulai'    => "{$taAktifYear}-09-01",
                    'periode_selesai'  => ($taAktifYear + 1) . '-02-28',
                    'kuota'            => 20,
                    'nominal'          => 2500000,
                    'persyaratan'      => 'Taruna aktif dari keluarga kurang mampu dengan dokumen keterangan resmi serta capaian akademik terjaga.',
                    'penanggung_jawab' => 'Pusat Pembangunan Karakter & Ketarunaan',
                    'dasar_penilaian'  => 'verifikasi_klaim',
                    'periode_nilai_id' => $periodeNilaiId,
                    'basis_kelas'      => 'lintas_kelas',
                    'jumlah_peringkat' => 0,
                    'aturan_seri'      => 'belum_ditetapkan',
                    'status_program'   => 'dibuka',
                    'created_at'       => $now,
                    'updated_at'       => $now,
                ],
            ];
            $this->db->table('taruna_program_beasiswa')->insertBatch($baselinePrograms);
        }

        // 4. Hitung pemeringkatan awal Beasiswa Apresiasi untuk semua kelas yang belum dihitung pada periode nilai aktif
        $apresiasiProgram = $this->db->table('taruna_program_beasiswa')
            ->where('jenis_beasiswa', 'apresiasi')
            ->orderBy('id', 'ASC')
            ->get()
            ->getRowArray();

        $rankedClasses = 0;
        if ($apresiasiProgram) {
            $progId    = (int) $apresiasiProgram['id'];
            $pNilaiId  = (int) ($apresiasiProgram['periode_nilai_id'] ?: $periodeNilaiId);
            $kelasRows = $this->db->table('taruna_nilai_ip')
                ->select('kelas_id')
                ->distinct()
                ->where('tahun_akademik_id', $pNilaiId)
                ->where('status_validasi', 'tervalidasi')
                ->get()
                ->getResultArray();

            $beasiswaService = new BeasiswaService($this->db);
            foreach ($kelasRows as $kr) {
                $kId = (int) ($kr['kelas_id'] ?? 0);
                if ($kId <= 0) {
                    continue;
                }
                $alreadyRanked = $this->db->table('taruna_beasiswa_pemeringkatan')
                    ->where('program_beasiswa_id', $progId)
                    ->where('tahun_akademik_id', $pNilaiId)
                    ->where('kelas_id', $kId)
                    ->countAllResults();
                if ($alreadyRanked === 0) {
                    $rankRes = $beasiswaService->hitungPemeringkatanApresiasi($progId, $pNilaiId, $kId, 'Sistem Akademik');
                    if (!empty($rankRes['status'])) {
                        $rankedClasses++;
                    }
                }
            }
        }

        if (function_exists('log_audit')) {
            log_audit('CREATE', 'taruna_nilai_matakuliah', 'SEED_SIAKAD_PKTJ', null, [
                'taruna_baru'       => $mhsResult['inserted'] ?? 0,
                'taruna_dilengkapi' => $mhsResult['enriched'] ?? 0,
                'baris_matakuliah'  => $nilaiResult['course_count'] ?? 0,
                'baris_ips'         => $nilaiResult['semester_count'] ?? 0,
                'kelas_diperingkat' => $rankedClasses,
            ]);
        }
    }
}
