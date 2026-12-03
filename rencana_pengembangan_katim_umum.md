# Rencana Pengembangan Modul Penilaian Tugas Tambahan Remunerasi BLU (Usulan Katim Umum)

**Proyek:** Evidence Command Center (ECC) — Politeknik Keselamatan Transportasi Jalan (PKTJ)  
**Pengusul / Pemilik Proses:** Ketua Tim Substansi Bidang Umum (Solekhudin, S.E., M.M.)  
**Dokumen Rujukan:**
1. Rancangan Keputusan Direktur PKTJ Nomor `KP-PKTJ [___] Tahun 2026` tentang *Mekanisme dan Tata Cara Penilaian Tugas Tambahan Remunerasi Badan Layanan Umum (BLU) PKTJ* (`SK_Direktur_PKTJ_Penilaian_Tugas_Tambahan_Remunerasi_2026.docx`).
2. *Spesifikasi Kebutuhan Sistem (System Requirement Specification)* — *Implementasi Modul Penilaian Tugas Tambahan Remunerasi BLU pada Aplikasi ECC* (`Spesifikasi_Teknis_IT_Implementasi_ECC_PKTJ.docx`).
3. Revisi Keputusan Direktur PKTJ Nomor `KP-PKTJ 467 Tahun 2026` tanggal `28 Oktober 2026` tentang *Mekanisme dan Tata Cara Penilaian Tugas Tambahan Remunerasi Badan Layanan Umum (BLU) PKTJ* (`SK_Direktur_PKTJ_Tugas_Tambahan_Remunerasi_2026_rev.docx`).

**Status Dokumen:** **SELURUH FASE (Fase 1 s.d. Fase 7 + Optimasi Prioritas 1–6) SELESAI DIIMPLEMENTASIKAN** — Selaras penuh dengan Keputusan Direktur PKTJ Nomor `KP-PKTJ 467 Tahun 2026` tanggal `28 Oktober 2026`, siap diuji di lokal dan di-*commit* melalui GitHub Desktop.

### Keputusan Desain Terkunci (Hasil Diskusi)
- **Skema Pengajuan Multi-Hari (*Parent–Child*):** 1 dokumen Surat Tugas / rangkaian kegiatan multi-hari (`tanggal_mulai` s.d. `tanggal_selesai`) dicatat sebagai 1 baris Induk di `tugas_tambahan_remunerasi` (maks `1,50%`), sementara aktivitas harian per tanggal tetap dapat dicatat di `log_tugas_tambahan` (`/log-kegiatan`) yang tertaut via `tugas_tambahan_remunerasi_id`.
- **Format Bukti Dokumen:** Tautan URL / Google Drive saja (`bukti_dasar_url` & `bukti_output_url`), konsisten dengan ECC 1.x & 2.0 dan ringan bagi cPanel.
- **Anti-Duplikat:** Reguler = 1 klaim per nomor surat per pegawai; Piket Ketarunaan = 1 klaim per tanggal piket per kategori piket per pegawai.
- **Kewenangan Approver & Plafon:** Approver boleh menyesuaikan Level Bobot (`kode_level_bobot_awal` vs `kode_level_bobot`) dan `% Capaian`; plafon total bulanan fleksibel di Pengaturan Sistem (default `0` = tanpa batas).

---

## 1. Ringkasan Eksekutif

Dokumen usulan dari Ketua Tim Substansi Bidang Umum merancang mekanisme baru **Penilaian Tugas Tambahan Remunerasi BLU** yang memisahkan kegiatan tugas tambahan menjadi **3 klasifikasi** (Jenis 1: sesuai tupoksi = 0%, Jenis 2: di luar tupoksi namun sudah mendapat reward/perjalanan dinas = 0%, Jenis 3: murni di luar tupoksi tanpa reward lain = **0,25% s.d. 1,50%** per dokumen), dilengkapi **filter kelayakan 6 tahap**, **persetujuan berjenjang 1 tahap (internal unit) dan 2 tahap (lintas unit & piket ketarunaan)**, **SLA revisi 1 hari kerja** dengan penolakan otomatis saat melewati tenggat atau *cut-off* bulanan, serta **akumulasi tambahan remunerasi bulanan** (`∑ Bobot Item`).

Karena spesifikasi tersebut disusun tanpa melihat struktur kode dan basis data **Evidence Command Center (ECC)** yang sedang berjalan, dokumen ini memetakan **seluruh penyesuaian teknis, kesenjangan database, integrasi dengan modul berjalan, poin yang perlu dikonfirmasi kembali ke Katim Umum, serta peta jalan pengembangan bertahap** agar implementasi nanti aman bagi data historis, patuh standar keamanan ECC, dan siap *deploy* di cPanel (MariaDB 10.11).

---

## 2. Kondisi Proyek & Database ECC Saat Ini (Baseline Aktual)

Berdasarkan audit langsung terhadap basis data lokal ECC (`ekinerja_kinerja`) dan kode sumber CodeIgniter 4 saat ini:

| Komponen ECC Saat Ini | Kondisi Aktual di Database / Kode | Implikasi terhadap Usulan Katim Umum |
| :--- | :--- | :--- |
| **Pegawai (`users`)** | 158 akun pegawai aktif/non-taruna (`user`: 124, `manajemen`: 22, `tugas_belajar`: 5, `wadir`: 3, `admin`: 1, `direktur`: 1, `kabag_aak`: 1, `kabag_kuk`: 1) + 1.345 akun taruna/alumni (total 1.503 baris). Primary key: `users.id INT UNSIGNED`. | Relasi wajib memakai `user_id` (`users.id`), **bukan** `nip_pegawai`, karena `users.nip` bersifat *nullable*, tidak *unique*, dan terdapat pegawai aktif tanpa NIP. |
| **Multi-Role (`user_roles`)** | Mendukung peran ganda per akun (`kepegawaian`, `manajemen`, `pusbangkar`, `dosen`, `ketarunaan`, dll.). Contoh: Katim Umum memiliki peran `manajemen` + `kepegawaian`. | Otorisasi modul baru harus membaca multi-role via `hasAnyRole()` / Policy khusus, bukan kolom tunggal `users.role`. |
| **Unit Kerja (`unit_kerja`)** | 25 unit kerja (`id`, `nama_unit`, `parent_unit`, `parent_unit_id`). **Belum memiliki kolom `kepala_unit_id`.** Unit ketarunaan tercatat dengan `id = 10` bernama `"Pusat Pengembangan Karakter"`. | Routing otomatis *Approver Tahap 1* (Kepala Unit Tujuan / Kepala Pusbangkar) **membutuhkan penambahan kolom `kepala_unit_id`** pada `unit_kerja` dan verifikasi penetapan kepala pada seluruh 25 unit. |
| **Riwayat Penugasan (`riwayat_atasan`)** | Relasi atasan langsung dan unit pegawai bersifat multi-periode per bulan/tahun (`PenilaianKinerjaPolicy::resolveAtasanId()`). | Penentuan *Approver Tahap 2* (Atasan Langsung) dan unit asal pegawai wajib mengacu pada periode bulan/tahun pengajuan, bukan hanya `users.atasan_id` statis. |
| **Tugas Tambahan Eksisting (`log_tugas_tambahan`)** | Sudah memiliki **4.882 baris historis** (3.303 sudah dinilai & terbit dengan `nilai_capaian` skala 90–150%, rata-rata 108,78%; rata-rata 900–1.100 baris/bulan). | **Sangat krusial:** Konsep penilaiannya berbeda (1 nilai gabungan bulanan 0–150% untuk rata-rata SKP/IKP di `kinerja_helper.php`), berbeda dengan SK baru yang menilai **per dokumen** dalam bobot **0,25%–1,50%** penambah remunerasi. Data historis tidak boleh rusak. |
| **Bukti Pekerjaan Eksisting** | Dari 4.882 baris `log_tugas_tambahan`, >97% memakai tautan URL (`drive.google.com`: 4.380, `docs.google.com`: 343). Tidak ada mekanisme upload PDF/JPG massal untuk log kegiatan. | Spesifikasi SRS meminta upload file PDF/JPG (`file_dasar_tugas`, `file_bukti_output`). Perlu disepakati: pakai tautan Google Drive, upload file (≤ 2 MB), atau hibrida. |
| **Modul Remunerasi (`remunerasi` & `RemunerasiController`)** | Tabel `remunerasi` berisi **0 baris**. `RemunerasiController.php` masih menggunakan filter peran lama `whereIn('role', ['aak', 'kuk', 'spm'])` yang sudah tidak ada di `users`. | Modul remunerasi belum aktif dipakai; sangat tepat diremajakan sekaligus sebagai rumah rekap & *cut-off* Tambahan Remunerasi BLU. |
| **Hari Libur (`holidays`)** | Sudah tersedia **25 hari libur nasional 2026** (`2026-01-01` s.d. `2026-12-25`) lengkap dengan fitur sinkronisasi di Master Data. | Dapat langsung dipakai untuk menghitung tenggat **+1 Hari Kerja** secara akurat (melewati Sabtu, Minggu, dan tanggal merah). |
| **Notifikasi & Jejak Audit (`notifications`, `audit_logs`)** | Sudah berjalan penuh (2.648 notifikasi, 4.595 log audit) melalui `send_notification()` dan `log_audit()`. | Langsung digunakan ulang untuk notifikasi persetujuan, pengembalian revisi, penolakan otomatis, dan rekam jejak audit Itjen/BPK. |
| **Pengaturan Sistem (`settings`)** | 18 pengaturan aktif; **belum ada** parameter `cut-off` remunerasi bulanan, batas siklus revisi, atau plafon total bobot bulanan. | Tambahkan parameter konfigurasi baru di tabel `settings` agar kebijakan operasional mudah disesuaikan tanpa ubah kode. |

