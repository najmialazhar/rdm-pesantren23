<x-layouts::app title="Pengaturan">
    <div class="space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-box border border-base-300 bg-base-100 p-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button
                    :href="route('academic.index')"
                    :variant="$activeTab === 'pengaturan' ? 'primary' : 'ghost'"
                    size="sm"
                    icon="sliders"
                >
                    Pengaturan
                </x-ui.button>
                <x-ui.button
                    :href="route('academic.index', ['tab' => 'tahun-pelajaran'])"
                    :variant="$activeTab === 'tahun-pelajaran' ? 'primary' : 'ghost'"
                    size="sm"
                    icon="calendar"
                >
                    Master Tahun Pelajaran
                </x-ui.button>
            </div>

            @if ($activePeriod !== null)
                <x-ui.badge variant="primary" size="xs" class="tabular-nums">Aktif: {{ $activePeriod->label() }}</x-ui.badge>
            @endif
        </div>

        @if ($activeTab === 'pengaturan')
            <x-ui.card title="Pengaturan Periode Aktif" subtitle="Pilih Tahun Pelajaran dari Master Tahun Pelajaran serta Semester yang berjalan" icon="calendar">
                <x-slot:actions>
                    <x-ui.button :href="route('academic.index', ['tab' => 'tahun-pelajaran'])" variant="secondary" size="xs" outline icon="plus">
                        Kelola Tahun Pelajaran
                    </x-ui.button>
                </x-slot:actions>

                @if ($academicYears->isEmpty())
                    <x-ui.alert variant="warning">Belum ada Tahun Pelajaran terdaftar. Tambahkan di tab Master Tahun Pelajaran terlebih dahulu.</x-ui.alert>
                @else
                    <form method="POST" action="{{ route('academic.periods.activate-selection') }}" class="space-y-4">
                        @csrf

                        <div class="grid gap-4 md:grid-cols-2">
                            <x-ui.select label="Tahun Pelajaran Aktif" name="academic_year" required>
                                @foreach ($academicYears as $year)
                                    <option value="{{ $year }}" @selected(old('academic_year', $activePeriod?->academic_year) === $year)>
                                        {{ $year }}
                                    </option>
                                @endforeach
                            </x-ui.select>

                            <x-ui.select label="Semester Aktif" name="semester" required>
                                <option value="ganjil" @selected(old('semester', $activePeriod?->semester ?? 'ganjil') === 'ganjil')>Ganjil</option>
                                <option value="genap" @selected(old('semester', $activePeriod?->semester ?? 'ganjil') === 'genap')>Genap</option>
                            </x-ui.select>
                        </div>

                        <div class="rounded-field border border-base-300 rdm-surface-low p-3 text-xs text-base-content/75">
                            Saat berpindah antar semester (<strong>Ganjil ↔ Genap</strong>) dalam tahun pelajaran yang sama, daftar rombel, wali kelas, anggota santri, dan pengampu otomatis terbawa dengan nilai/absensi baru yang bersih. Untuk kenaikan tingkat ke tahun ajaran baru, gunakan tab <strong>Master Tahun Pelajaran</strong>.
                        </div>

                        <div class="flex justify-end border-t border-base-300 pt-3">
                            <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan Pengaturan</x-ui.button>
                        </div>
                    </form>
                @endif
            </x-ui.card>
        @else
            <x-ui.card title="Master Tahun Pelajaran & Riwayat" subtitle="Daftarkan tahun pelajaran baru atau aktifkan periode berjalan dan arsip tahun sebelumnya" icon="assignment">
                <x-slot:actions>
                    <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-ta').showModal()">
                        Tambah Tahun Pelajaran
                    </x-ui.button>
                </x-slot:actions>

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Tahun Pelajaran</th>
                            <th>Semester</th>
                            <th>Jumlah Rombel</th>
                            <th>Status</th>
                            <th class="text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($periods as $period)
                            <tr>
                                <td class="font-mono text-sm font-semibold tabular-nums">{{ $period->academic_year }}</td>
                                <td>{{ ucfirst($period->semester) }}</td>
                                <td class="tabular-nums">{{ $period->classrooms_count }} rombel</td>
                                <td>
                                    @if ($period->is_active)
                                        <x-ui.badge variant="success" size="xs">Aktif</x-ui.badge>
                                    @elseif ($period->classrooms_count > 0)
                                        <x-ui.badge variant="neutral" size="xs">Arsip</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="info" size="xs">Terdaftar</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right">
                                    @if ($period->is_active)
                                        <span class="text-xs text-base-content/50">Sedang Berjalan</span>
                                    @elseif ($activePeriod !== null && $period->academic_year === $activePeriod->academic_year)
                                        <form method="POST" action="{{ route('academic.periods.activate', $period) }}" class="inline">
                                            @csrf
                                            <x-ui.button type="submit" variant="secondary" size="xs" outline>Aktifkan</x-ui.button>
                                        </form>
                                    @elseif ($period->classrooms_count === 0)
                                        <form
                                            method="POST"
                                            action="{{ route('academic.periods.master.destroy', $period) }}"
                                            class="inline"
                                            data-confirm="Hapus tahun pelajaran terdaftar ini?"
                                            data-confirm-title="Hapus Tahun Pelajaran"
                                            data-confirm-label="Ya, Hapus"
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <x-ui.button type="submit" variant="ghost" size="xs" class="text-error" icon="trash">Hapus</x-ui.button>
                                        </form>
                                    @else
                                        <x-ui.badge variant="neutral" size="xs">Tersimpan</x-ui.badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-sm text-base-content/60">Belum ada data tahun pelajaran.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </x-ui.card>

            @if ($activePeriod !== null)
                <x-ui.card title="Buka Tahun Ajaran Baru" subtitle="Naikkan santri secara otomatis ke tahun pelajaran berikutnya tanpa menduplikasi biodata atau mengubah arsip tahun lalu" icon="school">
                    <x-slot:actions>
                        <x-ui.badge :variant="$gradingReadiness['total'] > 0 && $gradingReadiness['submitted'] === $gradingReadiness['total'] ? 'success' : 'warning'" size="xs" class="tabular-nums">
                            Nilai Terkirim: {{ $gradingReadiness['submitted'] }} / {{ $gradingReadiness['total'] }} mapel
                        </x-ui.badge>
                    </x-slot:actions>

                    @if ($activePeriod->semester !== 'genap')
                        <x-ui.alert variant="warning">
                            Proses <strong>Buka Tahun Ajaran Baru</strong> dikunci selama masih <strong>Semester Ganjil</strong>. Pindahkan ke <strong>Semester Genap</strong> terlebih dahulu di tab Pengaturan setelah penilaian akhir tahun selesai.
                        </x-ui.alert>
                    @elseif ($targetAcademicYears->isEmpty())
                        <div class="flex flex-wrap items-center justify-between gap-3 rounded-box border border-base-300 rdm-surface-low p-4">
                            <p class="text-xs text-base-content/80">
                                Belum ada Tahun Pelajaran baru di <strong>Master Tahun Pelajaran</strong> yang siap dibuka. Tambahkan dulu (misal <strong>{{ $nextAcademicYear }}</strong>) agar muncul di pilihan dropdown.
                            </p>
                            <x-ui.button variant="primary" size="xs" icon="plus" onclick="document.getElementById('modal-tambah-ta').showModal()">
                                Tambah Tahun Pelajaran
                            </x-ui.button>
                        </div>
                    @else
                        @php
                            $activeGrades = \App\Modules\Academic\Support\EducationLevel::currentGrades();
                            $entryGrade = $activeGrades[0] ?? 'VII';
                            $graduationGrade = $activeGrades[count($activeGrades) - 1] ?? 'IX';
                            $promotableGrades = array_slice($activeGrades, 0, -1);
                            $upperGrades = array_slice($activeGrades, 1);
                            $promotableLabel = implode(', ', $promotableGrades);
                            $upperLabel = implode(', ', $upperGrades);
                        @endphp
                        <form
                            method="POST"
                            action="{{ route('academic.periods.transition') }}"
                            class="space-y-4"
                            data-confirm="Buka tahun ajaran baru? Peserta didik kelas {{ $promotableLabel }} akan naik tingkat otomatis, kelas {{ $graduationGrade }} lulus menjadi Alumni, dan arsip tahun berjalan tetap tersimpan aman."
                            data-confirm-title="Buka Tahun Ajaran Baru"
                            data-confirm-label="Ya, Buka Tahun Ajaran"
                            data-confirm-variant="warning"
                        >
                            @csrf

                            <div class="grid gap-3 md:grid-cols-4 md:items-end">
                                <x-ui.select label="Tahun Pelajaran Baru" name="academic_year" required>
                                    @foreach ($targetAcademicYears as $targetYear)
                                        <option value="{{ $targetYear }}" @selected(old('academic_year') === $targetYear)>
                                            {{ $targetYear }}
                                        </option>
                                    @endforeach
                                </x-ui.select>
                                <x-ui.select label="Semester Awal" name="semester" required>
                                    <option value="ganjil" @selected(old('semester', 'ganjil') === 'ganjil')>Ganjil</option>
                                    <option value="genap" @selected(old('semester') === 'genap')>Genap</option>
                                </x-ui.select>
                                <x-ui.input
                                    label="Konfirmasi Ketik Tahun"
                                    name="confirm_academic_year"
                                    :value="old('confirm_academic_year')"
                                    :placeholder="'Ketik ' . ($targetAcademicYears->first() ?? $nextAcademicYear)"
                                    required
                                />
                                <div class="pb-1">
                                    <x-ui.checkbox
                                        name="copy_assignments"
                                        value="1"
                                        label="Bawa guru pengampu (Draft)"
                                        :checked="old('copy_assignments', '1') === '1'"
                                    />
                                </div>
                            </div>

                            @if ($classrooms->isNotEmpty())
                                <div class="space-y-2">
                                    <div class="flex flex-wrap items-center justify-between gap-2">
                                        <p class="text-xs font-semibold text-base-content/75">Penyesuaian Kurikulum & Wali Kelas untuk Tahun Ajaran Baru</p>
                                        <span class="text-xs text-base-content/60">Kelas {{ $entryGrade }} ke kurikulum bawaan; kelas {{ $upperLabel }} mewarisi kurikulum angkatan sebelumnya.</span>
                                    </div>
                                    <x-ui.table zebra>
                                        <thead>
                                            <tr>
                                                <th>Rombel TA Baru</th>
                                                <th>Tingkat</th>
                                                <th>Kurikulum TA Baru</th>
                                                <th>Keterangan Santri</th>
                                                <th>Wali Kelas TA Baru</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($classrooms as $classroom)
                                                @php($nextLevel = \App\Modules\Academic\Support\EducationLevel::nextGrade((string) $classroom->grade_level))
                                                @php($nextGrade = $nextLevel !== null ? "Naik ke {$nextLevel}" : 'Lulus ke Alumni')
                                                @php($suggestedCurriculumId = (int) old("curriculums.{$classroom->id}", $transitionCurriculumDefaults[$classroom->id] ?? $classroom->curriculum_id))
                                                <tr>
                                                    <td class="font-semibold">{{ $classroom->name }}</td>
                                                    <td>Kelas {{ $classroom->grade_level }}</td>
                                                    <td class="w-52">
                                                        <x-ui.select name="curriculums[{{ $classroom->id }}]" size="xs">
                                                            @foreach ($curriculums as $curriculum)
                                                                <option value="{{ $curriculum->id }}" @selected($suggestedCurriculumId === $curriculum->id)>
                                                                    {{ $curriculum->name }}
                                                                </option>
                                                            @endforeach
                                                        </x-ui.select>
                                                    </td>
                                                    <td class="text-xs text-base-content/70">
                                                        {{ $classroom->enrollments_count }} santri saat ini ({{ $nextGrade }})
                                                    </td>
                                                    <td class="w-72">
                                                        <x-ui.select
                                                            name="homerooms[{{ $classroom->id }}]"
                                                            size="xs"
                                                            placeholder="Pilih wali kelas (sebelumnya: {{ $classroom->homeroomTeacher?->name ?? 'Belum ada' }})"
                                                            data-homeroom-select
                                                            data-homeroom-group="transition"
                                                            data-classroom-id="{{ $classroom->id }}"
                                                            data-classroom-name="{{ $classroom->name }}"
                                                        >
                                                            @foreach ($teachers as $teacher)
                                                                <option
                                                                    value="{{ $teacher->id }}"
                                                                    data-teacher-name="{{ $teacher->name }}"
                                                                    @selected((int) old("homerooms.{$classroom->id}") === $teacher->id)
                                                                >
                                                                    {{ $teacher->name }}
                                                                </option>
                                                            @endforeach
                                                        </x-ui.select>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </x-ui.table>
                                </div>
                            @endif

                            @if ($retainingCandidates->isNotEmpty())
                                <details class="collapse collapse-arrow rounded-box border border-base-300 bg-base-100">
                                    <summary class="collapse-title text-xs font-semibold text-base-content/80">
                                        Pengecualian Tinggal Kelas (Opsional — centang hanya jika ada santri yang tidak naik tingkat)
                                    </summary>
                                    <div class="collapse-content pt-1">
                                        <div class="grid max-h-56 gap-2 overflow-y-auto sm:grid-cols-2 lg:grid-cols-3">
                                            @foreach ($retainingCandidates as $candidate)
                                                @php($student = $candidate->student)
                                                <div class="rounded-field border border-base-300 rdm-surface-low px-2.5 py-1.5">
                                                    <x-ui.checkbox
                                                        name="retained_student_ids[]"
                                                        :value="$student->id"
                                                        :label="$student->name . ' (' . ($candidate->classroom?->name ?? '-') . ')'"
                                                        :checked="in_array($student->id, array_map('intval', old('retained_student_ids', [])), true)"
                                                    />
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </details>
                            @endif

                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-base-300 pt-3">
                                <p class="text-xs text-base-content/65">
                                    Setelah aktif, admin cukup menambahkan santri baru kelas VII. Untuk menata ulang rombel paralel setingkat (misal VIII A ↔ VIII B), gunakan menu <strong>Santri → Pindah Kelas</strong>. Nilai, SIA, dan catatan dimulai bersih dari nol.
                                </p>
                                <x-ui.button type="submit" variant="primary" size="sm" icon="check_circle">
                                    Proses &amp; Aktifkan Tahun Ajaran Baru
                                </x-ui.button>
                            </div>
                        </form>
                    @endif
                </x-ui.card>
            @endif
        @endif

        <x-ui.modal id="modal-tambah-ta" title="Tambah Tahun Pelajaran">
            <form method="POST" action="{{ route('academic.periods.master.store') }}" class="space-y-3">
                @csrf
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Tahun Pelajaran" name="academic_year" :value="old('academic_year', $nextAcademicYear)" placeholder="Contoh: 2026/2027" required />
                    <x-ui.select label="Semester Awal" name="semester" required>
                        <option value="ganjil" @selected(old('semester', 'ganjil') === 'ganjil')>Ganjil</option>
                        <option value="genap" @selected(old('semester') === 'genap')>Genap</option>
                    </x-ui.select>
                </div>

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-ta').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="primary" icon="save">Simpan ke Master</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>

    @include('academic.partials.homeroom-unique-select-script')
</x-layouts::app>
