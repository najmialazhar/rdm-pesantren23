@php($institutionLabel = $school->resolvedInstitutionLabel())
@php($headmasterTitle = $school->resolvedHeadmasterTitle())
<x-layouts::app :title="'Profil ' . $institutionLabel">
    <div class="space-y-4">
        <x-ui.card title="Identitas Lembaga & Pimpinan" subtitle="Identitas, logo utama, dan istilah ini berlaku global untuk halaman masuk, menu aplikasi, template Excel, dan dokumen cetak" icon="account_balance">
            <div class="flex flex-wrap items-center gap-4 border-b border-base-300 pb-4">
                <x-ui.brand-logo :logoUrl="$school->resolvedAppLogoUrl()" :alt="'Logo ' . $school->name" sizeClass="h-20 w-20" iconClass="h-10 w-10" />
                <div class="space-y-1">
                    <p class="text-[11px] font-semibold uppercase tracking-wider text-primary">{{ $school->resolvedAppName() }}</p>
                    <p class="text-lg font-bold tracking-tight text-base-content">{{ $school->name }}</p>
                    <p class="text-xs text-base-content/70">{{ $school->address ?? '—' }} • {{ $school->phone ?? '—' }}</p>
                    <div class="flex flex-wrap items-center gap-2 pt-0.5">
                        @if ($school->nsm)
                            <x-ui.badge variant="neutral" size="xs" class="font-mono tabular-nums">NSM: {{ $school->nsm }}</x-ui.badge>
                        @endif
                        <x-ui.badge variant="neutral" size="xs" class="font-mono tabular-nums">NPSN: {{ $school->npsn ?? '—' }}</x-ui.badge>
                        <x-ui.badge variant="info" size="xs">{{ strtoupper($school->school_type ?? 'mts') }}</x-ui.badge>
                    </div>
                </div>
            </div>

            <form method="POST" action="{{ route('academic.school.update') }}" enctype="multipart/form-data" class="space-y-5 pt-2">
                @csrf
                @method('PUT')

                <div class="grid gap-3 md:grid-cols-2">
                    <x-ui.input :label="'Nama ' . $institutionLabel" name="name" :value="old('name', $school->name)" required />
                    <x-ui.input label="Alamat Lengkap" name="address" :value="old('address', $school->address)" />
                    <x-ui.input label="NSM / Nomor Statistik (Opsional)" name="nsm" :value="old('nsm', $school->nsm)" />
                    <x-ui.input label="NPSN" name="npsn" :value="old('npsn', $school->npsn)" />
                    <x-ui.input :label="$headmasterTitle" name="mudir" :value="old('mudir', $school->mudir)" />
                    <x-ui.input :label="'NIP ' . $headmasterTitle . ' (Opsional)'" name="mudir_nip" :value="old('mudir_nip', $school->mudir_nip)" placeholder="Kosongkan jika belum ada NIP" />
                    <x-ui.input label="Waka Kurikulum" name="curriculum_head" :value="old('curriculum_head', $school->curriculum_head)" />
                    <x-ui.input label="Nomor Telepon" name="phone" :value="old('phone', $school->phone)" />
                </div>

                <div class="space-y-3 border-t border-base-300 pt-4">
                    <div>
                        <h3 class="text-sm font-semibold text-base-content">Pengaturan White-Label &amp; Istilah Global</h3>
                        <p class="text-xs text-base-content/65">Sesuaikan nama aplikasi, logo utama, pesan bantuan masuk, serta sebutan peserta didik sesuai kebutuhan lembaga Anda.</p>
                    </div>

                    <div class="grid gap-3 md:grid-cols-2">
                        <x-ui.input label="Nama Aplikasi Web" name="app_name" :value="old('app_name', $school->app_name)" placeholder="Contoh: Rapor Digital" />
                        <x-ui.input label="Slogan / Tagline Halaman Masuk" name="app_tagline" :value="old('app_tagline', $school->app_tagline)" placeholder="Contoh: Sistem Pengolahan Nilai & Rapor Digital" />
                    </div>

                    <div class="grid gap-3 md:grid-cols-4">
                        <x-ui.select label="Jenjang Lembaga" name="school_type">
                            @foreach (\App\Modules\Academic\Support\EducationLevel::options($school->school_type ?? 'mts') as $slug => $label)
                                <option value="{{ $slug }}" @selected(old('school_type', $school->school_type ?? 'mts') === $slug)>{{ $label }}</option>
                            @endforeach
                        </x-ui.select>
                        <x-ui.input label="Sebutan Lembaga" name="institution_label" :value="old('institution_label', $school->resolvedInstitutionLabel())" placeholder="Madrasah atau Sekolah" />
                        <x-ui.input label="Sebutan Peserta Didik" name="student_label" :value="old('student_label', $school->resolvedStudentLabel())" placeholder="Santri atau Siswa" />
                        <x-ui.input label="Sebutan Pimpinan" name="headmaster_title" :value="old('headmaster_title', $school->resolvedHeadmasterTitle())" placeholder="Kepala Madrasah / Kepala Sekolah / Mudir" />
                    </div>

                    <div class="grid gap-3 md:grid-cols-2">
                        <x-ui.input
                            label="Pesan Bantuan Lupa Kata Sandi (Halaman Masuk)"
                            name="login_help_text"
                            :value="old('login_help_text', $school->login_help_text)"
                            placeholder="Kosongkan untuk teks standar otomatis"
                        />
                        <x-ui.input
                            label="Kata Sandi Bawaan Akun Guru Baru (Opsional)"
                            name="default_user_password"
                            :value="old('default_user_password', $school->default_user_password)"
                            placeholder="Kosongkan untuk memakai sandi standar"
                            hint="Minimal 8 karakter; dipakai saat tambah/impor guru tanpa sandi khusus"
                        />
                    </div>

                    <div class="grid gap-3 md:grid-cols-2 md:items-end">
                        <x-ui.input
                            label="Unggah Logo Utama Lembaga (PNG/JPG/WEBP, maks 2 MB)"
                            name="app_logo_file"
                            type="file"
                            accept="image/png,image/jpeg,image/webp"
                            hint="Ditampilkan di halaman login, sidebar, ikon tab browser, dan logo bawaan rapor"
                        />
                        @if ($school->resolvedAppLogoUrl())
                            <div class="pb-1">
                                <x-ui.checkbox name="remove_app_logo" value="1" label="Hapus logo utama saat ini (kembali ke ikon netral)" />
                            </div>
                        @endif
                    </div>
                </div>

                <div class="flex justify-end border-t border-base-300 pt-3">
                    <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan Profil</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts::app>