---

## 3. Pemetaan Kesenjangan (Gap Analysis): Dokumen Usulan vs Realita ECC

Berikut 9 celah utama antara rancangan di kedua dokumen `.docx` dengan realita teknis proyek ECC beserta penyesuaian yang disarankan:

| No | Aspek | Usulan di Dokumen Pak Solekhuddin | Kondisi Aktual di ECC | Penyesuaian yang Direncanakan |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **Identitas Transaksi & FK Pegawai** | `id_pengajuan VARCHAR(36)` (UUID) dan `nip_pegawai VARCHAR(18)` sebagai FK. | Seluruh tabel ECC memakai `id INT UNSIGNED AUTO_INCREMENT` dan `user_id INT UNSIGNED` (ke `users.id`). | Pakai `id INT UNSIGNED AUTO_INCREMENT`, `kode_pengajuan VARCHAR(32)` (unik untuk nomor tiket, mis. `TTR-202611-0001`), dan `user_id INT UNSIGNED` FK ke `users.id`. |
| **2** | **Pemisahan dari `log_tugas_tambahan` Historis** | Mengusulkan tabel `trx_tugas_tambahan` tunggal sebagai pengganti pencatatan tugas tambahan. | `log_tugas_tambahan` sudah punya **4.882 data historis** yang terikat ke kalkulasi rata-rata kinerja bulanan (`kinerja_helper.php`). | **Gunakan tabel terpisah** (`tugas_tambahan_remunerasi`) yang dapat terhubung opsional ke `log_tugas_tambahan` (untuk sinkronisasi log harian Jenis 1/2/3) sehingga 4.882 data lama & laporan SKP 2025–2026 aman 100%. |
| **3** | **Pemetaan Kepala Unit Tujuan (`Approver 1`)** | Routing otomatis berdasarkan `id_unit_tujuan`, dan piket otomatis ke Kepala Pusbangkar. | `unit_kerja` **belum punya kolom `kepala_unit_id`**. Selain itu ada unit yang pejabat `manajemen`-nya di DB perlu dirapikan (mis. Prodi RSTJ, Unit Pengembangan Usaha, Pokja Sarpras, Top Manajemen) dan beda penulisan nama (*Pengembangan* vs *Pembangunan Karakter*). | Tambah kolom `kepala_unit_id` (dan opsional `wakil_approver_id` / penanda `is_unit_ketarunaan`) pada `unit_kerja`, kelola lewat **Master Data → Unit Kerja**, serta lakukan pembersihan pemetaan 25 unit sebelum rilis. |
| **4** | **Nomor Surat & Anti-Pengajuan Ulang** | Sistem harus memblokir pengajuan ulang nomor surat/kegiatan yang sama pada bulan berikutnya bila `REJECTED`, serta membatasi maks `1,50%` per 1 dokumen. | Di rancangan kolom `trx_tugas_tambahan` versi SRS **belum terdapat kolom `nomor_surat_tugas`, `tanggal_surat_tugas`, `judul_kegiatan`, maupun `periode_bulan`/`periode_tahun`**. | Tambahkan kolom terstruktur: `judul_kegiatan`, `nomor_surat_tugas`, `nomor_surat_hash` (hasil normalisasi uppercase tanpa spasi/simbol), `tanggal_surat_tugas`, `tanggal_pelaksanaan`, `periode_bulan`, `periode_tahun`. |
| **5** | **Mekanisme Bukti Dokumen (Upload vs Link)** | `file_dasar_tugas` & `file_bukti_output` berupa file PDF/JPG yang diunggah. | ECC saat ini berbasis tautan Google Drive (>97% data) untuk menghindari pembengkakan kapasitas disk cPanel. | Rancang arsitektur bukti yang fleksibel (**Hibrida atau Tautan Google Drive** sesuai keputusan Katim Umum). Jika memakai upload file: wajib batas 2 MB, validasi MIME/magic-bytes, nama acak kriptografis, dan simpan di `writable/uploads/` yang diakses lewat controller berotorisasi. |
| **6** | **SLA 1 Hari Kerja & Auto-Reject di cPanel** | Cron job mengubah `RETURNED` → `REJECTED` jika melewati `MIN(returned_at + 1 Hari Kerja, cut_off_bulanan)`. | Belum ada *scheduler* cron aktif di proyek; cPanel hosting memerlukan konfigurasi cron terpisah. | Terapkan **Dual Safeguard**: (1) *Lazy auto-expiration* di Service setiap kali tiket dibuka/diproses/rekap, dan (2) CLI command `php spark remunerasi:expire-tugas-tambahan` yang dipasang pada Cron Job cPanel setiap 15–30 menit. Perhitungan `+1 Hari Kerja` memakai tabel `holidays` + akhir pekan. |
| **7** | **Edge Case Routing Approver** | Skenario 2 selalu menjalankan Approver 1 lalu Approver 2. | Pegawai yang bekerja di **Pusat Pengembangan Karakter (`unit_id = 10`)** atau di unit yang kepalanya adalah atasan langsungnya sendiri akan memiliki `approver_1_id == approver_2_id`. Direktur tidak punya atasan langsung. | Deteksi otomatis: jika `approver_1_id === approver_2_id`, gabungkan menjadi **1 tahap persetujuan** agar pejabat tidak mengklik persetujuan ganda. Jika pengaju adalah Kepala Unit tujuan sendiri, eskalasikan ke atasan langsungnya (`Kabag`/`Wadir`/`Direktur`). |
| **8** | **Pengaturan Cut-Off & Modul Remunerasi** | Rekap dieksekusi pada saat tutup buku (*cut-off*) bulanan modul Remunerasi. | `remunerasi` masih 0 baris, `RemunerasiController` masih memakai role usang (`aak`, `kuk`, `spm`), dan `settings` belum punya jadwal *cut-off*. | Tambah `remunerasi_periode_cutoff` (atau pengaturan tanggal/jam cut-off bulanan di `settings` + kunci tutup buku per bulan/tahun) serta bangun ulang modul **Rekap Tambahan Remunerasi BLU** lengkap dengan ekspor Excel & PDF. |
| **9** | **Aturan Tampilan Waktu Audit (`AGENTS.md §4.L`)** | Membutuhkan tampilan tenggat revisi (`deadline_revisi`) bagi pegawai saat status `RETURNED`. | Aturan ECC melarang menampilkan stempel waktu persetujuan/penilaian di UI untuk mencegah risiko temuan diskrepansi waktu Itjen/BPK. | **Pemisahan ketat:** Stempel waktu persetujuan (`approved_1_at`, `approved_2_at`) disimpan di basis data saja (*database-only*, UI hanya tampil nama pejabat), sedangkan pada tiket berstatus `RETURNED` yang ditampilkan ke pegawai adalah **batas waktu perbaikan (`deadline_revisi`)**. |

---

## 4. Poin Keputusan yang Perlu Dikonfirmasi ke Katim Umum (Sebelum Implementasi)

Sebelum penulisan kode dimulai, ada **7 keputusan operasional** yang sebaiknya disepakati bersama Pak Solekhuddin (Katim Umum) agar tidak terjadi bongkar-ulang di tengah jalan:

1. **Hubungan dengan Penilaian Kinerja Bulanan Eksisting (SKP 0–150%):**
   - Apakah menu **Tugas Tambahan di Lapor Kegiatan Harian (`/log-kegiatan`)** dan kolom nilai gabungan tugas tambahan (0–150%) pada **Rekap & Penilaian Kinerja** tetap berjalan seperti sekarang (untuk nilai capaian kinerja SKP), sementara **Tugas Tambahan Remunerasi BLU** menjadi menu/tab terpisah? Ataukah inputnya disatukan di `/log-kegiatan` dan nilai gabungan 0–150% dihapus/dipisahkan dari pembagi rata-rata?
   - *Rekomendasi IT:* Pisahkan secara jelas antara **Pencatatan Log Harian (SKP)** dan **Pengajuan Tugas Tambahan Remunerasi BLU (per Surat Tugas/Piket)**, dengan opsi otomatis menyalin ringkasan kegiatan Jenis 1/2/3 ke log harian agar pegawai tidak mengetik dua kali.
