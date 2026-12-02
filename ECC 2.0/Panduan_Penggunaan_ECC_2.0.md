# Panduan Penggunaan (Manual) Evidence Command Center (ECC) 2.0

| Atribut | Keterangan |
| :--- | :--- |
| **Nama Aplikasi** | Evidence Command Center (ECC) 2.0 — Ketarunaan, Karier, Alumni & Data Dosen |
| **Institusi** | Politeknik Keselamatan Transportasi Jalan (PKTJ) Tegal |
| **Versi Panduan** | 2.0 (Berdasarkan kondisi aktual aplikasi berjalan) |
| **Tanggal Penyusunan** | 2 Desember 2026 |
| **Sasaran Pengguna** | Pimpinan, Staf Pengelola, Validator, Dosen, Taruna, Alumni, dan Mitra Pengguna Lulusan |

---

## Daftar Isi

1. [Pengenalan ECC 2.0 & Prinsip Kerja Utama](#bab-1--pengenalan-ecc-20--prinsip-kerja-utama)
2. [Akses Masuk, Navigasi, Peran Pengguna & Keamanan Akun](#bab-2--akses-masuk-navigasi-peran-pengguna--keamanan-akun)
3. [Dashboard Ringkasan](#bab-3--dashboard-ringkasan)
4. [Database Taruna & Nilai Akademik (KHS & Transkrip)](#bab-4--database-taruna--nilai-akademik-khs--transkrip)
5. [Rekam Jejak Taruna](#bab-5--rekam-jejak-taruna)
6. [Prestasi Taruna](#bab-6--prestasi-taruna)
7. [Pelanggaran Taruna](#bab-7--pelanggaran-taruna)
8. [Beasiswa Taruna](#bab-8--beasiswa-taruna)
9. [Lowongan Pekerjaan](#bab-9--lowongan-pekerjaan)
10. [Alumni](#bab-10--alumni)
11. [Tracer Study & Survei Pengguna Lulusan](#bab-11--tracer-study--survei-pengguna-lulusan)
12. [Magang Luar Negeri](#bab-12--magang-luar-negeri)
13. [Data Dosen](#bab-13--data-dosen)
14. [Tata Kelola: Validasi Data, Laporan & Pengaturan](#bab-14--tata-kelola-validasi-data-laporan--pengaturan)
15. [Panduan Cepat Menurut Peran & Pemecahan Masalah (FAQ)](#bab-15--panduan-cepat-menurut-peran--pemecahan-masalah-faq)

---

## Bab 1 — Pengenalan ECC 2.0 & Prinsip Kerja Utama

**Evidence Command Center (ECC) 2.0** adalah ruang kerja terpadu PKTJ Tegal untuk mengelola siklus data ketarunaan, nilai akademik, karier, alumni, tracer study, magang luar negeri, hingga profil eksekutif dosen berbasis bukti dan validasi berjenjang. ECC 2.0 berjalan berdampingan dengan **ECC 1.0 (Modul Kinerja Pegawai)** dalam satu akun masuk.

### 1.1 Prinsip Kerja Utama ECC 2.0

1. **Satu Identitas Tunggal (Nomor Taruna)**
   Seluruh catatan pendidikan, nilai mata kuliah, capaian, prestasi, pelanggaran, beasiswa, magang luar negeri, hingga profil alumni terhubung melalui **Nomor Taruna** unik. Data taruna tidak dihapus meskipun statusnya berubah menjadi Cuti Akademik, Skorsing, Mengundurkan Diri, Drop Out, atau Lulus.
2. **Alur Validasi Berjenjang**
   Setiap data strategis mengikuti tahapan status yang jelas agar laporan resmi pimpinan hanya menghitung data yang telah disahkan:

```mermaid
flowchart LR
    A["Draf (Belum Dikirim)"] --> B["Diajukan (Menunggu Pemeriksaan)"]
    B --> C{"Pemeriksaan Validator"}
    C -->|Disetujui| D["Tervalidasi (Masuk Rekap Resmi)"]
    C -->|Dikembalikan| E["Perlu Perbaikan (Wajib Catatan)"]
    E -->|Diperbarui & Kirim Ulang| B
```

   - **Draf:** Baru disimpan sementara; belum masuk antrean pemeriksaan maupun rekap resmi.
   - **Diajukan:** Sudah dikirim untuk diperiksa oleh validator/pejabat berwenang.
   - **Perlu Perbaikan / Dikembalikan:** Validator menemukan kekurangan dan wajib menuliskan catatan agar pemohon/staf memperbaikinya.
   - **Tervalidasi:** Data sah dan langsung dihitung dalam Dashboard Ringkasan serta Laporan resmi.
   - Perubahan substansial pada data yang sudah **Tervalidasi** (misalnya ubah peserta/dokumen prestasi) akan mengembalikan status ke **Draf** agar diperiksa ulang secara tertib.
3. **Standar Dokumen Bukti Berbasis Tautan Cloud (Google Drive)**
   Seluruh lampiran bukti pada modul **Rekam Jejak**, **Prestasi**, **Pelanggaran**, **Beasiswa**, dan **Lowongan Pekerjaan** menggunakan tautan resmi (`http://` atau `https://`, misalnya Google Drive dengan akses *Siapa saja yang memiliki tautan dapat melihat*).
   - Keuntungan: Cepat diakses dari komputer maupun ponsel dan tidak membebani kapasitas unggah.
   - Berkas lama yang pernah diunggah sebelumnya tetap dapat dilihat atau diunduh oleh pihak berwenang.
4. **Perlindungan Privasi & Kerahasiaan Data**
   - **NIK penuh dan kontak keluarga/wali** disamarkan bagi peran yang tidak berwenang.
   - **Catatan Pelanggaran & Pembinaan** tersembunyi bagi pihak di luar kewenangan pembinaan/pimpinan.
   - **Data ekonomi dan dokumen Beasiswa Tidak Mampu** serta **bukti konfirmasi internal Lowongan** terkunci bagi pengguna umum/taruna lain.
   - **Data Dosen** diblokir penuh bagi akun Taruna dan Alumni.
5. **Tampilan Riwayat Validasi yang Rapi & Akuntabel**
   Pada tampilan antarmuka pengguna, tab riwayat proses dan validasi menampilkan **nama pejabat/pelaku, jenis tindakan, status, dan catatan** (tanpa menampilkan stempel tanggal dan jam validasi pada layar antarmuka, sementara pencatatan penuh tetap tersimpan rapi di arsip sistem internal).

---

## Bab 2 — Akses Masuk, Navigasi, Peran Pengguna & Keamanan Akun

### 2.1 Cara Masuk ke ECC 2.0

1. Buka halaman masuk aplikasi (`/login`).
2. Masukkan **Nama Pengguna** dan **Kata Sandi** Anda:
   - **Pegawai / Staf / Pimpinan / Dosen:** Gunakan akun ECC masing-masing. Setelah masuk ke Modul Kinerja, klik menu **ECC 2.0 / Ketarunaan** pada sidebar untuk berpindah ke ruang kerja ECC 2.0.
   - **Taruna:** Gunakan **Nomor Taruna** sebagai Nama Pengguna. Sistem otomatis mengarahkan langsung ke **Profil Taruna Saya**.
   - **Alumni:** Gunakan **Nomor Taruna** sebagai Nama Pengguna. Sistem otomatis mengarahkan langsung ke **Profil Alumni Saya**.
3. Akun **Taruna** dan **Alumni** terisolasi penuh di portal ECC 2.0 dan tidak dapat membuka halaman Modul Kinerja pegawai (ECC 1.0).
4. Untuk pegawai/pimpinan yang ingin kembali ke Modul Kinerja, klik menu **Modul Kinerja** di bagian paling bawah sidebar ECC 2.0.

### 2.2 Peta Navigasi Sidebar ECC 2.0

Sidebar ECC 2.0 dikelompokkan menjadi 4 bagian utama (menu yang tampil menyesuaikan hak akses akun):

| Kelompok Sidebar | Menu | Alamat Halaman |
| :--- | :--- | :--- |
| **ECC 2.0 • DASHBOARD** | Ringkasan | `/ketarunaan/dashboard` |
| **DATA KETARUNAAN** | Database Taruna *(Taruna: Profil Taruna Saya)* | `/ketarunaan/taruna` |
| | Rekam Jejak Taruna *(Taruna: Rekam Jejak Saya)* | `/ketarunaan/rekam-jejak` |
| | Prestasi | `/ketarunaan/prestasi` |
| | Pelanggaran | `/ketarunaan/pelanggaran` |
| | Beasiswa | `/ketarunaan/beasiswa` |
| **KARIER & ALUMNI** | Lowongan Pekerjaan | `/ketarunaan/lowongan` |
| | Alumni | `/ketarunaan/alumni` |
| | Tracer Study | `/ketarunaan/tracer-study` |
| | Magang Luar Negeri | `/ketarunaan/magang-luar-negeri` |
| **TATA KELOLA** | Data Dosen *(Dosen biasa: Profil Dosen Saya)* | `/ketarunaan/data-dosen` |
| | Validasi Data | `/ketarunaan/validasi` |
| | Laporan | `/ketarunaan/laporan` |
| | Pengaturan | `/ketarunaan/pengaturan` |

> Pada layar ponsel atau tablet, tekan tombol garis tiga di pojok kiri atas untuk membuka dan menutup menu sidebar.

### 2.3 Matriks Hak Akses Menurut Peran

| Peran Pengguna | Ringkasan & Laporan | Database Taruna & Rekam Jejak | Prestasi | Pelanggaran | Beasiswa | Lowongan | Alumni & Tracer Study | Magang LN | Data Dosen | Validasi & Pengaturan |
| :--- | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: | :---: |
| **Admin** | Penuh | Kelola + Validasi | Kelola + Validasi | Kelola + Putuskan | Kelola + Verif + SK | Kelola + Validasi | Kelola + Validasi | Kelola + Latih | Kelola + Catatan | Penuh |
| **Direktur** | Penuh | Lihat + Validasi | Lihat + Validasi | Lihat + Putuskan | Lihat + Verif + SK | Kelola + Validasi | Kelola + Validasi | Monitor | Kelola + Catatan | Validasi + Pengaturan |
| **Wadir / Kabag KUK** | Penuh | Lihat | Lihat | Lihat *(Wadir)* | Lihat *(Wadir)* | Lihat | Lihat | Monitor | Lihat + Catatan | Lihat |
| **Kabag / Kabag AAK** | Penuh | Kelola *(AAK)* + Validasi | Kelola *(AAK)* + Validasi | Lihat + Putuskan | Kelola *(AAK)* + Verif + SK | Kelola + Validasi | Kelola + Validasi | Kelola *(AAK)* | Kelola + Catatan | Validasi + Pengaturan |
| **Ketarunaan (Staf)** | Penuh | Kelola | Kelola | Kelola | Kelola + Verif | Kelola | Kelola | Kelola + Latih | Lihat Direktori | Antrean + Referensi |
| **Validator Ketarunaan** | Penuh | Kelola + Validasi | Kelola + Validasi | Kelola + Putuskan | Kelola + Verif + SK | Kelola + Validasi | Kelola + Validasi | Kelola + Latih | Lihat Direktori | Validasi + Pengaturan |
| **Pusbangkar** | Penuh | Kelola + Validasi | Kelola + Validasi | Kelola + Putuskan | Lihat | Kelola + Validasi | Kelola Alumni | Kelola + Latih | Lihat Direktori | Validasi |
| **Karir & Alumni** | Penuh | Lihat | Lihat | — | — | Kelola | Kelola Alumni & Tracer | Kelola + Latih | — | Antrean |
| **Kerjasama** | Lowongan | Lihat | Lihat | — | — | Kelola | Tracer (Lihat & Mitra) | Kelola + Latih | — | — |
| **Kepegawaian** | Penuh | Lihat | Lihat | — | — | Lihat | Lihat | — | Kelola + Lihat Catatan | Antrean + Kelola Akun |
| **Dosen (Non-Direktori)** | — | — | — | — | — | — | — | — | Profil Sendiri | — |
| **Taruna (Mandiri)** | — | Profil & Rekam Jejak Sendiri | Ajukan Milik Sendiri | — | Klaim & SK Sendiri | Lihat Terbuka | — | Daftar & Pantau Sendiri | — | — |
| **Alumni (Mandiri)** | — | — | Lihat | — | — | Lihat Terbuka | Profil & Isi Tracer Sendiri | — | — | — |

### 2.4 Mengubah Kata Sandi & Keluar

- **Pegawai / Staf / Pimpinan / Dosen:** Buka menu **Profil** (`/profile`) pada pojok kanan atas header.
- **Taruna & Alumni:** Buka menu **Ubah Kata Sandi** (`/ketarunaan/keamanan-akun`) melalui menu profil pojok kanan atas:
  1. Masukkan **Kata Sandi Saat Ini**.
  2. Masukkan **Kata Sandi Baru** (minimal 6 karakter) dan ulangi pada **Konfirmasi Kata Sandi**.
  3. Klik **Simpan Kata Sandi**. Gunakan ikon mata di kanan kotak isian bila ingin melihat karakter yang diketik.
- Untuk mengakhiri sesi dengan aman, selalu klik **Keluar** pada menu profil di pojok kanan atas.

---

## Bab 3 — Dashboard Ringkasan

**Alamat halaman:** `/ketarunaan/dashboard` *(khusus staf dan pimpinan; akun taruna/alumni diarahkan ke portal pribadi)*

Dashboard Ringkasan menyajikan potret kondisi ketarunaan dan alumni PKTJ secara cepat berdasarkan data yang telah **Tervalidasi**.

### 3.1 Mengatur Filter Dashboard
1. Pilih **Tanggal Acuan** untuk melihat posisi status pendidikan taruna yang berlaku pada tanggal tersebut (default: hari ini).
2. Pilih **Program Studi** (`RSTJ`, `TRO`, `TO`, atau *Semua Prodi*) dan/atau **Angkatan**.
3. Angka pada seluruh kartu ringkasan otomatis menyesuaikan filter tanpa memuat ulang halaman.

### 3.2 Membaca Kartu Indikator Utama
- **6 Kartu Status Pendidikan Taruna:**
  - *Dalam Pendidikan:* **Aktif**, **Skorsing**, **Cuti Akademik**.
  - *Berhenti Pendidikan:* **Mengundurkan Diri**, **Drop Out** *(bukan lulusan)*.
  - *Lulusan:* **Lulus** *(tervalidasi, disajikan terpisah)*.
- **Indikator Lintas Modul:** Menampilkan jumlah **Prestasi Tervalidasi**, **Pelanggaran Terbukti**, **Penerima Beasiswa Resmi**, **Lowongan Terbuka** (tervalidasi, terbit, dan belum lewat tenggat), serta **Antrean Validasi** yang menunggu pemeriksaan.
- **Penelusuran Sumber:** Klik kartu status atau tombol pintasan cepat untuk langsung membuka daftar rincian pada modul terkait sesuai filter yang sedang aktif.

---

## Bab 4 — Database Taruna & Nilai Akademik (KHS & Transkrip)

**Alamat halaman:** `/ketarunaan/taruna`

Modul ini menjadi sumber utama identitas taruna PKTJ lintas status, termasuk profil 6 tab dan transkrip nilai mata kuliah.

### 4.1 Mencari, Menyaring, dan Mengurutkan Direktori Taruna
1. Klik salah satu dari **6 kartu status** di bagian atas untuk menyaring cepat berdasarkan status pendidikan; klik kembali kartu yang sama untuk melepas filter.
2. Gunakan kotak pencarian (**Nomor Taruna** atau **Nama**), filter **Prodi**, **Angkatan**, dan **Status**, lalu klik **Terapkan** (klik tombol panah putar untuk **Reset Filter**).
3. Klik judul kolom pada tabel desktop (**Nomor Taruna**, **Nama Taruna**, **Prodi**, **Angkatan**, **Tingkat / Sem**, **IPK / SKS**, **Jalur & Formasi**, **Status Pendidikan**) untuk mengurutkan data naik atau turun lintas halaman.
   - Kolom **IPK / SKS** menampilkan nilai IPK kumulatif berbobot SKS, total SKS lulus, serta penanda singkat bila terdapat nilai **D** atau **E**.
4. Klik baris taruna mana saja untuk membuka halaman **Profil Taruna**.

### 4.2 Menambah Taruna Baru & Impor Massal
- **Tambah Satuan (Staf Pengelola):**
  1. Klik tombol **Tambah Taruna**.
  2. Lengkapi **Nomor Taruna** (unik, tanpa spasi), **NIK** (opsional, tepat 16 digit), **Nama Lengkap**, **Jenis Kelamin**, **Tempat & Tanggal Lahir**, **Program Studi**, **Angkatan**, **Status Awal** (`Aktif` / `Cuti Akademik`), **Tingkat**, dan **Kelas**.
  3. Klik **Simpan Taruna**.
- **Impor Massal Excel/CSV (`/ketarunaan/taruna/impor`):**
  1. Klik **Impor Data**, lalu klik **Unduh Templat** untuk memperoleh format kolom baku.
  2. Isi data taruna pada templat, unggah kembali, lalu klik pratinjau untuk memeriksa baris valid vs baris bermasalah/duplikat sebelum menekan proses simpan.

### 4.3 Mengelola Profil Taruna (6 Tab)
**Alamat halaman:** `/ketarunaan/taruna/profil/{nomorTaruna}`

Pada kartu identitas atas tampil foto resmi, nama lengkap, Nomor Taruna, Prodi, Angkatan, **IPK & total SKS lulus**, dan badge status pendidikan terkini. Di bawahnya tersedia **6 tab**:

1. **Tab Identitas Utama**
   - Memuat Nomor Taruna (terkunci), NIK (tersamar bagi non-berwenang), Nama Lengkap, Nama Panggilan, Jenis Kelamin, Agama, Tempat/Tanggal Lahir, serta **Foto Taruna** (JPG/PNG, kompresi otomatis maks. 250 KB).
   - **Aturan Layanan Mandiri Taruna:** Taruna dapat memperbarui data pribadi miliknya sendiri dan mengunggah foto baru. Foto baru yang diunggah taruna berstatus **Menunggu Validasi** sampai disetujui atau dikembalikan oleh petugas pada profil tersebut atau menu **Validasi Data**.
2. **Tab Data Pendidikan**
   - Memuat Program Studi, Angkatan, Tahun Masuk, Tingkat, Kelas (otomatis tersaring sesuai Prodi & Tingkat), Semester Aktif, Jalur Penerimaan, dan Asal Formasi. Khusus diubah oleh pengelola ketarunaan (mode baca saja bagi taruna).
3. **Tab Nilai Akademik (KHS & Transkrip Mata Kuliah)**
   - Menampilkan **4 Kartu Ringkasan**:
     - **IPK Kumulatif** beserta predikat (*Dengan Pujian*, *Sangat Memuaskan*, *Memuaskan*, *Cukup*, atau *Perlu Pembinaan*).
     - **IP Semester Terakhir**, periode akademik, serta **Peringkat di Kelas** (contoh: *Peringkat #2 dari 28 di kelas*).
     - **Total SKS Lulus / SKS Tempuh**, jumlah mata kuliah, dan jumlah semester.
     - **Rekomendasi Akademik Beasiswa** beserta distribusi huruf mutu (`A`, `AB`, `B`, `BC`, `C`, `D`, `E`).
   - **Tabel Riwayat Indeks Prestasi Semester (KHS):** Menampilkan tren Semester, Periode Akademik, Jumlah MK, SKS Lulus/Tempuh, Total Mutu, IPS, IPK Kumulatif, Peringkat Kelas, dan Catatan Kelulusan (*Lulus Semua* / jumlah *Nilai D* / *Nilai E*). Seluruh kolom dapat diurutkan.
   - **Tabel Rincian Nilai Mata Kuliah:** Dilengkapi filter **Semester**, pencarian **Kode / Nama Mata Kuliah**, nilai komponen (*Tugas, Praktek, UTS, UAS*), **Nilai Akhir**, **Huruf**, dan **Mutu**.
   - Klik **Cetak Transkrip** untuk mencetak ringkasan nilai akademik.
   - **Skala Konversi Resmi PKTJ** yang digunakan sistem:

     | Huruf Mutu | Rentang Nilai Akhir | Bobot IP | Keterangan |
     | :---: | :---: | :---: | :--- |
     | **A** | 86,0 – 100 | 4,00 | Sangat Baik |
     | **AB** | 76,0 – 85,9 | 3,50 | Lebih dari Baik |
     | **B** | 66,0 – 75,9 | 3,00 | Baik |
     | **BC** | 61,0 – 65,9 | 2,50 | Cukup Baik |
     | **C** | 51,0 – 60,9 | 2,00 | Cukup |
     | **D** | 45,0 – 50,9 | 1,00 | Kurang (Lulus) |
     | **E** | 0,0 – 44,9 | 0,00 | Tidak Lulus |

4. **Tab Kontak dan Keluarga**
   - Berisi Nomor HP, Alamat Email, Alamat Domisili, Alamat Asal, serta Nama, Hubungan, dan Nomor HP Orang Tua/Wali. Terlindungi khusus petugas berwenang atau taruna pemilik akun.
5. **Tab Riwayat Status**
   - Menampilkan seluruh riwayat perubahan status pendidikan beserta nomor SK, masa berlaku, dan status validasi. Draf status dapat diajukan atau dihapus sebelum divalidasi.
6. **Tab Riwayat Pendidikan**
   - Mencatat perpindahan tingkat, semester, dan kelas per Tahun Akademik. Klik **Catat Perubahan Pendidikan** (pengelola) untuk menambah catatan periode, atau **Unduh Riwayat** untuk mencetak.

### 4.4 Mengubah Status Pendidikan Taruna
**Alamat halaman:** `/ketarunaan/taruna/ubah-status/{nomorTaruna}`

1. Dari Direktori Taruna atau Profil Taruna, klik **Ubah Status**.
2. Pilih **Status Tujuan** (`Aktif`, `Skorsing`, `Cuti Akademik`, `Mengundurkan Diri`, `Drop Out`, atau `Lulus`).
3. Isi **Tanggal Mulai Berlaku**, **Rencana Kembali / Akhir Berlaku** (untuk Cuti Akademik dan Skorsing), **Alasan Perubahan**, **Nomor & Tanggal Keputusan**, serta dokumen/tautan SK pendukung.
4. Pilih **Simpan Draf** atau langsung **Ajukan Validasi**. Status pendidikan resmi taruna baru berubah setelah disahkan oleh validator pada menu **Validasi Data**.
   > **Catatan Penting:** Melewati tanggal rencana kembali Cuti Akademik atau Skorsing **tidak otomatis** mengaktifkan taruna; pengelola tetap harus mengajukan pengaktifan kembali untuk divalidasi.

---

## Bab 5 — Rekam Jejak Taruna

**Alamat halaman:** `/ketarunaan/rekam-jejak`

Modul ini menghimpun seluruh perjalanan taruna dari lintas modul (status pendidikan, nilai akademik, capaian, prestasi, beasiswa, dan pembinaan bagi peran berwenang) dalam satu tampilan kronologis tanpa menggandakan data.

### 5.1 Direktori & Ekspor Rekam Jejak
1. Cari taruna berdasarkan Nomor Taruna/Nama, atau saring menurut **Prodi**, **Angkatan**, **Status**, dan **Periode**.
2. Klik **Ekspor CSV** untuk mengunduh rekap sesuai filter yang sedang dipasang.
3. Klik baris taruna untuk membuka **Detail Rekam Jejak** (`/ketarunaan/rekam-jejak/detail/{nomorTaruna}`).

### 5.2 Menggunakan 4 Tab Detail Rekam Jejak
1. **Tab Ringkasan:**
   - Menampilkan 4 kotak angka cepat (**Capaian Tervalidasi**, **Prestasi**, **Beasiswa**, **Status Pendidikan**).
   - Menampilkan **Kartu Ringkasan Nilai Akademik** berisi **IPK Kumulatif & Predikat**, **IP Semester Terakhir**, **Total SKS Lulus**, dan **Status Akademik Beasiswa** dilengkapi tombol **Buka Transkrip Lengkap** menuju Tab Nilai Akademik Profil Taruna.
   - Menampilkan tabel **Ringkasan Perjalanan** (riwayat status tervalidasi) dan daftar capaian terbaru.
2. **Tab Kronologi:**
   - Lini masa terpadu lintas modul yang dapat disaring menurut **Kategori**, **Periode**, dan **Status Validasi**. Catatan pelanggaran hanya muncul bagi peran yang berwenang.
3. **Tab Daftar Capaian:**
   - Menampilkan seluruh kegiatan/capaian taruna dengan 4 kategori resmi: **Kompetensi / Sertifikasi**, **Organisasi**, **Pengembangan Diri**, dan **Akademik**.
4. **Tab Dokumen Bukti:**
   - Menghimpun seluruh tautan/dokumen bukti lintas modul (sertifikat capaian, piagam prestasi, SK beasiswa, berita acara disiplin) dengan perlindungan otomatis **Akses Terbatas** bagi peran yang tidak berwenang.

### 5.3 Menambah, Mengubah, dan Memvalidasi Capaian
1. Klik **Tambah Capaian** (`/ketarunaan/rekam-jejak/tambah-capaian`) — dapat dilakukan oleh pengelola maupun mandiri oleh Taruna untuk dirinya sendiri.
2. Isi judul kegiatan, kategori, tanggal kegiatan, penyelenggara, uraian, dan **tautan Google Drive / bukti dokumen** (`http://` atau `https://`).
3. Simpan sebagai **Draf** atau kirim sebagai **Diajukan**. Taruna dapat mengubah atau menghapus capaian miliknya selama status masih **Draf** atau **Perlu Perbaikan**.
4. Validator membuka rincian capaian (`/ketarunaan/rekam-jejak/capaian/{id}`) atau melalui menu **Validasi Data** untuk menyetujui (**Tervalidasi**) atau mengembalikan (**Perlu Perbaikan** dengan catatan wajib).

---

## Bab 6 — Prestasi Taruna

**Alamat halaman:** `/ketarunaan/prestasi`

Modul ini mengelola seluruh capaian lomba/penghargaan akademik dan non-akademik taruna, baik perorangan maupun beregu, serta menjadi rujukan langsung untuk klaim **Beasiswa Prestasi**.

### 6.1 Memahami Dua Satuan Rekap Prestasi
ECC 2.0 membedakan dua satuan secara tegas agar pelaporan tidak bias:
- **Jumlah Peristiwa Prestasi:** Dihitung per kegiatan/penghargaan tervalidasi (1 lomba tim beranggota 5 taruna = **1 prestasi**).
- **Jumlah Peserta Unik (Taruna Berprestasi):** Dihitung per Nomor Taruna unik yang berpartisipasi pada prestasi tervalidasi (1 lomba tim beranggota 5 taruna = **5 peserta**).

### 6.2 Alur Pencatatan Prestasi (3 Tahap)
Baik staf pengelola maupun **Taruna (secara mandiri)** dapat mencatat prestasi melalui tombol **Tambah Prestasi** (`/ketarunaan/prestasi/tambah`):

1. **Tahap 1 — Informasi Prestasi:**
   - Isi Nama Prestasi, Jenis (`Akademik` / `Non-Akademik`), Bidang, Tingkat (`Kampus`, `Kabupaten/Kota`, `Provinsi`, `Nasional`, `Internasional`), Peringkat/Juara, Penyelenggara, Lokasi, Tanggal Mulai–Selesai, dan **Jenis Keikutsertaan** (`Individu` atau `Tim`).
   - Untuk akun Taruna mandiri, jenis default adalah **Individu** (otomatis mendaftarkan dirinya sebagai peserta dan langsung diarahkan ke Tahap Dokumen Bukti).
2. **Tahap 2 — Kelola Peserta (`/ketarunaan/prestasi/peserta/{id}`):**
   - Tambahkan satu atau beberapa Nomor Taruna peserta beserta perannya (*Ketua* / *Anggota*). Sistem menolak pendaftaran peserta ganda pada peristiwa yang sama.
3. **Tahap 3 — Dokumen Bukti (`/ketarunaan/prestasi/dokumen/{id}`):**
   - Tempelkan **Tautan Bukti Utama / Sertifikat** (Google Drive `https://...`) dan hingga **5 tautan dokumentasi foto/kegiatan**.
   - Klik **Ajukan Validasi** agar masuk ke pemeriksaan validator.

### 6.3 Filter, Validasi, dan Privasi
- Pada daftar utama, Taruna dapat mengaktifkan tombol saring **Prestasi Saya** untuk melihat pengajuan miliknya.
- Pada halaman detail prestasi (`/ketarunaan/prestasi/detail/{id}`), tautan dokumen bukti dilindungi dari taruna lain yang bukan peserta.
- Validator memeriksa kesesuaian peserta, tanggal, dan piagam lalu memutuskan **Tervalidasi** atau **Perlu Perbaikan**.
- **Catatan Revisi:** Jika prestasi yang sudah **Tervalidasi** diubah informasinya, pesertanya, atau dokumennya oleh pengelola, status otomatis kembali ke **Draf** agar divalidasi ulang.
- Klik **Ekspor CSV** untuk mengunduh rekap prestasi atau buka detail lalu pilih **Unduh Ringkasan** untuk ringkasan PDF.

---

## Bab 7 — Pelanggaran Taruna

**Alamat halaman:** `/ketarunaan/pelanggaran` *(Akses terbatas — tersembunyi dari Taruna, Alumni, dan unit di luar kewenangan pembinaan/pimpinan)*

Modul ini dirancang dengan prinsip praduga tak bersalah dan pemisahan dimensi keputusan yang ketat.

### 7.1 Pemisahan 3 Status Utama Kasus
1. **Status Penetapan:** `Dugaan` → `Terbukti` / `Tidak Terbukti` / `Dibatalkan`.
   *Hanya kasus berstatus **Terbukti** dan **Tervalidasi** yang masuk ke rekap pelanggaran terbukti pada Dashboard dan Laporan.*
2. **Status Penyelesaian:** `Proses` → `Selesai` / `Banding`.
   *Pengajuan Banding tidak otomatis membatalkan penetapan sampai ada keputusan baru yang sah.*
3. **Status Validasi:** `Draf` → `Diajukan` → `Perlu Perbaikan` / `Tervalidasi`.

### 7.2 Alur Penanganan Kasus (Wizard 4 Tahap)
Klik **Catat Dugaan Pelanggaran** (`/ketarunaan/pelanggaran/tambah`), lalu ikuti 4 langkah:

```mermaid
flowchart LR
    S1["1. Pencatatan (Laporan Dugaan)"] --> S2["2. Pemeriksaan (Klarifikasi & Pihak Terkait)"]
    S2 --> S3["3. Penetapan & Tindak Lanjut (Sanksi & PIC)"]
    S3 --> S4["4. Dokumen Bukti (Tautan BAP & Lampiran)"]
    S4 --> S5["Detail Kasus & Validasi Pejabat"]
```

1. **Tahap 1 — Pencatatan (`/ketarunaan/pelanggaran/tambah`):** Pilih taruna terlapor, tanggal kejadian, kategori/tingkat pelanggaran, jenis pelanggaran, dan uraian awal. Kasus baru tersimpan sebagai **Dugaan**.
2. **Tahap 2 — Pemeriksaan (`/ketarunaan/pelanggaran/pemeriksaan/{id}`):** Catat hasil klarifikasi/pemeriksaan serta tambahkan **Pihak Terkait** (pelapor, saksi, pembina, atau taruna lain).
3. **Tahap 3 — Penetapan & Tindak Lanjut (`/ketarunaan/pelanggaran/penetapan/{id}`):** Khusus pejabat berwenang memutuskan hasil penetapan (`Dugaan` / `Terbukti` / `Tidak Terbukti` / `Dibatalkan`), status penyelesaian (`Proses` / `Selesai` / `Banding`), jenis sanksi, dan rencana pembinaan.
   > **Catatan:** Apabila sanksi berdampak pada perubahan status pendidikan (misalnya **Skorsing** atau **Drop Out**), lakukan perubahan status resmi secara terpisah melalui menu **Database Taruna → Ubah Status**.
4. **Tahap 4 — Dokumen Bukti (`/ketarunaan/pelanggaran/dokumen/{id}`):** Lampirkan tautan Google Drive Berita Acara Pemeriksaan (BAP) dan hingga **10 tautan dokumen bukti**.

### 7.3 Detail Kasus, Tindak Lanjut, Validasi & Ekspor
- Pada **Detail Kasus** (`/ketarunaan/pelanggaran/detail/{id}`), petugas dapat menambah catatan **Tindak Lanjut Pembinaan** berkala beserta tautan lampirannya.
- Pejabat penentu/validator memvalidasi kasus (**Setujui** atau **Kembalikan untuk Perbaikan** dengan catatan wajib). Kasus yang sudah **Diajukan** atau **Tervalidasi** tidak dapat dihapus.
- Gunakan 4 kartu metrik atas sebagai filter cepat, klik **Ekspor CSV** untuk rekap, atau **Unduh Ringkasan** pada detail kasus.

---

## Bab 8 — Beasiswa Taruna

**Alamat halaman:** `/ketarunaan/beasiswa`

Modul Beasiswa mengelola **4 jenis beasiswa resmi PKTJ** dengan alur terpisah antara seleksi/pengajuan, verifikasi kelayakan, dan penetapan SK, serta terintegrasi langsung dengan data **Nilai Akademik (KHS & Transkrip)**.

### 8.1 Navigasi 6 Tab Modul Beasiswa
- **Ringkasan (`/ketarunaan/beasiswa`):** Rekap 4 jenis beasiswa, kuota terisi vs tersedia, dan status pengajuan.
- **Program Beasiswa (`/ketarunaan/beasiswa/program`):** Daftar program dibuka/seleksi/berjalan/selesai beserta kuota, nominal, persyaratan, dan jadwal.
- **Seleksi Apresiasi (`/ketarunaan/beasiswa/apresiasi`):** *(Khusus staf/pimpinan)* Pemeringkatan IP Semester per kelas, impor nilai SIAKAD/CSV, dan pemeriksaan KHS kandidat.
- **Klaim Beasiswa / Klaim Saya (`/ketarunaan/beasiswa/klaim`):** Pengajuan jalur **Prestasi**, **Daerah 3TP**, dan **Tidak Mampu**.
- **Verifikasi (`/ketarunaan/beasiswa/verifikasi`):** *(Khusus staf/pimpinan)* Antrean pemeriksaan kelayakan dan berkas.
- **Penerima & SK / Riwayat & SK Saya (`/ketarunaan/beasiswa/penerima`):** Daftar kandidat siap SK, penetapan SK resmi, pembatalan, dan ekspor CSV.

### 8.2 Mengelola Program Beasiswa (Staf Pengelola)
1. Buka tab **Program Beasiswa**, lalu klik **Tambah Program** (atau klik program untuk mengubah).
2. Pilih salah satu dari **4 jenis resmi**: **Apresiasi**, **Prestasi**, **Daerah 3TP**, atau **Tidak Mampu**; isi nama program, sumber dana/pemberi, Tahun Akademik, jadwal mulai–selesai, kuota, nominal, persyaratan, dan status program (`Dibuka`, `Seleksi`, `Berjalan`, `Selesai`).
3. Khusus jenis **Apresiasi**, tentukan:
   - **Periode Nilai Semester** acuan.
   - **Jumlah Peringkat per Kelas** (standar: 5 besar per kelas).
   - **Aturan Pemecah Seri** jika terjadi IP semester sama pada batas peringkat ke-5:
     - *IPK Kumulatif Tertinggi* (otomatis memakai IPK berbobot SKS dari transkrip mata kuliah),
     - *SKS Lulus Tertinggi*,
     - *Jumlah Prestasi Tervalidasi*, atau
     - *Catatan Disiplin Terbaik*.

### 8.3 Seleksi Beasiswa Apresiasi & Impor Nilai SIAKAD
1. Buka tab **Seleksi Apresiasi** (`/ketarunaan/beasiswa/apresiasi`), lalu pilih **Program Apresiasi**, **Periode Nilai Semester**, dan **Kelas Penilaian** (contoh: `RSTJ Tk. 4 - Kelas A`).
2. **Memperbarui Data Nilai (2 Opsi):** Klik tombol **Impor Nilai (SIAKAD / CSV)**:
   - **Tab Ekspor SIAKAD (`.xls` / `.xlsx`):** Unggah berkas ekspor nilai mata kuliah dari SIAKAD PKTJ (seperti `QNilaimhs.xls`, maks. 10 MB). Sistem otomatis mengonversi nilai angka `0–100` ke huruf mutu & bobot resmi PKTJ (`A`–`E`), menyimpan seluruh rincian KHS, dan menyinkronkan rekap IP semester seluruh kelas.
   - **Tab Rekap IP (`.csv`):** Unduh contoh CSV (`nomor_taruna,ip_semester,sks_lulus`), unggah (maks. 2 MB), periksa pratinjau baris valid vs invalid, lalu klik **Simpan Baris Valid**.
3. **Menghitung Peringkat:**
   - Klik **Hitung Ulang Kelas Ini** untuk memperbarui peringkat satu kelas terpilih, atau
   - Klik **Hitung Semua Kelas** untuk memperbarui pemeringkatan seluruh kelas aktif pada periode tersebut dalam sekali klik.
4. **Memeriksa Kandidat & Rincian KHS:**
   - Tabel peringkat menampilkan **Peringkat**, **Nomor Taruna**, **Nama Taruna**, **Kelas**, **IP Semester** (beserta SKS semester & penanda nilai D/E), **IPK & SKS Total**, **Status Kandidat**, dan **Keterangan**.
   - Klik tombol **KHS** pada baris kandidat untuk membuka pop-up rincian seluruh mata kuliah, nilai akhir, huruf mutu, dan mutu pada semester penilaian tersebut.
5. **Penanganan Nilai Seri & Pengajuan:**
   - Apabila terjadi IP sama pada batas peringkat kuota dan **Aturan Pemecah Seri** masih *Belum Ditetapkan*, sistem otomatis menahan kelas tersebut (*Ditahan — Seri Peringkat Ke-5*). Klik **Tetapkan Aturan Pemecah Seri**, atur pemecah seri di Program, lalu hitung ulang.
   - Jika kelas sudah berstatus **Siap Diajukan**, klik **Ajukan Kandidat ke Verifikasi** untuk mengirim kandidat terpilih ke tab **Verifikasi**.

### 8.4 Mengajukan Klaim 3 Jalur (Prestasi, Daerah 3TP, Tidak Mampu)
Pengajuan dapat dilakukan oleh **Taruna secara mandiri** (ketika program berstatus *Dibuka*) atau **Staf Pengelola atas nama taruna**:
1. Buka tab **Klaim Beasiswa** dan klik **Ajukan Klaim** sesuai jalur:
   - **Beasiswa Prestasi:** Pilih taruna, pilih prestasi yang sudah **Tervalidasi** dari daftar otomatis (atau isi rincian), lalu tempelkan tautan Google Drive sertifikat dan dokumentasi kegiatan.
   - **Beasiswa Daerah 3TP:** Isi alamat domisili dan pilih Provinsi / Kabupaten / Kota (berbasis referensi wilayah Indonesia). Sistem otomatis memeriksa kecocokan dengan daftar acuan resmi **Wilayah 3TP** aktif. Lampirkan tautan dokumen domisili dan pendukung.
   - **Beasiswa Tidak Mampu:** Isi pekerjaan orang tua, penghasilan bulanan, jumlah tanggungan, uraian kondisi ekonomi, dan tautan dokumen pendukung ekonomi. Data ini terkunci secara otomatis bagi peran di luar kewenangan verifikasi/penetapan.
2. Pilih **Simpan Draf** atau **Ajukan Klaim**. Pengajuan berstatus **Draf** atau **Perlu Perbaikan** masih dapat diubah atau dihapus sebelum dikirim ulang.

### 8.5 Verifikasi Kelayakan & Penetapan SK (Terpisah)
```mermaid
flowchart LR
    A["Pengajuan / Kandidat Apresiasi"] --> B["Tahap 1: Verifikasi Kelayakan (/verifikasi)"]
    B -->|Perlu Perbaikan| A
    B -->|Tidak Memenuhi| X["Ditolak / Dibatalkan"]
    B -->|Memenuhi| C["Tahap 2: Penetapan SK (/detail)"]
    C -->|Input Nomor SK & Pejabat| D["Ditetapkan & Tervalidasi (Penerima Resmi)"]
    D -->|Bila Perlu Pembatalan Resmi| X
```

1. **Tahap 1 — Verifikasi Kelayakan (`/ketarunaan/beasiswa/verifikasi`):**
   - Antrean dapat disaring menurut status (*Belum Diperiksa*, *Memenuhi*, *Perlu Perbaikan*, *Tidak Memenuhi*), jenis, program, periode, serta diurutkan berdasarkan **IPK & Akademik**.
   - Klik **Periksa Kelayakan** untuk membuka detail. Pemeriksa dapat meninjau bukti jalur program sekaligus **Panel Pertimbangan Nilai & Transkrip Akademik** (badge kelayakan otomatis seperti *Sangat Direkomendasikan*, *Memenuhi Standar Akademik*, *Memenuhi dengan Catatan*, atau *Perlu Tinjauan — Ada Nilai E*, lengkap dengan tren IPS per semester dan rincian mata kuliah).
   - Centang daftar periksa (*Identitas*, *Kelayakan*, *Dokumen*), pilih hasil pemeriksaan, isi catatan (wajib bila *Perlu Perbaikan* atau *Tidak Memenuhi*), lalu klik **Simpan Hasil Verifikasi**.
   - *Catatan:* Hasil **Memenuhi** belum menetapkan penerima. Pengajuan masuk ke status **Siap Penetapan SK**.
2. **Tahap 2 — Penetapan Penerima SK (`/ketarunaan/beasiswa/detail/{id}`):**
   - Pejabat penetap membuka kandidat berstatus **Siap Penetapan SK**, meninjau kembali dokumen & **Panel Pertimbangan Akademik**, lalu mengisi **Nomor Keputusan (SK)**, **Tanggal Penetapan**, **Pejabat Penetap**, tautan berkas SK (opsional), dan catatan.
   - Klik **Tetapkan & Sahkan Penerima**. Sistem otomatis memeriksa sisa kuota program sebelum mengesahkan.
   - Bila di kemudian hari terdapat pembatalan resmi, pejabat penetap dapat menggunakan formulir **Batalkan Penetapan Beasiswa** dengan alasan tertulis agar penerima dikeluarkan dari hitungan resmi.
3. **Ekspor Rekap:** Pada tab **Penerima & SK**, klik **Ekspor CSV** (data ekonomi sensitif otomatis disamarkan bila pengunduh tidak memiliki hak akses ekonomi).

---

## Bab 9 — Lowongan Pekerjaan

**Alamat halaman:** `/ketarunaan/lowongan`

Modul ini menyediakan informasi lowongan kerja terverifikasi dari perusahaan mitra industri dengan pemisahan antara validasi, publikasi, dan pengendalian tenggat otomatis.

### 9.1 Navigasi 5 Tab (Staf / Pimpinan)
- **Daftar Lowongan (`/ketarunaan/lowongan`):** Kartu KPI filter cepat, daftar lowongan terbuka dan arsip, serta **Ekspor CSV**.
- **Perusahaan Mitra (`/ketarunaan/lowongan/perusahaan`):** Master data perusahaan, sektor usaha, alamat, website, PIC, dan kontak perusahaan.
- **Dokumen & Sumber (`/ketarunaan/lowongan/dokumen`):** *(Khusus staf internal)* Tautan surat/poster/bukti konfirmasi sumber lowongan.
- **Verifikasi (`/ketarunaan/lowongan/verifikasi`):** Pemeriksaan kelengkapan dan keabsahan per lowongan.
- **Riwayat & Tenggat (`/ketarunaan/lowongan/riwayat`):** Pelacakan perubahan status, publikasi, dan alasan penutupan.

### 9.2 Alur Kerja Pengelola & Validator
1. **Daftarkan Perusahaan Mitra** pada tab **Perusahaan Mitra** (nama, sektor, alamat, website, PIC, kontak). Memverifikasi kontak perusahaan tidak otomatis memvalidasi semua lowongannya.
2. **Tambah Lowongan** (`/ketarunaan/lowongan/tambah`): Pilih perusahaan mitra, isi posisi, lokasi kerja, jenis kerja, prodi sasaran, persyaratan, **Tenggat Lamaran**, dan **Kanal Lamaran Eksternal** (tautan portal rekrutmen atau alamat email resmi perusahaan).
3. **Lampirkan Dokumen Sumber** pada tab **Dokumen & Sumber** (tautan Google Drive surat/poster/konfirmasi).
4. **Verifikasi Lowongan** oleh validator pada tab **Verifikasi** (`Tervalidasi` atau `Perlu Perbaikan`).
5. **Publikasi & Penutupan:** Setelah **Tervalidasi**, pengelola menekan tombol **Terbitkan** agar tampil pada papan lowongan terbuka. Lowongan yang melewati **Tenggat Lamaran** otomatis berhenti tampil sebagai lowongan terbuka; pengelola juga dapat menutup lebih awal disertai alasan resmi melalui tombol **Tutup Lowongan**.

### 9.3 Panduan bagi Taruna & Alumni
- Taruna dan Alumni hanya melihat lowongan yang **Tervalidasi**, berstatus **Terbit**, belum ditutup, dan belum melewati tenggat.
- Klik kartu/baris lowongan untuk membaca persyaratan lengkap, lalu klik tombol kanal lamaran resmi untuk melamar langsung melalui situs atau email perusahaan mitra.

---

## Bab 10 — Alumni

**Alamat halaman:** `/ketarunaan/alumni` *(Tertutup bagi Taruna aktif)*

Profil dasar Alumni **hanya terbentuk dari taruna yang berstatus Lulus Tervalidasi**. Taruna berstatus Mengundurkan Diri atau Drop Out tidak pernah membentuk profil alumni.

### 10.1 Navigasi 3 Tab (Staf / Pimpinan)
1. **Direktori Alumni (`/ketarunaan/alumni`):**
   - Menampilkan kartu ringkasan dan daftar seluruh lulusan tervalidasi (filter Prodi, Tahun Lulus, Pencarian, dan **Ekspor CSV**).
   - Klik baris alumni untuk membuka **Detail Profil Alumni** (`/ketarunaan/alumni/detail/{nomorTaruna}`).
2. **Validasi Kelulusan (`/ketarunaan/alumni/kelulusan`):**
   - **Pengajuan Satuan maupun Massal (*Batch Atur Kelulusan*):** Pengelola dapat menyaring daftar taruna aktif (berdasarkan Prodi, Angkatan, Tingkat), mencentang banyak taruna sekaligus, lalu mengajukan kelulusan dengan **1 Nomor & Tanggal SK Kelulusan** secara serentak.
   - **Validasi Satuan maupun Massal:** Validator memeriksa antrean pengajuan kelulusan dan menyetujui secara satuan atau massal (*Validasi Batch*). Begitu disahkan, status taruna berubah menjadi **Lulus** dan profil alumni otomatis terbentuk.
3. **Koreksi Kelulusan (`/ketarunaan/alumni/koreksi`):**
   - Menangani koreksi terkendali atas data kelulusan yang sudah sah dengan 2 pilihan:
     - **Ralat SK (`ralat_sk`):** Memperbaiki nomor/tanggal SK kelulusan tanpa mencabut status alumni.
     - **Pembatalan Kelulusan (`batal_lulus`):** Mengembalikan status taruna bila terjadi kekeliruan penetapan kelulusan (memerlukan keputusan validator dan seluruh jejak riwayat tetap terjaga).

### 10.2 Pembaruan Kontak & Pekerjaan (Staf & Alumni Mandiri)
- Pada halaman **Detail Profil Alumni**, pengelola maupun **Alumni pemilik akun** dapat memperbarui nomor HP, alamat email, domisili, serta informasi pekerjaan/instansi terkini. Setiap pembaruan mencatat sumber konfirmasi dan pelaku pencatatan.

---

## Bab 11 — Tracer Study & Survei Pengguna Lulusan

**Alamat halaman:** `/ketarunaan/tracer-study` *(Internal)* • `/tracer/{token}` atau `/{slug}` *(Tautan Publik Tanpa Login)*

Modul ini mengelola survei penelusuran lulusan (**Target Alumni**) dan survei kepuasan atasan langsung (**Target Mitra Pengguna Lulusan**) dari penyusunan instrumen hingga analitik lintas periode.

### 11.1 Navigasi 4 Tab Pengelola & Pimpinan
1. **Ringkasan & Hasil (`/ketarunaan/tracer-study`):**
   - Memilih periode aktif/lampau, menyaring menurut Prodi dan Tahun Lulus, membaca capaian tingkat respons (*response rate*), ringkasan jawaban per pertanyaan, **perbandingan lintas periode**, dan mengunduh **Ekspor CSV**.
2. **Periode & Kontrol (`/ketarunaan/tracer-study/periode`):**
   - Klik **Buat Periode** untuk menyiapkan pembukaan survei baru: tentukan kode periode, nama periode, **Target Responden** (`Alumni` atau `Mitra Pengguna Lulusan`), sasaran tahun lulus & prodi, jadwal mulai–selesai, **tautan singkat publik** (misalnya `/tracerstudy2026`), serta sumber pertanyaan (dari Bundel Pertanyaan atau salin dari periode sebelumnya).
   - **Susun Pertanyaan Periode:** Sebelum periode dibuka, klik **Kelola Pertanyaan** untuk menambah/mengubah/menghapus butir pertanyaan atau menyimpan susunannya menjadi **Bundel Pertanyaan** baru.
   - **Kontrol Status Periode:** Pegawai berwenang mengendalikan status periode antara **Draf**, **Dibuka**, dan **Ditutup**. Tautan publik hanya dapat diisi ketika periode berstatus **Dibuka**. Tersedia pula tombol **Bagikan Tautan** dan **Reset Token Publik** bila diperlukan.
3. **Bundel Pertanyaan (`/ketarunaan/tracer-study/bundel`):**
   - Pustaka instrumen kuesioner yang dapat dipakai ulang antar-tahun (*reusable*). Pengelola dapat membuat bundel baru, mengelola butir pertanyaan di dalamnya, atau menekan **Duplikat** untuk membuat variasi tahun berikutnya.
4. **Progres & Responden (`/ketarunaan/tracer-study/responden`):**
   - Memantau daftar alumni yang sudah/belum mengisi maupun respons dari mitra pengguna lulusan.
   - Klik detail respons (`/ketarunaan/tracer-study/respons/{id}`) untuk memeriksa jawaban serta menekan **Setujui** atau **Tolak** (bila diperlukan verifikasi responden). Pengelola juga dapat membantu mengisikan survei melalui formulir internal (`/ketarunaan/tracer-study/isi/{periodeId}`).

### 11.2 Pengisian Survei oleh Alumni & Mitra Pengguna Lulusan
- **Alumni via Portal Masuk:** Masuk ke ECC 2.0 → klik menu **Tracer Study** → pilih periode yang sedang dibuka → isi seluruh pertanyaan → klik **Kirim Jawaban**.
- **Alumni via Tautan Publik (Tanpa Login, mis. `/tracerstudy2026`):**
  1. Buka tautan yang dibagikan panitia.
  2. Lakukan verifikasi identitas menggunakan **Nomor Taruna** dan **Tanggal Lahir** (apabila alumni belum terdaftar di data awal dan opsi pendaftaran dibuka, alumni dapat mengisi form pendaftaran singkat terlebih dahulu).
  3. Lengkapi kuesioner hingga selesai dan klik **Kirim**.
- **Mitra / Atasan Pengguna Lulusan via Tautan Publik (Tanpa Login):**
  1. Buka tautan survei pengguna lulusan yang dibagikan Tim Kerjasama / Karir Alumni.
  2. Isi identitas penilai/instansi serta pilih/tulis lulusan PKTJ yang dinilai, lengkapi seluruh aspek penilaian, lalu kirim.
  3. Apabila membawahi lebih dari 1 lulusan PKTJ, identitas instansi otomatis terisi kembali sehingga atasan dapat langsung menilai lulusan berikutnya tanpa mengetik ulang profil perusahaan.

---

## Bab 12 — Magang Luar Negeri

**Alamat halaman:** `/ketarunaan/magang-luar-negeri`

Modul ini mengelola seluruh rangkaian peminatan, seleksi, hingga pembinaan bahasa bagi taruna yang berminat mengikuti program magang luar negeri (misalnya Jepang dan negara mitra lainnya).

### 12.1 Navigasi 4 Tab Modul Magang Luar Negeri
1. **Ringkasan & Program *(Taruna: Program Dibuka)* (`/ketarunaan/magang-luar-negeri`):**
   - Menampilkan ringkasan peminat per negara tujuan, daftar program magang, kuota, jadwal pendaftaran, serta syarat bahasa.
   - Pengelola dapat klik **Buat Program** dan mengatur status pendaftaran program (`Draf`, `Dibuka`, `Ditutup`).
2. **Peminat & Bahasa *(Taruna: Pengajuan Saya)* (`/ketarunaan/magang-luar-negeri/peminat`):**
   - **Taruna Mandiri:** Memilih program yang sedang **Dibuka**, mengisi bahasa yang dikuasai, tingkat kemampuan awal (`Belum Bisa`, `Dasar`, `Menengah`, `Mahir`), sertifikat/skor bahasa awal (bila ada), serta motivasi, lalu mengirim pendaftaran.
   - **Pengelola:** Dapat mendaftarkan taruna (**Tambah Peminat**), menyaring menurut program/negara/prodi/tingkat bahasa/status, serta memperbarui tahapan status seleksi peminat:
     `Diajukan` → `Diterima Pelatihan` → `Lulus Seleksi` → `Berangkat` → `Selesai` *(atau `Ditolak`)*.
3. **Pelatihan Bahasa *(Taruna: Pelatihan Bahasa Saya)* (`/ketarunaan/magang-luar-negeri/pelatihan`):**
   - **Pengawas / Pusbangkar / Penyelenggara:** Klik **Catat Pelatihan Bahasa** untuk mencatat kehadiran dan nilai tes secara massal (*Batch*) bagi peserta suatu program dalam satu sesi, atau buka **Detail Peserta** (`/ketarunaan/magang-luar-negeri/peserta/{id}`) untuk mencatat/menghapus catatan pelatihan per individu.
   - **Pimpinan & Taruna:** Memantau persentase kehadiran, perkembangan nilai tes bahasa, dan kesiapan keberangkatan.
4. **Negara Tujuan (`/ketarunaan/magang-luar-negeri/negara`):** *(Khusus pengelola)*
   - Menambah/mengubah negara tujuan, bahasa utama, standar kelulusan bahasa (mis. JLPT N4/N3), serta mengaktifkan atau menonaktifkan negara secara non-destruktif.
- Klik **Ekspor CSV** (`/ketarunaan/magang-luar-negeri/ekspor`) untuk mengunduh rekap peminat dan pelatihan.

---

## Bab 13 — Data Dosen

**Alamat halaman:** `/ketarunaan/data-dosen` *(Diblokir penuh bagi akun Taruna & Alumni)*

Modul ini menyediakan *Executive Profiling* dosen untuk mendukung pimpinan dalam pemetaan kompetensi, penugasan, dan pengambilan keputusan akademik.

### 13.1 Direktori & Filter Pimpinan / Pengelola
1. Pada halaman utama tampil ringkasan distribusi **Jabatan Fungsional** dan **Program Studi Homebase**.
2. Saring kandidat dosen berdasarkan **Pencarian Nama/NIDN/Kepakaran**, **Program Studi**, **Jabatan Fungsional**, **Pendidikan Terakhir**, **Status Serdos**, **Status Ikatan**, dan **Kesiapan Penugasan**.
3. **Sinkronisasi Otomatis (Pengelola / Kepegawaian):** Klik tombol **Sinkronkan Data Dosen** untuk menarik pegawai berjabatan dosen dari daftar pegawai sistem ke direktori Data Dosen secara otomatis.
4. Klik **Ekspor CSV** untuk mengunduh daftar dosen sesuai filter.

### 13.2 Profil Detail Dosen, Kualifikasi & Catatan Pimpinan
**Alamat halaman:** `/ketarunaan/data-dosen/detail/{id}`
- **Profil Utama:** Memuat NIDN, NUPTK, Homebase Prodi, Jabatan Fungsional & TMT, Pendidikan Terakhir, Bidang Keilmuan, Tag Kepakaran, Status & Nomor Sertifikat Serdos, serta Status Ikatan.
  - **Dosen biasa** (tanpa hak akses direktori) otomatis diarahkan langsung ke halaman **Profil Dosen Saya** dan dapat memperbarui data profil serta riwayat kualifikasinya sendiri.
- **Riwayat Kualifikasi:** Dosen atau pengelola dapat menambah/menghapus riwayat pendidikan, sertifikasi, dan pelatihan; pengelola/kepegawaian dapat memverifikasi setiap butir kualifikasi.
- **Catatan Pimpinan & Kesiapan Penugasan:** Panel khusus pimpinan (`Direktur`, `Wadir`, `Kabag`, `Admin`) untuk melihat ringkasan kinerja serta mencatat arahan atau status kesiapan penugasan dosen.

---

## Bab 14 — Tata Kelola: Validasi Data, Laporan & Pengaturan

Kelompok **Tata Kelola** di bagian bawah sidebar memastikan kualitas data, keseragaman laporan, dan keutuhan data referensi lintas modul.

### 14.1 Validasi Data (`/ketarunaan/validasi`)
Pusat kerja validator dan pejabat pengesah dengan **3 tab utama**:
1. **Tab Antrean Validasi:**
   - Menghimpun seluruh pengajuan yang menunggu pemeriksaan (*Menunggu Validasi*) maupun yang dikembalikan (*Perlu Perbaikan*) dari lintas modul (Perubahan Status Pendidikan, Capaian Rekam Jejak, Pengajuan Foto Mandiri Taruna, Kelulusan, Prestasi, Pelanggaran, Beasiswa, dan Lowongan).
   - Klik salah satu dari 4 kartu KPI di atas sebagai filter cepat, atau saring berdasarkan modul sumber dan kata kunci.
   - Putuskan langsung (**Setujui / Tervalidasi** atau **Kembalikan / Perlu Perbaikan** dengan catatan wajib) atau klik tautan sumber untuk memeriksa rincian lengkap.
2. **Tab Rencana Kembali Cuti & Skorsing:**
   - Menampilkan daftar taruna berstatus **Cuti Akademik** atau **Skorsing** yang tanggal rencana kembalinya sudah jatuh tempo pada Tanggal Acuan sebagai pengingat tindak lanjut pengaktifan/perpanjangan resmi.
3. **Tab Jejak Aktivitas:**
   - Menampilkan riwayat tindakan penting pengguna lintas modul dengan filter **Modul Data** untuk kemudahan penelusuran audit.

### 14.2 Laporan Lintas Modul (`/ketarunaan/laporan`)
Menyediakan pratinjau dan ekspor **CSV UTF-8 resmi** yang dijamin memiliki angka dan definisi satuan identik dengan Dashboard Ringkasan:
1. Pilih **Jenis Laporan** (tampil sesuai hak akses peran):
   - *Status Pendidikan Taruna*
   - *Prestasi Taruna*
   - *Pelanggaran Terbukti*
   - *Penerima Beasiswa*
   - *Lowongan Pekerjaan*
   - *Alumni Tervalidasi*
2. Atur filter **Program Studi**, **Angkatan**, dan **Tanggal Acuan**, lalu klik **Terapkan**.
3. Periksa ringkasan kepala laporan dan tabel pratinjau, lalu klik **Unduh CSV Resmi**.

### 14.3 Pengaturan Ketarunaan (`/ketarunaan/pengaturan`)
Memiliki **3 tab utama**:
1. **Tab Data Rujukan:**
   - Mengelola 5 referensi inti secara **non-destruktif**: **Program Studi**, **Angkatan**, **Tahun Akademik**, **Kelas**, dan **Wilayah 3TP**.
   - Referensi yang sudah tidak dipakai **dinonaktifkan** (bukan dihapus) agar seluruh data historis taruna dan laporan tahun-tahun sebelumnya tetap utuh.
2. **Tab Kewenangan Peran:**
   - Menampilkan matriks pembagian peran operasional ECC 2.0 serta tombol pintasan ke halaman **Kelola Pengguna** (`/users`, khusus Admin & Kepegawaian) untuk mengatur penugasan peran akun pegawai.
3. **Tab Parameter Operasional:**
   - Mengatur penanda status operasional aplikasi (misalnya mode **Operasional** vs **Simulasi/Demo**) oleh pejabat berwenang.

---

## Bab 15 — Panduan Cepat Menurut Peran & Pemecahan Masalah (FAQ)

### 15.1 Ringkasan Tugas Cepat Menurut Peran

| Peran | Alur Kerja Harian Utama di ECC 2.0 |
| :--- | :--- |
| **Taruna** | Cek **Profil Taruna Saya** (termasuk Tab **Nilai Akademik / KHS**), perbarui data pribadi/foto bila perlu, catat **Capaian** di Rekam Jejak, ajukan **Prestasi Saya**, ajukan klaim **Beasiswa** saat dibuka, daftar **Magang Luar Negeri**, lihat **Lowongan Terbuka**, dan ubah **Kata Sandi** berkala. |
| **Alumni** | Perbarui kontak & pekerjaan di **Profil Alumni**, isi survei pada menu **Tracer Study** (atau lewat tautan publik), dan pantau **Lowongan Pekerjaan**. |
| **Dosen** | Buka **Profil Dosen Saya** di menu **Data Dosen**, lengkapi profil kepakaran/Serdos, dan unggah riwayat kualifikasi untuk diverifikasi. |
| **Staf Pengelola (Ketarunaan / Pusbangkar / Karir & Alumni / Kerjasama)** | Input/impor data taruna & nilai SIAKAD, ajukan perubahan status/kelulusan (satuan atau batch), kelola program & seleksi Beasiswa Apresiasi, catat prestasi/pelanggaran/lowongan/magang LN, serta buka/tutup periode Tracer Study. |
| **Validator & Pejabat Penetap** | Pantau **Validasi Data** secara berkala, periksa kelayakan & **Panel Pertimbangan Akademik** pada verifikasi Beasiswa, sahkan SK penetapan penerima/kelulusan/kasus, dan tuliskan catatan jelas setiap kali mengembalikan berkas. |
| **Pimpinan** | Pantau **Dashboard Ringkasan** berdasarkan Tanggal Acuan, tinjau **Data Dosen** beserta Catatan Pimpinan, pantau **Pelatihan Magang Luar Negeri** & analitik **Tracer Study**, serta unduh **Laporan** resmi. |

### 15.2 Pemecahan Masalah Umum (FAQ)

1. **Mengapa tautan bukti Google Drive tidak bisa dibuka oleh Validator?**
   Pastikan tautan diawali `https://` dan setelan berbagi file di Google Drive sudah diubah menjadi **Siapa saja yang memiliki tautan — Pelihat (*Viewer*)**.
2. **Mengapa foto baru yang diunggah Taruna belum tampil di profil utama?**
   Foto yang diunggah mandiri oleh taruna masuk status **Menunggu Validasi** terlebih dahulu. Setelah disetujui oleh petugas di Profil Taruna atau menu **Validasi Data**, foto resmi otomatis diperbarui.
3. **Mengapa saya tidak bisa mengajukan kandidat Beasiswa Apresiasi pada satu kelas?**
   Periksa apakah muncul peringatan **Ditahan (Seri Peringkat Ke-5)**. Jika terdapat nilai IP semester yang sama persis pada batas peringkat ke-5 dan aturan pemecah seri masih *Belum Ditetapkan*, atur **Aturan Pemecah Seri** pada menu **Program Beasiswa**, lalu klik **Hitung Ulang Kelas Ini** atau **Hitung Semua Kelas**.
4. **Mengapa nilai IPK taruna Tingkat I bertanda "Belum ada"?**
   IPK dan KHS hanya terbentuk setelah taruna menyelesaikan minimal satu periode semester penilaian dan nilainya diimpor dari SIAKAD (`.xls`/`.xlsx`) melalui menu **Beasiswa → Seleksi Apresiasi → Impor Nilai (SIAKAD / CSV)**.
5. **Mengapa taruna yang sudah lulus belum muncul di menu Alumni?**
   Profil Alumni baru terbentuk setelah pengajuan perubahan status menjadi **Lulus** disahkan (**Tervalidasi**) oleh validator pada tab **Alumni → Validasi Kelulusan** atau **Validasi Data**.
6. **Mengapa taruna Cuti Akademik yang sudah melewati tanggal rencana kembali masih berstatus Cuti?**
   Sistem tidak mengubah status pendidikan secara otomatis demi keakuratan administrasi SK. Buka **Validasi Data → Tab Rencana Kembali Cuti & Skorsing**, lalu ajukan perubahan status kembali ke **Aktif** disertai dasar keputusan resmi.
7. **Mengapa tautan publik Tracer Study menampilkan "Survei Belum Dibuka" atau "Telah Ditutup"?**
   Pengelola perlu membuka tab **Tracer Study → Periode & Kontrol** dan memastikan status periode diubah menjadi **Dibuka** serta berada dalam rentang tanggal jadwal yang berlaku.
8. **Mengapa tombol "Klaim Beasiswa" tidak muncul di akun Taruna?**
   Tombol pengajuan klaim mandiri hanya aktif ketika tersedia minimal satu program beasiswa jalur **Prestasi**, **Daerah 3TP**, atau **Tidak Mampu** yang berstatus **Dibuka** dan masih dalam jadwal pendaftaran.
