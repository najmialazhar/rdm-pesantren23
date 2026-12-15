@props([
    'modalId',
    'type',
    'title',
    'assignment',
    'template' => null,
    'canManage' => false,
])

<x-ui.modal :id="$modalId" :title="$title">
    <div class="space-y-4">
        <x-ui.alert variant="info">
            Unggah template Excel kosong (.xlsx) hasil unduhan dari RDM Kemenag untuk kelas dan mapel ini. Kolom ID Siswa asli RDM tidak akan diubah, dan nilai santri disuntikkan otomatis berdasarkan NISN/NIS.
        </x-ui.alert>

        @if ($template !== null)
            <div class="space-y-3 rounded-box border border-base-300 bg-base-200/40 p-3">
                <div class="flex flex-wrap items-start justify-between gap-2">
                    <div class="min-w-0 space-y-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <x-ui.badge variant="success" size="sm">Template Tersimpan</x-ui.badge>
                            <span class="truncate text-sm font-medium text-base-content">{{ $template->original_filename }}</span>
                        </div>
                        <p class="text-xs text-base-content/70">
                            Diperbarui {{ $template->updated_at?->translatedFormat('d M Y H:i') }}
                            @if ($template->uploader !== null)
                                oleh {{ $template->uploader->name }}
                            @endif
                        </p>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-base-300 pt-2">
                    <x-ui.button :href="route('grading.rdm-template.export', [$assignment, $type])" variant="primary" size="sm" icon="download">
                        Download Export Format RDM
                    </x-ui.button>

                    @if ($canManage)
                        <form
                            method="POST"
                            action="{{ route('grading.rdm-template.destroy', [$assignment, $type]) }}"
                            data-confirm="Hapus template RDM tersimpan untuk kelas ini? Anda dapat mengunggah ulang kapan saja."
                            data-confirm-title="Hapus Template RDM"
                            data-confirm-label="Ya, Hapus"
                        >
                            @csrf
                            @method('DELETE')
                            <x-ui.button type="submit" variant="error" size="sm" outline icon="trash">
                                Hapus Template
                            </x-ui.button>
                        </form>
                    @endif
                </div>
            </div>
        @endif

        @if ($canManage)
            <form method="POST" action="{{ route('grading.rdm-template.upload', [$assignment, $type]) }}" enctype="multipart/form-data" class="space-y-4 border-t border-base-300 pt-3">
                @csrf
                <x-ui.input
                    :label="$template !== null ? 'Ganti dengan Template RDM Terbaru (.xlsx)' : 'Unggah Template Kosong dari RDM (.xlsx)'"
                    name="template_file"
                    type="file"
                    accept=".xlsx"
                    required
                />

                <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                    <x-ui.button type="button" variant="ghost" onclick="document.getElementById('{{ $modalId }}').close()">Tutup</x-ui.button>
                    <x-ui.button type="submit" variant="secondary" icon="upload">
                        {{ $template !== null ? 'Perbarui Template RDM' : 'Simpan Template RDM' }}
                    </x-ui.button>
                </div>
            </form>
        @else
            <div class="flex justify-end border-t border-base-300 pt-3">
                <x-ui.button type="button" variant="ghost" onclick="document.getElementById('{{ $modalId }}').close()">Tutup</x-ui.button>
            </div>
        @endif
    </div>
</x-ui.modal>