2. **Format Bukti Fisik Digital (Tautan Google Drive vs Upload File):**
   - Apakah pegawai **mengunggah file PDF/JPG langsung ke server ECC** (batas 2 MB/file), **menempel tautan Google Drive** (seperti kebiasaan ECC saat ini), atau **boleh pilih salah satu**?
3. **Batas Maksimal Akumulasi Bulanan (Plafon Total):**
   - SK Pasal 4 ayat (2) menetapkan batas maks **1,50% per dokumen**, sedangkan simulasi SRS menampilkan total **3,50%** dalam 1 bulan. Apakah ada **batas plafon maksimal total per bulan per pegawai** (misal maks 5,00% atau tanpa batas)?
4. **Definisi "Cut-Off Bulanan" Remunerasi:**
   - Setiap bulan, *cut-off* penilaian & penguncian tambahan remunerasi jatuh pada tanggal berapa dan jam berapa (misal: tanggal terakhir bulan pukul 23:59, atau tanggal 5 bulan berikutnya pukul 16:00)?
5. **Kewenangan Penetapan & Perubahan Level Bobot (Level 1–6):**
   - Pegawai memilih usulan Level 1–6 saat mengajukan (kecuali Piket Ketarunaan otomatis terkunci Level 4 = 1,00%). Apakah **Approver 1 / Approver 2 diperbolehkan menurunkan atau menyesuaikan Level Bobot** jika usulan pegawai dinilai terlalu tinggi (misal pegawai pilih Level 5 padahal di SK hanya anggota = Level 3), selain mengubah `% Capaian Progress`?
6. **Validasi 1 Dokumen Surat Tugas untuk Beberapa Hari / Beberapa Pegawai:**
   - Satu Surat Tugas (misal panitia kegiatan selama 3 hari, atau Surat Perintah Piket bulanan yang berisi daftar banyak pegawai):
     - Untuk **1 pegawai dengan 1 nomor Surat Tugas** → hanya boleh diajukan **1 kali** (maks 1,50%), tidak boleh dipecah per hari?
     - Khusus **Piket Pembina / Perwira Dinas / Perwira Jaga** → apakah bobot `1,00%` berlaku **per 1 kali jadwal piket** (meski nomor Surat Perintah Piket bulanannya sama untuk beberapa tanggal jaga), atau **per 1 bulan**? *(Penting untuk kunci anti-duplikat!)*
7. **Daftar Resmi Kepala Unit & Delegasi/Plt Approver 1:**
   - Mohon validasi daftar pejabat **Kepala Unit** pada 25 unit kerja di ECC (terutama untuk unit yang di database belum jelas kepalanya: Prodi RSTJ, Unit Pengembangan Usaha, Pokja Sarpras, dan Top Manajemen), serta mekanisme jika Kepala Pusbangkar sedang dinas luar/cuti (apakah boleh ada *Approver Pengganti / Koordinator Piket* yang ditunjuk).

---

## 5. Rancangan Arsitektur Database (Penyesuaian dengan Skema ECC)

Semua migrasi baru mengikuti standar CodeIgniter 4 (`app/Database/Migrations/`), `InnoDB`, `utf8mb4_unicode_ci` (kompatibel penuh dengan MariaDB 10.11 di cPanel), serta tidak merusak tabel eksisting.

### 5.1 Perubahan pada Tabel Eksisting

#### A. Tabel `unit_kerja` (Penambahan Pemetaan Pejabat Unit)
Tambahkan 3 kolom opsional melalui migrasi `ALTER TABLE`:
- `kepala_unit_id INT UNSIGNED NULL` (FK / index ke `users.id` — menjadi **Approver Tahap 1** untuk penugasan lintas unit ke unit ini).
- `koordinator_approver_id INT UNSIGNED NULL` (opsional, untuk delegasi/Koordinator Piket bila Kepala Unit berhalangan atau khusus Pusbangkar).
- `is_unit_ketarunaan TINYINT(1) NOT NULL DEFAULT 0` (set `1` pada `id = 10` *Pusat Pengembangan Karakter* agar auto-routing `PIKET_KETARUNAAN` tidak bergantung pada hardcode angka ID atau teks nama unit).

#### B. Tabel `settings` (Penambahan Parameter Kebijakan)
Tambahkan *setting key* baru yang dikelola dari menu **Pengaturan Sistem**:
- `remun_tt_enabled` (`0`/`1`) — saklar aktivasi fitur Tugas Tambahan Remunerasi BLU.
- `remun_tt_cutoff_day` (default `0` = akhir bulan berjalan, atau `1..10` = tanggal bulan berikutnya) dan `remun_tt_cutoff_time` (default `23:59`).
- `remun_tt_sla_hari_kerja` (default `1`) — batas waktu revisi dalam hari kerja.
- `remun_tt_max_revisi` (default `1`) — jumlah maksimal siklus pengembalian/revisi.
- `remun_tt_max_bobot_item` (default `1.50`) — batas maksimal bobot per dokumen (%).
- `remun_tt_max_bobot_bulanan` (default `0` = tanpa batas, atau angka plafon jika ditetapkan).
- `remun_tt_mode_bukti` (`url` | `upload` | `hybrid`) — mode bukti dokumen sesuai keputusan Katim Umum.

### 5.2 Tabel Baru

#### A. `ref_bobot_tugas_tambahan` (Tabel Master Skala Bobot — Sesuai OCP `AGENTS.md §7`)
Menggantikan nama `master_bobot_tugas_tambahan` agar konsisten dengan konvensi `ref_*` pada ECC:

| Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT UNSIGNED PK AUTO_INCREMENT` | Primary key. |
| `kode_level` | `VARCHAR(10) UNIQUE NOT NULL` | `LVL_1` s.d. `LVL_6`. |
| `urutan_level` | `TINYINT UNSIGNED NOT NULL` | `1` s.d. `6`. |
| `nama_level` | `VARCHAR(60) NOT NULL` | `Level 1` s.d. `Level 6`. |
| `kategori_peran` | `VARCHAR(100) NOT NULL` | Partisipasi Sederhana, Pelaksana Ringan, dst. |
| `contoh_penugasan` | `TEXT NULL` | Contoh peran sesuai Pasal 4 ayat (1) SK Direktur. |
| `bobot_maksimal` | `DECIMAL(4,2) NOT NULL` | `0.25`, `0.50`, `0.75`, `1.00`, `1.25`, `1.50`. |
| `is_default_piket` | `TINYINT(1) NOT NULL DEFAULT 0` | `1` pada `LVL_4` (auto-lock Piket Ketarunaan 1,00%). |
| `is_aktif` | `TINYINT(1) NOT NULL DEFAULT 1` | Memungkinkan pembaruan kebijakan di masa depan tanpa ubah kode. |
| `created_at`, `updated_at` | `DATETIME NULL` | Timestamps. |

#### B. `tugas_tambahan_remunerasi` (Tabel Transaksi Utama)
Menyesuaikan usulan `trx_tugas_tambahan` dengan struktur relasi & keamanan ECC:

| Kolom | Tipe Data | Wajib | Keterangan & Validasi Bisnis |
| :--- | :--- | :---: | :--- |
| `id` | `INT UNSIGNED PK AUTO_INCREMENT` | Ya | Primary key internal. |
| `kode_pengajuan` | `VARCHAR(32) UNIQUE NOT NULL` | Ya | Kode tiket unik (`TTR-YYYYMM-XXXX`) untuk referensi surat & audit. |
| `user_id` | `INT UNSIGNED NOT NULL` | Ya | FK/Index ke `users.id` (pegawai pengaju). |
| `unit_asal_id` | `INT UNSIGNED NULL` | Ya | Snapshot `unit_id` pegawai pada periode pengajuan (mengacu `riwayat_atasan` / `users.unit_id`). |
| `periode_tahun` | `SMALLINT UNSIGNED NOT NULL` | Ya | Tahun periode remunerasi (mis. `2026`). |
| `periode_bulan` | `TINYINT UNSIGNED NOT NULL` | Ya | Bulan periode remunerasi (`1`–`12`). |
| `tanggal_pelaksanaan` | `DATE NOT NULL` | Ya | Tanggal pelaksanaan tugas / tanggal piket. |
| `judul_kegiatan` | `VARCHAR(255) NOT NULL` | Ya | Judul ringkas tugas tambahan / piket. |
| `uraian_kegiatan` | `TEXT NULL` | Tidak | Uraian pelaksanaan kegiatan. |
| `kategori_penugasan` | `ENUM('REGULER','PIKET_PEMBINA','PIKET_PERWIRA_DINAS','PIKET_PERWIRA_JAGA')` | Ya | Membedakan reguler vs 3 jenis piket ketarunaan secara eksplisit untuk laporan audit. |
| `unit_tujuan_id` | `INT UNSIGNED NOT NULL` | Ya | FK/Index ke `unit_kerja.id`. Untuk kategori piket otomatis diarahkan ke unit `is_unit_ketarunaan = 1`. |
| `nomor_surat_tugas` | `VARCHAR(120) NOT NULL` | Ya | Nomor Surat Tugas / Surat Perintah Piket / Undangan / Disposisi. |
| `nomor_surat_norm` | `VARCHAR(120) NOT NULL` | Ya | Normalisasi nomor surat (uppercase alfanumerik) untuk pencegahan duplikasi & blokir pengajuan ulang yang ditolak. |
| `tanggal_surat_tugas` | `DATE NULL` | Tidak | Tanggal terbit dokumen dasar penugasan. |
| `is_luar_tupoksi` | `TINYINT(1) NOT NULL DEFAULT 1` | Ya | Tahap 1 filter: `0` → otomatis `JENIS_1` (`0,00%`). |
| `is_perjadin` | `TINYINT(1) NOT NULL DEFAULT 0` | Ya | Tahap 2 filter: `1` → otomatis `JENIS_2` (`0,00%`). |
| `is_reward_lain` | `TINYINT(1) NOT NULL DEFAULT 0` | Ya | Tahap 3 filter: `1` → otomatis `JENIS_2` (`0,00%`). |
| `klasifikasi` | `ENUM('JENIS_1','JENIS_2','JENIS_3') NOT NULL` | Ya | Dihitung otomatis oleh backend (tidak boleh di-override dari form). |
| `kode_level_bobot` | `VARCHAR(10) NULL` | Kondisional | FK/Index ke `ref_bobot_tugas_tambahan.kode_level`. Auto-lock `LVL_4` untuk piket. |
| `bobot_maksimal_snapshot` | `DECIMAL(4,2) NOT NULL DEFAULT 0.00` | Ya | Snapshot nilai bobot level saat disetujui agar perubahan master bobot di tahun depan tidak mengubah histori. |
| `bukti_dasar_url` | `VARCHAR(500) NULL` | Kondisional | Tautan URL Google Drive dasar penugasan (validasi `https://`). |
| `bukti_dasar_file` | `VARCHAR(255) NULL` | Kondisional | Path file upload aman (jika mode `upload`/`hybrid`). |
| `bukti_output_url` | `VARCHAR(500) NULL` | Kondisional | Tautan URL bukti output kerja (validasi `https://`). |
| `bukti_output_file` | `VARCHAR(255) NULL` | Kondisional | Path file upload aman bukti output (jika mode `upload`/`hybrid`). |
| `persentase_capaian` | `DECIMAL(5,2) NOT NULL DEFAULT 100.00` | Ya | Skala `0.00`–`100.00` (dapat disesuaikan approver saat verifikasi). |
| `bobot_final` | `DECIMAL(4,2) NOT NULL DEFAULT 0.00` | Ya | `MIN(1.50, ROUND(bobot_maksimal_snapshot * persentase_capaian / 100, 2))` jika `APPROVED` & `JENIS_3`; selain itu `0.00`. |
| `butuh_dua_tahap` | `TINYINT(1) NOT NULL DEFAULT 0` | Ya | `1` jika lintas unit atau piket (dengan `approver_1_id != approver_2_id`). |
| `approver_1_id` | `INT UNSIGNED NULL` | Tidak | Snapshot `users.id` Kepala Unit Tujuan / Kepala Pusbangkar (jika 2 tahap). |
| `approved_1_by` | `INT UNSIGNED NULL` | Tidak | Pejabat aktual yang menyetujui tahap 1 (mendukung delegasi/Plt). |
| `approved_1_at` | `DATETIME NULL` | Tidak | Stempel waktu persetujuan tahap 1 (**database-only**). |
| `catatan_approver_1` | `TEXT NULL` | Tidak | Catatan verifikasi / revisi tahap 1. |
| `approver_2_id` | `INT UNSIGNED NULL` | Tidak | Snapshot `users.id` Atasan Langsung periode terkait (`riwayat_atasan` / `users.atasan_id`). |
| `approved_2_by` | `INT UNSIGNED NULL` | Tidak | Pejabat aktual yang menyetujui tahap akhir. |
| `approved_2_at` | `DATETIME NULL` | Tidak | Stempel waktu persetujuan akhir (**database-only**). |
| `catatan_approver_2` | `TEXT NULL` | Tidak | Catatan verifikasi / revisi tahap akhir. |
| `status_approval` | `ENUM('DRAFT','LOG_HARIAN','PENDING_UNIT_TUJUAN','PENDING_ATASAN','RETURNED','APPROVED','REJECTED')` | Ya | Status siklus hidup tiket (`LOG_HARIAN` untuk Jenis 1 & 2 non-remuneratif). |
| `returned_from_stage` | `ENUM('UNIT_TUJUAN','ATASAN') NULL` | Tidak | Menandai ke antrean mana tiket dikembalikan saat pegawai melakukan `RESUBMIT`. |
| `returned_by` | `INT UNSIGNED NULL` | Tidak | Pejabat yang mengembalikan berkas. |
| `returned_at` | `DATETIME NULL` | Tidak | Timestamp pengembalian (acuan hitung `+1 Hari Kerja`). |
| `deadline_revisi` | `DATETIME NULL` | Tidak | `MIN(returned_at + 1 Hari Kerja, tanggal_cutoff_bulanan)`. |
| `jumlah_revisi` | `TINYINT UNSIGNED NOT NULL DEFAULT 0` | Ya | Menghitung siklus revisi yang sudah dipakai (maks default `1`). |
| `rejected_reason` | `ENUM('AUTO_SLA_EXPIRED','AUTO_CUTOFF_EXPIRED','APPROVER_REJECTED') NULL` | Tidak | Alasan penolakan permanen untuk transparansi audit. |
| `rejected_at` | `DATETIME NULL` | Tidak | Timestamp penolakan permanen. |
| `is_locked` | `TINYINT(1) NOT NULL DEFAULT 0` | Ya | `1` saat `REJECTED` atau setelah periode ditutup (*cut-off*). |
| `log_tugas_tambahan_id` | `INT UNSIGNED NULL` | Tidak | Referensi opsional ke `log_tugas_tambahan.id` bila disinkronkan ke log harian pegawai. |
| `created_at`, `updated_at` | `DATETIME NULL` | Tidak | Timestamps standar CI4. |

**Indeks Kinerja yang Wajib Dipasang:**
- `idx_ttr_user_periode (user_id, periode_tahun, periode_bulan)`
- `idx_ttr_status_periode (status_approval, periode_tahun, periode_bulan)`
- `idx_ttr_approver1 (approver_1_id, status_approval)`
- `idx_ttr_approver2 (approver_2_id, status_approval)`
- `idx_ttr_deadline (status_approval, deadline_revisi)` — untuk eksekusi cepat *auto-expire*.
- `idx_ttr_anti_duplikat (user_id, nomor_surat_norm, kategori_penugasan, tanggal_pelaksanaan)` — untuk cek duplikasi & blokir pengajuan ulang yang ditolak.

#### C. `tugas_tambahan_approval_logs` (Riwayat Jejak Transisi Status — Audit Itjen/BPK)
Mencatat setiap perpindahan status secara *append-only* (`SUBMIT`, `AUTO_FILTER_JENIS_1`, `AUTO_FILTER_JENIS_2`, `APPROVE_1`, `APPROVE_2`, `RETURN`, `RESUBMIT`, `REJECT`, `AUTO_EXPIRE_SLA`, `CUTOFF_LOCK`), lengkap dengan `actor_id`, `status_sebelum`, `status_sesudah`, `persentase_sebelum/sesudah`, `catatan`, dan `created_at`.

#### D. `remunerasi_cutoff_periode` (Kunci Tutup Buku Bulanan)
Menyimpan status tutup buku per `(periode_tahun, periode_bulan)`: `cutoff_at`, `status` (`TERBUKA` | `DITUTUP`), `closed_by`, `closed_at`, serta snapshot ringkasan total pegawai & total bobot saat *cut-off* agar angka remunerasi yang sudah dibayarkan tidak dapat berubah secara retroaktif.

---

## 6. Rancangan Alur Sistem, State Machine & Logika Bisnis

### 6.1 Diagram Alur Proses (State Machine)

