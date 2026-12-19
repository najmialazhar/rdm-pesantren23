# Standar Versioning & Rilis (SemVer)

Proyek **RDM Internal MTs Persis 23** menerapkan **Semantic Versioning 2.0.0 (`MAJOR.MINOR.PATCH`)** dengan sumber kebenaran versi berada pada `config('app.version')` di `config/app.php`, catatan teknis pada [CHANGELOG.md](../../CHANGELOG.md), catatan rilis ramah pengguna pada `resources/data/release-notes.json`, serta penandaan rilis resmi menggunakan annotated Git tag `vX.Y.Z`.

## Format Versi (`MAJOR.MINOR.PATCH`)

| Segmen | Kapan Dinaikkan | Contoh Perubahan di RDM |
| :--- | :--- | :--- |
| **`MAJOR`** (`X.0.0`) | Perubahan *breaking* yang memutus kompatibilitas mundur. | Perubahan struktur cadangan `.rdm` yang tidak kompatibel versi lama, perubahan besar alur nilai/rapor, atau penghapusan modul utama. |
| **`MINOR`** (`x.Y.0`) | Penambahan fitur baru (`feat(...)`) yang tetap kompatibel ke belakang. | Penambahan Master Kurikulum, Mapel Multi-Tingkat VII–IX, Siklus Tahun Pelajaran, atau halaman Catatan Rilis. |
| **`PATCH`** (`x.y.Z`) | Perbaikan bug (`fix(...)`), penguatan validasi, atau perapihan teknis (`chore(...)`, `refactor(...)`, `docs(...)`). | Perbaikan validasi kirim nilai berbobot, perbaikan pindah rombel, penyesuaian kueri, atau pembaruan tampilan/dokumentasi. |

## Aturan Tampilan Versi di Web & Cadangan `.rdm`

1. **Sumber Tunggal (`config('app.version')`):** Seluruh tampilan versi di UI maupun modul wajib membaca `config('app.version')`. Penulisan teks versi *hardcoded* di `app/Modules/` maupun `resources/views/` dilarang dan dicek otomatis oleh `scripts/guardrails.php`.
2. **Lokasi Baku di UI Web:**
   - **Halaman Login:** menampilkan `Versi {{ config('app.version') }}`.
   - **Footer Sidebar & Menu Dropdown Profil:** menampilkan versi berjalan yang menautkan langsung ke halaman **Catatan Rilis (`/catatan-rilis`)**.
   - **Dashboard Admin:** menampilkan `Raport Digital v.{{ config('app.version') }}` yang menautkan ke `/catatan-rilis`.
   - **Template Cetak PDF:** sengaja **tidak** menampilkan versi aplikasi agar dokumen resmi madrasah (Rapor, Leger, Sampul) tetap bersih.
3. **Halaman Catatan Rilis (`/catatan-rilis`):** Terbuka bagi seluruh pengguna yang sudah login (`auth`), merender langsung dari `resources/data/release-notes.json` dengan sub-judul berbahasa Indonesia (*Pembaruan Utama* dan *Peningkatan*), dan isinya wajib selaras dengan GitHub Releases.
4. **Metadata Cadangan `.rdm`:** Setiap berkas cadangan yang dihasilkan oleh `CreateBackupAction` wajib menyertakan `'app_version' => config('app.version')` di samping `'version'` skema cadangan.

## Riwayat Pra-Rilis (`v0.1.0` – `v0.1.9`)

Selama fase pembangunan awal sebelum `v1.0.0`, milestone di `main` ditandai sebagai rangkaian versi pra-rilis **`v0.1.0` s.d. `v0.1.9`** agar setiap tahap pembangunan terdokumentasi rapi di `CHANGELOG.md` dan GitHub Tags/Releases. Mulai **`v1.0.0`** dan seterusnya, seluruh kenaikan versi wajib mengikuti aturan SemVer penuh (`MAJOR.MINOR.PATCH`).

## Pemetaan Conventional Commits ke SemVer

1. `feat(<scope>): ...` → menaikkan **`MINOR`** (`x.Y.0`, mereset `PATCH` ke `0`).
2. `fix(<scope>): ...` atau perbaikan perilaku/performa → menaikkan **`PATCH`** (`x.y.Z`).
3. `feat!(...)` / `fix!(...)` atau catatan `BREAKING CHANGE:` pada deskripsi PR → menaikkan **`MAJOR`** (`X.0.0`, mereset `MINOR` dan `PATCH` ke `0`).
4. `chore(...)`, `docs(...)`, `refactor(...)`, `test(...)` → ikut terakumulasi ke rilis `MINOR`/`PATCH` berikutnya, atau dirilis sebagai `PATCH` bila menyangkut skema/operasional penting.

## Daftar Periksa Rilis

Sebelum membuat tag rilis baru di `main`:

1. Pastikan seluruh PR yang termasuk dalam rilis sudah *Squash and Merge* ke `main` dan CI hijau.
2. Perbarui nilai default `'version'` di `config/app.php` ke target versi `X.Y.Z`.
3. Perbarui [CHANGELOG.md](../../CHANGELOG.md) (catatan teknis) dan `resources/data/release-notes.json` (catatan rilis ramah pengguna yang ditampilkan di `/catatan-rilis` dan GitHub Releases).
4. Pastikan `composer check` dan `npm run build` lulus pada branch rilis, lalu merge PR rilis ke `main`.
5. Buat annotated Git tag, dorong ke remote, dan terbitkan GitHub Release berjudul `rdm-pesantren: vX.Y.Z` dengan blok *What's Changed* dan *Improvements* yang selaras dengan `resources/data/release-notes.json`:

```bash
git checkout main && git pull origin main
git tag -a vX.Y.Z -m "Rilis vX.Y.Z"
git push origin vX.Y.Z
gh release create vX.Y.Z --title "rdm-pesantren: vX.Y.Z" --notes-file -
```
