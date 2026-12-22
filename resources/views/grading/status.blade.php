<x-layouts::app title="Status Nilai">
    <div class="space-y-4">
        <x-ui.card title="Monitoring Status Pengisian & Pengiriman Nilai" subtitle="Pantau progres input nilai guru mapel per rombel" icon="fact_check">
            <x-slot:actions>
                @if ($totalSubjects > 0 && $submittedCount === $totalSubjects)
                    <x-ui.badge variant="success">Semua Mapel Terkirim</x-ui.badge>
                @else
                    <x-ui.badge variant="warning">{{ $submittedCount }} / {{ $totalSubjects }} Mapel Terkirim</x-ui.badge>
                @endif
            </x-slot:actions>

            <div class="grid gap-4 md:grid-cols-2">
                <form method="GET" action="{{ route('grading.status') }}" class="flex items-end gap-2">
                    <div class="w-full max-w-xs">
                        <x-ui.select label="Rombel" name="kelas" onchange="this.form.submit()">
                            @foreach ($classrooms as $classroom)
                                <option value="{{ $classroom->id }}" @selected($selectedClassroom?->id === $classroom->id)>
                                    {{ $classroom->name }} (Kelas {{ $classroom->grade_level }})
                                </option>
                            @endforeach
                        </x-ui.select>
                    </div>
                </form>

                <div class="rounded-box border border-base-300 bg-base-200/60 p-3">
                    <div class="flex items-center justify-between text-xs">
                        <span class="text-base-content/70">Progres Kirim Nilai ({{ $selectedClassroom?->name ?? '—' }})</span>
                        <span class="font-bold text-primary">{{ $progressPercent }}%</span>
                    </div>
                    <progress class="progress progress-primary mt-2 w-full" value="{{ $progressPercent }}" max="100"></progress>
                </div>
            </div>

            <x-ui.pagination :paginator="$rows" position="top" />

            <x-ui.table zebra>
                <thead>
                    <tr>
                        <th>Mata Pelajaran</th>
                        <th>Guru Pengampu</th>
                        <th>Santri Terisi</th>
                        <th>Status Nilai</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($rows as $row)
                        @php($assignment = $row['assignment'])
                        <tr>
                            <td class="font-medium">{{ $assignment->subject?->name ?? '—' }}</td>
                            <td>{{ $assignment->teacher?->name ?? 'Belum ditugaskan' }}</td>
                            <td>{{ $row['filled_count'] }} / {{ $row['student_count'] }} santri</td>
                            <td>
                                @if ($assignment->status === 'submitted')
                                    <x-ui.badge variant="success" size="xs">Terkirim</x-ui.badge>
                                @else
                                    <x-ui.badge variant="error" size="xs">Belum Dikirim</x-ui.badge>
                                @endif
                            </td>
                            <td>
                                @if ($assignment->status === 'submitted' && auth()->user()?->can('unlock', $assignment))
                                    <form method="POST" action="{{ route('grading.unlock', $assignment) }}">
                                        @csrf
                                        <x-ui.button type="submit" variant="ghost" size="xs">Buka Kunci</x-ui.button>
                                    </form>
                                @elseif ($assignment->status === 'submitted')
                                    <span class="text-xs text-base-content/60">Terkunci</span>
                                @else
                                    <span class="text-xs text-base-content/60">Menunggu guru mapel</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-sm text-base-content/60">Belum ada penugasan mata pelajaran di rombel ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </x-ui.table>

            <x-ui.pagination :paginator="$rows" />
        </x-ui.card>
    </div>
</x-layouts::app>
