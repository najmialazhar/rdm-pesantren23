<x-layouts::app title="Cetak Rapor Siswa">
    <div class="space-y-4">
        @if ($classroom === null || $activePeriod === null)
            <x-ui.card title="Cetak Rapor Siswa" icon="assignment">
                <x-ui.alert variant="warning">Belum ada rombel atau periode akademik aktif untuk menampilkan leger dan cetak rapor.</x-ui.alert>
            </x-ui.card>
        @else
            <x-ui.card
                title="Cetak Rapor Siswa"
                :subtitle="'Master Data • ' . $classroom->name . ' (' . $activePeriod->label() . ') • Titimangsa: ' . ($activePeriod->report_place ?? 'Bandung') . ', ' . ($activePeriod->report_date?->locale('id')->translatedFormat('d F Y') ?? 'Belum diatur')"
                icon="assignment"
            >
                <x-slot:actions>
                    <div class="flex flex-wrap items-center gap-1.5">
                        @can('academic.settings.manage')
                            <x-ui.button :href="route('report-cards.settings')" variant="ghost" size="xs" icon="settings">Pengaturan Cetak</x-ui.button>
                        @endcan
                        @can('exportReportCards', $classroom)
                            <x-ui.button :href="route('report-cards.print.batch', $classroom)" target="_blank" variant="primary" size="xs" icon="print">Semua Rapor</x-ui.button>
                            <x-ui.button :href="route('report-cards.print.scores', $classroom)" target="_blank" variant="info" size="xs" icon="print">Semua Nilai</x-ui.button>
                            <x-ui.button :href="route('report-cards.print.covers', $classroom)" target="_blank" variant="warning" size="xs" icon="print">Sampul</x-ui.button>
                            <x-ui.button :href="route('report-cards.print.biodata', $classroom)" target="_blank" variant="neutral" size="xs" icon="print">Identitas</x-ui.button>
                        @endcan
                        <x-ui.button :href="route('report-cards.rankings', ['tingkat' => $selectedGradeLevel, 'kelas' => $classroom->id, 'periode' => $activePeriod->id])" variant="secondary" size="xs" icon="sports_martial_arts">Peringkat</x-ui.button>
                        <x-ui.button :href="route('report-cards.print.ledger', $classroom)" target="_blank" variant="error" size="xs" icon="print">Legger PDF</x-ui.button>
                        <x-ui.button :href="route('report-cards.export.ledger', $classroom)" variant="success" size="xs" icon="download">Legger Excel</x-ui.button>
                    </div>
                </x-slot:actions>

                @if ($isViewingArchive ?? false)
                    <x-ui.alert variant="info">
                        Mode <strong>Arsip Rapor ({{ $activePeriod->label() }})</strong>: data ditampilkan hanya baca untuk keperluan melihat dan mencetak ulang rapor periode sebelumnya.
                    </x-ui.alert>
                @endif

                @if (($unsubmittedSubjects ?? collect())->isNotEmpty())
                    <x-ui.alert variant="warning">
                        Masih ada <strong>{{ $unsubmittedSubjects->count() }}</strong> mata pelajaran pada rombel ini yang belum dikirim/dikunci guru pengampu ({{ $unsubmittedSubjects->implode(', ') }}). Nilai pada rapor masih bersifat sementara.
                    </x-ui.alert>
                @endif

                <form method="GET" action="{{ route('report-cards.index') }}" class="grid gap-3 md:grid-cols-12 md:items-end">
                    @if (($perPage ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                        <x-ui.input type="hidden" name="per_page" :value="$perPage" />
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
                    <div class="md:col-span-3">
                        <x-ui.select label="Kelas" name="kelas" onchange="this.form.submit()">
                            @foreach ($filteredClassrooms as $item)
                                <option value="{{ $item->id }}" @selected($item->id === $classroom->id)>
                                    {{ $item->name }}
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                    <div class="md:col-span-5">
                        <x-ui.input label="Cari Santri" name="q" :value="$search" placeholder="Nama, NIS, atau NISN..." />
                    </div>
                    <div class="flex gap-2 md:col-span-2">
                        <x-ui.button type="submit" variant="neutral" size="sm" icon="search">Cari</x-ui.button>
                        @if ($search !== '')
                            <x-ui.button :href="route('report-cards.index', ['tingkat' => $selectedGradeLevel, 'kelas' => $classroom->id])" variant="ghost" size="sm">Reset</x-ui.button>
                        @endif
                    </div>
                </form>

                <x-ui.pagination :paginator="$filteredPackets" position="top" />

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
                                <td class="font-mono text-xs">{{ $student->nisn ?? $student->nis }}</td>
                                <td class="font-medium">{{ $student->name }}</td>
                                <td>{{ $student->gender }}</td>
                                <td class="text-xs text-base-content/70">{{ $student->birthLabel() }}</td>
                                <td>
                                    <div class="flex flex-wrap items-center gap-1">
                                        @can('exportReportCards', $classroom)
                                            <x-ui.button :href="route('report-cards.print.scores', ['classroom' => $classroom, 'santri' => $student->id])" target="_blank" variant="error" size="xs">Nilai</x-ui.button>
                                            <x-ui.button :href="route('report-cards.print.student', ['student' => $student, 'periode' => $activePeriod->id])" target="_blank" variant="info" size="xs">Rapor</x-ui.button>
                                            <x-ui.button :href="route('report-cards.print.recap', ['student' => $student, 'periode' => $activePeriod->id])" target="_blank" variant="primary" size="xs">Rekap</x-ui.button>

                                            <x-ui.dropdown id="aksi-rapor-{{ $student->id }}" label="Lainnya" variant="warning" size="xs">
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
                                <td colspan="6" class="text-center text-sm text-base-content/60">Tidak ada santri aktif yang cocok pada rombel ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$filteredPackets" />
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