```mermaid
flowchart TD
    A["Pegawai Input Pengajuan / Simpan Draf (DRAFT)"] -->|"Klik Ajukan"| B["Validasi Kelengkapan Dokumen Dasar, Bukti Output & Anti-Duplikat"]
    B -->|"Tidak Lengkap / Nomor Surat Pernah Ditolak"| A
    B -->|"Valid"| C["Filter Otomatis Tahap 1-3 (Tupoksi, Perjadin, Reward Lain)"]
    C -->|"Sesuai Tupoksi (Jenis 1) atau Perjadin/Reward Lain (Jenis 2)"| D["Status: LOG_HARIAN (Bobot 0,00% - Non-Remuneratif)"]
    C -->|"Lolos Filter -> JENIS_3 (Remuneratif)"| E{"Cek Routing Unit & Piket"}
    E -->|"Unit Sendiri (bukan piket) atau Approver 1 = Approver 2"| F["PENDING_ATASAN (Persetujuan 1 Tahap)"]
    E -->|"Lintas Unit atau Piket Ketarunaan (Auto-lock LVL_4 1,00%)"| G["PENDING_UNIT_TUJUAN (Approver 1: Kepala Unit / Pusbangkar)"]
    G -->|"Setujui Tahap 1"| F
    G -->|"Kembalikan + Catatan"| H["RETURNED (Tenggat: MIN(+1 Hari Kerja, Cut-Off))"]
    G -->|"Tolak (jika revisi gagal)"| J["REJECTED (Bobot 0,00% - Terkunci Permanen)"]
    F -->|"Setujui Akhir + % Capaian"| I["APPROVED (Masuk Akumulasi Remunerasi Bulan Berjalan)"]
    F -->|"Kembalikan + Catatan"| H
    F -->|"Tolak (jika revisi gagal)"| J
    H -->|"Pegawai Unggah Revisi Sebelum Tenggat"| K{"Kembali ke Antrean Pengembali"}
    K -->|"Dari Approver 1"| G
    K -->|"Dari Approver 2"| F
    H -->|"Melewati 1 Hari Kerja atau Cut-Off"| J
```

### 6.2 Aturan Kunci Logika Bisnis (Service Layer)

1. **Perhitungan 1 Hari Kerja (`WorkingDayService`):**
   - Dimulai dari `returned_at` (misal Jumat 14:00) → melompati Sabtu, Minggu, dan seluruh tanggal di tabel `holidays` → jatuh pada Senin 14:00 (atau akhir hari kerja sesuai jam standar yang disepakati, misal Senin 23:59 atau +24 jam hari kerja).
   - Dibandingkan dengan `tanggal_cutoff_bulanan`: diambil yang lebih cepat (`MIN(returned_at + 1 Hari Kerja, cutoff_bulanan)`).
2. **Pencegahan Pengajuan Ulang Nomor Surat yang Ditolak:**
   - Saat pegawai klik **Ajukan**, sistem memeriksa `tugas_tambahan_remunerasi` untuk `(user_id, nomor_surat_norm)` dengan status `REJECTED` (lintas bulan/tahun). Jika ditemukan, pengajuan langsung diblokir dengan pesan singkat: *"Dokumen dengan nomor surat ini sudah ditolak dan tidak dapat diajukan kembali."*
   - Untuk kategori `REGULER`, kombinasi `(user_id, nomor_surat_norm)` yang masih aktif (`PENDING_*`, `RETURNED`, `APPROVED`) juga dicegah agar 1 dokumen tidak diklaim ganda melebihi batas `1,50%`.
   - Untuk kategori `PIKET_*`, validasi duplikat memakai kombinasi `(user_id, kategori_penugasan, tanggal_pelaksanaan)` agar jadwal piket di tanggal berbeda dalam 1 Surat Perintah Piket bulanan tetap bisa diajukan *(menunggu konfirmasi Poin 6 pada Bagian 4)*.
3. **Auto-Lock Piket Ketarunaan:**
   - Jika `kategori_penugasan` termasuk `PIKET_PEMBINA`, `PIKET_PERWIRA_DINAS`, atau `PIKET_PERWIRA_JAGA`, backend otomatis menetapkan:
     - `unit_tujuan_id` = ID unit kerja yang bertanda `is_unit_ketarunaan = 1` (*Pusat Pengembangan Karakter*, `id = 10`).
     - `kode_level_bobot` = kode level bertanda `is_default_piket = 1` (`LVL_4` = `1,00%`), mengabaikan manipulasi input dari peramban.
4. **Kalkulasi & Penguncian Remunerasi Bulanan:**
   - Per item: `bobot_final = MIN(max_bobot_item, ROUND(bobot_maksimal_snapshot * (persentase_capaian / 100), 2))`.
   - Total per pegawai per bulan: `SUM(bobot_final)` untuk `klasifikasi = 'JENIS_3' AND status_approval = 'APPROVED' AND periode_tahun = Y AND periode_bulan = M` (dibatasi plafon bulanan jika disepakati pada Poin 3 Bagian 4).
   - Saat Tim Kepegawaian/Admin menekan **Tutup Buku (Cut-Off) Periode**, seluruh tiket `RETURNED` yang masih menggantung otomatis menjadi `REJECTED (AUTO_CUTOFF_EXPIRED)`, dan seluruh tiket pada periode tersebut dikunci (`is_locked = 1`).

---

## 7. Rancangan Modul, Struktur Kode & UI/UX (Standar ECC)

Seluruh kode baru wajib mengikuti arsitektur SOLID, KISS, DRY, keamanan CSRF/XSS/IDOR (`AGENTS.md §2–§3 & §7`), serta baseline UI/UX ECC 1.5 (8-point grid, bento card, ikon minimalis, bahasa non-teknis singkat & jelas).

### 7.1 Struktur Kelas (Clean Architecture)
- **Libraries / Service & Policy (`app/Libraries/Remunerasi/`):**
  - `TugasTambahanRemunerasiPolicy.php` — sentralisasi hak akses (pengaju, approver 1, approver 2, monitoring kepegawaian/pimpinan, tutup buku).
  - `WorkingDayCalculator.php` — kalkulasi tenggat `+1 Hari Kerja` berbasis tabel `holidays` & akhir pekan.
  - `TugasTambahanRemunerasiService.php` — filter 6 tahap, routing 1/2 tahap, transisi state machine atomik dalam transaksi database, *lazy auto-expire*, dan kalkulasi rekap bulanan.
- **Models (`app/Models/`):**
  - `RefBobotTugasTambahanModel.php`
  - `TugasTambahanRemunerasiModel.php`
  - `TugasTambahanApprovalLogModel.php`
  - `RemunerasiCutoffPeriodeModel.php`
- **Controllers:**
  - `app/Controllers/User/TugasTambahanRemunerasiController.php` — halaman pengajuan pegawai, draf, unggah revisi, dan antrean persetujuan (Approver 1 & Approver 2).
  - `app/Controllers/Kepegawaian/RekapRemunerasiTambahanController.php` — dasbor monitoring, rekap bulanan seluruh pegawai, tutup buku (*cut-off*), dan ekspor Excel/PDF.
  - Pembaruan kecil di `app/Controllers/Admin/MasterDataController.php` (kelola `kepala_unit_id` pada Unit Kerja & master skala bobot) dan `app/Controllers/Admin/SettingsController.php` (pengaturan cut-off & SLA).
- **CLI Command (`app/Commands/ExpireTugasTambahanRevisi.php`):**
  - `php spark remunerasi:expire-tugas-tambahan` untuk Cron Job cPanel.

### 7.2 Rute Eksplisit (`app/Config/Routes.php`)
Seluruh rute berada di dalam grup `['filter' => ['auth', 'employee_only']]` (terisolasi dari akun taruna & alumni):
- `GET tugas-tambahan-remunerasi` — Daftar pengajuan saya & ringkasan bobot bulan berjalan.
- `POST tugas-tambahan-remunerasi/simpan` — Simpan draf atau ajukan baru (dengan filter otomatis 6 tahap).
- `POST tugas-tambahan-remunerasi/revisi/(:num)` — Unggah perbaikan bukti sebelum tenggat `deadline_revisi`.
- `POST tugas-tambahan-remunerasi/hapus/(:num)` — Hapus tiket yang masih berstatus `DRAFT`.
- `GET tugas-tambahan-remunerasi/persetujuan` — Antrean persetujuan untuk Kepala Unit Tujuan (Tahap 1) & Atasan Langsung (Tahap 2).
- `POST tugas-tambahan-remunerasi/persetujuan/setujui/(:num)` — Setujui (dengan input `% Capaian Progress` 0–100%).
- `POST tugas-tambahan-remunerasi/persetujuan/kembalikan/(:num)` — Kembalikan untuk revisi (catatan wajib diisi).
- `POST tugas-tambahan-remunerasi/persetujuan/tolak/(:num)` — Tolak permanen (jika revisi tidak valid).
- `GET kepegawaian/remunerasi-tambahan` *(khusus `admin,kepegawaian,direktur,wadir,kabag_aak,kabag_kuk`)* — Rekapitulasi akumulasi bobot per pegawai per bulan.
- `POST kepegawaian/remunerasi-tambahan/cutoff` *(khusus `admin,kepegawaian`)* — Tutup buku bulanan.
- `GET kepegawaian/remunerasi-tambahan/export-excel` & `export-pdf` — Ekspor resmi untuk pembayaran remunerasi BLU & arsip audit.

