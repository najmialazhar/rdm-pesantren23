# Catatan Perubahan (Changelog)

Seluruh perubahan penting pada proyek **RDM Internal MTs Persis 23** dicatat pada berkas ini mengikuti [Semantic Versioning 2.0.0](https://semver.org/lang/id/) dan [Standar Versioning & Rilis](docs/standards/versioning-dan-rilis.md).

## 2.4.0 (2026-12-16)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v2.3.0...v2.4.0)

### Features

* **grading:** hadirkan dukungan penuh **Ekspor & Impor Excel Sumatif Multi-Sheet format RDM Kemenag** (`SUM 1`, `SUM 2`, dst.) lengkap dengan baris `Nama` TP, `Materi` (ringkasan lingkup materi beserta pembersihan entity HTML), `KKTP` (batas ketercapaian), dan kolom `Nilai` urut abjad santri agar guru dapat menyalin-tempel 2 arah antara RDP dan RDM Kemenag ([#160](https://github.com/najmialazhar/rdm-pesantren23/pull/160))
* **grading:** tambahkan fitur **Unggah & Export Template Excel RDM Asli** (`rdm_templates`, `XlsxTemplatePatcher`) untuk nilai **Sumatif** maupun **PAS/SAS** per mata pelajaran & kelas agar nilai santri tersuntik otomatis berdasarkan NISN/NIS tanpa mengubah ID Siswa maupun struktur/formula asli file unduhan RDM ([#168](https://github.com/najmialazhar/rdm-pesantren23/pull/168), [#169](https://github.com/najmialazhar/rdm-pesantren23/pull/169))
* **grading:** tambahkan tombol **Batal Kirim** mandiri bagi guru pengampu pada halaman **Penilaian** ketika nilai sudah berstatus `Terkirim` pada periode aktif agar perbaikan nilai tidak harus menunggu pembukaan kunci oleh Admin/Proktor ([#160](https://github.com/najmialazhar/rdm-pesantren23/pull/160))
* **report-cards:** hadirkan halaman khusus **Peringkat Rapor (`/rapor/peringkat`)** dengan dukungan cakupan **Per Kelas** dan **Paralel Satu Tingkat**, podium 3 besar, pencarian & filter periode/arsip, serta tombol **Cetak PDF Peringkat** dan **Export Excel** sesuai hak akses peran ([#171](https://github.com/najmialazhar/rdm-pesantren23/pull/171))
* **report-cards:** tambahkan pengaturan **Ukuran Kertas Cetak (F4 / A4)** pada Pengaturan Cetak Rapor (`print_paper_size`) beserta helper paginasi `PdfPageChunker` dan auto-fit satu halaman agar seluruh dokumen PDF (Rapor, Nilai, Leger, Rekap, Sampul, Biodata, Lampiran, dan Peringkat) tercetak proporsional di kertas F4 maupun A4 ([#168](https://github.com/najmialazhar/rdm-pesantren23/pull/168), [#170](https://github.com/najmialazhar/rdm-pesantren23/pull/170))
* **ui:** tambahkan paginasi entri pada setiap tabel data (bawaan **20 entri** dengan pilihan **50** dan **100 entri** di atas tabel, ringkasan data di kiri bawah, dan navigasi halaman di kanan bawah) dengan tetap mengekspor seluruh data penuh sesuai filter pada Excel dan PDF ([#177](https://github.com/najmialazhar/rdm-pesantren23/issues/177))

### Bug Fixes & Improvements

* **ui:** tampilkan nama lengkap pengguna tanpa terpotong (*truncate*) pada header atas dan menu dropdown profil ([#162](https://github.com/najmialazhar/rdm-pesantren23/pull/162))
* **report-cards & pdf:** urutkan daftar santri cetak rapor dan leger PDF secara abjad A–Z, ringkas halaman `/rapor` dengan tombol menuju Leger PDF/Excel dan halaman Peringkat, tampilkan tanda `—` yang lebih bersih untuk peringkat di luar batas *top rank*, serta selaraskan ukuran logo kop dan kepadatan teks dokumen PDF ([#170](https://github.com/najmialazhar/rdm-pesantren23/pull/170), [#171](https://github.com/najmialazhar/rdm-pesantren23/pull/171))
* **excel:** tambah dukungan `readSheets()` dan `buildMultiSheetBinary()` pada `XlsxWorkbook`, pertahankan kompatibilitas penuh impor format 1-sheet RDP (`.xlsx`/`.csv`), serta ganti opsi lama `?format=flat` dengan modal **Export Format RDM** berbasis template asli ([#160](https://github.com/najmialazhar/rdm-pesantren23/pull/160), [#169](https://github.com/najmialazhar/rdm-pesantren23/pull/169))
* **pdf & scaling A4:** perbaiki scaling dan keterbacaan cetak ukuran A4 dengan pemilihan kepadatan bertahap (`densitySteps` pada `fit-single-page`), optimasi tinggi area cetak dan penghapusan *double padding* print pada sampul/leger, penyesuaian ukuran huruf & jarak biodata/lampiran/nilai/rekap/rapor, serta tampilkan label dokumen dan nama santri di sisi kiri footer PDF (kecuali sampul) ([#173](https://github.com/najmialazhar/rdm-pesantren23/issues/173))
* **backup:** konversi tanggal dan waktu ISO/UTC dari file cadangan `.rdm` ke zona waktu aplikasi (`Asia/Jakarta`) saat restore agar kolom tanggal murni (`DATE_COLUMNS`) tidak bergeser mundur 1 hari ([#173](https://github.com/najmialazhar/rdm-pesantren23/issues/173))
* **dashboard:** selaraskan judul kartu dan badge versi di Dashboard Admin dari `Info RDM Internal` / `RDM Internal vX.Y.Z` menjadi **`Raport Digital`** / **`Raport Digital v.X.Y.Z`** ([#173](https://github.com/najmialazhar/rdm-pesantren23/issues/173))

## 2.3.0 (2026-12-10)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v2.2.0...v2.3.0)

### Features

* **multi-jenjang:** dukung penuh jenjang pendidikan **MI/SD (Kelas I–VI)**, **MTs/SMP (Kelas VII–IX)**, dan **MA/SMA/SMK (Kelas X–XII)** lewat katalog `EducationLevel`, setup awal multi-jenjang, opsi tingkat `SEMUA` pada impor/ekspor mapel, urutan rombel I–XII konsisten, serta transisi naik kelas & kelulusan otomatis sesuai tingkat akhir jenjang ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))
* **homeroom:** terapkan aturan **1 Guru = 1 Wali Kelas** (`HomeroomUniquenessValidator`) di seluruh form tambah/ubah rombel, simpan wali kelas massal, dan buka tahun ajaran baru lengkap dengan penandaan otomatis opsi terpakai di dropdown ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))
* **backup & pdf:** hadirkan pemetaan pintar akun guru/wali kelas/pembina berbasis **NUPTK & Email** saat memulihkan cadangan `.rdm` serta tata letak cetak rapor PDF F4 adaptif agar maksimal **2 halaman per santri** meski seluruh mapel terisi penuh ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))
* **release & qa:** tambahkan suite pengujian E2E seluruh jenjang (`scripts/e2e/run-all-levels-e2e.mjs` 27 skenario + `tests/UI/`), `RealisticDemoSeeder`, `export-ignore` di `.gitattributes`, dan skrip pembungkus paket produksi `scripts/build-release.ps1` ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))

### Bug Fixes & Improvements

* **excel import:** perketat validasi urutan header template resmi, batas panjang kolom MariaDB, rentang anak ke-, dan konflik NIS/NISN/Email/NUPTK pada impor Excel Siswa dan Pengguna untuk mencegah error potong data ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))
* **rbac & arsip:** batasi pengelolaan Master Ekstrakurikuler khusus Admin/Proktor (`academic.subjects.manage`), kecualikan Super Admin dari pilihan pembina, batasi aksi Buka Kunci Nilai agar Wali Kelas hanya membuka kelas binaannya pada periode aktif, kunci mutasi kelas/nilai pada periode arsip, dan validasi keanggotaan siswa aktif pada input nilai sumatif serta prestasi ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))
* **ux:** ubah filter rombel di halaman **Status Nilai** agar otomatis memuat progres saat dipilih tanpa perlu klik tombol tampilkan tambahan ([#157](https://github.com/najmialazhar/rdm-pesantren23/pull/157))

## 2.2.0 (2026-12-06)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v2.1.0...v2.2.0)

### Features

* **rbac:** hadirkan dukungan penuh **Mudir rangkap jabatan** (Mudir + Guru Mapel, Pembina Ekstrakurikuler, Wali Kelas, Admin RDM, dan Proktor / Kepala TU) melalui izin `report_cards.ledger.view_all`, menu serta kartu **Monitoring Pimpinan** di Mode Guru, serta pembatasan cetak PDF rapor per kelas binaan via `ClassroomPolicy::exportReportCards` ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **hosting:** sajikan logo lembaga, logo kop cetak, dan watermark melalui rute aplikasi `/media/{path}` (`ShowPublicMediaController`) tanpa memerlukan symlink `storage:link` di shared hosting ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **backup:** sesuaikan zona waktu default ke `Asia/Jakarta` (**WIB**), urutkan arsip `.rdm` terbaru berdasarkan metadata waktu, dan tambahkan label badge **`Terbaru`** beserta sorotan tombol **Unduh** ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **e2e:** tambahkan suite pengujian Playwright menyeluruh `scripts/e2e/run-full-e2e.mjs` (siklus nol hingga arsip) dan `scripts/e2e/run-mudir-roles-e2e.mjs` (skenario Mudir multi-peran) ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))

### Bug Fixes & Improvements

* **upload & storage:** perbaiki bug di `v2.1.0` ketika unggahan logo gagal pada server yang `getRealPath()`-nya mengembalikan `false` (`PublicUploadHelper` fallback `getPathname()`), logo pecah saat `storage:link` tidak aktif, serta logo lama berisiko terhapus jika berkas unggahan tidak valid ([#142](https://github.com/najmialazhar/rdm-pesantren23/pull/142), [#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **users & modals:** perbaiki bug di `v2.1.0` ketika klik ikon lihat kata sandi di `/pengguna` sempat memanggil URL `/undefined` (pakai `revealUrl` langsung di `x-data`) serta modal Tambah Pengguna terkunci permanen (`modal-open`) saat gagal validasi ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **grading & print UI:** perbaiki error di `v2.1.0` pada modal Tambah/Ubah TP Sumatif dan pratinjau Pengaturan Cetak yang macet/tersembunyi akibat ketergantungan Alpine/`x-cloak`, penekanan `Enter` di form PAS/SAS yang salah memicu tombol *Isi Massal*, serta pergantian tab mapel di halaman Sumatif yang melempar ke halaman utama penilaian ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **rbac & security:** perbaiki error `403` / menu hilang bagi guru koordinator & pembina ekskul murni, hilangnya Leger kelas lain dan menu monitoring saat Mudir merangkap Wali Kelas, tombol PDF yang masih tampil bagi akun tanpa izin cetak, celah edit biodata santri lintas rombel oleh Wali Kelas, serta error panjang kolom *varchar* MariaDB pada `activity_logs` untuk akun multi-peran ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))
* **backup, pdf & hosting:** perbaiki selisih jam backup `.rdm` yang sebelumnya memakai `UTC` (-7 jam dari WIB), double-escape `&` di komponen Blade, alamat madrasah di footer/tanda tangan PDF yang belum otomatis terisi, serta pemuatan aset di balik proxy HTTPS (`trustProxies` + `forceScheme('https')`) ([#143](https://github.com/najmialazhar/rdm-pesantren23/pull/143))

## 2.1.0 (2026-12-05)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v2.0.1...v2.1.0)

### Features

* **export:** tambahkan Export Excel sesuai format impor untuk master data Guru, Peserta Didik, dan Mata Pelajaran ([#124](https://github.com/najmialazhar/rdm-pesantren23/pull/124))
* **grading:** tampilkan dan izinkan kustomisasi **Capaian Kompetensi** langsung di akun guru agar hasil rapor sinkron 1:1 dengan nilai akhir ([#126](https://github.com/najmialazhar/rdm-pesantren23/pull/126), [#128](https://github.com/najmialazhar/rdm-pesantren23/pull/128))
* **access-control:** tambahkan kolom `NSM (Opsional)` pada aktivasi `/setup`, fallback login Super Admin dengan NPSN/NSM, serta fitur lihat kata sandi guru di `/pengguna` dengan penyimpanan terenkripsi ([#130](https://github.com/najmialazhar/rdm-pesantren23/pull/130), [#134](https://github.com/najmialazhar/rdm-pesantren23/pull/134))
* **report-cards:** tampilkan baris **Rata-rata** dan **Peringkat** pada PDF Rapor serta Cetak Nilai, dan atur judul PDF default sesuai nama siswa/kelas saat *Save as PDF* ([#136](https://github.com/najmialazhar/rdm-pesantren23/pull/136))

### Bug Fixes & Improvements

* **import:** normalisasi huruf besar-kecil `Kode Mapel` saat impor Excel agar kode tidak gagal atau duplikat ([#132](https://github.com/najmialazhar/rdm-pesantren23/pull/132))
* **report-cards:** bersihkan footer cetak PDF agar hanya menampilkan nomor **Halaman** ([#136](https://github.com/najmialazhar/rdm-pesantren23/pull/136))
* **setup:** ringkaskan label *Jenis Lembaga* agar tata letak grid wizard `/setup` tetap sejajar ([#134](https://github.com/najmialazhar/rdm-pesantren23/pull/134))

## 2.0.1 (2026-12-05)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v2.0.0...v2.0.1)

### Bug Fixes & Enhancements

* **access-control:** arahkan kunjungan awal (`/`, `/masuk`) otomatis langsung ke halaman **Aktivasi Awal Lembaga** (`/setup`) ketika database instalasi masih kosong tanpa data, hilangkan tampilan form login saat belum aktif, serta kunci `/setup` secara permanen begitu ada minimal satu akun, profil sekolah, atau periode akademik ([#119](https://github.com/najmialazhar/rdm-pesantren23/pull/119))
* **ui:** perapihan posisi dan tampilan tombol aktivasi setup awal lembaga ([#116](https://github.com/najmialazhar/rdm-pesantren23/pull/116))

## 2.0.0 (2026-12-05)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v1.2.1...v2.0.0)

> **Major Update — Arsitektur White-Label Multi-Lembaga (Jenjang VII–IX):** Menghapus seluruh identitas dan aset statis bawaan lembaga tertentu sehingga setiap madrasah atau SMP dapat memasang aplikasi di server masing-masing dengan logo, nama, istilah, Super Admin, serta aktivasi awal mandiri.

### Breaking / Major Changes

* **white-label:** hapus aset dan fallback `Logo PPI 23.png` beserta konstanta NPSN/email/kata sandi statis MTs Persis 23 dari login, layout, favicon, profil, pengaturan cetak, email reset, template Excel, dan nama file backup `.rdm` ([#109](https://github.com/najmialazhar/rdm-pesantren23/pull/109), [#111](https://github.com/najmialazhar/rdm-pesantren23/pull/111))

### Features

* **access-control:** hadirkan halaman **Aktivasi Awal Lembaga** (`/setup`) otomatis pada instalasi baru untuk mengisi profil sekolah/madrasah, memilih jenis lembaga (`MTs`/`SMP`), mengunggah logo utama, dan membuat akun Super Admin utama tanpa edit database manual ([#113](https://github.com/najmialazhar/rdm-pesantren23/pull/113))
* **academic:** perluas halaman **Profil Lembaga** (`/lembaga/profil`) menjadi pusat konfigurasi white-label global (unggah/hapus logo utama, nama aplikasi web, tagline, pesan bantuan lupa sandi, jenis lembaga `MTs`/`SMP`, sebutan Lembaga/Peserta Didik/Pimpinan, dan kata sandi bawaan akun baru) ([#111](https://github.com/najmialazhar/rdm-pesantren23/pull/111))
* **access-control:** ubah `User::isLockedSuperAdmin()` dan `User::scopeAssignableAsTeacher()` agar berbasis `is_system_superadmin` dan peran `superadmin`, serta jadikan `User::DEFAULT_PASSWORD` netral (`Rdm@123456`) yang dapat disesuaikan per sekolah ([#109](https://github.com/najmialazhar/rdm-pesantren23/pull/109))

### Miscellaneous Chores

* **schema:** tambahkan kolom branding white-label pada `school_profiles` dan `is_system_superadmin` pada `users` dengan *backfill* aman untuk instalasi existing ([#107](https://github.com/najmialazhar/rdm-pesantren23/pull/107))

## 1.2.1 (2026-12-05)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v1.2.0...v1.2.1)

### Bug Fixes

* **access-control:** panggil sinkronisasi peran periode akademik (`SyncPeriodAcademicRolesAction`) dan pembina ekstrakurikuler otomatis setelah `RestoreBackupAction` memulihkan file cadangan `.rdm` ([#98](https://github.com/najmialazhar/rdm-pesantren23/pull/98))
* **report-cards:** terapkan otorisasi berbasis `ClassroomPolicy` (`exportReportCards`, `viewLedger`) dan `AuthorizeReportCardPrintAction` pada seluruh rute cetak PDF serta ekspor Excel agar wali kelas hanya mengakses kelas binaannya, dan saring daftar rombel/periode arsip sesuai hak akses pengguna ([#101](https://github.com/najmialazhar/rdm-pesantren23/pull/101))
* **ui:** hapus tampilan blok `Kontributor:` dan field `contributors` dari `/catatan-rilis`, `ReleaseNotesQuery`, dan `release-notes.json` ([#90](https://github.com/najmialazhar/rdm-pesantren23/pull/90))

### Features & Enhancements

* **access-control:** hadirkan halaman **Ubah Kata Sandi** mandiri (`/profil/kata-sandi`) pada menu dropdown profil seluruh pengguna yang sedang login lengkap dengan validasi sandi lama dan log aktivitas ([#103](https://github.com/najmialazhar/rdm-pesantren23/pull/103))
* **ui:** tampilkan badge jenis pembaruan SemVer (`Major Update`, `Minor Update`, `Patch`, `Pra-Rilis`) otomatis dan batasi riwayat arsip pada `/catatan-rilis` maksimal 5 versi terakhir ([#92](https://github.com/najmialazhar/rdm-pesantren23/pull/92), [#96](https://github.com/najmialazhar/rdm-pesantren23/pull/96))

### Documentation

* **release:** sempurnakan narasi rilis perdana `v1.0.0` (Major Update) pada `resources/data/release-notes.json`, `CHANGELOG.md`, dan GitHub Release `v1.0.0`, serta selaraskan format seluruh GitHub Releases ([#94](https://github.com/najmialazhar/rdm-pesantren23/pull/94))

## 1.2.0 (2026-12-05)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v1.1.0...v1.2.0)

### Features

* **report-cards:** hadirkan halaman khusus **Arsip Rapor** (`/rapor/arsip`) lintas tahun ajaran/semester untuk mencetak rapor historis tanpa mengubah semester aktif di Pengaturan Lembaga, hapus opsi *Pratinjau Web* dan dropdown arsip dari `/rapor`, serta ubah tombol arsip di Master Tahun Pelajaran menjadi badge `Tersimpan` ([#85](https://github.com/najmialazhar/rdm-pesantren23/pull/85))
* **grading:** hadirkan modal Tambah/Ubah Nilai Sumatif bergaya RDM lengkap dengan nomor `TP/LM Ke`, Ringkasan Materi, Nilai Batas Ketercapaian beserta interval dinamis, pencarian santri, isi cepat nilai `00`, lencana Ketercapaian langsung, serta deskripsi Capaian Kompetensi otomatis di rapor ([#72](https://github.com/najmialazhar/rdm-pesantren23/pull/72))
* **homeroom:** tambahkan pendaftaran peserta ekstrakurikuler massal (`student_ids[]`) dengan filter rombel, pencarian langsung, tombol *Pilih Semua Tampil*, dan input nilai ekskul anti-scroll ([#84](https://github.com/najmialazhar/rdm-pesantren23/pull/84))
* **ui:** ganti seluruh 13 dialog `confirm()` bawaan browser pada 10 tampilan Blade menjadi modal konfirmasi global daisyUI (`<x-ui.confirm-dialog />`) dan kunci larangan `confirm()` pada guardrail ([#86](https://github.com/najmialazhar/rdm-pesantren23/pull/86))
* **ui:** ubah notifikasi flash dan validasi global menjadi toast melayang pojok kanan atas (`<x-ui.toast-stack />`) ([#58](https://github.com/najmialazhar/rdm-pesantren23/pull/58))
* **academic, students, homeroom, access-control:** lengkapi aksi Edit dan Hapus aman untuk Rombel, Mata Pelajaran, Peserta Ekstrakurikuler, Santri, serta Akun Guru/Pengguna ([#62](https://github.com/najmialazhar/rdm-pesantren23/pull/62))
* **students:** wajibkan pengisian `NISN` dan jadikan `NIS` opsional pada formulir santri, impor/ekspor Excel, serta template cetak PDF ([#66](https://github.com/najmialazhar/rdm-pesantren23/pull/66))

### Bug Fixes

* **ui:** ubah kolom nilai inline Sumatif dan modal TP menjadi kotak numerik ramping anti-scroll (`type="text" inputmode="numeric"`), pertegas badge status (`Terkirim` / `Belum Dikirim`), dan arahkan klik kelas dari Sidebar/Dashboard Guru langsung ke `Beranda Kelas` ([#83](https://github.com/najmialazhar/rdm-pesantren23/pull/83))
* **ui:** rapikan tata letak modal Tambah Nilai Sumatif menjadi 2 panel padat tanpa ruang kosong serta kelompokkan tombol Excel Sumatif dan pindahkan aksi Ubah/Hapus TP ke header kolom ([#74](https://github.com/najmialazhar/rdm-pesantren23/pull/74), [#76](https://github.com/najmialazhar/rdm-pesantren23/pull/76))
* **homeroom, grading:** hapus pemanggilan kolom usang `subjects.kkm` pada eager load `HomeroomQuery` dan `GradingStatusQuery` ([#68](https://github.com/najmialazhar/rdm-pesantren23/pull/68))
* **access-control:** kecualikan akun sistem Super Admin dari tugas akademik (wali kelas, guru mapel, pembina ekskul), cabut otomatis role `guru_mapel` saat penugasan dilepas, dan isolasi cakupan Mode Guru ([#60](https://github.com/najmialazhar/rdm-pesantren23/pull/60))
* **academic, backup:** netralkan referensi ID guru yatim (`homeroom_teacher_id`, `teacher_id`, `coordinator_id`) saat aktifkan periode baru maupun *restore* cadangan `.rdm` agar tidak memicu galat *foreign key* 1452 ([#56](https://github.com/najmialazhar/rdm-pesantren23/pull/56))

### Documentation

* **docs:** tambahkan panduan skenario testing manual menyeluruh untuk seluruh modul di `docs/how-to/skenario-testing-manual.md` dan tautkan di `docs/README.md` ([#87](https://github.com/najmialazhar/rdm-pesantren23/pull/87))

### Miscellaneous Chores

* **schema:** jadikan kolom `students.nis` nullable pada tabel `students` ([#64](https://github.com/najmialazhar/rdm-pesantren23/pull/64)) dan tambahkan kolom `material_summary` serta `threshold_score` pada `sumatif_assessments` ([#70](https://github.com/najmialazhar/rdm-pesantren23/pull/70))

## 1.1.0 (2026-12-05)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v1.0.0...v1.1.0)

### Features

* **release-notes:** hadirkan halaman khusus Catatan Rilis (`/catatan-rilis`) berbahasa Indonesia yang sinkron dengan `resources/data/release-notes.json` serta tautkan badge versi di sidebar, menu profil, dan Dashboard Admin ([#53](https://github.com/najmialazhar/rdm-pesantren23/issues/53))
* **backup:** sertakan metadata `app_version` pada berkas cadangan `.rdm` di `CreateBackupAction` ([#53](https://github.com/najmialazhar/rdm-pesantren23/issues/53))

### Miscellaneous Chores

* **governance:** kunci aturan tampilan versi UI dari `config('app.version')`, larangan *hardcode* versi di `scripts/guardrails.php`, serta standar SemVer pada `AGENTS.md` dan `AdminDashboardQuery` ([#53](https://github.com/najmialazhar/rdm-pesantren23/issues/53))

## 1.0.0 (2026-12-04)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/commits/v1.0.0)

> **Rilis Stabil Perdana (Major Update):** Menandai kesiapan operasional penuh **RDM Internal MTs Persis 23** dengan merangkum seluruh modul inti dari fase pra-rilis `v0.1.0`–`v0.1.9` (Autentikasi multi-identitas & RBAC/Super Admin NPSN, Master Lembaga/Kurikulum/Siklus Tahun Pelajaran, Data Santri & Impor Excel, Penilaian & Dashboard Guru, Wali Kelas & Ekskul, Cetak Rapor/Legger F4 + Kop Global, serta Backup/Restore `.rdm`), disertai fitur penutup Mapel Multi-Tingkat VII–IX dan standar SemVer.

### Features

* **academic:** dukung satu master mata pelajaran lintas tingkat VII–IX dengan KKM per tingkat agar data mapel tidak menumpuk (mis. `Tafsir7`/`Tafsir8`/`Tafsir9` → `Tafsir`), impor/ekspor Excel multi-tingkat, serta backup/restore `.rdm` ([#42](https://github.com/najmialazhar/rdm-pesantren23/pull/42))

### Miscellaneous Chores

* **schema:** tambahkan tabel `subject_grade_levels` dan model `SubjectGradeLevel` beserta penggabungan otomatis mapel lama per tingkat saat migrasi ([#39](https://github.com/najmialazhar/rdm-pesantren23/pull/39))
* **release:** tambahkan standar Semantic Versioning, `CHANGELOG.md` dari `v0.1.0`–`v1.0.0`, konfigurasi `config('app.version')`, serta tampilan versi di sidebar dan halaman login ([#48](https://github.com/najmialazhar/rdm-pesantren23/pull/48), [#50](https://github.com/najmialazhar/rdm-pesantren23/pull/50), [#52](https://github.com/najmialazhar/rdm-pesantren23/pull/52))

## 0.1.9 (2026-12-04)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.8...v0.1.9)

### Features

* **homeroom:** tambahkan fitur hapus ekstrakurikuler dan sinkronisasi otomatis peran `pembina_ekskul` saat koordinator berubah ([#45](https://github.com/najmialazhar/rdm-pesantren23/pull/45))

### Bug Fixes

* **grading:** validasi kelengkapan komponen berbobot (> 0%) sebelum kirim/kunci nilai dan perbaiki pembobotan komponen aktif ([#44](https://github.com/najmialazhar/rdm-pesantren23/pull/44))
* **students:** perbaiki pindah rombel lintas kelas dalam satu tingkat beserta migrasi nilai/catatan wali kelas dan tangani unggah Excel di Windows Temp ([#46](https://github.com/najmialazhar/rdm-pesantren23/pull/46))

## 0.1.8 (2026-12-04)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.7...v0.1.8)

### Features

* **access-control:** sediakan `TeacherDashboardQuery` dan tampilan dashboard guru serta wali kelas terdedikasi ([#43](https://github.com/najmialazhar/rdm-pesantren23/pull/43))

## 0.1.7 (2026-12-04)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.6...v0.1.7)

### Features

* **academic:** hadirkan siklus tahun pelajaran, pindah semester otomatis (*carry-forward* rombel/santri/pengampu), Buka Tahun Ajaran Baru, dan arsip rapor *read-only* ([#40](https://github.com/najmialazhar/rdm-pesantren23/pull/40))
* **academic:** tambahkan Master Kurikulum, isolasi kelompok/kode mapel per kurikulum, dan pewarisan kurikulum per angkatan ([#41](https://github.com/najmialazhar/rdm-pesantren23/pull/41))

### Miscellaneous Chores

* **schema:** tambahkan tabel `curriculums` beserta relasi `curriculum_id` pada tabel akademik ([#38](https://github.com/najmialazhar/rdm-pesantren23/pull/38))

## 0.1.6 (2026-12-04)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.5...v0.1.6)

### Miscellaneous Chores

* **ui:** tambahkan komponen `<x-ui.icon>`, selaraskan komponen `<x-ui.*>`, token `app.css`, shell layout `app`/`guest`, template PDF F4, dan bersihkan draf awal ([#37](https://github.com/najmialazhar/rdm-pesantren23/pull/37))

## 0.1.5 (2026-12-03)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.4...v0.1.5)

### Features

* **report-cards:** samakan cetak rapor RDM Kemenag ukuran F4 (`215mm × 330mm`) dan hadirkan halaman Pengaturan Cetak Global untuk kop serta logo madrasah ([#26](https://github.com/najmialazhar/rdm-pesantren23/pull/26))

### Miscellaneous Chores

* **schema:** tambahkan kolom konfigurasi template cetak global pada tabel `school_profiles` ([#24](https://github.com/najmialazhar/rdm-pesantren23/pull/24))

## 0.1.4 (2026-12-03)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.3...v0.1.4)

### Features

* **access-control:** kunci akun Super Admin tunggal berbasis NPSN sekolah dan tambahkan peran operasional `admin` (Admin RDM) ([#18](https://github.com/najmialazhar/rdm-pesantren23/pull/18))
* **academic:** tambahkan input NIP Kepala Madrasah pada Profil Madrasah dan cetakan rapor ([#22](https://github.com/najmialazhar/rdm-pesantren23/pull/22))

### Miscellaneous Chores

* **schema:** tambahkan kolom `mudir_nip` pada tabel `school_profiles` ([#20](https://github.com/najmialazhar/rdm-pesantren23/pull/20))

## 0.1.3 (2026-12-03)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.2...v0.1.3)

### Features

* **rdm:** aktifkan secara penuh modul Akademik, Santri, Penilaian Guru, Wali Kelas, Rapor & Leger, serta impor/ekspor Excel (`.xlsx`) ([#15](https://github.com/najmialazhar/rdm-pesantren23/pull/15))
* **access-control:** pisahkan dashboard admin, mode kerja multi-peran (*admin* / *guru*), manajemen admin & peran, serta backup/restore `.rdm` ([#16](https://github.com/najmialazhar/rdm-pesantren23/pull/16))

## 0.1.2 (2026-12-03)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.1...v0.1.2)

### Miscellaneous Chores

* **docs:** tambahkan dokumen analisis *reverse engineering* e-Rapor `.xlsb` madrasah ([#9](https://github.com/najmialazhar/rdm-pesantren23/pull/9))
* **schema:** tambahkan skema database inti RDM, model Eloquent, seeder data fiktif, dan mesin pembantu `XlsxWorkbook` ([#13](https://github.com/najmialazhar/rdm-pesantren23/pull/13))

## 0.1.1 (2026-12-03)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/compare/v0.1.0...v0.1.1)

### Features

* **access-control:** tambahkan skema database identitas guru dan kontrol akses granular berbasis permission ([#6](https://github.com/najmialazhar/rdm-pesantren23/pull/6))
* **access-control:** implementasikan login Email/NUPTK/NIK, reset kata sandi, dan tema daisyUI `rdm` ([#7](https://github.com/najmialazhar/rdm-pesantren23/pull/7))
* **ui:** tambahkan kerangka halaman prototipe modul RDM dan sidebar dinamis berbasis permission ([#8](https://github.com/najmialazhar/rdm-pesantren23/pull/8))

## 0.1.0 (2026-12-03)

[Full Changelog](https://github.com/najmialazhar/rdm-pesantren23/commits/v0.1.0)

### Miscellaneous Chores

* **foundation:** inisialisasi fondasi arsitektur Modular Monolith Laravel 13, daisyUI 5, skrip `composer check`, dan dokumentasi Diataxis (`a517458`..`286c361`)
* **ci:** alihkan konfigurasi CI dan dokumentasi proyek dari PostgreSQL ke MariaDB ([#5](https://github.com/najmialazhar/rdm-pesantren23/pull/5))
