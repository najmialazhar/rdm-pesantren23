@php
    $mode = $workspaceContext['mode'] ?? 'monitoring';

    $statIcons = [
        'academic.assignments' => 'badge',
        'users.index' => 'badge',
        'students.index' => 'groups',
        'academic.classrooms' => 'domain',
        'homeroom.extracurriculars' => 'sports_martial_arts',
    ];
@endphp

<x-layouts::app :title="$mode === 'admin' ? 'Dashboard Admin' : 'Dashboard'">
    @if ($mode === 'admin' && $adminData !== null)
        <div class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                @foreach ($adminData['stats'] as $stat)
                    @php
                        $statIcon = $statIcons[$stat['route']] ?? 'dashboard';
                    @endphp
                    <a href="{{ route($stat['route']) }}" class="block h-full">
                        <x-ui.card class="rdm-stat-card h-full">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-md border border-base-300 rdm-surface-low text-primary">
                                        <x-ui.icon :name="$statIcon" class="h-4 w-4" />
                                    </span>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-base-content/70">{{ $stat['label'] }}</p>
                                </div>
                                <x-ui.badge variant="accent" size="xs">Master</x-ui.badge>
                            </div>
                            <div class="mt-2">
                                <p class="text-3xl font-bold tracking-tight text-primary tabular-nums">{{ $stat['count'] }}</p>
                                <p class="mt-1 text-xs text-base-content/65">{{ $stat['hint'] }}</p>
                            </div>
                        </x-ui.card>
                    </a>
                @endforeach
            </div>

            <x-ui.card :title="$adminData['info']['title']" :subtitle="'Periode Aktif: ' . $adminData['info']['period']" icon="account_balance">
                <x-slot:actions>
                    <a href="{{ route('release-notes.index') }}" title="Lihat catatan rilis">
                        <x-ui.badge variant="primary" size="xs">{{ $adminData['info']['version'] }}</x-ui.badge>
                    </a>
                </x-slot:actions>

                <p class="text-sm leading-relaxed text-base-content/80">
                    {{ $adminData['info']['body'] }}
                </p>

                <div class="flex flex-wrap gap-2 border-t border-base-300 pt-3">
                    @can('academic.settings.manage')
                        <x-ui.button :href="route('academic.school')" variant="primary" size="xs" icon="account_balance">Profil Madrasah</x-ui.button>
                    @endcan
                    @can('academic.subjects.manage')
                        <x-ui.button :href="route('academic.assignments')" variant="secondary" size="xs" outline icon="badge">Atur Pengampu</x-ui.button>
                    @endcan
                    <x-ui.button :href="route('grading.status')" variant="neutral" size="xs" outline icon="fact_check">Pantau Status Nilai</x-ui.button>
                </div>
            </x-ui.card>

            <x-ui.card title="Aktivitas" subtitle="Catatan masuk sistem dan perubahan administrasi terbaru" icon="assignment">
                <form method="GET" action="{{ route('dashboard') }}" class="flex flex-wrap items-end gap-2">
                    @if (($adminData['perPage'] ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE)
                        <x-ui.input type="hidden" name="per_page" :value="$adminData['perPage']" />
                    @endif
                    <div class="w-full max-w-xs">
                        <x-ui.input label="Cari Aktivitas" name="q" :value="$adminData['search']" placeholder="Cari nama pengguna atau peran..." />
                    </div>
                    <x-ui.button type="submit" variant="neutral" size="sm" icon="search">Cari</x-ui.button>
                    @if ($adminData['search'] !== '')
                        <x-ui.button :href="route('dashboard', ($adminData['perPage'] ?? 20) !== \App\Shared\Support\TablePaginator::DEFAULT_PER_PAGE ? ['per_page' => $adminData['perPage']] : [])" variant="ghost" size="sm">Reset</x-ui.button>
                    @endif
                </form>

                <x-ui.pagination :paginator="$adminData['activities']" position="top" />

                <x-ui.table zebra>
                    <thead>
                        <tr>
                            <th>Pengguna &amp; Aktivitas</th>
                            <th>Level</th>
                            <th>Status</th>
                            <th class="text-right">Waktu</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($adminData['activities'] as $activity)
                            <tr>
                                <td class="text-sm font-medium text-base-content">{{ $activity['actor'] }}</td>
                                <td><x-ui.badge variant="neutral" size="xs">{{ $activity['level'] }}</x-ui.badge></td>
                                <td>
                                    @if ($activity['status'] === 'Berhasil')
                                        <x-ui.badge variant="success" size="xs">Berhasil</x-ui.badge>
                                    @else
                                        <x-ui.badge variant="error" size="xs">Gagal</x-ui.badge>
                                    @endif
                                </td>
                                <td class="text-right font-mono text-xs text-base-content/70 tabular-nums">{{ $activity['time'] }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="text-center text-xs text-base-content/60">Tidak ada aktivitas yang cocok dengan pencarian.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </x-ui.table>

                <x-ui.pagination :paginator="$adminData['activities']" />
            </x-ui.card>
        </div>
    @else
        @php
            $teacherSummary = $teacherData['summary'] ?? ['subject_count' => 0, 'class_count' => 0, 'submitted_count' => 0, 'pending_count' => 0];
            $homeroomInfo = $teacherData['homeroom'] ?? null;
            $teacherEkskuls = $teacherData['extracurriculars'] ?? [];
        @endphp
        <div class="space-y-5">
            <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
                <x-ui.card class="rdm-stat-card h-full">
                    <div class="flex items-start justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 items-center justify-center rounded-md border border-base-300 rdm-surface-low text-primary">
                                <x-ui.icon name="calendar" class="h-4 w-4" />
                            </span>
                            <p class="text-xs font-semibold uppercase tracking-wide text-base-content/70">Periode Aktif</p>
                        </div>
                        <x-ui.badge variant="primary" size="xs">Berjalan</x-ui.badge>
                    </div>
                    <div class="mt-2">
                        <p class="text-lg font-bold tracking-tight text-primary tabular-nums">{{ $teacherData['activePeriodLabel'] ?? 'Belum diatur' }}</p>
                        <p class="mt-1 text-xs text-base-content/65">Tahun pelajaran &amp; semester aktif</p>
                    </div>
                </x-ui.card>

                @can('grading.scores.input')
                    <a href="{{ route('grading.index') }}" class="block h-full">
                        <x-ui.card class="rdm-stat-card h-full">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-md border border-base-300 rdm-surface-low text-primary">
                                        <x-ui.icon name="menu_book" class="h-4 w-4" />
                                    </span>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-base-content/70">Rombel Diampu</p>
                                </div>
                                @if ($teacherSummary['class_count'] > 0 && $teacherSummary['pending_count'] === 0)
                                    <x-ui.badge variant="success" size="xs">Tuntas</x-ui.badge>
                                @elseif ($teacherSummary['pending_count'] > 0)
                                    <x-ui.badge variant="warning" size="xs">{{ $teacherSummary['pending_count'] }} Belum</x-ui.badge>
                                @else
                                    <x-ui.badge variant="neutral" size="xs">Kosong</x-ui.badge>
                                @endif
                            </div>
                            <div class="mt-2">
                                <p class="text-2xl font-bold tracking-tight text-primary tabular-nums">
                                    {{ $teacherSummary['submitted_count'] }}/{{ $teacherSummary['class_count'] }}
                                </p>
                                <p class="mt-1 text-xs text-base-content/65">
                                    {{ $teacherSummary['subject_count'] }} mapel • setoran nilai terkirim
                                </p>
                            </div>
                        </x-ui.card>
                    </a>
                @endcan

                @if ($homeroomInfo !== null)
                    <a href="{{ route('homeroom.index') }}" class="block h-full">
                        <x-ui.card class="rdm-stat-card h-full">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-md border border-base-300 rdm-surface-low text-primary">
                                        <x-ui.icon name="school" class="h-4 w-4" />
                                    </span>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-base-content/70">Wali {{ $homeroomInfo['name'] }}</p>
                                </div>
                                <x-ui.badge variant="info" size="xs">{{ $homeroomInfo['student_count'] }} Santri</x-ui.badge>
                            </div>
                            <div class="mt-2">
                                <p class="text-2xl font-bold tracking-tight text-primary tabular-nums">
                                    {{ $homeroomInfo['subject_submitted'] }}/{{ $homeroomInfo['subject_total'] }}
                                </p>
                                <p class="mt-1 text-xs text-base-content/65">Mapel kelas sudah setor nilai</p>
                            </div>
                        </x-ui.card>
                    </a>
                @endif

                @if ($teacherEkskuls !== [])
                    <a href="{{ route('homeroom.extracurricular-duty', ['ekskul' => $teacherEkskuls[0]['id']]) }}" class="block h-full">
                        <x-ui.card class="rdm-stat-card h-full">
                            <div class="flex items-start justify-between gap-2">
                                <div class="flex items-center gap-2">
                                    <span class="flex h-7 w-7 items-center justify-center rounded-md border border-base-300 rdm-surface-low text-primary">
                                        <x-ui.icon name="sports_martial_arts" class="h-4 w-4" />
                                    </span>
                                    <p class="text-xs font-semibold uppercase tracking-wide text-base-content/70">Ekskul Binaan</p>
                                </div>
                                <x-ui.badge variant="accent" size="xs">Pembina</x-ui.badge>
                            </div>
                            <div class="mt-2">
                                <p class="text-2xl font-bold tracking-tight text-primary tabular-nums">{{ count($teacherEkskuls) }}</p>
                                <p class="mt-1 text-xs text-base-content/65">{{ collect($teacherEkskuls)->sum('members_count') }} peserta tercatat</p>
                            </div>
                        </x-ui.card>
                    </a>
                @endif
            </div>

            <x-ui.card title="Data Diri Guru & Hak Akses" :subtitle="'Selamat datang di ' . $schoolBrand->resolvedAppName() . ' — ' . $schoolBrand->name" icon="badge">
                <x-slot:actions>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($roles as $role)
                            <x-ui.badge variant="primary" size="xs">{{ $role->name }}</x-ui.badge>
                        @empty
                            <x-ui.badge variant="warning" size="xs">Belum memiliki peran</x-ui.badge>
                        @endforelse
                    </div>
                </x-slot:actions>

                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-field border border-base-300 rdm-surface-low p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-base-content/60">Nama Pengguna</p>
                        <p class="mt-0.5 text-sm font-semibold text-base-content">{{ $user->name }}</p>
                    </div>
                    <div class="rounded-field border border-base-300 rdm-surface-low p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-base-content/60">Email</p>
                        <p class="mt-0.5 truncate text-sm font-medium text-base-content">{{ $user->email }}</p>
                    </div>
                    <div class="rounded-field border border-base-300 rdm-surface-low p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-base-content/60">NUPTK</p>
                        <p class="mt-0.5 font-mono text-sm font-medium text-base-content tabular-nums">{{ $user->nuptk ?? 'Belum diisi' }}</p>
                    </div>
                    <div class="rounded-field border border-base-300 rdm-surface-low p-3">
                        <p class="text-[11px] font-medium uppercase tracking-wide text-base-content/60">NIK</p>
                        <p class="mt-0.5 font-mono text-sm font-medium text-base-content tabular-nums">{{ $user->nik ?? 'Belum diisi' }}</p>
                    </div>
                </div>
            </x-ui.card>

            @can('grading.scores.input')
                <x-ui.card title="Input Nilai Mapel — Mata Pelajaran & Kelas yang Diampu" subtitle="Klik kelas untuk membuka tab Beranda Kelas, Bobot, dan Penilaian" icon="menu_book">
                    @php($teacherSubjects = $teacherData['subjects'] ?? [])
                    @if ($teacherSubjects !== [])
                        <div class="grid gap-3 md:grid-cols-2">
                            @foreach ($teacherSubjects as $subject)
                                <div class="space-y-2.5 rounded-box border border-base-300 rdm-surface-low p-3.5">
                                    <div class="flex items-center justify-between gap-2">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <p class="text-sm font-semibold text-base-content">{{ $subject['name'] }}</p>
                                            @if (($teacherData['showCurriculumBadge'] ?? false) && ! empty($subject['curriculum']))
                                                <x-ui.badge variant="neutral" size="xs">{{ $subject['curriculum'] }}</x-ui.badge>
                                            @endif
                                        </div>
                                        <span class="font-mono text-xs text-base-content/60 tabular-nums">{{ $subject['code'] }}</span>
                                    </div>
                                    <div class="space-y-1.5">
                                        @foreach ($subject['classes'] as $class)
                                            <div class="flex flex-wrap items-center justify-between gap-2 rounded-field border border-base-300 bg-base-100 px-3 py-2">
                                                <div class="min-w-0">
                                                    <span class="text-xs font-semibold text-base-content">{{ $class['name'] }}</span>
                                                    <span class="ml-1.5 text-[11px] text-base-content/60 tabular-nums">
                                                        {{ $class['graded_count'] }}/{{ $class['student_count'] }} nilai • {{ $class['assessment_count'] }} sumatif
                                                    </span>
                                                </div>
                                                <x-ui.button
                                                    :href="route('grading.index', ['mapel' => $subject['code'], 'kelas' => $class['name'], 'tab' => 'beranda'])"
                                                    :variant="$class['submitted'] ? 'success' : 'primary'"
                                                    size="xs"
                                                    outline
                                                >
                                                    {{ $class['submitted'] ? 'Terkirim' : 'Isi Nilai' }}
                                                </x-ui.button>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            @endforeach
                        </div>
                    @else
                        <x-ui.alert variant="info">Belum ada mata pelajaran yang ditugaskan kepada Anda pada periode aktif.</x-ui.alert>
                    @endif
                </x-ui.card>
            @endcan

            @can('homeroom.extracurricular.manage')
                @if ($teacherEkskuls !== [])
                    <x-ui.card title="Tugas Tambahan — Pembina Ekstrakurikuler" subtitle="Kelola daftar peserta dan nilai ekstrakurikuler binaan Anda" icon="sports_martial_arts">
                        <div class="flex flex-wrap gap-2">
                            @foreach ($teacherEkskuls as $ekskul)
                                <x-ui.button :href="route('homeroom.extracurricular-duty', ['ekskul' => $ekskul['id']])" variant="primary" size="xs" outline icon="sports_martial_arts">
                                    {{ $ekskul['name'] }} ({{ $ekskul['members_count'] }} peserta)
                                </x-ui.button>
                            @endforeach
                        </div>
                    </x-ui.card>
                @endif
            @endcan

            @can('homeroom.notes.edit')
                @if (($teacherData['homeroom_classroom'] ?? null) !== null)
                    <x-ui.card
                        title="Tugas Tambahan — Wali Kelas ({{ $teacherData['homeroom_classroom'] ?? 'Kelas Binaan' }})"
                        :subtitle="$homeroomInfo !== null ? ($homeroomInfo['student_count'] . ' santri aktif • ' . $homeroomInfo['subject_submitted'] . '/' . $homeroomInfo['subject_total'] . ' mapel sudah setor nilai') : 'Kelola kelas binaan Anda'"
                        icon="school"
                    >
                        <div class="flex flex-wrap gap-2">
                            <x-ui.button :href="route('homeroom.students')" variant="neutral" size="xs" outline icon="groups">Data Santri Kelas</x-ui.button>
                            <x-ui.button :href="route('homeroom.index')" variant="primary" size="xs" outline icon="fact_check">Status &amp; Nilai Kelas</x-ui.button>
                            <x-ui.button :href="route('homeroom.attendance')" variant="primary" size="xs" outline icon="assignment">Absensi Santri</x-ui.button>
                            <x-ui.button :href="route('homeroom.achievements')" variant="accent" size="xs" icon="sports_martial_arts">Prestasi Santri</x-ui.button>
                            <x-ui.button :href="route('homeroom.notes')" variant="success" size="xs" icon="edit">Catatan Wali Kelas</x-ui.button>
                            @can('report_cards.ledger.view')
                                <x-ui.button :href="route('report-cards.index')" variant="info" size="xs" outline icon="assignment">Leger &amp; Cetak Rapor</x-ui.button>
                                <x-ui.button :href="route('report-cards.rankings')" variant="secondary" size="xs" outline icon="sports_martial_arts">Peringkat Kelas</x-ui.button>
                            @endcan
                        </div>
                    </x-ui.card>
                @endif
            @endcan

            @if (auth()->user()?->can('report_cards.ledger.view_all') && ! ($workspaceContext['canAdmin'] ?? false))
                <x-ui.card title="Monitoring Pimpinan" subtitle="Pantau progres input nilai, leger seluruh kelas, dan arsip rapor periode sebelumnya" icon="fact_check">
                    <div class="flex flex-wrap gap-2">
                        @can('homeroom.progress.view')
                            <x-ui.button :href="route('grading.status')" variant="primary" size="xs" outline icon="fact_check">Status Nilai Semua Kelas</x-ui.button>
                        @endcan
                        <x-ui.button :href="route('report-cards.index')" variant="info" size="xs" outline icon="assignment">Leger Nilai Semua Kelas</x-ui.button>
                        <x-ui.button :href="route('report-cards.rankings')" variant="secondary" size="xs" outline icon="sports_martial_arts">Peringkat Semua Kelas</x-ui.button>
                        <x-ui.button :href="route('report-cards.archive')" variant="neutral" size="xs" outline icon="calendar">Arsip Rapor</x-ui.button>
                    </div>
                </x-ui.card>
            @endif
        </div>
    @endif
</x-layouts::app>