### 7.3 Pengalaman Pengguna (UI/UX Baseline ECC 1.5)
- **Form Pengajuan Interaktif (Pegawai):**
  - Saat pegawai menjawab 3 pertanyaan filter (*Di luar tupoksi?*, *Pakai perjalanan dinas?*, *Sudah mendapat reward lain?*), tampilkan **pratinjau status kelayakan secara langsung** (Jenis 1 / Jenis 2 / Jenis 3) agar pegawai langsung paham sebelum klik *Ajukan*.
  - Saat memilih salah satu kategori **Piket Ketarunaan**, dropdown Unit Tujuan otomatis terpilih ke *Pusat Pengembangan Karakter* dan Level Bobot otomatis terkunci di **Level 4 (1,00%)**.
  - Pada tiket berstatus **Perlu Revisi**, tampilkan banner ringkas berisi catatan pemeriksa dan **batas waktu perbaikan (`deadline_revisi`)**.
- **Antrean Persetujuan (Approver 1 & Approver 2):**
  - Dibagi menjadi 2 tab ringkas: **Verifikasi Unit Tujuan (Tahap 1)** dan **Persetujuan Staf Saya (Tahap 2)**, dengan tombol pratinjau dokumen dasar & bukti output, input `% Capaian` (default 100%, dukungan preset cepat 50% / 75% / 100%), serta 3 aksi tegas: *Setujui*, *Kembalikan*, atau *Tolak* (muncul khusus pada berkas hasil revisi).
  - Mengacu `AGENTS.md §4.L`: daftar persetujuan hanya menampilkan **nama pejabat pemeriksa** tanpa stempel tanggal/jam persetujuan.
- **Rekap & Cut-Off (Kepegawaian / Pimpinan):**
  - Tabel ringkas per pegawai (NIP, Nama, Unit Kerja, Jumlah Dokumen Disetujui, Rincian Level, Total Tambahan Remunerasi `%`) dengan filter Bulan/Tahun/Unit Kerja, tombol *Tutup Buku Periode*, dan ekspor Excel/PDF.

---

## 8. Peta Jalan Pengembangan Bertahap (Phased Roadmap)

Agar pengerjaan terukur, aman diuji per tahap, dan mudah di-*deploy* ke cPanel:

| Fase | Ruang Lingkup Pekerjaan | Luaran Utama |
| :--- | :--- | :--- |
| **Fase 0 — Konfirmasi Kebijakan & Persiapan Data** | Konfirmasi 7 poin pada Bagian 4 bersama Katim Umum; verifikasi daftar resmi Kepala Unit pada 25 unit kerja; pastikan data `holidays` tahun 2026–2027 lengkap. | Berita acara / kesepakatan singkat 7 poin & daftar pemetaan 25 Kepala Unit. |
| **Fase 1 — Migrasi Database & Master Data** *(SELESAI)* | Migrasi `2026-12-02-204000_CreateTugasTambahanRemunerasiTables.php`, SQL cPanel `sql_cpanel_parts/16_tugas_tambahan_remunerasi_blu.sql`, 4 Model baru + update `UnitKerja` & `LogTugasTambahan`, UI Kepala Unit pada Master Unit Kerja, dan Kartu 7 Pengaturan Tugas Tambahan Remunerasi BLU. | Skema DB terpasang di lokal (6 level bobot + 24 Kepala Unit terpetakan otomatis) & SQL cPanel siap impor. |
| **Fase 2 — Mesin Aturan Bisnis (Service & Policy)** *(SELESAI)* | `WorkingDayCalculator.php`, `TugasTambahanRemunerasiPolicy.php`, `TugasTambahanRemunerasiService.php`, dan registrasi di `app/Config/Services.php` (filter 6 tahap, auto-lock piket, routing 1/2 tahap + edge case, anti-duplikat & blokir rejected lintas bulan, SLA +1 hari kerja berbasis `holidays`, *lazy auto-expire*, rekap bulanan, tutup buku, `deleteDraft`, dan `getApprovalQueue`). | Logika bisnis terpusat, bebas duplikasi, siap dipakai controller Fase 3–5. |
| **Fase 3 — Modul Pengajuan & Revisi Pegawai** *(SELESAI)* | `TugasTambahanRemunerasiController.php`, rute `/tugas-tambahan-remunerasi/*`, view `user/tugas_tambahan_remunerasi/index.php` (KPI bulanan, pratinjau filter 6 tahap & routing otomatis, auto-lock piket, form 1 hari/multi-hari, modal revisi SLA & rincian log harian tertaut), integrasi dropdown tautan ST pada `/log-kegiatan`, dan menu sidebar (tampil saat aktif atau bagi Admin). | Pegawai dapat membuat draf, mengajukan, memantau status, menautkan log harian multi-hari, dan merevisi dalam 1 hari kerja. |
| **Fase 4 — Modul Persetujuan Berjenjang (Approver 1 & 2)** *(SELESAI)* | Endpoint `/tugas-tambahan-remunerasi/persetujuan` (`setujui`, `kembalikan`, `tolak`), view `persetujuan.php` (2 tab Tahap 1 & Tahap Akhir, pratinjau live bobot final dengan preset 50/75/100%, penyesuaian level bobot non-piket, modal kembalikan wajib catatan + SLA, modal tolak permanen, serta rincian catatan harian tertaut), dan tombol pintas ber-badge pada halaman Pengajuan Saya. | Alur 1 tahap (internal unit) & 2 tahap (lintas unit & piket) berjalan penuh dengan notifikasi berantai. |
| **Fase 5 — Rekap Remunerasi BLU, Cut-Off & Ekspor** *(SELESAI)* | `RekapRemunerasiTambahanController.php`, rute `/kepegawaian/remunerasi-tambahan` (`cutoff`, `export-excel`, `export-pdf`), view `kepegawaian/remunerasi_tambahan.php`, template PDF `remunerasi_tambahan_pdf.php`, dan submenu **Remunerasi Tugas Tambahan** di sidebar Kepegawaian. | Laporan resmi akumulasi bobot per pegawai (Excel 2 sheet & PDF A4 Landscape) serta kunci tutup buku bulanan. |
| **Fase 6 — Cron Job cPanel & Audit Siap Rilis** *(SELESAI)* | Perintah CLI `app/Commands/ExpireTugasTambahanRevisi.php` (`php spark remunerasi:expire-tugas-tambahan`) terverifikasi berjalan mulus, dipadukan dengan *lazy auto-expire* di Service dan jejak audit penuh. | Fitur lengkap siap diuji, dipasang Cron Job di cPanel, dan diaktifkan melalui saklar **Pengaturan Sistem**. |
| **Fase 6B — Integrasi Model 1A, Lintas Bulan & Polish `/log-kegiatan`** *(SELESAI)* | Integrasi Model 1A pada `/penilaian-kinerja` (RHK maks `100%` + bonus bobot Tugas Tambahan Remunerasi Disetujui), sinkronisasi Dashboard & Rekap Kepegawaian, pengaturan `remun_tt_effective_ym` (aman bagi data historis), penentuan periode lintas bulan berdasarkan `tanggal_selesai`, perbaikan bug `DRAFT` pada `/log-kegiatan`, audit UI/UX `/log-kegiatan`, serta pop-up **Panduan & Aturan** di `/log-kegiatan`. | Perhitungan akhir bulan seragam di seluruh modul tanpa *double counting*, dan pengalaman pengisian harian jauh lebih rapi & jelas. |

---

## 9. Daftar Uji Fungsional Utama (Saat Implementasi Selesai)

1. **Filter Otomatis Jenis 1 & Jenis 2:** Pengajuan bertanda "Sesuai Tupoksi" → otomatis `JENIS_1` (0%, tidak masuk antrean persetujuan remunerasi); bertanda "Perjalanan Dinas" atau "Sudah Dapat Reward Lain" → otomatis `JENIS_2` (0%).
2. **Routing 1 Tahap (Internal Unit):** Pegawai mengajukan tugas reguler di unit kerjanya sendiri → langsung masuk ke antrean Atasan Langsung (`PENDING_ATASAN`).
3. **Routing 2 Tahap (Lintas Unit & Piket):** Pegawai mengajukan Piket Pembina / Perwira Dinas / Perwira Jaga → otomatis terkunci ke *Pusat Pengembangan Karakter* & `LVL_4` (`1,00%`) → masuk Kepala Pusbangkar (`PENDING_UNIT_TUJUAN`) → setelah disetujui baru lanjut ke Atasan Langsung (`PENDING_ATASAN`).
4. **Edge Case Approver Ganda:** Pegawai yang memang bertugas di *Pusat Pengembangan Karakter* mengajukan piket → sistem mendeteksi Approver 1 = Approver 2 sehingga cukup 1 kali persetujuan.
5. **Siklus Revisi & SLA 1 Hari Kerja:** Berkas dikembalikan hari Jumat → tenggat otomatis jatuh hari Senin (melewati Sabtu, Minggu, dan tanggal merah di `holidays`); revisi sebelum tenggat kembali ke pemeriksa yang mengembalikan; melewati tenggat otomatis berubah `REJECTED`, terkunci, bobot `0,00%`.
6. **Blokir Pengajuan Ulang:** Nomor surat dari tiket berstatus `REJECTED` dicoba diajukan ulang pada bulan berjalan maupun bulan berikutnya → sistem memblokir otomatis.
7. **Kalkulasi & Cut-Off Bulanan:** Verifikasi simulasi persis seperti SRS (Jenis 1: 0%, Jenis 2: 0%, Piket 100%: 1,00%, Piket 100%: 1,00%, Ketua Panitia Lvl 6 100%: 1,50%, Ditolak SLA: 0% → Total = **3,50%**; uji juga progress parsial 50% pada Lvl 6 → **0,75%**).

