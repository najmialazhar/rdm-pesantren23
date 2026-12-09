@php
    $isEdit = $student !== null;
    $showClassroom = $showClassroomSelect ?? false;
    $religionOptions = \App\Modules\Students\Models\Student::religionOptions();
    $familyStatusOptions = \App\Modules\Students\Models\Student::familyStatusOptions();
    $jobOptions = \App\Modules\Students\Models\Student::jobOptions();
@endphp

<div class="space-y-5">
    <div class="space-y-3 rounded-box border border-base-300 bg-base-200/30 p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-primary">1. Identitas Pribadi Santri</p>

        <div class="grid gap-3 md:grid-cols-3">
            <x-ui.input
                label="NIS (Opsional)"
                name="nis"
                :value="old('nis', $student?->nis)"
                placeholder="Kosongkan jika belum ada NIS"
            />
            <x-ui.input
                label="NISN"
                name="nisn"
                :value="old('nisn', $student?->nisn)"
                placeholder="10 digit NISN"
                hint="10 digit NISN berdasarkan data vervalpd"
                required
            />
            @if ($showClassroom)
                <x-ui.select label="Rombel Penempatan" name="classroom_id" :required="! $isEdit" placeholder="Pilih rombel">
                    @foreach ($classrooms ?? [] as $room)
                        <option value="{{ $room->id }}" @selected((int) old('classroom_id', $currentClassroomId ?? null) === $room->id)>
                            {{ $room->name }}
                        </option>
                    @endforeach
                </x-ui.select>
            @else
                <x-ui.select label="Agama" name="religion">
                    @foreach ($religionOptions as $option)
                        <option value="{{ $option }}" @selected(old('religion', $student?->religion ?? 'Islam') === $option)>{{ $option }}</option>
                    @endforeach
                </x-ui.select>
            @endif
        </div>

        <div class="grid gap-3 md:grid-cols-3">
            <div class="md:col-span-2">
                <x-ui.input
                    label="Nama Lengkap Santri"
                    name="name"
                    :value="old('name', $student?->name)"
                    placeholder="Nama lengkap sesuai Kartu Keluarga atau ijazah"
                    hint="Nama sesuai Kartu Keluarga atau ijazah"
                    required
                />
            </div>
            <x-ui.select label="Jenis Kelamin" name="gender" required>
                <option value="L" @selected(old('gender', $student?->gender ?? 'L') === 'L')>Laki-laki</option>
                <option value="P" @selected(old('gender', $student?->gender) === 'P')>Perempuan</option>
            </x-ui.select>
        </div>

        <div class="grid gap-3 md:grid-cols-3">
            <x-ui.input label="Tempat Lahir" name="birth_place" :value="old('birth_place', $student?->birth_place)" placeholder="Contoh: Bandung" />
            <x-ui.input label="Tanggal Lahir" name="birth_date" type="date" :value="old('birth_date', $student?->birth_date?->format('Y-m-d'))" />
            @if ($showClassroom)
                <x-ui.select label="Agama" name="religion">
                    @foreach ($religionOptions as $option)
                        <option value="{{ $option }}" @selected(old('religion', $student?->religion ?? 'Islam') === $option)>{{ $option }}</option>
                    @endforeach
                </x-ui.select>
            @endif
        </div>

        <div class="grid gap-3 md:grid-cols-3">
            <x-ui.select label="Status Keluarga" name="family_status" placeholder="Pilih status keluarga">
                @foreach ($familyStatusOptions as $option)
                    <option value="{{ $option }}" @selected(old('family_status', $student?->family_status) === $option)>{{ $option }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input label="Anak Ke" name="birth_order" type="number" min="1" max="25" :value="old('birth_order', $student?->birth_order)" placeholder="1" />
            <x-ui.input label="Telpon Santri" name="phone" :value="old('phone', $student?->phone)" placeholder="Contoh: 0812xxxxxxxx" />
        </div>

        <x-ui.textarea label="Alamat Santri" name="address" rows="2" placeholder="Alamat domisili santri lengkap">{{ old('address', $student?->address) }}</x-ui.textarea>
    </div>

    <div class="space-y-3 rounded-box border border-base-300 bg-base-200/30 p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-primary">2. Asal Sekolah & Penerimaan</p>

        <div class="grid gap-3 md:grid-cols-3">
            <x-ui.input label="Sekolah Nama Asal" name="origin_school" :value="old('origin_school', $student?->origin_school)" placeholder="Masukkan nama sekolah/madrasah asal" />
            <x-ui.input label="Tanggal Diterima" name="accepted_date" type="date" :value="old('accepted_date', $student?->accepted_date?->format('Y-m-d'))" />
            <x-ui.select label="Terima di Kelas" name="accepted_grade" placeholder="Pilih tingkat">
                @foreach (\App\Modules\Academic\Support\EducationLevel::currentGrades() as $gradeOption)
                    <option value="{{ $gradeOption }}" @selected(old('accepted_grade', $student?->accepted_grade) === $gradeOption)>Kelas {{ $gradeOption }}</option>
                @endforeach
            </x-ui.select>
        </div>
    </div>

    <div class="space-y-3 rounded-box border border-base-300 bg-base-200/30 p-4">
        <p class="text-xs font-semibold uppercase tracking-wide text-primary">3. Data Orang Tua & Wali</p>

        <div class="grid gap-3 md:grid-cols-2">
            <x-ui.input label="Nama Ayah" name="father_name" :value="old('father_name', $student?->father_name)" placeholder="Nama ayah kandung" />
            <x-ui.select label="Pekerjaan Ayah" name="father_job" placeholder="Pilih pekerjaan ayah">
                @foreach ($jobOptions as $job)
                    <option value="{{ $job }}" @selected(old('father_job', $student?->father_job) === $job)>{{ $job }}</option>
                @endforeach
            </x-ui.select>
            <x-ui.input label="Nama Ibu" name="mother_name" :value="old('mother_name', $student?->mother_name)" placeholder="Nama ibu kandung" />
            <x-ui.select label="Pekerjaan Ibu" name="mother_job" placeholder="Pilih pekerjaan ibu">
                @foreach ($jobOptions as $job)
                    <option value="{{ $job }}" @selected(old('mother_job', $student?->mother_job) === $job)>{{ $job }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <x-ui.textarea label="Alamat Orang Tua" name="parent_address" rows="2" placeholder="Alamat lengkap orang tua santri">{{ old('parent_address', $student?->parent_address) }}</x-ui.textarea>

        <div class="grid gap-3 border-t border-base-300 pt-3 md:grid-cols-2">
            <x-ui.input label="Nama Wali (Opsional)" name="guardian_name" :value="old('guardian_name', $student?->guardian_name)" placeholder="Masukkan nama wali" />
            <x-ui.select label="Pekerjaan Wali (Opsional)" name="guardian_job" placeholder="Pilih pekerjaan wali">
                @foreach ($jobOptions as $job)
                    <option value="{{ $job }}" @selected(old('guardian_job', $student?->guardian_job) === $job)>{{ $job }}</option>
                @endforeach
            </x-ui.select>
        </div>

        <x-ui.textarea label="Alamat Wali (Opsional)" name="guardian_address" rows="2" placeholder="Masukkan alamat wali">{{ old('guardian_address', $student?->guardian_address) }}</x-ui.textarea>
    </div>
</div>
