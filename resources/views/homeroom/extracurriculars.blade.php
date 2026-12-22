<x-layouts::app title="Ekstrakurikuler">
    <div class="space-y-4">
        <x-ui.card title="Master Kegiatan Ekstrakurikuler" subtitle="Kelola daftar kegiatan ekstrakurikuler dan pilih pembina langsung dari data guru" icon="sports_martial_arts">
            <x-slot:actions>
                <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-ekskul').showModal()">
                    Tambah Ekstrakurikuler
                </x-ui.button>
            </x-slot:actions>

            @php($ekskulSearchIndex = $extracurricularsMaster->map(static fn ($item): string => mb_strtolower(trim($item->name.' '.($item->coordinator?->name ?? '').' '.($item->schedule ?? ''))))->values())
            <div
                x-data="rdmClientTable({
                    hasFilter: true,
                    items: @js($ekskulSearchIndex),
                })"
                class="space-y-4"
            >
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <x-ui.badge variant="neutral" size="xs">{{ $extracurricularsMaster->count() }} kegiatan</x-ui.badge>
                    <div class="w-full sm:w-72">
                        <x-ui.input id="cari-ekskul" size="sm" x-model="keyword" x-on:keydown.enter.prevent placeholder="Cari nama ekskul atau pembina..." />
                    </div>
                </div>

                <x-ui.client-pagination selectId="ekskul-per-page" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th class="w-12">No</th>
                            <th>Nama Ekstrakurikuler</th>
                            <th>Pembina</th>
                            <th class="w-40">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($extracurricularsMaster as $item)
                            <tr x-show="isRowVisible({{ $loop->index }})">
                                <td class="text-xs font-semibold text-base-content/70">{{ $loop->iteration }}</td>
                                <td>
                                    <div class="font-medium">{{ $item->name }}</div>
                                    @if ($item->schedule)
                                        <div class="text-xs text-base-content/60">{{ $item->schedule }}</div>
                                    @endif
                                </td>
                                <td class="min-w-64">
                                    <form method="POST" action="{{ route('homeroom.extracurriculars.update', $item) }}">
                                        @csrf
                                        @method('PUT')
                                        <x-ui.input type="hidden" name="name" :value="$item->name" />
                                        <x-ui.input type="hidden" name="schedule" :value="$item->schedule" />
                                        <x-ui.select name="coordinator_id" size="xs" placeholder="Pilih pembina dari data guru" onchange="this.form.submit()">
                                            @foreach ($teachers as $teacher)
                                                <option value="{{ $teacher->id }}" @selected((int) $item->coordinator_id === $teacher->id)>
                                                    {{ $teacher->name }}
                                                </option>
                                            @endforeach
                                        </x-ui.select>
                                    </form>
                                </td>
                                <td class="whitespace-nowrap">
                                    <div class="flex items-center gap-1.5">
                                        <x-ui.button :href="route('homeroom.extracurriculars.edit', $item)" variant="info" size="xs" outline icon="edit">
                                            Edit
                                        </x-ui.button>
                                        @if ($item->records_count === 0)
                                            <form
                                                method="POST"
                                                action="{{ route('homeroom.extracurriculars.destroy', $item) }}"
                                                data-confirm="Hapus ekstrakurikuler {{ $item->name }}?"
                                                data-confirm-title="Hapus Ekstrakurikuler"
                                                data-confirm-label="Ya, Hapus"
                                            >
                                                @csrf
                                                @method('DELETE')
                                                <x-ui.button type="submit" variant="error" size="xs" outline icon="trash">
                                                    Hapus
                                                </x-ui.button>
                                            </form>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-sm text-base-content/60">Belum ada data ekstrakurikuler.</td>
                            </tr>
                        @endforelse
                        @if ($extracurricularsMaster->isNotEmpty())
                            <tr x-cloak x-show="!hasMatch">
                                <td colspan="4" class="text-center text-sm text-base-content/60">Tidak ada ekstrakurikuler yang sesuai kata kunci.</td>
                            </tr>
                        @endif
                    </tbody>
                </x-ui.table>

                <x-ui.client-pagination selectId="ekskul-per-page" />
            </div>
        </x-ui.card>

        <x-ui.modal id="modal-tambah-ekskul" title="Tambah Ekstrakurikuler">
            <form method="POST" action="{{ route('homeroom.extracurriculars.store') }}" class="space-y-3">
                @csrf
                <x-ui.input label="Nama Kegiatan" name="name" :value="old('name')" placeholder="Contoh: Marawis / Kaligrafi" required />
                <x-ui.select label="Pembina / Koordinator" name="coordinator_id" placeholder="Pilih guru pembina">
                    @foreach ($teachers as $teacher)
                        <option value="{{ $teacher->id }}" @selected((int) old('coordinator_id') === $teacher->id)>{{ $teacher->name }}</option>
                    @endforeach
                </x-ui.select>
                <x-ui.input label="Jadwal Latihan" name="schedule" :value="old('schedule')" placeholder="Contoh: Kamis, 15.00 WIB" />

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-ekskul').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="primary">Simpan Ekstrakurikuler</x-ui.button>
                </div>
            </form>
        </x-ui.modal>
    </div>
</x-layouts::app>
