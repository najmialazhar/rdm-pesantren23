<x-layouts::app title="Tugas Tambahan — Ekstrakurikuler">
    <div class="space-y-4">
        @if ($activeExtracurricular === null)
            <x-ui.card title="Penilaian Pembina Ekstrakurikuler">
                <x-ui.alert variant="warning">Belum ada kegiatan ekstrakurikuler yang terdaftar.</x-ui.alert>
            </x-ui.card>
        @else
            @php
                $availableClassrooms = $availableStudentsForExtracurricular
                    ->map(static fn ($enrollment): ?array => $enrollment->classroom !== null
                        ? ['id' => (string) $enrollment->classroom->id, 'name' => $enrollment->classroom->name]
                        : null)
                    ->filter()
                    ->unique('id')
                    ->sortBy('name')
                    ->values();

                $availableStudentsMeta = $availableStudentsForExtracurricular->map(static fn ($enrollment): array => [
                    'id' => (string) $enrollment->student_id,
                    'classroom_id' => (string) ($enrollment->classroom_id ?? ''),
                    'search' => mb_strtolower(($enrollment->student?->nisn ?? $enrollment->student?->nis ?? '') . ' ' . ($enrollment->student?->name ?? '') . ' ' . ($enrollment->classroom?->name ?? '')),
                ])->values();
            @endphp

            <x-ui.card :title="'Penilaian Pembina Ekstrakurikuler — ' . $activeExtracurricular->name" subtitle="Input nilai dan predikat peserta kegiatan ekstrakurikuler" icon="sports_martial_arts">
                <x-slot:actions>
                    @if ($myExtracurriculars->count() > 1)
                        <form method="GET" action="{{ route('homeroom.extracurricular-duty') }}" class="flex items-center gap-2">
                            <x-ui.select name="ekskul" size="xs" onchange="this.form.submit()">
                                @foreach ($myExtracurriculars as $ekskul)
                                    <option value="{{ $ekskul->id }}" @selected($ekskul->id === $activeExtracurricular->id)>
                                        {{ $ekskul->name }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </form>
                    @endif
                    <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-peserta-ekskul').showModal()">
                        Tambah Peserta
                    </x-ui.button>
                </x-slot:actions>

                <form method="POST" action="{{ route('homeroom.extracurricular-duty.save', $activeExtracurricular) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    <div x-data="rdmClientTable({ totalRows: {{ $extracurricularMembers->count() }} })" class="space-y-2">
                    <x-ui.client-pagination selectId="ekskul-duty-per-page" position="top" />
                    <x-ui.table zebra>
                        <thead>
                            <tr>
                                <th class="whitespace-nowrap">NISN / NIS</th>
                                <th class="whitespace-nowrap">Nama Santri</th>
                                <th>Rombel</th>
                                <th class="w-24 text-center">Nilai</th>
                                <th class="w-40">Predikat</th>
                                <th>Keterangan</th>
                                <th class="w-24">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($extracurricularMembers as $member)
                                @php($currentEnrollment = $member->student?->enrollments?->first())
                                <tr x-show="isRowVisible({{ $loop->index }})">
                                    <td class="whitespace-nowrap font-mono text-xs tabular-nums">{{ $member->student?->nisn ?? $member->student?->nis ?? '—' }}</td>
                                    <td class="whitespace-nowrap font-medium">{{ $member->student?->name ?? '—' }}</td>
                                    <td><x-ui.badge variant="neutral" size="xs">{{ $currentEnrollment?->classroom?->name ?? '—' }}</x-ui.badge></td>
                                    <td class="text-center">
                                        <div class="mx-auto w-16">
                                            <x-ui.input
                                                name="records[{{ $member->id }}][score]"
                                                type="text"
                                                inputmode="numeric"
                                                pattern="[0-9]*"
                                                maxlength="3"
                                                autocomplete="off"
                                                size="xs"
                                                class="px-1 text-center font-mono tabular-nums"
                                                :value="$member->score ?? ''"
                                                oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)"
                                            />
                                        </div>
                                    </td>
                                    <td>
                                        <x-ui.select name="records[{{ $member->id }}][predicate]" size="xs">
                                            <option value="Sangat Baik" @selected($member->predicate === 'Sangat Baik')>Sangat Baik</option>
                                            <option value="Baik" @selected($member->predicate === 'Baik' || $member->predicate === null)>Baik</option>
                                            <option value="Cukup" @selected($member->predicate === 'Cukup')>Cukup</option>
                                            <option value="Kurang" @selected($member->predicate === 'Kurang')>Kurang</option>
                                        </x-ui.select>
                                    </td>
                                    <td>
                                        <x-ui.input
                                            name="records[{{ $member->id }}][note]"
                                            size="xs"
                                            :value="$member->note ?? ''"
                                            placeholder="Catatan keaktifan..."
                                        />
                                    </td>
                                    <td>
                                        <x-ui.button
                                            type="button"
                                            variant="ghost"
                                            size="xs"
                                            class="text-error"
                                            data-confirm-target="hapus-peserta-ekskul-{{ $member->id }}"
                                            data-confirm="Keluarkan {{ $member->student?->name ?? 'santri ini' }} dari {{ $activeExtracurricular->name }}?"
                                            data-confirm-title="Keluarkan Peserta Ekskul"
                                            data-confirm-label="Ya, Keluarkan"
                                        >
                                            Keluarkan
                                        </x-ui.button>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="7" class="text-center text-sm text-base-content/60">Belum ada peserta pada ekstrakurikuler ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>

                    <x-ui.client-pagination selectId="ekskul-duty-per-page" />
                    </div>

                    @if ($extracurricularMembers->isNotEmpty())
                        <div class="flex justify-end border-t border-base-300 pt-3">
                            <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan Nilai Ekskul</x-ui.button>
                        </div>
                    @endif
                </form>

                @foreach ($extracurricularMembers as $member)
                    <form
                        id="hapus-peserta-ekskul-{{ $member->id }}"
                        method="POST"
                        action="{{ route('homeroom.extracurricular-duty.remove', [$activeExtracurricular, $member]) }}"
                        class="hidden"
                    >
                        @csrf
                        @method('DELETE')
                    </form>
                @endforeach
            </x-ui.card>

            <x-ui.modal id="modal-tambah-peserta-ekskul" title="Tambah Peserta Ekstrakurikuler" maxWidth="4xl">
                @if ($availableStudentsForExtracurricular->isEmpty())
                    <x-ui.alert variant="info">Seluruh santri aktif sudah terdaftar pada ekstrakurikuler ini.</x-ui.alert>
                    <div class="mt-3 flex justify-end border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-peserta-ekskul').close()">Tutup</x-ui.button>
                    </div>
                @else
                    <form
                        method="POST"
                        action="{{ route('homeroom.extracurricular-duty.enroll', $activeExtracurricular) }}"
                        x-data="{
                            students: @js($availableStudentsMeta),
                            classroomFilter: '',
                            search: '',
                            selectedIds: [],
                            matches(student) {
                                if (this.classroomFilter !== '' && student.classroom_id !== this.classroomFilter) {
                                    return false;
                                }
                                const q = this.search.trim().toLowerCase();
                                return q === '' || student.search.includes(q);
                            },
                            visibleIds() {
                                return this.students.filter((s) => this.matches(s)).map((s) => s.id);
                            },
                            selectAllVisible() {
                                const merged = new Set([...this.selectedIds, ...this.visibleIds()]);
                                this.selectedIds = Array.from(merged);
                            },
                            clearVisible() {
                                const visible = new Set(this.visibleIds());
                                this.selectedIds = this.selectedIds.filter((id) => !visible.has(id));
                            }
                        }"
                        class="space-y-3"
                    >
                        @csrf

                        <div class="flex flex-wrap items-end justify-between gap-2">
                            <div class="flex flex-wrap items-end gap-2">
                                <div class="w-44">
                                    <x-ui.select label="Filter Rombel" size="xs" x-model="classroomFilter">
                                        <option value="">Semua Rombel</option>
                                        @foreach ($availableClassrooms as $room)
                                            <option value="{{ $room['id'] }}">{{ $room['name'] }}</option>
                                        @endforeach
                                    </x-ui.select>
                                </div>
                                <div class="w-56">
                                    <x-ui.input
                                        label="Cari Santri"
                                        size="xs"
                                        x-model="search"
                                        x-on:keydown.enter.prevent
                                        placeholder="NISN atau nama santri..."
                                    />
                                </div>
                            </div>

                            <div class="flex flex-wrap items-center gap-1.5">
                                <x-ui.button type="button" variant="secondary" size="xs" outline x-on:click="selectAllVisible()">
                                    Pilih Semua Tampil
                                </x-ui.button>
                                <x-ui.button type="button" variant="ghost" size="xs" x-on:click="clearVisible()">
                                    Batal Pilih
                                </x-ui.button>
                                <x-ui.badge variant="primary" size="sm" :soft="false" class="font-semibold">
                                    <span x-text="selectedIds.length + ' dipilih'">0 dipilih</span>
                                </x-ui.badge>
                            </div>
                        </div>

                        <div class="max-h-[45vh] overflow-y-auto">
                            <x-ui.table zebra pinRows>
                                <thead>
                                    <tr>
                                        <th class="w-12 text-center">Pilih</th>
                                        <th class="w-32 whitespace-nowrap">NISN / NIS</th>
                                        <th>Nama Santri</th>
                                        <th class="w-24">Rombel</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($availableStudentsForExtracurricular as $idx => $enrollment)
                                        @php($sid = (string) $enrollment->student_id)
                                        <tr x-show="matches(students[{{ $idx }}])">
                                            <td class="text-center">
                                                <x-ui.checkbox
                                                    name="student_ids[]"
                                                    value="{{ $sid }}"
                                                    x-model="selectedIds"
                                                />
                                            </td>
                                            <td class="whitespace-nowrap font-mono text-xs tabular-nums">{{ $enrollment->student?->nisn ?? $enrollment->student?->nis ?? '—' }}</td>
                                            <td class="font-medium">{{ $enrollment->student?->name }}</td>
                                            <td><x-ui.badge variant="neutral" size="xs">{{ $enrollment->classroom?->name ?? '—' }}</x-ui.badge></td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </x-ui.table>
                        </div>

                        <div class="flex items-center justify-between gap-2 border-t border-base-300 pt-3">
                            <span class="text-xs text-base-content/70">
                                Pilih beberapa rombel/santri sekaligus lalu klik daftar.
                            </span>
                            <div class="flex items-center gap-2">
                                <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-peserta-ekskul').close()">Tutup</x-ui.button>
                                <x-ui.button type="submit" variant="primary" icon="plus" x-bind:disabled="selectedIds.length === 0">
                                    <span x-text="selectedIds.length > 0 ? 'Daftarkan (' + selectedIds.length + ' Santri)' : 'Daftarkan Peserta'">Daftarkan Peserta</span>
                                </x-ui.button>
                            </div>
                        </div>
                    </form>
                @endif
            </x-ui.modal>
        @endif
    </div>
</x-layouts::app>
