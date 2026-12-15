<x-layouts::app title="Nilai PAS / SAS">
    <div class="space-y-4">
        @if ($activeAssignment !== null)
            @php($queryParams = ['mapel' => $activeAssignment->subject?->code, 'kelas' => $activeAssignment->classroom?->name])
            @include('grading.partials.context-tabs', ['section' => 'penilaian'])

            <x-ui.card :title="'Nilai PAS / SAS — ' . $activeAssignment->subject?->name . ' (' . $activeAssignment->classroom?->name . ')'" subtitle="Input nilai ujian tengah / akhir semester untuk seluruh santri pada kelas terpilih" icon="assignment">
                <x-slot:actions>
                    <x-ui.button :href="route('grading.index', $queryParams)" variant="ghost" size="sm" icon="arrow_left">
                        Kembali
                    </x-ui.button>
                    <x-ui.button :href="route('grading.sas.export', $activeAssignment)" variant="secondary" size="sm" outline icon="download">
                        Download Template / Export Excel
                    </x-ui.button>
                    <x-ui.button type="button" variant="secondary" size="sm" outline icon="download" onclick="document.getElementById('modal-rdm-template-sas').showModal()">
                        Export Format RDM
                    </x-ui.button>
                    @if ($canEdit)
                        <x-ui.button variant="secondary" size="sm" outline icon="upload" onclick="document.getElementById('modal-import-sas').showModal()">
                            Import Excel
                        </x-ui.button>
                    @endif
                </x-slot:actions>

                <form method="POST" action="{{ route('grading.sas.save', $activeAssignment) }}" class="space-y-4">
                    @csrf
                    @method('PUT')

                    @if ($canEdit && $rows->isNotEmpty())
                        <span class="sr-only" aria-hidden="true">
                            <x-ui.button type="submit" name="action" value="save" tabindex="-1">Simpan Nilai</x-ui.button>
                        </span>
                    @endif

                    @if ($canEdit)
                        <div class="flex flex-wrap items-end gap-3 rounded-box border border-base-300 bg-base-200/40 p-3">
                            <div class="w-48">
                                <x-ui.input label="Isi Nilai PAS Massal (Opsional)" name="bulk_pas" type="number" value="0" min="0" max="100" />
                            </div>
                            <x-ui.button type="submit" name="action" value="bulk" variant="neutral" size="sm">Terapkan ke Semua</x-ui.button>
                        </div>
                    @endif

                    <x-ui.table zebra pinRows>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NISN</th>
                                <th>Nama Santri</th>
                                <th>L/P</th>
                                @if ($activeAssignment->weight_pts > 0)
                                    <th class="w-36">Nilai PTS</th>
                                @endif
                                <th class="w-40">Nilai PAS / SAS</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rows as $row)
                                <tr>
                                    <td>{{ $row['no'] }}</td>
                                    <td class="font-mono text-xs">{{ $row['student']->nisn ?? $row['student']->nis }}</td>
                                    <td class="font-medium">{{ $row['student']->name }}</td>
                                    <td>{{ $row['student']->gender }}</td>
                                    @if ($activeAssignment->weight_pts > 0)
                                        <td>
                                            <x-ui.input
                                                name="pts[{{ $row['student']->id }}]"
                                                type="number"
                                                size="xs"
                                                :value="old('pts.' . $row['student']->id, $row['pts'] ?? '')"
                                                min="0"
                                                max="100"
                                                :disabled="! $canEdit"
                                            />
                                        </td>
                                    @endif
                                    <td>
                                        <x-ui.input
                                            name="pas[{{ $row['student']->id }}]"
                                            type="number"
                                            size="xs"
                                            :value="old('pas.' . $row['student']->id, $row['pas'] ?? '')"
                                            min="0"
                                            max="100"
                                            :disabled="! $canEdit"
                                        />
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada santri aktif di kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>

                    @if ($canEdit && $rows->isNotEmpty())
                        <div class="flex justify-end border-t border-base-300 pt-3">
                            <x-ui.button type="submit" name="action" value="save" variant="primary" size="sm" icon="save">Simpan Nilai</x-ui.button>
                        </div>
                    @endif
                </form>
            </x-ui.card>

            <x-ui.modal id="modal-import-sas" title="Import Nilai PTS & PAS/SAS via Excel">
                <form method="POST" action="{{ route('grading.sas.import', $activeAssignment) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <x-ui.alert variant="info">
                        Unduh template Excel kelas ini terlebih dahulu, isi kolom Nilai PTS dan/atau Nilai PAS / SAS (0–100), lalu unggah kembali.
                    </x-ui.alert>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 bg-base-200/40 p-3">
                        <span class="text-xs text-base-content/80">1. Unduh template ujian (.xlsx):</span>
                        <x-ui.button :href="route('grading.sas.export', $activeAssignment)" variant="secondary" size="xs" outline>
                            Download Template Excel
                        </x-ui.button>
                    </div>

                    <x-ui.input label="2. Unggah File Excel (.xlsx / .csv)" name="excel_file" type="file" accept=".xlsx,.csv" required />

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-import-sas').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Mulai Import Nilai</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>

            @include('grading.partials.rdm-template-modal', [
                'modalId' => 'modal-rdm-template-sas',
                'type' => 'sas',
                'title' => 'Export Nilai PAS / SAS ke Format RDM',
                'assignment' => $activeAssignment,
                'template' => $rdmTemplates->get('sas'),
                'canManage' => $canManageRdmTemplate,
            ])
        @else
            <x-ui.card title="Nilai PAS / SAS">
                <x-ui.alert variant="warning">Belum ada penugasan mengajar pada periode aktif.</x-ui.alert>
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
