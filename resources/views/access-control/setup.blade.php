<x-layouts::guest title="Aktivasi Awal Lembaga" :split="false">
    <x-ui.card
        title="Aktivasi Awal Lembaga"
        subtitle="Siapkan identitas lembaga, logo utama, dan akun Super Admin untuk instalasi baru"
        icon="admin_panel_settings"
    >
        <form method="POST" action="{{ route('setup.store') }}" enctype="multipart/form-data" class="space-y-4">
            @csrf

            <div class="space-y-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">1. Identitas Lembaga</p>

                <x-ui.input label="Nama Sekolah / Madrasah" name="name" :value="old('name')" placeholder="Contoh: MTs / SMP Harapan Bangsa" required autofocus />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.select label="Jenjang Lembaga" name="school_type">
                        @foreach (\App\Modules\Academic\Support\EducationLevel::options() as $slug => $label)
                            <option value="{{ $slug }}" @selected(old('school_type', 'mts') === $slug)>{{ $label }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input label="Nama Aplikasi Web (Opsional)" name="app_name" :value="old('app_name')" placeholder="Bawaan: Rapor Digital" />
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="NPSN (Opsional)" name="npsn" :value="old('npsn')" placeholder="Contoh: 20212345" />
                    <x-ui.input label="NSM (Opsional)" name="nsm" :value="old('nsm')" placeholder="Contoh: 121232040001" />
                </div>

                <x-ui.input label="Alamat Singkat (Opsional)" name="address" :value="old('address')" placeholder="Jl. Pendidikan No. 1" />

                <x-ui.input
                    label="Unggah Logo Lembaga (Opsional, PNG/JPG/WEBP maks 2 MB)"
                    name="app_logo_file"
                    type="file"
                    accept="image/png,image/jpeg,image/webp"
                />
            </div>

            <div class="space-y-3 border-t border-base-300 pt-3">
                <p class="text-xs font-semibold uppercase tracking-wider text-primary">2. Akun Super Admin Utama</p>

                <x-ui.input label="Nama Lengkap Admin Utama" name="admin_name" :value="old('admin_name')" placeholder="Nama Operator / Kepala TU" required />

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Email Masuk" name="admin_email" type="email" :value="old('admin_email')" placeholder="admin@sekolah.sch.id" required />
                    <x-ui.input label="ID / NUPTK Masuk (Opsional)" name="admin_nuptk" :value="old('admin_nuptk')" placeholder="Otomatis pakai NPSN & NSM jika kosong" />
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Kata Sandi" name="admin_password" type="password" autocomplete="new-password" revealable required />
                    <x-ui.input label="Konfirmasi Kata Sandi" name="admin_password_confirmation" type="password" autocomplete="new-password" revealable required />
                </div>
            </div>

            <div class="flex items-center justify-end border-t border-base-300 pt-3">
                <x-ui.button type="submit" variant="primary" size="sm" icon="check_circle">Simpan &amp; Aktifkan</x-ui.button>
            </div>
        </form>
    </x-ui.card>
</x-layouts::guest>
