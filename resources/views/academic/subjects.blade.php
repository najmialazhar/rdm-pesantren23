<x-layouts::app title="Mata Pelajaran & KKM">
    <div class="space-y-4">
        @php($selectedCurriculumId = $selectedCurriculum?->id)
        <div class="flex flex-wrap items-center justify-between gap-3 rounded-box border border-base-300 bg-base-100 p-3">
            <div class="flex flex-wrap items-center gap-2">
                <x-ui.button
                    :href="route('academic.subjects', $selectedCurriculumId ? ['kurikulum' => $selectedCurriculumId] : [])"
                    :variant="$activeTab === 'mapel' ? 'primary' : 'ghost'"
                    size="sm"
                >
                    Daftar Mata Pelajaran
                </x-ui.button>
                <x-ui.button
                    :href="route('academic.subjects', array_filter(['tab' => 'kelompok', 'kurikulum' => $selectedCurriculumId]))"
                    :variant="$activeTab === 'kelompok' ? 'primary' : 'ghost'"
                    size="sm"
                >
                    Kelompok Mapel
                </x-ui.button>
                <x-ui.button
                    :href="route('academic.subjects', ['tab' => 'kurikulum'])"
                    :variant="$activeTab === 'kurikulum' ? 'primary' : 'ghost'"
                    size="sm"
                >
                    Master Kurikulum
                </x-ui.button>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if ($activeTab !== 'kurikulum' && $curriculums->isNotEmpty())
                    <form method="GET" action="{{ route('academic.subjects') }}" class="flex items-center gap-2">
                        @if ($activeTab === 'kelompok')
                            <x-ui.input type="hidden" name="tab" value="kelompok" />
                        @endif
                        <div class="w-56">
                            <x-ui.select name="kurikulum" size="xs" onchange="this.form.submit()">
                                @foreach ($curriculums as $curriculum)
                                    <option value="{{ $curriculum->id }}" @selected($selectedCurriculum?->id === $curriculum->id)>
                                        {{ $curriculum->name }} ({{ $curriculum->code }})
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    </form>
                @endif
                <x-ui.badge variant="neutral" size="xs">{{ $curriculums->count() }} kurikulum</x-ui.badge>
            </div>
        </div>

        @if ($activeTab === 'kurikulum')
            <x-ui.card title="Master Kurikulum Madrasah" subtitle="Kelola pilihan kurikulum agar struktur kelompok mapel, kode mapel, dan KKM terpisah rapi per kurikulum" icon="layers">
                <x-slot:actions>
                    <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-kurikulum').showModal()">
                        Tambah Kurikulum
                    </x-ui.button>
                </x-slot:actions>

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Nama Kurikulum</th>
                            <th>Status</th>
                            <th>Kelompok</th>
                            <th>Mapel</th>
                            <th>Rombel Aktif</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($curriculums as $curriculum)
                            <tr>
                                <td class="font-mono text-xs font-semibold">{{ $curriculum->code }}</td>
                                <td class="font-medium">{{ $curriculum->name }}</td>
                                <td>
                                    @if ($curriculum->is_default)
                                        <x-ui.badge variant="primary" size="xs">Bawaan</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral" size="xs">Tambahan</x-ui.badge>
                                    @endif
                                </td>
                                <td>{{ $curriculum->groups_count }} kelompok</td>
                                <td>{{ $curriculum->subjects_count }} mapel</td>
                                <td>{{ $curriculum->classrooms_count }} rombel</td>
                                <td>
                                    <x-ui.dropdown :id="'aksi-kurikulum-' . $curriculum->id" label="Aksi" size="xs">
                                        <li>
                                            <a href="{{ route('academic.subjects', ['kurikulum' => $curriculum->id]) }}">Kelola Mapel</a>
                                        </li>
                                        <li>
                                            <a href="{{ route('academic.curriculums.edit', $curriculum) }}">Ubah Kurikulum</a>
                                        </li>
                                        @if (! $curriculum->is_default && $curriculum->groups_count === 0 && $curriculum->subjects_count === 0 && $curriculum->classrooms_count === 0)
                                            <li>
                                                <form
                                                    method="POST"
                                                    action="{{ route('academic.curriculums.destroy', $curriculum) }}"
                                                    data-confirm="Hapus kurikulum {{ $curriculum->name }}?"
                                                    data-confirm-title="Hapus Kurikulum"
                                                    data-confirm-label="Ya, Hapus"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="ghost" size="xs" class="w-full justify-start text-error">
                                                        Hapus Kurikulum
                                                    </x-ui.button>
                                                </form>
                                            </li>
                                        @endif
                                    </x-ui.dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="text-center text-sm text-base-content/60">Belum ada master kurikulum.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>
            </x-ui.card>

            <x-ui.modal id="modal-tambah-kurikulum" title="Tambah Master Kurikulum">
                <form method="POST" action="{{ route('academic.curriculums.store') }}" class="space-y-3">
                    @csrf
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.input label="Kode Kurikulum" name="code" :value="old('code')" placeholder="Contoh: K13-2024" required />
                        <x-ui.input label="Nama Kurikulum" name="name" :value="old('name')" placeholder="Contoh: Kurikulum 2013 Revisi" required />
                    </div>
                    <x-ui.checkbox
                        name="is_default"
                        value="1"
                        label="Jadikan kurikulum bawaan (default) untuk rombel baru dan kelas VII"
                        :checked="(bool) old('is_default', false)"
                    />

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-kurikulum').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Kurikulum</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @elseif ($activeTab === 'kelompok')
            <x-ui.card title="Master Kelompok Mata Pelajaran" :subtitle="'Kurikulum aktif: ' . ($selectedCurriculum?->name ?? 'Kurikulum Merdeka') . ' — urutan tampil digunakan saat cetak rapor'" icon="menu_book">
                <x-slot:actions>
                    <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-kelompok').showModal()">
                        Tambah Kelompok
                    </x-ui.button>
                </x-slot:actions>

                <x-ui.pagination :paginator="$subjectGroups" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Urutan</th>
                            <th>Nama Kelompok</th>
                            <th>Jumlah Mapel</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subjectGroups as $group)
                            <tr>
                                <td class="font-semibold">{{ $group->sort_order }}</td>
                                <td class="font-medium">{{ $group->name }}</td>
                                <td>{{ $group->subjects_count }} mapel</td>
                                <td>
                                    <x-ui.dropdown :id="'aksi-kelompok-' . $group->id" label="Aksi" size="xs">
                                        <li>
                                            <a href="{{ route('academic.subject-groups.edit', $group) }}">Ubah Kelompok</a>
                                        </li>
                                        @if ($group->subjects_count === 0)
                                            <li>
                                                <form
                                                    method="POST"
                                                    action="{{ route('academic.subject-groups.destroy', $group) }}"
                                                    data-confirm="Hapus kelompok mapel {{ $group->name }}?"
                                                    data-confirm-title="Hapus Kelompok Mapel"
                                                    data-confirm-label="Ya, Hapus"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="ghost" size="xs" class="w-full justify-start text-error">
                                                        Hapus Kelompok
                                                    </x-ui.button>
                                                </form>
                                            </li>
                                        @endif
                                    </x-ui.dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-sm text-base-content/60">Belum ada kelompok mata pelajaran pada kurikulum ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$subjectGroups" />
            </x-ui.card>

            <x-ui.modal id="modal-tambah-kelompok" title="Tambah Kelompok Mata Pelajaran">
                <form method="POST" action="{{ route('academic.subject-groups.store') }}" class="space-y-3">
                    @csrf
                    <x-ui.input type="hidden" name="curriculum_id" :value="$selectedCurriculum?->id" />
                    <x-ui.input label="Nama Kelompok" name="name" :value="old('name')" placeholder="Contoh: Muatan Pesantren / Kelompok A" required />
                    <x-ui.input label="Urutan Tampil di Rapor" name="sort_order" type="number" :value="old('sort_order', $subjectGroups->total() + 1)" min="1" required />

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-kelompok').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Kelompok</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @else
            <x-ui.card title="Daftar Mata Pelajaran & KKM" :subtitle="'Kurikulum: ' . ($selectedCurriculum?->name ?? 'Kurikulum Merdeka') . ' — dikelompokkan berdasarkan master Kelompok'" icon="menu_book">
                <x-slot:actions>
                    <x-ui.button :href="route('academic.subjects', array_filter(['tab' => 'kelompok', 'kurikulum' => $selectedCurriculumId]))" variant="secondary" size="sm" outline icon="sliders">
                        Kelola Kelompok
                    </x-ui.button>
                    <x-ui.button :href="route('academic.subjects.export', $selectedCurriculumId ? ['kurikulum' => $selectedCurriculumId] : [])" variant="secondary" size="sm" outline icon="download">
                        Export Excel
                    </x-ui.button>
                    <x-ui.button variant="secondary" size="sm" outline icon="upload" onclick="document.getElementById('modal-import-mapel').showModal()">
                        Import Excel
                    </x-ui.button>
                    <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-mapel').showModal()">
                        Tambah Mata Pelajaran
                    </x-ui.button>
                </x-slot:actions>

                <x-ui.pagination :paginator="$subjects" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Kode</th>
                            <th>Mata Pelajaran</th>
                            <th>Kelompok</th>
                            <th>Tingkat</th>
                            <th>KKM</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subjects as $subject)
                            <tr>
                                <td class="font-mono text-xs">{{ $subject->code }}</td>
                                <td class="font-medium">{{ $subject->name }}</td>
                                <td><x-ui.badge variant="neutral" size="xs">{{ $subject->group?->name ?? '—' }}</x-ui.badge></td>
                                <td>
                                    <div class="flex flex-wrap gap-1">
                                        @foreach ($subject->gradeLevelLabels() as $level)
                                            <x-ui.badge variant="info" size="xs">{{ $level }}</x-ui.badge>
                                        @endforeach
                                    </div>
                                </td>
                                <td class="font-bold text-primary">{{ $subject->formattedKkm() }}</td>
                                <td>
                                    <x-ui.dropdown :id="'aksi-mapel-' . $subject->id" label="Aksi" size="xs">
                                        <li>
                                            <a href="{{ route('academic.subjects.edit', $subject) }}">Ubah Mapel</a>
                                        </li>
                                        @if (($subject->teaching_assignments_count ?? 0) === 0)
                                            <li>
                                                <form
                                                    method="POST"
                                                    action="{{ route('academic.subjects.destroy', $subject) }}"
                                                    data-confirm="Hapus mata pelajaran {{ $subject->name }}?"
                                                    data-confirm-title="Hapus Mata Pelajaran"
                                                    data-confirm-label="Ya, Hapus"
                                                >
                                                    @csrf
                                                    @method('DELETE')
                                                    <x-ui.button type="submit" variant="ghost" size="xs" class="w-full justify-start text-error">
                                                        Hapus Mapel
                                                    </x-ui.button>
                                                </form>
                                            </li>
                                        @endif
                                    </x-ui.dropdown>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada data mata pelajaran pada kurikulum ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$subjects" />
            </x-ui.card>

            <x-ui.modal id="modal-tambah-mapel" title="Tambah Mata Pelajaran & KKM">
                <form method="POST" action="{{ route('academic.subjects.store') }}" class="space-y-3">
                    @csrf
                    <x-ui.input type="hidden" name="curriculum_id" :value="$selectedCurriculum?->id" />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.input label="Kode Mapel" name="code" :value="old('code')" placeholder="Contoh: TAFSIR" required />
                        <x-ui.select label="Kelompok" name="subject_group_id" required>
                            @foreach ($subjectGroups as $group)
                                <option value="{{ $group->id }}" @selected((int) old('subject_group_id') === $group->id)>{{ $group->name }}</option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <x-ui.input label="Nama Mata Pelajaran" name="name" :value="old('name')" placeholder="Contoh: Tafsir" required />
                    @php($activeGradeLevels = \App\Modules\Academic\Support\EducationLevel::currentGrades())
                    @include('academic.partials.subject-grade-kkm-fields', [
                        'initialLevels' => $activeGradeLevels,
                        'kkmMap' => array_fill_keys($activeGradeLevels, 75),
                    ])

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-mapel').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Mata Pelajaran</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>

            <x-ui.modal id="modal-import-mapel" title="Import Mata Pelajaran & KKM via Excel">
                <form method="POST" action="{{ route('academic.subjects.import') }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <x-ui.input type="hidden" name="curriculum_id" :value="$selectedCurriculum?->id" />
                    <x-ui.alert variant="info">
                        Impor akan disimpan ke kurikulum <strong>{{ $selectedCurriculum?->name ?? 'Kurikulum Merdeka' }}</strong>. Kode mapel yang sama akan memperbarui mapel pada kurikulum ini; kelompok baru dibuat otomatis.
                    </x-ui.alert>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 rdm-surface-low p-3">
                        <span class="text-xs text-base-content/80">1. Unduh template mapel (.xlsx):</span>
                        <x-ui.button :href="route('academic.subjects.template')" variant="secondary" size="xs" outline icon="download">
                            Download Template Excel
                        </x-ui.button>
                    </div>

                    <x-ui.input label="2. Unggah File Excel (.xlsx / .csv)" name="excel_file" type="file" accept=".xlsx,.csv" required />

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-import-mapel').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Mulai Import Excel</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    </div>
</x-layouts::app>
