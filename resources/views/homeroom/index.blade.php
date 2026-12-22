<x-layouts::app title="Workspace Wali Kelas">
    <div class="space-y-4">
        @if ($classroom === null)
            <x-ui.card title="Workspace Wali Kelas">
                <x-ui.alert variant="warning">Belum ada rombel aktif untuk ditampilkan.</x-ui.alert>
            </x-ui.card>
        @else
            <x-ui.card :title="'Pantau Progres Setoran Nilai — Rombel ' . $classroom->name" :subtitle="'Wali Kelas: ' . ($classroom->homeroomTeacher?->name ?? 'Belum ditentukan')" icon="school">
                @if (($myClassrooms ?? collect())->count() > 1)
                    <x-slot:actions>
                        <form method="GET" action="{{ route('homeroom.index') }}" class="flex items-center gap-2">
                            <x-ui.select name="kelas" size="xs" onchange="this.form.submit()">
                                @foreach ($myClassrooms as $item)
                                    <option value="{{ $item->id }}" @selected($item->id === $classroom->id)>{{ $item->name }}</option>
                                @endforeach
                            </x-ui.select>
                        </form>
                    </x-slot:actions>
                @endif

                <x-ui.pagination :paginator="$subjectProgress" pageName="page" perPageParam="per_page" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Mata Pelajaran</th>
                            <th>Guru Pengampu</th>
                            <th>Terisi</th>
                            <th>Status Kirim</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($subjectProgress as $item)
                            @php($assignment = $item['assignment'])
                            <tr>
                                <td class="font-medium">{{ $assignment->subject?->name ?? '—' }}</td>
                                <td>{{ $assignment->teacher?->name ?? 'Belum ditugaskan' }}</td>
                                <td>{{ $item['filled_count'] }} / {{ $item['student_count'] }} santri</td>
                                <td>
                                    @if ($assignment->status === 'submitted')
                                        <x-ui.badge variant="success" size="xs">Terkirim</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning" size="xs">Draft</x-ui.badge>
                                    @endif
                                </td>
                                <td>
                                    @if ($assignment->status === 'submitted' && auth()->user()?->can('unlock', $assignment))
                                        <form method="POST" action="{{ route('grading.unlock', $assignment) }}">
                                            @csrf
                                            <x-ui.button type="submit" variant="ghost" size="xs">Buka Kunci</x-ui.button>
                                        </form>
                                    @else
                                        <span class="text-xs text-base-content/50">
                                            {{ $assignment->status === 'submitted' ? 'Terkunci' : 'Menunggu guru' }}
                                        </span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-sm text-base-content/60">Belum ada mata pelajaran untuk rombel ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$subjectProgress" pageName="page" perPageParam="per_page" />
            </x-ui.card>

            <x-ui.card title="Rekap Absensi, Ekstrakurikuler, Sikap & Catatan Wali Kelas" subtitle="Ringkasan data non-akademik sebelum cetak leger dan rapor" icon="assignment">
                <x-slot:actions>
                    <x-ui.button :href="route('homeroom.attendance', ['kelas' => $classroom->id])" variant="secondary" size="xs" outline icon="fact_check">
                        Absensi Santri
                    </x-ui.button>
                    <x-ui.button :href="route('homeroom.notes', ['kelas' => $classroom->id])" variant="primary" size="xs" icon="edit">
                        Catatan Wali Kelas
                    </x-ui.button>
                </x-slot:actions>

                <x-ui.pagination :paginator="$students" pageName="students_page" perPageParam="students_per_page" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>Nama Santri</th>
                            <th>S / I / A</th>
                            <th>Ekstrakurikuler</th>
                            <th>Rata Sikap</th>
                            <th>Belum Tuntas</th>
                            <th>Catatan Wali Kelas</th>
                            <th>Kenaikan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $row)
                            <tr>
                                <td class="font-mono text-xs">{{ $row['student']->nis ?? '—' }}</td>
                                <td class="font-medium">{{ $row['student']->name }}</td>
                                <td>{{ $row['sick'] }} / {{ $row['permission'] }} / {{ $row['absent'] }}</td>
                                <td class="text-xs">{{ $row['extracurriculars'] }}</td>
                                <td class="font-semibold">{{ $row['attitude_avg'] }}</td>
                                <td>{{ $row['unfinished_count'] }} mapel</td>
                                <td class="max-w-xs text-xs">{{ $row['note'] ?: '—' }}</td>
                                <td>
                                    @if ($row['decision'] === 'Memenuhi Syarat')
                                        <x-ui.badge variant="success" size="xs">{{ $row['decision'] }}</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="warning" size="xs">{{ $row['decision'] }}</x-ui.badge>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="text-center text-sm text-base-content/60">Belum ada santri aktif pada rombel ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$students" pageName="students_page" perPageParam="students_per_page" />
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
