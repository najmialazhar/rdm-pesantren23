<x-layouts::app title="Backup & Restore">
    <div class="space-y-4">
        <div class="grid gap-4 lg:grid-cols-3">
            <x-ui.card title="Buat Cadangan Data (.rdm)" subtitle="Simpan salinan nilai dan konfigurasi sebelum perubahan besar" icon="database" class="lg:col-span-2">
                <x-slot:actions>
                    <form method="POST" action="{{ route('access-control.backup.store') }}">
                        @csrf
                        <x-ui.button type="submit" variant="primary" size="sm" icon="download">Buat Backup Sekarang</x-ui.button>
                    </form>
                </x-slot:actions>

                <x-ui.pagination :paginator="$archives" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Nama File Cadangan</th>
                            <th>Waktu Dibuat</th>
                            <th>Ukuran</th>
                            <th>Dibuat Oleh</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($archives as $archive)
                            <tr>
                                <td class="font-mono text-xs">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span>{{ $archive['filename'] }}</span>
                                        @if ($archive['is_latest'] ?? false)
                                            <x-ui.badge variant="success" size="xs">Terbaru</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="text-xs whitespace-nowrap">{{ $archive['created_at'] }}</td>
                                <td class="text-xs">{{ $archive['size'] }}</td>
                                <td class="text-xs">{{ $archive['creator'] }}</td>
                                <td>
                                    <x-ui.button
                                        :href="route('access-control.backup.download', $archive['filename'])"
                                        :variant="($archive['is_latest'] ?? false) ? 'primary' : 'secondary'"
                                        size="xs"
                                        :outline="! ($archive['is_latest'] ?? false)"
                                    >
                                        Unduh
                                    </x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-sm text-base-content/60">Belum ada arsip cadangan `.rdm` yang dibuat.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$archives" />
            </x-ui.card>

            <x-ui.card title="Restore Data" subtitle="Unggah file .rdm hasil unduhan untuk memulihkan data" icon="upload">
                <form
                method="POST"
                action="{{ route('access-control.backup.restore') }}"
                enctype="multipart/form-data"
                class="space-y-3"
                data-confirm="Pulihkan data dari file cadangan? Data akademik, santri, dan nilai saat ini akan ditimpa."
                data-confirm-title="Pulihkan Data Cadangan"
                data-confirm-label="Ya, Pulihkan"
                data-confirm-variant="warning"
            >
                    @csrf
                    <x-ui.input label="Pilih File Cadangan (.rdm)" name="backup_file" type="file" accept=".rdm,.json" required />
                    <x-ui.alert variant="warning">
                        Proses restore akan menggantikan seluruh data madrasah, santri, nilai, dan catatan wali kelas sesuai isi file cadangan.
                    </x-ui.alert>
                    <x-ui.button type="submit" variant="error" size="sm" outline class="w-full">Pulihkan Data</x-ui.button>
                </form>
            </x-ui.card>
        </div>

        <x-ui.card title="Cakupan Data Backup & Restore (.rdm)" subtitle="Rincian data yang disertakan saat membuat cadangan dan yang dipulihkan saat proses restore" icon="info">
            <div class="grid gap-4 lg:grid-cols-2">
                <div class="space-y-2.5 rounded-box border border-base-300 rdm-surface-low p-4">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="check_circle" class="h-4 w-4 text-success" />
                        <h3 class="text-sm font-semibold text-base-content">Data yang Di-backup &amp; Di-restore</h3>
                    </div>
                    <p class="text-xs text-base-content/70">
                        File cadangan <span class="font-mono">.rdm</span> menyimpan salinan data berikut, dan seluruhnya akan dipulihkan untuk menggantikan data aktif saat proses restore dijalankan:
                    </p>
                    <ul class="space-y-1.5 text-xs text-base-content/80">
                        <li><span class="font-semibold text-base-content">Profil Lembaga &amp; Pengaturan Cetak:</span> identitas madrasah/sekolah, pimpinan/mudir, teks kop surat, serta pengaturan ukuran kertas dan tata letak cetak rapor.</li>
                        <li><span class="font-semibold text-base-content">Akademik &amp; Kurikulum:</span> tahun pelajaran, semester aktif, bobot nilai (sumatif/PAS), tanggal rapor, kurikulum, kelompok mata pelajaran, daftar mata pelajaran, dan KKM per tingkat.</li>
                        <li><span class="font-semibold text-base-content">Rombel &amp; Penugasan Mengajar:</span> daftar kelas/rombel, penunjukan wali kelas, serta penugasan guru pengampu mata pelajaran.</li>
                        <li><span class="font-semibold text-base-content">Data Santri &amp; Mutasi:</span> biodata santri, penempatan rombel, riwayat pindah kelas, siswa pindahan, alumni, dan mutasi keluar.</li>
                        <li><span class="font-semibold text-base-content">Penilaian &amp; Nilai Akhir:</span> daftar tujuan pembelajaran (TP) atau penilaian sumatif harian, nilai sumatif, nilai PAS/SAS, serta nilai akhir dan capaian kompetensi.</li>
                        <li><span class="font-semibold text-base-content">Wali Kelas &amp; Ekstrakurikuler:</span> daftar kegiatan ekstrakurikuler dan pembina, nilai ekskul santri, absensi semester (SIA), kepribadian, prestasi, serta catatan wali kelas.</li>
                    </ul>
                </div>

                <div class="space-y-2.5 rounded-box border border-base-300 bg-base-100 p-4">
                    <div class="flex items-center gap-2">
                        <x-ui.icon name="warning" class="h-4 w-4 text-warning" />
                        <h3 class="text-sm font-semibold text-base-content">Ketentuan Restore &amp; Data Tidak Disertakan</h3>
                    </div>
                    <ul class="space-y-2 text-xs text-base-content/80">
                        <li><span class="font-semibold text-base-content">Penggantian Menyeluruh:</span> proses restore menghapus lalu mengisi ulang seluruh 6 kelompok data di atas dalam satu transaksi, termasuk menyesuaikan format tanggal ke zona waktu <span class="font-mono">Asia/Jakarta</span>.</li>
                        <li><span class="font-semibold text-base-content">Akun Pengguna &amp; Peran:</span> akun login pengguna, kata sandi, pengaturan peran/izin akses, dan log aktivitas <span class="font-semibold text-base-content">tidak ikut disimpan atau ditimpa</span> di dalam file <span class="font-mono">.rdm</span>.</li>
                        <li><span class="font-semibold text-base-content">Pemetaan Otomatis Guru &amp; Wali Kelas:</span> saat restore, referensi wali kelas, guru mapel, dan pembina ekskul otomatis dipetakan ulang ke akun aktif berdasarkan <span class="font-semibold text-base-content">NUPTK atau email</span>, lalu peran akademik disinkronkan ulang (atau dikosongkan bila akun tidak ditemukan).</li>
                        <li><span class="font-semibold text-base-content">Berkas Fisik Unggahan:</span> file gambar logo lembaga, tanda tangan/stempel cetak, serta file template Excel RDM tidak tersimpan di dalam file <span class="font-mono">.rdm</span> dan perlu dipastikan tersedia pada penyimpanan server bila berpindah perangkat.</li>
                    </ul>
                </div>
            </div>
        </x-ui.card>
    </div>
</x-layouts::app>
