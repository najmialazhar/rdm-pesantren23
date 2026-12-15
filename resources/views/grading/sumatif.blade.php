<x-layouts::app title="Nilai Sumatif / Harian">
    <div class="space-y-4">
        @if ($activeAssignment !== null)
            @php
                $queryParams = ['mapel' => $activeAssignment->subject?->code, 'kelas' => $activeAssignment->classroom?->name];
                $defaultKkm = (int) ($activeAssignment->subject?->kkmForGrade($activeAssignment->classroom?->grade_level) ?? 75);
                $nextTpNumber = ((int) ($assessments->max('sort_order') ?? 0)) + 1;
                $storeUrl = route('grading.sumatif.assessments.store', $activeAssignment);

                $kktp = max(1, min(98, $defaultKkm));
                $cukupWidth = max(1, (int) floor((100 - $kktp + 1) / 3));
                $cukupMax = min(98, $kktp + $cukupWidth - 1);
                $baikMin = $cukupMax + 1;
                $baikWidth = max(1, (int) round(max(2, 100 - $cukupMax) / 2));
                $baikMax = min(99, $baikMin + $baikWidth - 1);
                $sangatBaikMin = $baikMax + 1;

                $assessmentsPayload = $assessments->map(static function ($assessment) use ($activeAssignment, $rows, $defaultKkm): array {
                    $scoresMap = [];
                    foreach ($rows as $row) {
                        $sid = (string) $row['student']->id;
                        $val = $row['daily_scores'][$assessment->id] ?? null;
                        $scoresMap[$sid] = $val !== null ? (string) $val : '';
                    }

                    return [
                        'id' => $assessment->id,
                        'title' => $assessment->title,
                        'tp_number' => (int) ($assessment->sort_order ?? 1),
                        'material_summary' => (string) ($assessment->material_summary ?? ''),
                        'threshold_score' => (int) ($assessment->threshold_score ?? $defaultKkm),
                        'update_url' => route('grading.sumatif.assessments.update', [$activeAssignment, $assessment]),
                        'scores' => $scoresMap,
                    ];
                })->keyBy('id');

                $sumatifConfig = [
                    'storeUrl' => $storeUrl,
                    'defaultKkm' => $defaultKkm,
                    'nextTpNumber' => $nextTpNumber,
                    'assessmentsById' => $assessmentsPayload,
                ];
            @endphp

            @include('grading.partials.context-tabs', ['section' => 'penilaian'])

            <div class="space-y-4" data-sumatif-root>
                <script type="application/json" data-sumatif-config>@json($sumatifConfig)</script>

                <x-ui.card :title="'Nilai Sumatif / Harian — ' . $activeAssignment->subject?->name . ' (' . $activeAssignment->classroom?->name . ')'" subtitle="Input nilai per TP / Lingkup Materi sebelum dirata-rata menjadi RPH" icon="edit">
                    <x-slot:actions>
                        <x-ui.button :href="route('grading.index', $queryParams)" variant="ghost" size="sm" icon="arrow_left">
                            Kembali
                        </x-ui.button>
                        @if ($canEdit)
                            <x-ui.dropdown id="aksi-excel-sumatif" label="Excel" variant="secondary" size="sm" class="w-56">
                                <li>
                                    <a href="{{ route('grading.sumatif.export', $activeAssignment) }}">
                                        <x-ui.icon name="download" class="h-3.5 w-3.5" />
                                        Download Template / Export
                                    </a>
                                </li>
                                <li>
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="xs"
                                        class="w-full justify-start font-normal"
                                        onclick="document.getElementById('modal-rdm-template-sumatif').showModal()"
                                    >
                                        <x-ui.icon name="download" class="h-3.5 w-3.5" />
                                        Export Format RDM
                                    </x-ui.button>
                                </li>
                                <li>
                                    <x-ui.button
                                        type="button"
                                        variant="ghost"
                                        size="xs"
                                        class="w-full justify-start font-normal"
                                        onclick="document.getElementById('modal-import-sumatif').showModal()"
                                    >
                                        <x-ui.icon name="upload" class="h-3.5 w-3.5" />
                                        Import Nilai Excel
                                    </x-ui.button>
                                </li>
                            </x-ui.dropdown>
                            <x-ui.button
                                type="button"
                                variant="primary"
                                size="sm"
                                icon="plus"
                                data-sumatif-open-create
                                onclick="document.getElementById('modal-tambah-nh').showModal()"
                            >
                                Tambah Nilai
                            </x-ui.button>
                        @else
                            <x-ui.button :href="route('grading.sumatif.export', $activeAssignment)" variant="secondary" size="sm" outline icon="download">
                                Export Excel
                            </x-ui.button>
                            <x-ui.button type="button" variant="secondary" size="sm" outline icon="download" onclick="document.getElementById('modal-rdm-template-sumatif').showModal()">
                                Export Format RDM
                            </x-ui.button>
                        @endif
                    </x-slot:actions>

                    @if ($assessments->isEmpty())
                        <x-ui.alert variant="info">Belum ada penilaian harian / TP. Klik "Tambah Nilai" untuk menambahkan TP/Lingkup Materi pertama beserta nilai santri.</x-ui.alert>
                    @else
                        <form method="POST" action="{{ route('grading.sumatif.save', $activeAssignment) }}" class="space-y-3">
                            @csrf
                            @method('PUT')

                            <x-ui.table zebra pinRows>
                                <thead>
                                    <tr>
                                        <th class="w-10 text-center">No</th>
                                        <th class="whitespace-nowrap">NISN</th>
                                        <th class="whitespace-nowrap">Nama Santri</th>
                                        <th class="w-12 text-center">L/P</th>
                                        @foreach ($assessments as $assessment)
                                            <th class="text-center" title="{{ $assessment->material_summary ?? $assessment->title }}">
                                                <div class="inline-flex items-center justify-center gap-0.5 whitespace-nowrap">
                                                    <span>{{ $assessment->title }}</span>
                                                    @if ($canEdit)
                                                        <x-ui.button
                                                            type="button"
                                                            variant="ghost"
                                                            size="xs"
                                                            class="btn-square h-6 w-6 min-h-0 px-0 text-primary"
                                                            title="Ubah {{ $assessment->title }}"
                                                            aria-label="Ubah {{ $assessment->title }}"
                                                            data-sumatif-open-edit="{{ $assessment->id }}"
                                                        >
                                                            <x-ui.icon name="edit" class="h-3.5 w-3.5" />
                                                        </x-ui.button>
                                                        <x-ui.button
                                                            type="button"
                                                            variant="ghost"
                                                            size="xs"
                                                            class="btn-square h-6 w-6 min-h-0 px-0 text-error"
                                                            title="Hapus {{ $assessment->title }}"
                                                            aria-label="Hapus {{ $assessment->title }}"
                                                            data-confirm-target="hapus-tp-{{ $assessment->id }}"
                                                            data-confirm="Hapus {{ $assessment->title }} beserta seluruh nilainya?"
                                                            data-confirm-title="Hapus Penilaian Sumatif"
                                                            data-confirm-label="Ya, Hapus"
                                                        >
                                                            <x-ui.icon name="trash" class="h-3.5 w-3.5" />
                                                        </x-ui.button>
                                                    @endif
                                                </div>
                                            </th>
                                        @endforeach
                                        <th class="whitespace-nowrap text-center">Rerata (RPH)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $row)
                                        <tr>
                                            <td class="text-center tabular-nums">{{ $row['no'] }}</td>
                                            <td class="whitespace-nowrap font-mono text-xs tabular-nums">{{ $row['student']->nisn ?? $row['student']->nis ?? '—' }}</td>
                                            <td class="whitespace-nowrap font-medium">{{ $row['student']->name }}</td>
                                            <td class="text-center">{{ $row['student']->gender }}</td>
                                            @foreach ($assessments as $assessment)
                                                @php
                                                    $tpScore = $row['daily_scores'][$assessment->id] ?? null;
                                                    $tpThreshold = (int) ($assessment->threshold_score ?? $defaultKkm);
                                                @endphp
                                                <td class="text-center">
                                                    <div class="mx-auto w-14">
                                                        <x-ui.input
                                                            name="scores[{{ $assessment->id }}][{{ $row['student']->id }}]"
                                                            type="text"
                                                            inputmode="numeric"
                                                            pattern="[0-9]*"
                                                            maxlength="3"
                                                            autocomplete="off"
                                                            size="xs"
                                                            class="px-1 text-center font-mono tabular-nums {{ $tpScore !== null && $tpScore < $tpThreshold ? 'font-semibold text-error' : '' }}"
                                                            :value="$tpScore ?? ''"
                                                            :disabled="! $canEdit"
                                                            oninput="this.value = this.value.replace(/[^0-9]/g, '').slice(0, 3)"
                                                        />
                                                    </div>
                                                </td>
                                            @endforeach
                                            <td class="text-center font-bold text-primary tabular-nums">{{ $row['rph'] ?? '—' }}</td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="{{ 5 + $assessments->count() }}" class="text-center text-sm text-base-content/60">Belum ada santri aktif di kelas ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </x-ui.table>

                            @if ($canEdit && $rows->isNotEmpty())
                                <div class="flex justify-end pt-1">
                                    <x-ui.button type="submit" variant="primary" size="sm" icon="save">Simpan Nilai Sumatif</x-ui.button>
                                </div>
                            @endif
                        </form>

                        @if ($canEdit)
                            @foreach ($assessments as $assessment)
                                <form
                                    id="hapus-tp-{{ $assessment->id }}"
                                    method="POST"
                                    action="{{ route('grading.sumatif.assessments.destroy', [$activeAssignment, $assessment]) }}"
                                    class="hidden"
                                >
                                    @csrf
                                    @method('DELETE')
                                </form>
                            @endforeach
                        @endif
                    @endif
                </x-ui.card>

                <x-ui.modal id="modal-tambah-nh" title="Tambah Nilai" maxWidth="4xl">
                    <form method="POST" action="{{ $storeUrl }}" data-sumatif-form class="space-y-3">
                        @csrf
                        <x-ui.input type="hidden" name="_method" value="PUT" disabled data-sumatif-method-put />

                        <div data-sumatif-edit-badge class="hidden flex items-center gap-2">
                            <x-ui.badge variant="info" size="xs">
                                <span data-sumatif-edit-title>Mode Ubah</span>
                            </x-ui.badge>
                        </div>

                        <div class="flex flex-col gap-4 lg:flex-row lg:items-stretch">
                            <div class="min-w-0 flex-1 space-y-2.5">
                                <div class="flex flex-wrap items-center gap-3">
                                    <span class="text-xs font-medium text-base-content">TP/LM Ke <span class="text-error">*</span></span>
                                    <div class="w-24">
                                        <x-ui.input
                                            name="tp_number"
                                            type="number"
                                            size="sm"
                                            min="1"
                                            max="99"
                                            :value="$nextTpNumber"
                                            data-sumatif-tp-number
                                            required
                                        />
                                    </div>
                                    <x-ui.badge variant="neutral" size="xs">
                                        <span data-sumatif-tp-badge>Kolom: TP {{ $nextTpNumber }}</span>
                                    </x-ui.badge>
                                </div>

                                <x-ui.textarea
                                    label="Ringkasan TP/Lingkup Materi"
                                    name="material_summary"
                                    rows="3"
                                    data-sumatif-summary
                                    placeholder="Contoh: kondisi bangsa arab sebelum adanya islam"
                                />
                            </div>

                            <div class="shrink-0 space-y-2.5 rounded-box border border-base-300 bg-base-200/40 p-3 lg:w-72">
                                <div class="flex items-center justify-between gap-2">
                                    <span class="text-xs font-medium text-base-content">Nilai Batas Ketercapaian</span>
                                    <div class="w-20 shrink-0">
                                        <x-ui.input
                                            name="threshold_score"
                                            type="number"
                                            size="xs"
                                            min="1"
                                            max="98"
                                            :value="$defaultKkm"
                                            data-sumatif-threshold
                                        />
                                    </div>
                                </div>

                                <div class="space-y-1 border-t border-base-300 pt-2 text-xs">
                                    <p class="text-[11px] font-semibold uppercase tracking-wide text-base-content/60">Interval</p>
                                    <div class="flex items-center justify-between gap-3 whitespace-nowrap">
                                        <span class="font-semibold text-error">Belum Tercapai</span>
                                        <span class="font-mono font-semibold tabular-nums" data-sumatif-iv-belum>0 - {{ $kktp - 1 }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 whitespace-nowrap">
                                        <span class="font-semibold text-warning">Cukup</span>
                                        <span class="font-mono font-semibold tabular-nums" data-sumatif-iv-cukup>{{ $kktp }} - {{ $cukupMax }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 whitespace-nowrap">
                                        <span class="font-semibold text-info">Baik</span>
                                        <span class="font-mono font-semibold tabular-nums" data-sumatif-iv-baik>{{ $baikMin }} - {{ $baikMax }}</span>
                                    </div>
                                    <div class="flex items-center justify-between gap-3 whitespace-nowrap">
                                        <span class="font-semibold text-success">Sangat Baik</span>
                                        <span class="font-mono font-semibold tabular-nums" data-sumatif-iv-sangat>{{ $sangatBaikMin }} - 100</span>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-base-300 pt-2.5">
                            <span class="text-xs text-base-content/70">
                                Isi kotak pada header <strong>Nilai</strong> untuk mengisi nilai serentak ke seluruh santri.
                            </span>
                            <div class="flex items-center gap-2">
                                <span class="text-xs font-medium text-base-content/80">Cari:</span>
                                <div class="w-52">
                                    <x-ui.input
                                        size="xs"
                                        data-sumatif-search
                                        placeholder="NISN atau nama santri..."
                                    />
                                </div>
                            </div>
                        </div>

                        <div class="max-h-[45vh] overflow-y-auto">
                            <x-ui.table zebra pinRows>
                                <thead>
                                    <tr>
                                        <th class="w-10 text-center">No</th>
                                        <th class="w-32 whitespace-nowrap">NISN</th>
                                        <th>Nama</th>
                                        <th class="w-12 text-center">L/P</th>
                                        <th class="w-36">
                                            <div class="flex items-center gap-1.5">
                                                <span>Nilai</span>
                                                <div class="w-16">
                                                    <x-ui.input
                                                        type="text"
                                                        inputmode="numeric"
                                                        pattern="[0-9]*"
                                                        maxlength="3"
                                                        autocomplete="off"
                                                        size="xs"
                                                        class="px-1 text-center font-mono tabular-nums"
                                                        placeholder="00"
                                                        data-sumatif-bulk
                                                    />
                                                </div>
                                            </div>
                                        </th>
                                        <th class="w-32 whitespace-nowrap">Ketercapaian</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($rows as $row)
                                        @php($sid = (string) $row['student']->id)
                                        @php($searchIndex = mb_strtolower(($row['student']->nisn ?? $row['student']->nis ?? '') . ' ' . $row['student']->name))
                                        <tr data-sumatif-student-row data-student-id="{{ $sid }}" data-student-search="{{ $searchIndex }}">
                                            <td class="text-center tabular-nums">{{ $row['no'] }}</td>
                                            <td class="whitespace-nowrap font-mono text-xs tabular-nums">{{ $row['student']->nisn ?? $row['student']->nis ?? '—' }}</td>
                                            <td class="font-medium">{{ $row['student']->name }}</td>
                                            <td class="text-center">{{ $row['student']->gender }}</td>
                                            <td>
                                                <div class="w-20">
                                                    <x-ui.input
                                                        name="scores[{{ $row['student']->id }}]"
                                                        type="text"
                                                        inputmode="numeric"
                                                        pattern="[0-9]*"
                                                        maxlength="3"
                                                        autocomplete="off"
                                                        size="xs"
                                                        class="px-1 text-center font-mono tabular-nums"
                                                        placeholder="0 - 100"
                                                        data-sumatif-score-input
                                                    />
                                                </div>
                                            </td>
                                            <td class="whitespace-nowrap">
                                                <span class="badge badge-xs badge-ghost font-medium" data-sumatif-badge>—</span>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada santri aktif pada rombel ini.</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </x-ui.table>
                        </div>

                        <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                            <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-tambah-nh').close()">Tutup</x-ui.button>
                            <x-ui.button type="submit" variant="primary" icon="save">Simpan Nilai</x-ui.button>
                        </div>
                    </form>
                </x-ui.modal>
            </div>

            <x-ui.modal id="modal-import-sumatif" title="Import Nilai Sumatif via Excel">
                <form method="POST" action="{{ route('grading.sumatif.import', $activeAssignment) }}" enctype="multipart/form-data" class="space-y-4">
                    @csrf
                    <x-ui.alert variant="info">
                        Unduh template Excel terlebih dahulu agar NISN santri dan lembar TP (SUM 1..N) terpasang rapi. Mendukung file multi-sheet format RDM (beserta Materi dan KKTP) maupun file 1-sheet (.xlsx / .csv).
                    </x-ui.alert>

                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-box border border-base-300 bg-base-200/40 p-3">
                        <span class="text-xs text-base-content/80">1. Unduh template kelas ini (.xlsx):</span>
                        <x-ui.button :href="route('grading.sumatif.export', $activeAssignment)" variant="secondary" size="xs" outline>
                            Download Template Excel
                        </x-ui.button>
                    </div>

                    <x-ui.input label="2. Unggah File Excel (.xlsx / .csv)" name="excel_file" type="file" accept=".xlsx,.csv" required />

                    <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                        <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-import-sumatif').close()">Tutup</x-ui.button>
                        <x-ui.button type="submit" variant="primary">Mulai Import Nilai</x-ui.button>
                    </div>
                </form>
            </x-ui.modal>

            @include('grading.partials.rdm-template-modal', [
                'modalId' => 'modal-rdm-template-sumatif',
                'type' => 'sumatif',
                'title' => 'Export Nilai Sumatif ke Format RDM',
                'assignment' => $activeAssignment,
                'template' => $rdmTemplates->get('sumatif'),
                'canManage' => $canManageRdmTemplate,
            ])

            <script>
                (function () {
                    function initSumatifPage() {
                        var root = document.querySelector('[data-sumatif-root]');
                        if (!root || root.dataset.sumatifBound === '1') {
                            return;
                        }
                        root.dataset.sumatifBound = '1';

                        var configEl = root.querySelector('[data-sumatif-config]');
                        var config = configEl ? JSON.parse(configEl.textContent || '{}') : {};
                        var modal = document.getElementById('modal-tambah-nh');
                        var form = root.querySelector('[data-sumatif-form]');
                        var methodPutInput = root.querySelector('[data-sumatif-method-put]');
                        var editBadge = root.querySelector('[data-sumatif-edit-badge]');
                        var editTitle = root.querySelector('[data-sumatif-edit-title]');
                        var tpInput = root.querySelector('[data-sumatif-tp-number]');
                        var tpBadge = root.querySelector('[data-sumatif-tp-badge]');
                        var summaryInput = root.querySelector('[data-sumatif-summary]');
                        var thresholdInput = root.querySelector('[data-sumatif-threshold]');
                        var searchInput = root.querySelector('[data-sumatif-search]');
                        var bulkInput = root.querySelector('[data-sumatif-bulk]');

                        var ivBelum = root.querySelector('[data-sumatif-iv-belum]');
                        var ivCukup = root.querySelector('[data-sumatif-iv-cukup]');
                        var ivBaik = root.querySelector('[data-sumatif-iv-baik]');
                        var ivSangat = root.querySelector('[data-sumatif-iv-sangat]');

                        var studentRows = Array.prototype.slice.call(root.querySelectorAll('[data-sumatif-student-row]'));

                        function computeIntervals() {
                            var raw = parseInt(thresholdInput ? thresholdInput.value : '', 10);
                            var kktp = isNaN(raw) ? (config.defaultKkm || 75) : Math.max(1, Math.min(98, raw));
                            var totalPassed = 100 - kktp + 1;
                            var cukupWidth = Math.max(1, Math.floor(totalPassed / 3));
                            var cukupMax = Math.min(98, kktp + cukupWidth - 1);
                            var baikMin = cukupMax + 1;
                            var remaining = Math.max(2, 100 - cukupMax);
                            var baikWidth = Math.max(1, Math.round(remaining / 2));
                            var baikMax = Math.min(99, baikMin + baikWidth - 1);
                            var sangatBaikMin = baikMax + 1;
                            return {
                                belumMax: kktp - 1,
                                cukupMin: kktp,
                                cukupMax: cukupMax,
                                baikMin: baikMin,
                                baikMax: baikMax,
                                sangatBaikMin: sangatBaikMin
                            };
                        }

                        function updateIntervalsAndBadges() {
                            var iv = computeIntervals();
                            if (ivBelum) ivBelum.textContent = '0 - ' + iv.belumMax;
                            if (ivCukup) ivCukup.textContent = iv.cukupMin + ' - ' + iv.cukupMax;
                            if (ivBaik) ivBaik.textContent = iv.baikMin + ' - ' + iv.baikMax;
                            if (ivSangat) ivSangat.textContent = iv.sangatBaikMin + ' - 100';

                            studentRows.forEach(function (tr) {
                                var input = tr.querySelector('[data-sumatif-score-input]');
                                var badge = tr.querySelector('[data-sumatif-badge]');
                                if (!input || !badge) return;
                                var raw = String(input.value || '').trim();
                                var val = parseInt(raw, 10);
                                var label = '—';
                                var cls = 'badge-ghost';
                                if (raw !== '' && !isNaN(val)) {
                                    if (val <= iv.belumMax) {
                                        label = 'Belum Tercapai';
                                        cls = 'badge-error';
                                    } else if (val <= iv.cukupMax) {
                                        label = 'Cukup';
                                        cls = 'badge-warning';
                                    } else if (val <= iv.baikMax) {
                                        label = 'Baik';
                                        cls = 'badge-info';
                                    } else {
                                        label = 'Sangat Baik';
                                        cls = 'badge-success';
                                    }
                                }
                                badge.textContent = label;
                                badge.className = 'badge badge-xs font-medium ' + cls;
                            });
                        }

                        function filterRows() {
                            var q = searchInput ? searchInput.value.trim().toLowerCase() : '';
                            studentRows.forEach(function (tr) {
                                var hay = tr.dataset.studentSearch || '';
                                tr.classList.toggle('hidden', q !== '' && hay.indexOf(q) === -1);
                            });
                        }

                        function updateTpBadge() {
                            if (tpBadge && tpInput) {
                                tpBadge.textContent = 'Kolom: TP ' + (tpInput.value || 1);
                            }
                        }

                        function resetToCreate() {
                            if (form && config.storeUrl) {
                                form.setAttribute('action', config.storeUrl);
                            }
                            if (methodPutInput) {
                                methodPutInput.disabled = true;
                            }
                            if (editBadge) {
                                editBadge.classList.add('hidden');
                            }
                            if (tpInput) {
                                tpInput.value = String(config.nextTpNumber || 1);
                            }
                            if (summaryInput) {
                                summaryInput.value = '';
                            }
                            if (thresholdInput) {
                                thresholdInput.value = String(config.defaultKkm || 75);
                            }
                            if (bulkInput) {
                                bulkInput.value = '';
                            }
                            if (searchInput) {
                                searchInput.value = '';
                            }
                            studentRows.forEach(function (tr) {
                                var input = tr.querySelector('[data-sumatif-score-input]');
                                if (input) input.value = '';
                            });
                            filterRows();
                            updateTpBadge();
                            updateIntervalsAndBadges();
                        }

                        function openEdit(assessmentId) {
                            var item = (config.assessmentsById || {})[String(assessmentId)];
                            if (!item) return;
                            if (form) {
                                form.setAttribute('action', item.update_url);
                            }
                            if (methodPutInput) {
                                methodPutInput.disabled = false;
                            }
                            if (editBadge) {
                                editBadge.classList.remove('hidden');
                            }
                            if (editTitle) {
                                editTitle.textContent = 'Mode Ubah — ' + item.title;
                            }
                            if (tpInput) {
                                tpInput.value = String(item.tp_number || 1);
                            }
                            if (summaryInput) {
                                summaryInput.value = item.material_summary || '';
                            }
                            if (thresholdInput) {
                                thresholdInput.value = String(item.threshold_score || config.defaultKkm || 75);
                            }
                            if (bulkInput) {
                                bulkInput.value = '';
                            }
                            if (searchInput) {
                                searchInput.value = '';
                            }
                            studentRows.forEach(function (tr) {
                                var input = tr.querySelector('[data-sumatif-score-input]');
                                var sid = tr.dataset.studentId || '';
                                if (input) {
                                    input.value = (item.scores && item.scores[sid] !== undefined) ? item.scores[sid] : '';
                                }
                            });
                            filterRows();
                            updateTpBadge();
                            updateIntervalsAndBadges();
                            if (modal && modal.showModal) {
                                modal.showModal();
                            }
                        }

                        var createBtn = root.querySelector('[data-sumatif-open-create]');
                        if (createBtn) {
                            createBtn.addEventListener('click', resetToCreate);
                        }

                        root.querySelectorAll('[data-sumatif-open-edit]').forEach(function (btn) {
                            btn.addEventListener('click', function () {
                                openEdit(btn.getAttribute('data-sumatif-open-edit'));
                            });
                        });

                        if (tpInput) {
                            tpInput.addEventListener('input', updateTpBadge);
                        }
                        if (thresholdInput) {
                            thresholdInput.addEventListener('input', updateIntervalsAndBadges);
                        }
                        if (searchInput) {
                            searchInput.addEventListener('input', filterRows);
                            searchInput.addEventListener('keydown', function (e) {
                                if (e.key === 'Enter') e.preventDefault();
                            });
                        }
                        if (bulkInput) {
                            bulkInput.addEventListener('keydown', function (e) {
                                if (e.key === 'Enter') e.preventDefault();
                            });
                            bulkInput.addEventListener('input', function () {
                                bulkInput.value = bulkInput.value.replace(/[^0-9]/g, '').slice(0, 3);
                                var raw = bulkInput.value.trim();
                                if (raw === '') return;
                                var num = parseInt(raw, 10);
                                if (isNaN(num) || num < 0 || num > 100) return;
                                studentRows.forEach(function (tr) {
                                    if (!tr.classList.contains('hidden')) {
                                        var input = tr.querySelector('[data-sumatif-score-input]');
                                        if (input) input.value = String(num);
                                    }
                                });
                                updateIntervalsAndBadges();
                            });
                        }
                        studentRows.forEach(function (tr) {
                            var input = tr.querySelector('[data-sumatif-score-input]');
                            if (input) {
                                input.addEventListener('input', function () {
                                    input.value = input.value.replace(/[^0-9]/g, '').slice(0, 3);
                                    updateIntervalsAndBadges();
                                });
                            }
                        });

                        updateTpBadge();
                        updateIntervalsAndBadges();
                    }

                    if (document.readyState === 'loading') {
                        document.addEventListener('DOMContentLoaded', initSumatifPage);
                    } else {
                        initSumatifPage();
                    }
                    document.addEventListener('livewire:navigated', initSumatifPage);
                })();
            </script>
        @else
            <x-ui.card title="Nilai Sumatif / Harian">
                <x-ui.alert variant="warning">Belum ada penugasan mengajar pada periode aktif.</x-ui.alert>
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