---

## 10. Daftar Tugas Optimasi & Penyempurnaan Lanjutan (Urutan Prioritas)

Daftar berikut disusun berdasarkan tingkat dampak operasional bagi pegawai, pejabat penilai, dan kesiapan audit Itjen/BPK. Dikerjakan bertahap sesuai urutan prioritas.

### Prioritas 1 — Pengingat Tenggat Revisi & Badge Antrean Persetujuan (Dashboard + Sidebar) *(SELESAI)*
- [x] **Kartu/Banner Peringatan Revisi di Dashboard Pegawai** *(rujukan SRS Bagian 3B)*: Tampilkan peringatan mencolok di halaman Dashboard ketika pegawai memiliki berkas berstatus **Perlu Revisi (`RETURNED`)**, lengkap dengan judul kegiatan, sisa batas waktu (SLA 1 hari kerja), dan tombol pintas untuk langsung unggah perbaikan.
- [x] **Penanda Antrean (*Badge Counter*) untuk Pejabat Penilai**: Tampilkan angka jumlah antrean yang menunggu pemeriksaan pada menu/tombol **Tugas Tambahan Remunerasi** (dan di Dashboard atasan/Kepala Unit) agar berkas staf tidak terlewat sebelum batas tutup buku bulanan.

### Prioritas 2 — Riwayat Pengajuan/Persetujuan, Filter & Pencarian (`/tugas-tambahan-remunerasi` & `/persetujuan`) *(SELESAI)*
- [x] **Tab "Riwayat Persetujuan" di `/tugas-tambahan-remunerasi/persetujuan`**: Tambahkan tab ke-3 bagi Kepala Unit / Kepala Pusbangkar / Atasan Langsung untuk melihat kembali seluruh pengajuan staf yang pernah ia setujui, kembalikan, atau tolak (filter Bulan/Tahun/Semua Bulan, status hasil, bobot final, tombol Detail linimasa tanpa stempel jam persetujuan sesuai `AGENTS.md §4.L`).
- [x] **Riwayat Pengajuan Setahun & Filter Status di `/tugas-tambahan-remunerasi`**: Tambahkan opsi **"Semua Bulan (Setahun)"** dan filter status (`Semua`, `Disetujui`, `Diproses`, `Perlu Revisi`, `Ditolak`, `Draf`, `Log Harian`) agar pegawai mudah menelusuri seluruh riwayat pengajuannya.
- [x] **Filter Kategori & Pencarian Nama Staf di `/persetujuan`**: Tambahkan filter cepat (`Semua`, `Piket Ketarunaan`, `Tugas Reguler`) serta kotak pencarian nama pegawai / judul kegiatan di halaman persetujuan (sangat membantu Kepala Pusbangkar yang memeriksa banyak jadwal piket setiap bulan).
- [x] **Ringkasan Hitungan Cepat per Kategori**: Tampilkan ringkasan jumlah antrean piket vs reguler pada tab Tahap 1 dan Tahap 2 agar pejabat pemeriksa mudah memprioritaskan verifikasi.

### Prioritas 3 — Rincian `Rata-rata RHK` & `Tambahan Remunerasi` pada PDF & Excel Monitoring Penilaian Kinerja *(SELESAI)*
- [x] **Pembaruan Cetak PDF (`app/Views/kepegawaian/rekap_kinerja_pdf.php`)**: Pada periode yang memakai skema Model 1A, tampilkan kolom terpisah `Rata-rata RHK (%)` dan `Tambahan Remunerasi (+%)` di samping `Nilai Akhir (%)` agar perhitungan transparan saat diaudit Itjen/BPK.
- [x] **Pembaruan Ekspor Excel Monitoring Kinerja (`DashboardKepegawaian::exportExcel()`)**: Tambahkan rincian `Rata-rata RHK` dan `Tambahan Remunerasi (+%)` pada sheet rekap dan sheet rincian pegawai untuk periode Model 1A (periode historis lama tetap mempertahankan format aslinya).

### Prioritas 4 — Pop-up "Panduan & Aturan" di Modul Tugas Tambahan Remunerasi & Persetujuan *(SELESAI)*
- [x] **Pop-up Panduan di `/tugas-tambahan-remunerasi`**: Tombol **Panduan & Aturan** di pojok kanan atas halaman pengajuan pegawai berisi bahasa sederhana mengenai kegiatan apa saja yang berhak mendapat tambahan remunerasi, skala peran 6 level, aturan kegiatan lintas bulan/persiapan hari-H, dan batas waktu perbaikan 1 hari kerja.
- [x] **Pop-up Panduan di `/tugas-tambahan-remunerasi/persetujuan`**: Panduan ringkas khusus pejabat penilai mengenai perbedaan verifikasi Tahap 1 (Unit Tujuan/Pusbangkar) vs Tahap 2 (Atasan Langsung), penyesuaian level & `% Capaian`, pengembalian revisi, serta ketentuan penolakan permanen.

### Prioritas 5 — Kelola Master Skala Bobot (`ref_bobot_tugas_tambahan`) di Master Data Admin *(SELESAI)*
- [x] **Halaman / Panel Kelola Master Skala Bobot**: Tambahkan antarmuka pengelolaan 6 level skala bobot (nama level, kategori peran, contoh penugasan, bobot maksimal, penanda default piket, status aktif) di menu **Master Data Admin** agar pembaruan SK Direktur di masa mendatang tidak memerlukan perubahan manual di basis data.

### Prioritas 6 — Pengingat Otomatis H-2 Cut-Off di Cron Job *(SELESAI)*
- [x] **Notifikasi Pengingat H-2 Tutup Buku**: Perluas perintah CLI `php spark remunerasi:expire-tugas-tambahan` agar mengirimkan notifikasi pengingat 2 hari sebelum batas tutup buku bulanan kepada Kepala Unit Tujuan dan Atasan Langsung yang masih memiliki antrean belum diperiksa (dengan proteksi anti-duplikat agar hanya terkirim 1 kali per periode).

