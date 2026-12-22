<x-layouts::app title="Wali Kelas — Prestasi Santri">
    <div class="space-y-4">
        @if ($classroom === null)
            <x-ui.card title="Catatan Prestasi Santri">
                <x-ui.alert variant="warning">Belum ada rombel binaan pada periode aktif.</x-ui.alert>
            </x-ui.card>
        @else
            <x-ui.card :title="'Catatan Prestasi Santri — ' . $classroom->name" subtitle="Prestasi akademik dan non-akademik yang ditampilkan di lembar rapor" icon="sports_martial_arts">
                <x-slot:actions>
                    <x-ui.button variant="primary" size="sm" icon="plus" onclick="document.getElementById('modal-tambah-prestasi').showModal()">
                        Tambah Prestasi
                    </x-ui.button>
                </x-slot:actions>

                <x-ui.pagination :paginator="$achievements" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama Santri</th>
                            <th>Jenis</th>
                            <th>Keterangan Prestasi</th>
                            <th>Tahun</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($achievements as $achievement)
                            <tr>
                                <td class="font-mono text-xs">{{ $achievement->student?->nis ?? '—' }}</td>
                                <td class="font-medium">{{ $achievement->student?->name ?? '—' }}</td>
                                <td><x-ui.badge variant="accent" size="xs">{{ $achievement->type }}</x-ui.badge></td>
                                <td>{{ $achievement->title }}</td>
                                <td>{{ $achievement->year }}</td>
                                <td>
                                    <form
                                        method="POST"
                                        action="{{ route('homeroom.achievements.destroy', $achievement) }}"
                                        data-confirm="Hapus catatan prestasi ini?"
                                        data-confirm-title="Hapus Prestasi"
                                        data-confirm-label="Ya, Hapus"
                                    >
                                        @csrf
                                        @method('DELETE')
                                        <x-ui.button type="submit" variant="ghost" size="xs" class="text-error">Hapus</x-ui.button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada catatan prestasi pada kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$achievements" />
            </x-ui.card>

            <x-ui.modal id="modal-tambah-prestasi" title="Tambah Prestasi Santri">
                <form method="POST" action="{{ route('homeroom.achievements.store') }}" class="space-y-3">
                    @csrf
                    <x-ui.input type="hidden" name="classroom_id" :value="$classroom->id" />

                    <x-ui.select label="Pilih Santri" name="student_id" required>
                        @foreach ($students as $row)
                            <option value="{{ $row['student']->id }}">{{ $row['student']->name }}</option>
                        @endforeach
                    </x-ui.select>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-ui.select label="Jenis Prestasi" name="type" required>
                            <option value="Akademik">Akademik</option>
                            <option value="Non-Akademik">Non-Akademik</option>
                        </x-ui.select>
                        <x-ui.input label="Tahun" name="year" :value="old('year', now()->format('Y'))" required />
                    </div>
                    <x-ui.textarea label="Keterangan Prestasi" name="title" rows="2" placeholder="Contoh: Juara 1 MHQ Tingkat Kabupaten" required>{{ old('title') }}</x-ui.textarea>

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-prestasi').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Simpan Prestasi</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>
        @endif
    </div>
</x-layouts::app>
