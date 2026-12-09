<x-layouts::app title="Alumni & Mutasi Keluar">
    <div class="space-y-4">
        @php($graduationGrade = \App\Modules\Academic\Support\EducationLevel::graduationGrade())
        <x-ui.card title="Arsip Alumni & Santri Mutasi Keluar" :subtitle="'Gabungan data peserta didik lulus (kelas ' . $graduationGrade . ') dan keluar/pindah agar arsip nilai tetap terjaga'" icon="school">
            <x-slot:actions>
                <x-ui.button variant="error" size="sm" outline icon="plus" onclick="document.getElementById('modal-mutasi-keluar').showModal()">
                    Catat Mutasi Keluar
                </x-ui.button>
            </x-slot:actions>

            @php($mutasiKeluarCount = $mutations->where('category', '!=', 'graduated')->count())
            @php($alumniCount = $mutations->where('category', 'graduated')->count())
            @php($mutationFilterIndex = $mutations->map(static fn ($row): array => [
                'group' => $row->category === 'graduated' ? 'graduated' : 'mutasi_keluar',
                'text' => mb_strtolower(trim(($row->student?->nis ?? '').' '.($row->student?->name ?? '').' '.($row->last_classroom_name ?? '').' '.($row->destination_school ?? '').' '.($row->reason ?? '').' '.($row->letter_number ?? ''))),
            ])->values())

            <div
                x-data="{
                    category: @js($selectedCategory ?? 'all'),
                    keyword: '',
                    items: @js($mutationFilterIndex),
                    matches(group, text) {
                        const catOk = this.category === 'all' || this.category === group;
                        const q = this.keyword.trim().toLowerCase();
                        return catOk && (q === '' || text.includes(q));
                    },
                    get hasMatch() {
                        const q = this.keyword.trim().toLowerCase();
                        return this.items.some((item) => (this.category === 'all' || this.category === item.group) && (q === '' || item.text.includes(q)));
                    }
                }"
                class="space-y-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-3 rounded-box border border-base-300 bg-base-100 p-3">
                    <div class="flex flex-wrap items-center gap-2">
                        @php($filterTabs = [
                            'all' => 'Semua (' . $mutations->count() . ')',
                            'mutasi_keluar' => 'Mutasi Keluar (' . $mutasiKeluarCount . ')',
                            'graduated' => 'Alumni (Lulus) (' . $alumniCount . ')',
                        ])
                        @foreach ($filterTabs as $tabKey => $tabLabel)
                            <span x-cloak x-show="category === '{{ $tabKey }}'">
                                <x-ui.button
                                    type="button"
                                    size="sm"
                                    variant="primary"
                                    x-on:click="category = '{{ $tabKey }}'"
                                >
                                    {{ $tabLabel }}
                                </x-ui.button>
                            </span>
                            <span x-cloak x-show="category !== '{{ $tabKey }}'">
                                <x-ui.button
                                    type="button"
                                    size="sm"
                                    variant="ghost"
                                    x-on:click="category = '{{ $tabKey }}'"
                                >
                                    {{ $tabLabel }}
                                </x-ui.button>
                            </span>
                        @endforeach
                    </div>

                    <div class="w-full sm:w-64">
                        <x-ui.input id="cari-mutasi" size="sm" x-model="keyword" placeholder="Cari NIS, nama, sekolah tujuan..." />
                    </div>
                </div>

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama Santri</th>
                            <th>Kategori</th>
                            <th>Kelas Terakhir</th>
                            <th>Tanggal</th>
                            <th>Sekolah Tujuan / Keterangan</th>
                            <th>No. Surat</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($mutations as $row)
                            @php($rowGroup = $row->category === 'graduated' ? 'graduated' : 'mutasi_keluar')
                            @php($rowText = mb_strtolower(trim(($row->student?->nis ?? '').' '.($row->student?->name ?? '').' '.($row->last_classroom_name ?? '').' '.($row->destination_school ?? '').' '.($row->reason ?? '').' '.($row->letter_number ?? ''))))
                            <tr x-show="matches(@js($rowGroup), @js($rowText))">
                                <td class="font-mono text-xs whitespace-nowrap">{{ $row->student?->nis ?? '—' }}</td>
                                <td class="font-medium">{{ $row->student?->name ?? '—' }}</td>
                                <td class="whitespace-nowrap">
                                    @if ($row->category === 'graduated')
                                        <x-ui.badge variant="primary" size="xs">Alumni (Lulus)</x-ui.badge>
                                    @elseif ($row->category === 'dropped')
                                        <x-ui.badge variant="error" size="xs">Berhenti</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning" size="xs">Pindah Keluar</x-ui.badge>
                                    @endif
                                </td>
                                <td class="whitespace-nowrap">{{ $row->last_classroom_name ?? '—' }}</td>
                                <td class="whitespace-nowrap">{{ $row->mutation_date?->format('d/m/Y') ?? '—' }}</td>
                                <td class="text-xs">
                                    {{ $row->destination_school ? $row->destination_school.' — ' : '' }}{{ $row->reason ?? '—' }}
                                </td>
                                <td class="font-mono text-xs whitespace-nowrap">{{ $row->letter_number ?? '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-sm text-base-content/60">Belum ada arsip alumni atau mutasi keluar.</td>
                            </tr>
                        @endforelse
                        @if ($mutations->isNotEmpty())
                            <tr x-cloak x-show="!hasMatch">
                                <td colspan="7" class="text-center text-sm text-base-content/60">Tidak ada data pada filter kategori atau pencarian ini.</td>
                            </tr>
                        @endif
                    </tbody>
                </x-ui.table>
            </div>
        </x-ui.card>

        <x-ui.modal id="modal-mutasi-keluar" title="Catat Santri Keluar / Pindah">
            <form method="POST" action="{{ route('students.alumni.store') }}" class="space-y-3">
                @csrf
                <x-ui.select label="Pilih Santri Aktif" name="student_id" placeholder="Pilih santri" required>
                    @foreach ($allActiveEnrollments as $enrollment)
                        <option value="{{ $enrollment->student_id }}" @selected((int) old('student_id') === $enrollment->student_id)>
                            {{ $enrollment->student->name }} ({{ $enrollment->classroom?->name }})
                        </option>
                    @endforeach
                </x-ui.select>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.select label="Kategori Mutasi" name="category" required>
                        <option value="transferred" @selected(old('category') === 'transferred')>Pindah Sekolah / Madrasah</option>
                        <option value="dropped" @selected(old('category') === 'dropped')>Berhenti / Keluar</option>
                        <option value="graduated" @selected(old('category') === 'graduated')>Lulus</option>
                    </x-ui.select>
                    <x-ui.input label="Tanggal Keluar" name="mutation_date" type="date" :value="old('mutation_date', now()->format('Y-m-d'))" required />
                </div>
                <div class="grid gap-3 sm:grid-cols-2">
                    <x-ui.input label="Nomor Surat Pindah" name="letter_number" :value="old('letter_number')" placeholder="Contoh: 012/MTs.23/X/2025" />
                    <x-ui.input label="Sekolah / Madrasah Tujuan" name="destination_school" :value="old('destination_school')" placeholder="Nama sekolah tujuan" />
                </div>
                <x-ui.textarea label="Alasan Keluar / Pindah" name="reason" rows="2" placeholder="Tuliskan alasan mutasi">{{ old('reason') }}</x-ui.textarea>

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-mutasi-keluar').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="error">Catat Mutasi</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts::app>
