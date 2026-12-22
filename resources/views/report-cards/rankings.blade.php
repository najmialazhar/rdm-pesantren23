<x-layouts::app title="Peringkat Santri">
    <div class="space-y-4">
        @if ($activePeriod === null || ($classroom === null && $targetClassrooms->isEmpty()))
            <x-ui.card title="Peringkat Santri" icon="sports_martial_arts">
                <x-ui.alert variant="warning">Belum ada rombel atau periode akademik aktif untuk menampilkan peringkat santri.</x-ui.alert>
            </x-ui.card>
        @else
            @php
                $isParallel = $scope === 'paralel';
                $scopeTitle = $isParallel
                    ? 'Paralel Tingkat ' . $selectedGradeLevel
                    : ($classroom?->name ?? 'Kelas');
                $topLimit = (int) ($summary['top_limit'] ?? 5);
                $routeParams = array_filter([
                    'periode' => $activePeriod->id,
                    'cakupan' => $isParallel ? 'paralel' : 'kelas',
                    'tingkat' => $selectedGradeLevel,
                    'kelas' => $isParallel ? null : $classroom?->id,
                    'q' => $search !== '' ? $search : null,
                ], static fn ($value): bool => $value !== null);
            @endphp

            <x-ui.card
                title="Peringkat Santri"
                :subtitle="$scopeTitle . ' (' . $activePeriod->label() . ') • Batas Tampil di Rapor: Top ' . $topLimit"
                icon="sports_martial_arts"
            >
                <x-slot:actions>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.button
                            :href="route('report-cards.index', array_filter(['tingkat' => $selectedGradeLevel, 'kelas' => $classroom?->id, 'periode' => $activePeriod->id]))"
                            variant="ghost"
                            size="xs"
                            icon="assignment"
                        >
                            Leger &amp; Rapor
                        </x-ui.button>
                        <x-ui.button
                            :href="route('report-cards.rankings.print', $routeParams)"
                            target="_blank"
                            variant="error"
                            size="xs"
                            icon="print"
                        >
                            Cetak PDF
                        </x-ui.button>
                        <x-ui.button
                            :href="route('report-cards.rankings.export', $routeParams)"
                            variant="success"
                            size="xs"
                            icon="download"
                        >
                            Ekspor Excel
                        </x-ui.button>
                    </div>
                </x-slot:actions>

                @if ($isViewingArchive ?? false)
                    <x-ui.alert variant="info">
                        Mode <strong>Arsip Periode ({{ $activePeriod->label() }})</strong>: data peringkat ditampilkan dari arsip nilai periode sebelumnya.
                    </x-ui.alert>
                @endif

                @if (($unsubmittedSubjects ?? collect())->isNotEmpty())
                    <x-ui.alert variant="warning">
                        Masih ada <strong>{{ $unsubmittedSubjects->count() }}</strong> mata pelajaran yang belum dikirim/dikunci guru pengampu ({{ $unsubmittedSubjects->take(5)->implode(', ') }}@if ($unsubmittedSubjects->count() > 5), dan lainnya @endif). Peringkat masih bersifat sementara.
                    </x-ui.alert>
                @endif

                @php
                    $hasPeriodSelect = $periods->count() > 1;
                    $searchColSpan = match (true) {
                        $hasPeriodSelect && $canViewParallel && ! $isParallel => 'md:col-span-2',
                        $hasPeriodSelect && $canViewParallel && $isParallel => 'md:col-span-4',
                        $hasPeriodSelect && ! $canViewParallel => 'md:col-span-3',
                        ! $hasPeriodSelect && $canViewParallel && ! $isParallel => 'md:col-span-4',
                        default => 'md:col-span-6',
                    };
                    $periodColSpan = ($hasPeriodSelect && ! $canViewParallel) ? 'md:col-span-3' : 'md:col-span-2';
                @endphp

                <form method="GET" action="{{ route('report-cards.rankings') }}" class="grid gap-3 md:grid-cols-12 md:items-end">
                    @if (($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                        <x-ui.input type="hidden" name="per_page" :value="$perPage" />
                    @endif
                    @if ($hasPeriodSelect)
                        <div class="{{ $periodColSpan }}">
                            <x-ui.select label="Periode" name="periode" onchange="this.form.submit()">
                                @foreach ($periods as $periodOption)
                                    <option value="{{ $periodOption->id }}" @selected($periodOption->id === $activePeriod->id)>
                                        {{ $periodOption->label() }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    @endif

                    @if ($canViewParallel)
                        <div class="md:col-span-2">
                            <x-ui.select label="Cakupan" name="cakupan" onchange="this.form.submit()">
                                <option value="kelas" @selected(! $isParallel)>Per Kelas</option>
                                <option value="paralel" @selected($isParallel)>Paralel Tingkat</option>
                            </x-ui.select>
                        </div>
                    @endif

                    <div class="md:col-span-2">
                        <x-ui.select label="Tingkat" name="tingkat" onchange="this.form.submit()">
                            @foreach ($gradeLevels as $level)
                                <option value="{{ $level }}" @selected($level === $selectedGradeLevel)>
                                    {{ $level }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>

                    @if (! $isParallel)
                        <div class="md:col-span-2">
                            <x-ui.select label="Kelas" name="kelas" onchange="this.form.submit()">
                                @foreach ($filteredClassrooms as $item)
                                    <option value="{{ $item->id }}" @selected($item->id === $classroom?->id)>
                                        {{ $item->name }}
                                    </option>
                                @endforeach
                            </x-ui.select>
                        </div>
                    @endif

                    <div class="{{ $searchColSpan }}">
                        <x-ui.input label="Cari Santri" name="q" :value="$search" placeholder="Nama, NIS, NISN, atau kelas..." />
                    </div>

                    <div class="flex gap-2 md:col-span-2">
                        <x-ui.button type="submit" variant="neutral" size="sm" icon="search">Cari</x-ui.button>
                        @if ($search !== '')
                            <x-ui.button
                                :href="route('report-cards.rankings', array_filter(['periode' => $activePeriod->id, 'cakupan' => $isParallel ? 'paralel' : 'kelas', 'tingkat' => $selectedGradeLevel, 'kelas' => $isParallel ? null : $classroom?->id]))"
                                variant="ghost"
                                size="sm"
                            >
                                Reset
                            </x-ui.button>
                        @endif
                    </div>
                </form>

                <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rdm-stat-card rounded-box border border-base-300 bg-base-100 p-3.5">
                        <p class="text-xs text-base-content/65">Santri Masuk Pemeringkatan</p>
                        <p class="mt-1 text-xl font-bold text-base-content">{{ $summary['total_students'] }}</p>
                        <p class="mt-0.5 text-xs text-base-content/60">
                            {{ $isParallel ? $summary['classrooms_count'] . ' rombel digabung' : 'Wali Kelas: ' . ($classroom?->homeroomTeacher?->name ?? 'Belum diatur') }}
                        </p>
                    </div>
                    <div class="rdm-stat-card rounded-box border border-base-300 bg-base-100 p-3.5">
                        <p class="text-xs text-base-content/65">Rata-rata Tertinggi</p>
                        <p class="mt-1 text-xl font-bold text-primary">{{ number_format((float) $summary['highest_avg'], 1) }}</p>
                        <p class="mt-0.5 text-xs text-base-content/60">Total tertinggi: {{ number_format((int) $summary['highest_total'], 0, ',', '.') }}</p>
                    </div>
                    <div class="rdm-stat-card rounded-box border border-base-300 bg-base-100 p-3.5">
                        <p class="text-xs text-base-content/65">Rata-rata {{ $isParallel ? 'Tingkat' : 'Kelas' }}</p>
                        <p class="mt-1 text-xl font-bold text-base-content">{{ number_format((float) $summary['class_avg'], 1) }}</p>
                        <p class="mt-0.5 text-xs text-base-content/60">Terendah: {{ number_format((float) $summary['lowest_avg'], 1) }}</p>
                    </div>
                    <div class="rdm-stat-card rounded-box border border-base-300 bg-base-100 p-3.5">
                        <p class="text-xs text-base-content/65">Tampil di Lembar Rapor</p>
                        <p class="mt-1 text-xl font-bold text-success">{{ $summary['top_limit_count'] }} santri</p>
                        <p class="mt-0.5 text-xs text-base-content/60">Sesuai batas Top {{ $topLimit }} besar</p>
                    </div>
                </div>
            </x-ui.card>

            @if ($podium->isNotEmpty())
                <x-ui.card title="Podium 3 Besar" :subtitle="$isParallel ? 'Urutan terbaik tingkat ' . $selectedGradeLevel . ' berdasarkan rata-rata nilai akhir' : 'Urutan terbaik kelas ' . ($classroom?->name ?? '') . ' berdasarkan jumlah nilai akhir'" icon="sports_martial_arts">
                    <div class="grid gap-3 md:grid-cols-3 md:items-end">
                        @foreach ($podium as $idx => $topRow)
                            @php
                                $student = $topRow['student'];
                                $rankNo = $topRow['rank'];
                                $orderClass = match ($idx) {
                                    0 => 'md:order-2 border-primary rdm-surface-low',
                                    1 => 'md:order-1 border-info/50 bg-base-100',
                                    default => 'md:order-3 border-warning/50 bg-base-100',
                                };
                                $badgeVariant = match ($rankNo) {
                                    1 => 'primary',
                                    2 => 'info',
                                    default => 'warning',
                                };
                            @endphp
                            <div class="rounded-box border p-4 {{ $orderClass }}">
                                <div class="flex items-center justify-between gap-2">
                                    <x-ui.badge :variant="$badgeVariant" size="sm" :soft="$rankNo !== 1">
                                        Peringkat #{{ $rankNo }}
                                    </x-ui.badge>
                                    <div class="flex items-center gap-1">
                                        @if ($topRow['is_tied'])
                                            <x-ui.badge variant="secondary" size="xs">Seri</x-ui.badge>
                                        @endif
                                        @if ($topRow['classroom'])
                                            <x-ui.badge variant="neutral" size="xs">{{ $topRow['classroom']->name }}</x-ui.badge>
                                        @endif
                                    </div>
                                </div>

                                <p class="mt-3 text-base font-bold text-base-content">{{ $student->name }}</p>
                                <p class="font-mono text-xs text-base-content/60">NIS {{ $student->nis ?? '—' }} • {{ $student->gender }}</p>

                                <div class="mt-3 grid grid-cols-2 gap-2 border-t border-base-300 pt-2.5 text-xs">
                                    <div>
                                        <span class="text-base-content/60">Total Nilai</span>
                                        <p class="font-bold text-base-content">{{ number_format((int) $topRow['total'], 0, ',', '.') }}</p>
                                    </div>
                                    <div>
                                        <span class="text-base-content/60">Rata-rata</span>
                                        <p class="font-bold text-primary">{{ number_format((float) $topRow['avg'], 1) }}</p>
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </x-ui.card>
            @endif

            <x-ui.card :title="'Daftar Peringkat Lengkap — ' . $scopeTitle" :subtitle="'Menampilkan ' . $filteredRows->total() . ' dari ' . $rankedRows->count() . ' santri'">
                <x-ui.pagination :paginator="$filteredRows" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Peringkat</th>
                            <th>NIS / NISN</th>
                            <th>Nama Santri</th>
                            <th>L/P</th>
                            <th>Kelas</th>
                            <th>Mapel Dinilai</th>
                            <th>Total Nilai</th>
                            <th>Rata-rata</th>
                            <th>Selisih</th>
                            <th>S/I/A</th>
                            <th>Status Rapor</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filteredRows as $row)
                            @php($student = $row['student'])
                            <tr>
                                <td>
                                    <div class="flex items-center gap-1.5">
                                        <span class="font-bold {{ $row['rank'] === 1 ? 'text-primary' : 'text-base-content' }}">#{{ $row['rank'] }}</span>
                                        @if ($row['is_tied'])
                                            <x-ui.badge variant="secondary" size="xs">Seri</x-ui.badge>
                                        @endif
                                    </div>
                                </td>
                                <td class="font-mono text-xs">{{ $student->nis ?? $student->nisn ?? '—' }}</td>
                                <td class="font-medium">{{ $student->name }}</td>
                                <td>{{ $student->gender }}</td>
                                <td>
                                    <x-ui.badge variant="neutral" size="xs">{{ $row['classroom']?->name ?? '—' }}</x-ui.badge>
                                </td>
                                <td class="font-mono text-xs">{{ $row['graded_count'] }}/{{ $row['subject_count'] }}</td>
                                <td class="font-semibold">{{ number_format((int) $row['total'], 0, ',', '.') }}</td>
                                <td class="font-semibold text-primary">{{ number_format((float) $row['avg'], 1) }}</td>
                                <td class="text-xs text-base-content/65">
                                    @if ($row['rank'] === 1)
                                        Teratas
                                    @elseif ($isParallel)
                                        -{{ number_format((float) $row['avg_gap'], 1) }}
                                    @else
                                        -{{ $row['total_gap'] }}
                                    @endif
                                </td>
                                <td class="font-mono text-xs">{{ $row['sia'] }}</td>
                                <td>
                                    @if ($row['show_rank'])
                                        <x-ui.badge variant="success" size="xs">Tampil di Rapor</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="neutral" size="xs">Di luar {{ $topLimit }} besar</x-ui.badge>
                                    @endif
                                </td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-1">
                                        @if ($row['classroom'] && auth()->user()?->can('exportReportCards', $row['classroom']))
                                            <x-ui.button :href="route('report-cards.print.student', ['student' => $student, 'periode' => $activePeriod->id])" target="_blank" variant="info" size="xs">Rapor</x-ui.button>
                                        @elseif ($row['classroom'])
                                            <x-ui.button :href="route('report-cards.index', ['kelas' => $row['classroom']->id, 'periode' => $activePeriod->id])" variant="ghost" size="xs">Leger</x-ui.button>
                                        @endif
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="12" class="text-center text-sm text-base-content/60">Tidak ada santri yang sesuai filter pada cakupan ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$filteredRows" />
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
