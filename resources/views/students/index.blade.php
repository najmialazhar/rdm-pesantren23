<x-layouts::app title="Data Santri">
    <div class="space-y-4">
        <x-ui.card title="Daftar Santri Aktif & Riwayat Mutasi" subtitle="Kelola biodata lengkap santri aktif dan penempatan rombel sesuai periode berjalan" icon="groups">
            <x-slot:actions>
                <x-ui.button :href="route('students.alumni')" variant="secondary" size="sm" outline icon="school">
                    Alumni & Mutasi
                </x-ui.button>
                <x-ui.button :href="route('students.export', array_filter(['rombel' => $selectedClassroomId, 'q' => $search]))" variant="secondary" size="sm" outline icon="download">
                    Export Excel
                </x-ui.button>
                <x-ui.button variant="secondary" size="sm" outline icon="upload" onclick="document.getElementById('modal-import-santri').showModal()">
                    Import Excel
                </x-ui.button>
                <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-santri').showModal()">
                    Tambah Santri
                </x-ui.button>
            </x-slot:actions>

            @php($studentSearchIndex = $enrollments->getCollection()->map(static fn ($enrollment): string => mb_strtolower(($enrollment->student->nis ?? '').' '.($enrollment->student->nisn ?? '').' '.$enrollment->student->name))->values())
            <div
                x-data="{
                    keyword: @js($search),
                    liveFilter: @js(! $enrollments->hasPages()),
                    items: @js($studentSearchIndex),
                    matches(text) {
                        const q = this.keyword.trim().toLowerCase();
                        return q === '' || text.includes(q);
                    },
                    get hasMatch() {
                        if (!this.liveFilter) return this.items.length > 0;
                        const q = this.keyword.trim().toLowerCase();
                        return q === '' ? this.items.length > 0 : this.items.some((text) => text.includes(q));
                    }
                }"
                class="space-y-4"
            >
                <form method="GET" action="{{ route('students.index') }}" class="flex flex-wrap items-end gap-3">
                    @if (($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                        <x-ui.input type="hidden" name="per_page" :value="$perPage" />
                    @endif
                    <div class="w-full max-w-xs">
                        <x-ui.select label="Filter Rombel" name="rombel" placeholder="Semua Rombel" onchange="this.form.submit()">
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" @selected($selectedClassroomId === $classroom->id)>{{ $classroom->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="w-full max-w-xs">
                        <x-ui.input label="Cari Santri" id="cari-santri" name="q" :value="$search" x-model="keyword" placeholder="NIS, NISN, atau nama..." />
                    </div>
                    <x-ui.button type="submit" variant="neutral" size="sm" icon="search">Cari</x-ui.button>
                    @if ($selectedClassroomId !== null || $search !== '')
                        <x-ui.button :href="route('students.index', ($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE ? ['per_page' => $perPage] : [])" variant="ghost" size="sm">Reset</x-ui.button>
                    @else
                        <x-ui.button type="button" variant="ghost" size="sm" x-cloak x-show="keyword.trim() !== ''" x-on:click="keyword = ''">
                            Reset
                        </x-ui.button>
                    @endif
                </form>

                <x-ui.pagination :paginator="$enrollments" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>NISN</th>
                            <th>Nama Santri</th>
                            <th>L/P</th>
                            <th>TTL</th>
                            <th>Rombel</th>
                            <th>Status</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($enrollments as $enrollment)
                            @php($student = $enrollment->student)
                            @php($searchHaystack = mb_strtolower(($student->nis ?? '').' '.($student->nisn ?? '').' '.$student->name))
                            <tr x-show="!liveFilter || matches(@js($searchHaystack))">
                                <td class="font-mono text-xs">{{ $student->nis ?? '—' }}</td>
                                <td class="font-mono text-xs">{{ $student->nisn ?? '—' }}</td>
                                <td class="font-medium">{{ $student->name }}</td>
                                <td>{{ $student->gender }}</td>
                                <td class="text-xs text-base-content/70">{{ $student->birthLabel() }}</td>
                                <td><x-ui.badge variant="neutral" size="xs">{{ $enrollment->classroom?->name ?? '—' }}</x-ui.badge></td>
                                <td>
                                    <x-ui.badge variant="success" size="xs">Aktif</x-ui.badge>
                                </td>
                                <td>
                                    <x-ui.dropdown :id="'aksi-santri-' . $student->id" label="Aksi" size="xs">
                                        <li><a href="{{ route('students.show', $student) }}">Lihat Detail</a></li>
                                        <li><a href="{{ route('students.edit', $student) }}">Ubah Data</a></li>
                                        <li>
                                            <form
                                                method="POST"
                                                action="{{ route('students.destroy', $student) }}"
                                                data-confirm="Hapus data santri {{ $student->name }}? Hanya santri tanpa riwayat nilai atau akademik yang dapat dihapus."
                                                data-confirm-title="Hapus Data Santri"
                                                data-confirm-label="Ya, Hapus Santri"
                                                class="block p-0"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="ghost" size="xs" class="w-full justify-start font-normal text-error">
                                                    Hapus Santri
                                                </x-ui.button>
                                            </form>
                                        </li>
                                    </x-ui.dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-sm text-base-content/60">Belum ada data santri aktif yang sesuai filter.</td>
                            </tr>
                        @endforelse
                        @if ($enrollments->isNotEmpty() && ! $enrollments->hasPages())
                            <tr x-cloak x-show="!hasMatch">
                                <td colspan="8" class="text-center text-sm text-base-content/60">Tidak ada santri yang sesuai dengan kata kunci pencarian.</td>
                            </tr>
                        @endif
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$enrollments" />
            </div>
        </x-ui.card>

        <x-ui.modal id="modal-tambah-santri" title="Tambah Santri Baru" maxWidth="5xl">
            <form method="POST" action="{{ route('students.store') }}" class="space-y-4">
                @csrf

                @include('students.partials.biodata-fields', [
                    'student' => null,
                    'classrooms' => $classrooms,
                    'currentClassroomId' => $selectedClassroomId,
                    'showClassroomSelect' => true,
                ])

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-santri').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Santri</x-ui.button>
                </div>
            </form>
        </x-ui.modal>

        <x-ui.modal id="modal-import-santri" title="Import Data Santri via Excel">
            <form method="POST" action="{{ route('students.import') }}" enctype="multipart/form-data" class="space-y-4">
                @csrf
                <x-ui.alert variant="info">
                    Unduh template bergaris (.xlsx) terlebih dahulu (berisi 23 kolom biodata lengkap). Pastikan nama rombel sesuai dengan rombel aktif.
                </x-ui.alert>

                <div class="flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 bg-base-200/40 p-3">
                    <span class="text-xs text-base-content/80">1. Unduh template santri (.xlsx):</span>
                    <x-ui.button :href="route('students.template', $selectedClassroomId ? ['rombel' => $selectedClassroomId] : [])" variant="secondary" size="xs" outline>
                        Download Template Excel
                    </x-ui.button>
                </div>

                <x-ui.input label="2. Unggah File Excel (.xlsx / .csv)" name="excel_file" type="file" accept=".xlsx,.csv" required />

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-import-santri').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Mulai Import Excel</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts::app>
