<x-layouts::app title="Pindah Kelas">
    <div class="space-y-4">
        <x-ui.card title="Perpindahan Rombel Dalam Periode Berjalan" subtitle="Gunakan saat santri berpindah antar rombel setingkat (misal VII A ke VII B) pada periode akademik aktif" icon="arrow_right">
            <form
                method="POST"
                action="{{ route('students.transfers.store') }}"
                class="space-y-4"
                x-data="{
                    selectedStudentId: @js((string) old('student_id', '')),
                    selectedClassroomId: @js((string) old('to_classroom_id', '')),
                    studentGrades: @js($studentGrades),
                    studentClassrooms: @js($studentClassrooms),
                    classrooms: @js($classroomOptions),
                    get allowedClassrooms() {
                        const grade = this.studentGrades[this.selectedStudentId] ?? null;
                        const currentId = this.studentClassrooms[this.selectedStudentId] ?? null;
                        if (! grade) {
                            return this.classrooms;
                        }

                        return this.classrooms.filter((room) => room.grade_level === grade && room.id !== currentId);
                    },
                }"
                x-effect="if (selectedStudentId && selectedClassroomId && ! allowedClassrooms.some((room) => String(room.id) === selectedClassroomId)) { selectedClassroomId = ''; }"
            >
                @csrf
                <div class="grid gap-3 md:grid-cols-2 lg:grid-cols-4">
                    <x-ui.select label="Pilih Santri" name="student_id" placeholder="Pilih santri aktif" x-model="selectedStudentId" required>
                        @foreach ($allActiveEnrollments as $enrollment)
                            <option value="{{ $enrollment->student_id }}" @selected((int) old('student_id') === $enrollment->student_id)>
                                {{ $enrollment->student->name }} ({{ $enrollment->classroom?->name }})
                            </option>
                        @endforeach
                    </x-ui.select>
                    <div>
                        <x-ui.select label="Rombel Tujuan" name="to_classroom_id" placeholder="Pilih rombel tujuan" x-model="selectedClassroomId" required>
                            <template x-for="room in allowedClassrooms" :key="room.id">
                                <option
                                    :value="String(room.id)"
                                    :selected="String(room.id) === selectedClassroomId"
                                    x-text="`${room.name} (Kelas ${room.grade_level})`"
                                ></option>
                            </template>
                        </x-ui.select>
                        <p
                            x-cloak
                            x-show="selectedStudentId && allowedClassrooms.length === 0"
                            class="mt-1 text-xs text-warning"
                        >
                            Belum ada rombel paralel lain pada tingkat ini.
                        </p>
                    </div>
                    <x-ui.input label="Tanggal Pindah" name="transfer_date" type="date" :value="old('transfer_date', now()->format('Y-m-d'))" />
                    <x-ui.input label="Alasan Pindah" name="reason" :value="old('reason')" placeholder="Contoh: Penyesuaian rombel" />
                </div>

                <div class="flex justify-end border-t border-base-300 pt-3">
                    <x-ui.button type="submit" variant="primary" size="sm">Proses Pindah Kelas</x-ui.button>
                </div>
            </form>
        </x-ui.card>

        <x-ui.card title="Riwayat Pindah Kelas" subtitle="Catatan perpindahan rombel pada tahun pelajaran berjalan" icon="assignment">
            <x-ui.pagination :paginator="$transfers" position="top" />

            <x-ui.table zebra>
                <thead>
                    <tr>
                        <th>NIS</th>
                        <th>Nama Santri</th>
                        <th>Dari Rombel</th>
                        <th>Ke Rombel</th>
                        <th>Tanggal</th>
                        <th>Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($transfers as $item)
                        <tr>
                            <td class="font-mono text-xs">{{ $item->student?->nis ?? '—' }}</td>
                            <td class="font-medium">{{ $item->student?->name ?? '—' }}</td>
                            <td>{{ $item->fromClassroom?->name ?? '—' }}</td>
                            <td><x-ui.badge variant="primary" size="xs">{{ $item->toClassroom?->name ?? '—' }}</x-ui.badge></td>
                            <td>{{ $item->transfer_date?->format('d/m/Y') ?? '—' }}</td>
                            <td class="text-xs">{{ $item->reason ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada riwayat perpindahan rombel pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            <x-ui.pagination :paginator="$transfers" />
        </x-ui.card>
    </div>
</x-layouts::app>