### Checklist Operasional Saat *Go-Live* di cPanel
- [ ] Impor skrip [16_tugas_tambahan_remunerasi_blu.sql](file:///c:/laragon/www/SimonikPKTJ/sql_cpanel_parts/16_tugas_tambahan_remunerasi_blu.sql) pada basis data produksi melalui phpMyAdmin cPanel.
- [ ] Verifikasi pemetaan **Kepala Unit** (25 unit kerja) dan penanda **Unit Piket Ketarunaan** (*Pusat Pengembangan Karakter*) pada menu **Master Data → Unit Kerja**.
- [ ] Atur **Tanggal Cut-Off Bulanan**, **Mulai Berlaku Periode** (`remun_tt_effective_ym`), dan aktifkan saklar **Tugas Tambahan Remunerasi BLU (ON)** pada menu **Pengaturan Sistem**.
- [ ] Jadwalkan Cron Job di cPanel: `php spark remunerasi:expire-tugas-tambahan` setiap 15–30 menit.

---

## 11. Penyesuaian Revisi SK Direktur (`KP-PKTJ 467 Tahun 2026` — `SK_Direktur_PKTJ_Tugas_Tambahan_Remunerasi_2026_rev.docx`)

### 11.1 Ringkasan Perubahan Isi SK (Draf Awal vs SK Revisi `KP-PKTJ 467 Tahun 2026`)

| No | Bagian / Pasal | Isi SK Awal (`SK_Direktur_..._2026.docx`) | Isi SK Revisi (`..._2026_rev.docx`) | Dampak Kebijakan |
| :-: | :--- | :--- | :--- | :--- |
| **1** | **Nomor & Tanggal SK** *(Batang Tubuh & Lampiran)* | `NOMOR : KP-PKTJ [___] TAHUN 2026`, ditetapkan `[___] November 2026`. | `NOMOR : KP-PKTJ 467 TAHUN 2026`, ditetapkan di Tegal tanggal `28 Oktober 2026`. | Nomor dan tanggal penetapan SK resmi telah terkunci. |
| **2** | **Pasal 2 angka 2 & angka 3** *(Klasifikasi Jenis 2 & Jenis 3)* | **Jenis 2** mencantumkan *"honorarium pembinaan/piket/jaga"*; **Jenis 3** mencantumkan *"—termasuk pelaksanaan tugas piket Pembina, Perwira Dinas, dan Perwira Jaga—"*. | Frasa khusus piket Pembina/Perwira Dinas/Perwira Jaga **dihapus** di Jenis 2 maupun Jenis 3; definisi Jenis 3 digeneralisasi untuk seluruh penugasan murni di luar tupoksi tanpa reward lain / perjadin. | Tidak ada lagi penyebutan perlakuan khusus piket ketarunaan pada klasifikasi tugas tambahan. |
| **3** | **Pasal 3 ayat (2) huruf b** *(Mekanisme Persetujuan Lintas Unit)* | *"Bagi penugasan pada unit kerja lain—termasuk pelaksanaan piket Pembina, Perwira Dinas, dan Perwira Jaga—persetujuan pertama wajib diberikan oleh Kepala Pusat Pembangunan Karakter..."* | *"Bagi penugasan pada unit kerja lain persetujuan pertama wajib diberikan oleh Kepala Unit Kerja tujuan sebagai validasi capaian output, dan dilanjutkan dengan persetujuan akhir oleh pejabat penilai/atasan langsung..."* | Persetujuan lintas unit berlaku seragam ke **Kepala Unit Kerja tujuan** masing-masing (tanpa penguncian khusus ke Kepala Pusbangkar). *(Catatan: Pasal 3 ayat (1) huruf d Tahap 4 tetap menyebut contoh dasar penugasan: Surat Tugas/Surat Perintah Piket/Undangan/Disposisi).* |
| **4** | **Pasal 4 ayat (1)** *(Tabel Skala Bobot — Level 4 / 1,00%)* | Contoh penugasan Level 4 (*Tanggung Jawab Menengah*): *"PIC (Person in Charge), koordinator kecil, atau piket Pembina, Perwira Dinas, dan Perwira Jaga"*. | Contoh penugasan Level 4 (*Tanggung Jawab Menengah*): *"PIC (Person in Charge), koordinator kecil."* | Tugas piket tidak lagi dikunci atau dicontohkan secara eksklusif pada Level 4 (`1,00%`). |
| **5** | **Pasal 5 ayat (2)** *(Bukti Output Fisik Digital)* | Mencantumkan *"laporan pembinaan/laporan jaga/buku mutasi piket yang ditandatangani (untuk Pembina, Perwira Dinas, dan Perwira Jaga),"*. | Frasa khusus bukti piket tersebut **dihapus**; bukti output diseragamkan menjadi daftar hadir, laporan pelaksanaan tugas, bahan paparan, dokumentasi kegiatan, dokumen hasil kerja, atau output digital relevan lainnya. | Daftar contoh bukti output menjadi bersifat umum tanpa lampiran khusus buku mutasi/jaga piket. |

### 11.2 Implikasi Teknis terhadap Modul ECC yang Sudah Dibangun

1. **Penghapusan Special-Casing & Auto-Lock Piket Ketarunaan:**
   - Pada implementasi Fase 1–6 sebelumnya, terdapat logika khusus untuk `PIKET_PEMBINA`, `PIKET_PERWIRA_DINAS`, dan `PIKET_PERWIRA_JAGA` (auto-lock unit tujuan ke *Pusat Pengembangan Karakter*, auto-lock skala bobot ke `LVL_4` = `1,00%`, serta validasi anti-duplikat khusus per tanggal piket).
   - Mengikuti SK Revisi `KP-PKTJ 467 Tahun 2026`, seluruh pengajuan disederhanakan menjadi mekanisme umum berbasis **Unit Kerja Tujuan** (Dalam Unit Sendiri = 1 Tahap ke Atasan Langsung; Lintas Unit = 2 Tahap ke Kepala Unit Kerja Tujuan lalu Atasan Langsung) dan pemilihan **Level 1 s.d. Level 6** sesuai peran pada dokumen dasar penugasan (`Surat Tugas / Surat Perintah Piket / Undangan / Disposisi`).
2. **Pembaruan Master Skala Bobot & Flag UI:**
   - Teks `contoh_penugasan` pada `LVL_4` di `ref_bobot_tugas_tambahan` diperbarui menjadi `"PIC (Person in Charge), koordinator kecil."`, serta flag `is_default_piket` dan `is_unit_ketarunaan` dinonaktifkan dari alur form & Master Data Admin.
3. **Referensi Resmi SK pada Panduan & Laporan:**
   - Mencantumkan identitas resmi **Keputusan Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026 tanggal 28 Oktober 2026** pada pop-up Panduan & Aturan (`/tugas-tambahan-remunerasi`, `/tugas-tambahan-remunerasi/persetujuan`, `/log-kegiatan`) dan dokumen cetak PDF/Excel Rekap Remunerasi.

### 11.3 Daftar Tugas Implementasi Fase 7 *(SELESAI)*

- [x] **Tugas 7.1 — Pembaruan Data Master & Skrip SQL (`16_tugas_tambahan_remunerasi_blu.sql`, `19_revisi_sk_467_tugas_tambahan.sql`, & Migrasi `AlignSkRev467TugasTambahan`):**
  - Perbarui `contoh_penugasan` pada `LVL_4` menjadi `'PIC (Person in Charge), koordinator kecil.'` dan set `is_default_piket = 0` (baik pada SQL cPanel maupun migrasi pembaruan lokal yang sudah dijalankan via `php spark migrate`).
  - Pertahankan kompatibilitas kolom database eksisting agar skema yang sudah termigrasi tetap aman, namun standarkan pengajuan baru ke kategori `'REGULER'`.
- [x] **Tugas 7.2 — Penyederhanaan Logika Service & Model (`TugasTambahanRemunerasiService.php`):**
  - Nonaktifkan *auto-lock* kategori Piket Ketarunaan pada `resolveApprovalRouting()`, `saveOrSubmit()`, dan `approve()` sehingga seluruh pengajuan memilih Unit Kerja Tujuan dan Level Bobot (Level 1–6) secara normal.
  - Standarkan validasi anti-duplikat berdasarkan `(user_id, nomor_surat_norm)` per dokumen penugasan.
- [x] **Tugas 7.3 — Penyederhanaan Form Pengajuan & Halaman Persetujuan (`app/Views/user/tugas_tambahan_remunerasi/index.php` & `persetujuan.php`):**
  - Hapus dropdown/pilihan khusus *Piket Pembina / Perwira Dinas / Perwira Jaga* serta skrip *auto-lock* Unit Pusbangkar & Level 4 pada formulir pengajuan pegawai.
  - Hapus filter kategori *Piket Ketarunaan vs Tugas Reguler* dan badge khusus piket pada halaman `/tugas-tambahan-remunerasi` dan `/tugas-tambahan-remunerasi/persetujuan`.
  - Perbarui teks modal **Panduan & Aturan** agar mengacu resmi pada **SK Direktur Nomor KP-PKTJ 467 Tahun 2026** tanpa klausul khusus piket ketarunaan.
- [x] **Tugas 7.4 — Pembaruan UI Master Data Admin (`app/Views/admin/master/unit_kerja.php`, `bobot_tugas_tambahan.php`, `MasterDataController.php`):**
  - Hapus/sembunyikan opsi toggle *"Unit Piket Ketarunaan"* pada Master Unit Kerja dan toggle *"Default Piket Ketarunaan"* pada Master Skala Bobot agar selaras dengan SK revisi.
- [x] **Tugas 7.5 — Pembaruan Referensi Nomor SK pada Laporan PDF, Excel, Pengaturan & Log Kegiatan (`remunerasi_tambahan_pdf.php`, `RekapRemunerasiTambahanController.php`, `app/Views/admin/settings/index.php`, `app/Views/user/log_kegiatan/index.php`):**
  - Cantumkan rujukan resmi **Keputusan Direktur PKTJ Nomor KP-PKTJ 467 Tahun 2026** pada kop/catatan laporan, pengaturan, dan panduan.

### 11.4 Keputusan Review Pengguna

- **Keputusan Terkunci (03 Desember 2026):** Ikuti isi SK Revisi `KP-PKTJ 467 Tahun 2026` sepenuhnya — penghapusan perlakuan khusus *Piket Pembina, Perwira Dinas, dan Perwira Jaga* diterapkan penuh di formulir, persetujuan, master data, dan layanan backend. Jika sudah mengimpor `16_tugas_tambahan_remunerasi_blu.sql` di cPanel, jalankan juga skrip idempoten [19_revisi_sk_467_tugas_tambahan.sql](file:///c:/laragon/www/SimonikPKTJ/sql_cpanel_parts/19_revisi_sk_467_tugas_tambahan.sql).
