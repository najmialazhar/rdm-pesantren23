<x-layouts::app title="Wali Kelas — Data Santri Kelas">
    <div class="space-y-4">
        @if ($classroom === null)
            <x-ui.card title="Data Santri Kelas Binaan">
                <x-ui.alert variant="warning">Belum ada rombel binaan pada periode aktif.</x-ui.alert>
            </x-ui.card>
        @else
            <x-ui.card :title="'Data Santri Kelas Binaan — ' . $classroom->name" :subtitle="'Wali Kelas: ' . ($classroom->homeroomTeacher?->name ?? 'Belum ada') . ' • Khusus santri rombel ' . $classroom->name" icon="groups">
                <x-ui.pagination :paginator="$students" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>NIS</th>
                            <th>NISN</th>
                            <th>Nama Santri</th>
                            <th>L/P</th>
                            <th>Tempat, Tanggal Lahir</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($students as $row)
                            @php($student = $row['student'])
                            <tr>
                                <td class="font-mono text-xs">{{ $student->nis ?? '—' }}</td>
                                <td class="font-mono text-xs">{{ $student->nisn ?? '—' }}</td>
                                <td class="font-medium">{{ $student->name }}</td>
                                <td>{{ $student->gender }}</td>
                                <td class="text-xs text-base-content/70">{{ $student->birthLabel() }}</td>
                                <td>
                                    <x-ui.button :href="route('homeroom.students.edit', $student)" variant="ghost" size="xs">Lengkapi Biodata</x-ui.button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-sm text-base-content/60">Belum ada santri di kelas ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$students" />
            </x-ui.card>
        @endif
    </div>
</x-layouts::app>
