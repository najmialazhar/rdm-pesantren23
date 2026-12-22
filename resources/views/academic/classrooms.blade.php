<x-layouts::app title="Kelas / Rombel">
    @php($assignedHomeroomsByTeacher = $classrooms->whereNotNull('homeroom_teacher_id')->keyBy('homeroom_teacher_id'))
    <div class="space-y-4">
        <x-ui.card title="Daftar Rombongan Belajar & Wali Kelas" subtitle="Pilih kurikulum dan wali kelas langsung pada kolom dropdown lalu klik simpan" icon="domain">
            <x-slot:actions>
                <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-kelas').showModal()">
                    Tambah Rombel
                </x-ui.button>
            </x-slot:actions>

            <form method="POST" action="{{ route('academic.classrooms.homerooms.update') }}" class="space-y-4">
                @csrf
                @method('PUT')

                <div x-data="rdmClientTable({ totalRows: {{ $classrooms->count() }} })" class="space-y-2">
                <x-ui.client-pagination selectId="classrooms-per-page" position="top" />
                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Nama Rombel</th>
                            <th>Tingkat</th>
                            <th>Kurikulum</th>
                            <th>Jumlah Santri</th>
                            <th>Wali Kelas</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($classrooms as $classroom)
                            <tr x-show="isRowVisible({{ $loop->index }})">
                                <td class="font-semibold">{{ $classroom->name }}</td>
                                <td>Kelas {{ $classroom->grade_level }}</td>
                                <td class="w-56">
                                    <x-ui.select name="curriculums[{{ $classroom->id }}]" size="xs">
                                        @foreach ($curriculums as $curriculum)
                                            <option value="{{ $curriculum->id }}" @selected((int) $classroom->curriculum_id === $curriculum->id)>
                                                {{ $curriculum->name }}
                                            </option>
                                        @endforeach
                                    </x-ui.select>
                                </td>
                                <td>{{ $classroom->enrollments_count }} santri</td>
                                <td class="w-72">
                                    @php($selectedTeacherId = old('homerooms.' . $classroom->id, $classroom->homeroom_teacher_id))
                                    <x-ui.select
                                        name="homerooms[{{ $classroom->id }}]"
                                        size="xs"
                                        placeholder="Belum ditentukan"
                                        data-homeroom-select
                                        data-homeroom-group="classrooms"
                                        data-classroom-id="{{ $classroom->id }}"
                                        data-classroom-name="{{ $classroom->name }}"
                                    >
                                        @foreach ($teachers as $teacher)
                                            @php($assignedRoom = $assignedHomeroomsByTeacher->get($teacher->id))
                                            @php($isAssignedElsewhere = $assignedRoom !== null && $assignedRoom->id !== $classroom->id)
                                            <option
                                                value="{{ $teacher->id }}"
                                                data-teacher-name="{{ $teacher->name }}"
                                                @selected((string) $selectedTeacherId === (string) $teacher->id)
                                                @disabled($isAssignedElsewhere)
                                            >
                                                {{ $isAssignedElsewhere ? $teacher->name . ' (Wali ' . $assignedRoom->name . ')' : $teacher->name }}
                                            </option>
                                        @endforeach
                                    </x-ui.select>
                                </td>
                                <td>
                                    <x-ui.dropdown :id="'aksi-rombel-' . $classroom->id" label="Aksi" size="xs">
                                        <li>
                                            <a href="{{ route('academic.classrooms.edit', $classroom) }}">Ubah Rombel</a>
                                        </li>
                                        @if (($classroom->total_enrollments_count ?? $classroom->enrollments_count) === 0 && ($classroom->teaching_assignments_count ?? 0) === 0)
                                            <li>
                                                <x-ui.button
                                                    type="button"
                                                    variant="ghost"
                                                    size="xs"
                                                    class="w-full justify-start text-error"
                                                    data-confirm-target="hapus-rombel-{{ $classroom->id }}"
                                                    data-confirm="Hapus rombel {{ $classroom->name }}?"
                                                    data-confirm-title="Hapus Rombel"
                                                    data-confirm-label="Ya, Hapus"
                                                >
                                                    Hapus Rombel
                                                </x-ui.button>
                                            </li>
                                        @endif
                                    </x-ui.dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada rombel pada periode aktif.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.client-pagination selectId="classrooms-per-page" />
                </div>

                @if ($classrooms->isNotEmpty())
                    <div class="flex justify-end border-t border-base-300 pt-3">
                        <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan Pengaturan Rombel</x-ui.button>
                    </div>
                @endif
            </form>

            @foreach ($classrooms as $classroom)
                @if (($classroom->total_enrollments_count ?? $classroom->enrollments_count) === 0 && ($classroom->teaching_assignments_count ?? 0) === 0)
                    <form id="hapus-rombel-{{ $classroom->id }}" method="POST" action="{{ route('academic.classrooms.destroy', $classroom) }}" class="hidden">
                        @csrf
                        @method('DELETE')
                    </form>
                @endif
            @endforeach
        </x-ui.card>

        <x-ui.modal id="modal-tambah-kelas" title="Tambah Rombel Baru">
            <form method="POST" action="{{ route('academic.classrooms.store') }}" class="space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    @php($gradeLevels = \App\Modules\Academic\Support\EducationLevel::currentGrades())
                    <x-ui.select label="Tingkat" name="grade_level" required>
                        @foreach ($gradeLevels as $gradeOption)
                            <option value="{{ $gradeOption }}" @selected(old('grade_level') === $gradeOption)>Kelas {{ $gradeOption }}</option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.input label="Nama Rombel" name="name" :value="old('name')" :placeholder="'Contoh: ' . ($gradeLevels[0] ?? 'VII') . ' B'" required />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.select label="Kurikulum" name="curriculum_id" required>
                        @foreach ($curriculums as $curriculum)
                            <option value="{{ $curriculum->id }}" @selected((int) old('curriculum_id', $selectedCurriculum?->id) === $curriculum->id)>
                                {{ $curriculum->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                    <x-ui.select label="Wali Kelas" name="homeroom_teacher_id" placeholder="Pilih wali kelas">
                        @foreach ($teachers as $teacher)
                            @php($assignedRoom = $assignedHomeroomsByTeacher->get($teacher->id))
                            <option
                                value="{{ $teacher->id }}"
                                @selected((int) old('homeroom_teacher_id') === $teacher->id)
                                @disabled($assignedRoom !== null)
                            >
                                {{ $assignedRoom !== null ? $teacher->name . ' (Wali ' . $assignedRoom->name . ')' : $teacher->name }}
                            </option>
                        @endforeach
                    </x-ui.select>
                </div>

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-kelas').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Rombel</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>

    @include('academic.partials.homeroom-unique-select-script')
</x-layouts::app>
