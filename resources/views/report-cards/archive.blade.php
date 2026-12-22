<x-layouts::app title="Arsip Rapor">
    <div class="space-y-4">
        @if ($archivePeriods->isEmpty() || $classroom === null || $activePeriod === null)
            <x-ui.card title="Arsip Rapor Periode Sebelumnya" subtitle="Pusat cetak ulang rapor dan leger seluruh semester dan tahun pelajaran terdahulu" icon="assignment">
                <x-ui.alert variant="info">
                    Belum ada arsip rapor dari semester atau tahun pelajaran sebelumnya. Arsip akan otomatis tersedia di sini setelah madrasah berpindah semester atau membuka tahun ajaran baru.
                </x-ui.alert>
            </x-ui.card>
        @else
            <x-ui.card
                title="Arsip Rapor"
                :subtitle="'Arsip Baca-Saja • ' . $classroom->name . ' (' . $activePeriod->label() . ') • Titimangsa: ' . ($activePeriod->report_place ?? 'Bandung') . ', ' . ($activePeriod->report_date?->locale('id')->translatedFormat('d F Y') ?? 'Belum diatur')"
                icon="assignment"
            >
                <x-slot:actions>
                    <div class="flex flex-wrap items-center gap-1.5">
                        <x-ui.badge variant="neutral" size="sm" class="font-semibold">{{ $archivePeriods->count() }} Periode Arsip</x-ui.badge>
                        @can('exportReportCards', $classroom)
                            <x-ui.button :href="route('report-cards.print.batch', $classroom)" target="_blank" variant="primary" size="xs" icon="print">Semua Rapor</x-ui.button>
                            <x-ui.button :href="route('report-cards.print.scores', $classroom)" target="_blank" variant="info" size="xs" icon="print">Semua Nilai</x-ui.button>
                            <x-ui.button :href="route('report-cards.print.covers', $classroom)" target="_blank" variant="warning" size="xs" icon="print">Sampul</x-ui.button>
                            <x-ui.button :href="route('report-cards.print.biodata', $classroom)" target="_blank" variant="neutral" size="xs" icon="print">Identitas</x-ui.button>
                        @endcan
                        <x-ui.button :href="route('report-cards.print.ledger', $classroom)" target="_blank" variant="error" size="xs" icon="print">Legger PDF</x-ui.button>
                        <x-ui.button :href="route('report-cards.export.ledger', $classroom)" variant="success" size="xs" icon="download">Legger Excel</x-ui.button>
                    </div>
                </x-slot:actions>

                <x-ui.alert variant="info">
                    Mode <strong>Arsip Rapor ({{ $activePeriod->label() }})</strong>: seluruh data ditampilkan hanya baca tanpa memengaruhi periode akademik yang sedang aktif. Anda dapat mencetak ulang rapor dan leger periode terdahulu kapan saja.
                </x-ui.alert>

                <form method="GET" action="{{ route('report-cards.archive') }}" class="grid gap-3 md:grid-cols-12 md:items-end">
                    @if (($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                        <x-ui.input type="hidden" name="per_page" :value="$perPage" />
                    @endif
                    @if (($ledgerPerPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                        <x-ui.input type="hidden" name="ledger_per_page" :value="$ledgerPerPage" />
                    @endif
                    <div class="md:col-span-3">
                        <x-ui.select label="Periode Arsip" name="periode" onchange="this.form.submit()">
                            @foreach ($archivePeriods as $periodOption)
                                <option value="{{ $periodOption->id }}" @selected($periodOption->id === $activePeriod->id)>
                                    {{ $periodOption->label() }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="md:col-span-2">
                        <x-ui.select label="Tingkat" name="tingkat" onchange="this.form.submit()">
                            @foreach ($gradeLevels as $level)
                                <option value="{{ $level }}" @selected($level === $selectedGradeLevel)>
                                    {{ $level }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="md:col-span-3">
                        <x-ui.select label="Kelas" name="kelas" onchange="this.form.submit()">
                            @foreach ($filteredClassrooms as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $classroom->id)>
                                    {{ $item->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="md:col-span-2">
                        <x-ui.input label="Cari Santri" name="q" :value="$search" placeholder="Nama, NIS, atau NISN..." />
                    </div>
                    <div class="flex gap-2 md:col-span-2">
                        <x-ui.button type="submit" variant="neutral" size="sm" icon="search">Cari</x-ui.button>
                        @if ($search !== '')
                            <x-ui.button :href="route('report-cards.archive', ['periode' => $activePeriod->id, 'tingkat' => $selectedGradeLevel, 'kelas' => $classroom->id])" variant="ghost" size="sm">Reset</x-ui.button>
                        @endif
                    </div>
                </form>

                <x-ui.pagination :paginator="$filteredPackets" pageName="page" perPageParam="per_page" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>NISN</th>
                            <th>Nama</th>
                            <th>L/P</th>
                            <th>TTL</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($filteredPackets as $packet)
                            @php($student = $packet['student'])
                            <tr>
                                <td class="font-mono text-xs">{{ ($filteredPackets->firstItem() ?? 1) + $loop->index }}</td>
                                <td class="font-mono text-xs">{{ $student->nisn ?? $student->nis ?? '—' }}</td>
                                <td class="font-medium">{{ $student->name }}</td>
                                <td>{{ $student->gender }}</td>
                                <td class="text-xs text-base-content/70">{{ $student->birthLabel() }}</td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-1">
                                        @can('exportReportCards', $classroom)
                                            <x-ui.button :href="route('report-cards.print.scores', ['classroom' => $classroom, 'santri' => $student->id])" target="_blank" variant="error" size="xs">Nilai</x-ui.button>
                                            <x-ui.button :href="route('report-cards.print.student', ['student' => $student, 'periode' => $activePeriod->id])" target="_blank" variant="info" size="xs">Rapor</x-ui.button>
                                            <x-ui.button :href="route('report-cards.print.recap', ['student' => $student, 'periode' => $activePeriod->id])" target="_blank" variant="primary" size="xs">Rekap</x-ui.button>

                                            <x-ui.dropdown id="aksi-arsip-rapor-{{ $student->id }}" label="Lainnya" variant="warning" size="xs">
                                                <li>
                                                    <a href="{{ route('report-cards.print.covers', ['classroom' => $classroom, 'santri' => $student->id]) }}" target="_blank">Sampul</a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('report-cards.print.biodata', ['classroom' => $classroom, 'santri' => $student->id]) }}" target="_blank">Identitas</a>
                                                </li>
                                                <li>
                                                    <a href="{{ route('report-cards.print.attachment', ['student' => $student, 'periode' => $activePeriod->id]) }}" target="_blank">Lampiran</a>
                                                </li>
                                            </x-ui.dropdown>
                                        @else
                                            <span class="text-xs text-base-content/50">Lihat Leger</span>
                                        @endcan
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-sm text-base-content/60">Tidak ada data santri yang cocok pada arsip rombel ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$filteredPackets" pageName="page" perPageParam="per_page" />
            </x-ui.card>

            <x-ui.card :title="'Leger Nilai Arsip — ' . $classroom->name . ' (' . $activePeriod->label() . ')'" subtitle="Rekap nilai seluruh santri dan peringkat pada periode arsip">
                <x-ui.pagination :paginator="$ledgerRows" pageName="ledger_page" perPageParam="ledger_per_page" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Peringkat</th>
                            <th>NIS</th>
                            <th>Nama Santri</th>
                            @foreach ($assignments as $assignment)
                                <th title="{{ $assignment->subject?->name }}">{{ $assignment->subject?->code }}</th>
                            @endforeach
                            <th>Jumlah</th>
                            <th>Rata-rata</th>
                            <th>S/I/A</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ledgerRows as $row)
                            <tr>
                                <td class="font-bold text-primary">#{{ $row['rank'] }}</td>
                                <td class="font-mono text-xs">{{ $row['student']->nis ?? '—' }}</td>
                                <td class="font-medium">{{ $row['student']->name }}</td>
                                @foreach ($assignments as $assignment)
                                    <td>{{ $row['scores_by_assignment'][$assignment->id] ?? '—' }}</td>
                                @endforeach
                                <td class="font-semibold">{{ $row['total'] }}</td>
                                <td class="font-semibold">{{ $row['avg'] }}</td>
                                <td>{{ $row['sia'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ 6 + $assignments->count() }}" class="text-center text-sm text-base-content/60">Belum ada data leger pada periode arsip ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$ledgerRows" pageName="ledger_page" perPageParam="ledger_per_page" />
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
