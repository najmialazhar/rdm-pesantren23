<x-layouts::app title="Ubah Rombongan Belajar">
    <div class="space-y-4">
        @php($structureLocked = ($classroom->teaching_assignments_count ?? 0) > 0)
        <x-ui.card title="Ubah Rombongan Belajar" :subtitle="'Perbarui pengaturan rombel ' . $classroom->name . ' pada periode ' . ($classroom->period?->label() ?? 'aktif')" icon="domain">
            <x-slot:actions>
                <x-ui.button :href="route('academic.classrooms')" variant="ghost" size="xs" icon="arrow_left">Kembali</x-ui.button>
            </x-slot:actions>

            @if ($structureLocked)
                <x-ui.alert variant="info">
                    Rombel ini sudah memiliki penugasan guru atau nilai, sehingga <strong>Tingkat</strong> dan <strong>Kurikulum</strong> dikunci. Anda tetap dapat memperbarui <strong>Nama Rombel</strong> dan <strong>Wali Kelas</strong>.
                </x-ui.alert>
            @endif

            <form method="POST" action="{{ route('academic.classrooms.update', $classroom) }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Nama Rombel" name="name" :value="old('name', $classroom->name)" placeholder="Contoh: VII B" required />

                    @if ($structureLocked)
                        <div>
                            <x-ui.input type="hidden" name="grade_level" :value="$classroom->grade_level" />
                            <x-ui.input label="Tingkat (Terkunci)" name="grade_level_display" :value="'Kelas ' . $classroom->grade_level" disabled />
                        </div>
                    @else
                        <x-ui.select label="Tingkat" name="grade_level" required>
                            @foreach (\App\Modules\Academic\Support\EducationLevel::currentGrades() as $gradeOption)
                                <option value="{{ $gradeOption }}" @selected(old('grade_level', $classroom->grade_level) === $gradeOption)>Kelas {{ $gradeOption }}</option>
                            @endforeach
                        </x-ui.select>
                    @endif
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    @if ($structureLocked)
                        <div>
                            <x-ui.input type="hidden" name="curriculum_id" :value="$classroom->curriculum_id" />
                            <x-ui.input label="Kurikulum (Terkunci)" name="curriculum_display" :value="$classroom->curriculum?->name ?? '—'" disabled />
                        </div>
                    @else
                        <x-ui.select label="Kurikulum" name="curriculum_id" required>
                            @foreach ($curriculums as $curriculum)
                                <option value="{{ $curriculum->id }}" @selected((int) old('curriculum_id', $classroom->curriculum_id) === $curriculum->id)>
                                    {{ $curriculum->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    @endif

                    <x-ui.select label="Wali Kelas" name="homeroom_teacher_id" placeholder="Belum ditentukan">
                        @foreach ($teachers as $teacher)
                            @php($otherClassName = $otherHomeroomNamesByTeacherId[$teacher->id] ?? null)
                            <option
                                value="{{ $teacher->id }}"
                                @selected((int) old('homeroom_teacher_id', $classroom->homeroom_teacher_id) === $teacher->id)
                                @disabled($otherClassName !== null)
                            >
                                {{ $otherClassName !== null ? $teacher->name . ' (Wali ' . $otherClassName . ')' : $teacher->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button :href="route('academic.classrooms')" variant="ghost" size="sm">Batal</x-ui.button>
                    <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan Perubahan</x-ui.button>
                </div>
            </form>
        </x-ui.card>
    </div>
</x-layouts::app>
