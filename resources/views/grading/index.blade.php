<x-layouts::app title="Input Nilai Mapel">
    <div class="space-y-4">
        @if ($activeAssignment === null)
            <x-ui.card title="Penilaian Mata Pelajaran">
                <x-ui.alert variant="warning">Belum ada penugasan mengajar pada periode aktif untuk akun Anda.</x-ui.alert>
            </x-ui.card>
        @else
            @php($weights = $activeAssignment->weightPercentages())
            @php($queryParams = ['mapel' => $activeAssignment->subject?->code, 'kelas' => $activeAssignment->classroom?->name])

            @include('grading.partials.context-tabs', ['section' => $activeTab])

            @if ($activeTab === 'beranda')
                <x-ui.card :title="'Ringkasan Kelas Mengajar — ' . $activeAssignment->subject?->name . ' (' . $activeAssignment->classroom?->name . ')'" subtitle="Informasi penugasan guru pada rombel terpilih" icon="menu_book">
                    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                        <div>
                            <p class="text-xs text-base-content/60">Mata Pelajaran</p>
                            <p class="text-sm font-semibold">{{ $activeAssignment->subject?->name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-base-content/60">Rombel</p>
                            <p class="text-sm font-semibold">{{ $activeAssignment->classroom?->name }}</p>
                        </div>
                        <div>
                            <p class="text-xs text-base-content/60">Jumlah Jam per Minggu</p>
                            <p class="text-sm font-medium">{{ $activeAssignment->weekly_hours }} JP</p>
                        </div>
                        <div>
                            <p class="text-xs text-base-content/60">Status Nilai</p>
                            <p class="text-sm font-medium">{{ $activeAssignment->status === 'submitted' ? 'Terkirim' : 'Belum Dikirim' }}</p>
                        </div>
                    </div>

                    <div class="border-t border-base-300 pt-3">
                        <p class="mb-2 text-xs text-base-content/60">Konfigurasi Bobot Aktif</p>
                        <p class="text-sm">
                            Sumatif / Harian: <strong>{{ $weights['nh'] }}%</strong> •
                            PTS: <strong>{{ $weights['pts'] }}%</strong> •
                            PAS / SAS: <strong>{{ $weights['pas'] }}%</strong>
                        </p>
                    </div>
                </x-ui.card>
            @else
                <x-ui.card :title="'Penilaian ' . $activeAssignment->subject?->name . ' — ' . $activeAssignment->classroom?->name" :subtitle="'Bobot aktif: Sumatif ' . $weights['nh'] . '% • PTS ' . $weights['pts'] . '% • PAS/SAS ' . $weights['pas'] . '%'" icon="fact_check">
                    <x-slot:actions>
                        <x-ui.button :href="route('grading.sumatif', $queryParams)" variant="primary" size="sm" icon="edit">
                            Sumatif (Harian)
                        </x-ui.button>
                        <x-ui.button :href="route('grading.sas', $queryParams)" variant="secondary" size="sm" outline icon="assignment">
                            PAS / SAS
                        </x-ui.button>
                        @if ($canEdit && $rows->isNotEmpty())
                            <x-ui.button variant="secondary" size="sm" outline icon="edit" onclick="document.getElementById('modal-capaian-kompetensi').showModal()">
                                Capaian Kompetensi
                            </x-ui.button>
                        @endif
                        @if ($canEdit)
                            <x-ui.button variant="success" size="sm" icon="check_circle" onclick="document.getElementById('modal-kirim-nilai').showModal()">
                                Kirim Nilai
                            </x-ui.button>
                        @elseif ($canCancelSubmission ?? false)
                            <x-ui.button variant="warning" size="sm" outline icon="arrow_left" onclick="document.getElementById('modal-batal-kirim').showModal()">
                                Batal Kirim
                            </x-ui.button>
                        @endif
                    </x-slot:actions>

                    @if ($activeAssignment->status === 'submitted')
                        <x-ui.alert variant="info">
                            @if ($canCancelSubmission ?? false)
                                Nilai sudah dikirim dan dikunci. Klik <strong>Batal Kirim</strong> jika Anda perlu membuka kembali kunci untuk mengubah nilai.
                            @else
                                Nilai sudah dikirim dan dikunci. Untuk mengubah nilai, minta Wali Kelas atau Proktor membuka kunci pada menu Status Nilai.
                            @endif
                        </x-ui.alert>
                    @endif

                    <x-ui.pagination :paginator="$paginatedRows" position="top" />

                    <x-ui.table zebra pinRows>
                        <thead>
                            <tr>
                                <th>No</th>
                                <th>NIS / NISN</th>
                                <th>Nama Santri</th>
                                <th>Rerata Sumatif</th>
                                @if ($activeAssignment->weight_pts > 0)
                                    <th>PTS</th>
                                @endif
                                <th>PAS / SAS</th>
                                <th>Nilai Rapor</th>
                                <th>Predikat</th>
                                <th>Ketuntasan</th>
                                <th class="min-w-64">Capaian Kompetensi</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($paginatedRows as $row)
                                @php($competencyText = $row['competency'] ?? '')
                                @php($hasRemedialNote = str_contains($competencyText, 'Perlu bimbingan'))
                                <tr>
                                    <td>{{ $row['no'] }}</td>
                                    <td class="font-mono text-xs">{{ $row['student']->nis ?? '—' }} / {{ $row['student']->nisn ?? '—' }}</td>
                                    <td class="font-medium">{{ $row['student']->name }}</td>
                                    <td>{{ $row['rph'] ?? '—' }}</td>
                                    @if ($activeAssignment->weight_pts > 0)
                                        <td>{{ $row['pts'] ?? '—' }}</td>
                                    @endif
                                    <td>{{ $row['pas'] ?? '—' }}</td>
                                    <td class="font-bold text-primary">{{ $row['hpa'] ?? '—' }}</td>
                                    <td><x-ui.badge variant="neutral" size="xs">{{ $row['predicate'] }}</x-ui.badge></td>
                                    <td>
                                        @if ($row['hpa'] === null)
                                            <x-ui.badge variant="neutral" size="xs">Belum Diisi</x-ui.badge>
                                        @elseif ($row['is_passed'])
                                            <x-ui.badge variant="success" size="xs">Tuntas</x-ui.badge>
                                        @else
                                            <x-ui.badge variant="error" size="xs">Belum Tuntas</x-ui.badge>
                                        @endif
                                    </td>
                                    <td class="min-w-64 whitespace-normal">
                                        @if ($competencyText !== '')
                                            <div class="rounded-box border px-2.5 py-2 text-xs leading-relaxed {{ $hasRemedialNote ? 'border-warning/40 bg-warning/10 text-base-content' : 'border-success/30 bg-success/10 text-base-content' }}">
                                                <p>{{ $competencyText }}</p>
                                                @if ($row['is_competency_customized'] ?? false)
                                                    <div class="mt-1">
                                                        <x-ui.badge variant="info" size="xs">Kustom Guru</x-ui.badge>
                                                    </div>
                                                @endif
                                            </div>
                                        @else
                                            <span class="text-xs text-base-content/50">—</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="10" class="text-center text-sm text-base-content/60">Belum ada santri aktif pada kelas ini.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </x-ui.table>

                    <x-ui.pagination :paginator="$paginatedRows" />
                </x-ui.card>

                <x-ui.modal id="modal-capaian-kompetensi" title="Atur Capaian Kompetensi Santri" maxWidth="4xl">
                    <form method="POST" action="{{ route('grading.competency.save', $activeAssignment) }}" class="space-y-4">
                        @csrf
                        @method('PUT')
                        <x-ui.alert variant="info">
                            Secara bawaan, teks dirangkai otomatis dari <strong>Ringkasan TP/Lingkup Materi</strong> pada Sumatif (atau Nilai Rapor bila belum ada TP). Anda dapat menyesuaikan kalimat per santri di bawah ini — teks inilah yang tercetak 1:1 pada rapor.
                        </x-ui.alert>

                        <div class="max-h-[55vh] space-y-3 overflow-y-auto pr-1">
                            @foreach ($rows as $row)
                                <div class="rounded-box border border-base-300 bg-base-200/30 p-3">
                                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                                        <div>
                                            <span class="font-medium text-sm">{{ $row['no'] }}. {{ $row['student']->name }}</span>
                                            <span class="ml-1.5 font-mono text-xs text-base-content/60">{{ $row['student']->nisn ?? $row['student']->nis ?? '—' }}</span>
                                        </div>
                                        <div class="flex items-center gap-1.5">
                                            <x-ui.badge variant="neutral" size="xs">Rapor: {{ $row['hpa'] ?? '—' }}</x-ui.badge>
                                            @if ($row['is_competency_customized'] ?? false)
                                                <x-ui.badge variant="info" size="xs">Kustom</x-ui.badge>
                                            @else
                                                <x-ui.badge variant="success" size="xs">Otomatis</x-ui.badge>
                                            @endif
                                        </div>
                                    </div>
                                    <x-ui.textarea
                                        name="descriptions[{{ $row['student']->id }}]"
                                        rows="2"
                                        placeholder="Kosongkan untuk kembali menggunakan deskripsi otomatis RDM..."
                                    >{{ $row['competency'] ?? '' }}</x-ui.textarea>
                                </div>
                            @endforeach
                        </div>

                        <div class="flex flex-wrap items-center justify-between gap-2 border-t border-base-300 pt-3">
                            <x-ui.button type="submit" name="action" value="reset_all" variant="ghost" size="sm">
                                Reset Semua ke Otomatis
                            </x-ui.button>
                            <div class="flex gap-2">
                                <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-capaian-kompetensi').close()">Tutup</x-ui.button>
                                <x-ui.button type="submit" name="action" value="save" variant="primary" icon="save">Simpan Capaian</x-ui.button>
                            </div>
                        </div>
                    </form>
                </x-ui.modal>

                @if ($canEdit)
                    <x-ui.modal id="modal-kirim-nilai" title="Konfirmasi Kirim & Kunci Nilai">
                        <form method="POST" action="{{ route('grading.submit', $activeAssignment) }}" class="space-y-4">
                            @csrf
                            <p class="text-sm text-base-content/80">
                                Setelah dikirim, nilai mata pelajaran <strong>{{ $activeAssignment->subject?->name }}</strong> untuk rombel <strong>{{ $activeAssignment->classroom?->name }}</strong> akan berstatus terkirim dan langsung terbaca oleh Wali Kelas.
                            </p>
                            <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                                <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-kirim-nilai').close()">Batal</x-ui.button>
                                <x-ui.button type="submit" variant="success">Ya, Kirim Nilai</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif

                @if ($canCancelSubmission ?? false)
                    <x-ui.modal id="modal-batal-kirim" title="Konfirmasi Batal Kirim Nilai">
                        <form method="POST" action="{{ route('grading.cancel-submit', $activeAssignment) }}" class="space-y-4">
                            @csrf
                            <p class="text-sm text-base-content/80">
                                Status pengiriman nilai <strong>{{ $activeAssignment->subject?->name }}</strong> untuk rombel <strong>{{ $activeAssignment->classroom?->name }}</strong> akan dikembalikan ke draf sehingga Anda dapat mengubah bobot maupun nilai kembali.
                            </p>
                            <div class="flex justify-end gap-2 border-t border-base-300 pt-3">
                                <x-ui.button type="button" variant="ghost" onclick="document.getElementById('modal-batal-kirim').close()">Tutup</x-ui.button>
                                <x-ui.button type="submit" variant="warning">Ya, Batal Kirim</x-ui.button>
                            </div>
                        </form>
                    </x-ui.modal>
                @endif
            @endif
        @endif
    </div>
</x-layouts::app>
