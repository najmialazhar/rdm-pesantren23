@props([
    'title' => null,
    'activePeriod' => null,
])

@php
    $appName = $schoolBrand->resolvedAppName();
    $pageTitle = $title ?? $appName;
    $appLogoUrl = $schoolBrand->resolvedAppLogoUrl();
    $faviconUrl = $appLogoUrl ?? asset('favicon.ico');
    $institutionLabel = $schoolBrand->resolvedInstitutionLabel();
    $activeMode = $workspaceContext['mode'] ?? 'monitoring';
    $canSwitchMode = $workspaceContext['canSwitch'] ?? false;
    $resolvedPeriod = $activePeriod ?? $activePeriodLabel ?? 'Belum dikonfigurasi';
@endphp

<!DOCTYPE html>
<html lang="id" data-theme="rdm">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }} — {{ $appName }}</title>
    <link rel="icon" href="{{ $faviconUrl }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-base-200 text-base-content antialiased">
    <x-ui.toast-stack />
    <x-ui.confirm-dialog />

    <div class="drawer lg:drawer-open">
        <input id="rdm-sidebar" type="checkbox" class="drawer-toggle" />

        <div class="drawer-content flex min-h-screen flex-col">
            <header class="navbar sticky top-0 z-20 min-h-14 gap-3 border-b border-base-300 bg-base-100 px-4 lg:px-6">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <label for="rdm-sidebar" class="btn btn-ghost btn-sm btn-square border border-base-300 lg:hidden" aria-label="Buka menu navigasi">
                        <x-ui.icon name="menu" class="h-5 w-5" />
                    </label>
                    <h1 class="text-base font-semibold tracking-tight text-base-content">{{ $pageTitle }}</h1>
                </div>
                <div class="flex min-w-0 flex-wrap items-center justify-end gap-2.5">
                    @if ($canSwitchMode)
                        <div class="flex items-center rounded-field border border-base-300 rdm-surface-low p-0.5">
                            <form method="POST" action="{{ route('workspace-mode.store') }}">
                                @csrf
                                <x-ui.input type="hidden" name="mode" value="admin" />
                                <x-ui.button
                                    type="submit"
                                    :variant="$activeMode === 'admin' ? 'primary' : 'ghost'"
                                    size="xs"
                                >
                                    Mode Admin
                                </x-ui.button>
                            </form>
                            <form method="POST" action="{{ route('workspace-mode.store') }}">
                                @csrf
                                <x-ui.input type="hidden" name="mode" value="guru" />
                                <x-ui.button
                                    type="submit"
                                    :variant="$activeMode === 'guru' ? 'primary' : 'ghost'"
                                    size="xs"
                                >
                                    Mode Guru
                                </x-ui.button>
                            </form>
                        </div>
                    @endif
                    @if (auth()->check())
                        <details class="dropdown dropdown-end max-w-full" x-data x-on:click.outside="$el.open = false">
                            <summary class="btn btn-ghost btn-sm flex h-auto min-h-8 max-w-full items-center gap-2 rounded-field border border-base-300 px-2.5 py-1 hover:bg-base-200">
                                <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-primary/10 text-primary">
                                    <x-ui.icon name="user" class="h-3.5 w-3.5" />
                                </span>
                                <span class="hidden whitespace-normal break-words text-left text-xs font-semibold leading-snug text-base-content sm:inline">
                                    {{ auth()->user()->name }}
                                </span>
                                <x-ui.icon name="chevron_down" class="h-3.5 w-3.5 shrink-0 text-base-content/60" />
                            </summary>

                            <ul class="dropdown-content menu z-40 mt-2 w-72 max-w-[calc(100vw-2rem)] rounded-box border border-base-300 bg-base-100 p-2 text-xs shadow-sm">
                                <li class="menu-title px-2 py-1.5">
                                    <p class="whitespace-normal break-words text-xs font-semibold leading-snug text-base-content">{{ auth()->user()->name }}</p>
                                    <p class="truncate font-mono text-[11px] font-normal text-base-content/60 tabular-nums">{{ auth()->user()->nuptk ?? auth()->user()->email }}</p>
                                </li>
                                <li class="mt-1 border-t border-base-300 pt-1">
                                    <a href="{{ route('profile.password.edit') }}" class="flex items-center gap-2 {{ request()->routeIs('profile.password.*') ? 'font-semibold text-primary' : '' }}">
                                        <x-ui.icon name="admin_panel_settings" class="h-3.5 w-3.5" />
                                        <span>Ubah Kata Sandi</span>
                                    </a>
                                </li>
                                <li>
                                    <a href="{{ route('release-notes.index') }}" class="flex items-center gap-2 {{ request()->routeIs('release-notes.index') ? 'font-semibold text-primary' : '' }}">
                                        <x-ui.icon name="assignment" class="h-3.5 w-3.5" />
                                        <span>Catatan Rilis (v{{ config('app.version') }})</span>
                                    </a>
                                </li>
                                <li class="mt-1 border-t border-base-300 pt-1">
                                    <form method="POST" action="{{ route('logout') }}" class="block p-0">
                                        @csrf
                                        <x-ui.button type="submit" variant="ghost" size="sm" icon="logout" class="w-full justify-start text-error">
                                            Keluar
                                        </x-ui.button>
                                    </form>
                                </li>
                            </ul>
                        </details>
                    @endif
                    @isset($headerActions)
                        {{ $headerActions }}
                    @endisset
                </div>
            </header>

            <main class="mx-auto w-full max-w-7xl flex-1 p-4 lg:p-6">
                {{ $slot }}
            </main>
        </div>

        <aside class="drawer-side z-30">
            <label for="rdm-sidebar" aria-label="Tutup menu navigasi" class="drawer-overlay"></label>
            <div class="flex min-h-full w-68 flex-col border-r border-base-300 bg-base-100">
                <div class="flex h-14 items-center gap-3 border-b border-base-300 px-4">
                    <x-ui.brand-logo :logoUrl="$appLogoUrl" :alt="'Logo ' . $schoolBrand->name" sizeClass="h-9 w-9" iconClass="h-5 w-5" />
                    <div class="min-w-0">
                        <p class="truncate text-xs font-normal uppercase tracking-wider text-base-content/60">{{ $appName }}</p>
                        <p class="truncate text-sm font-bold tracking-tight text-primary">{{ $schoolBrand->name }}</p>
                    </div>
                </div>

                <nav class="menu w-full flex-1 gap-1 overflow-y-auto p-3 text-sm" aria-label="Navigasi Utama">
                    @isset($sidebar)
                        {{ $sidebar }}
                    @elseif ($activeMode === 'admin')
                        <li>
                            <a href="{{ route('dashboard') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('dashboard') ? 'rdm-nav-active' : '' }}">
                                <x-ui.icon name="dashboard" class="h-4 w-4 shrink-0" />
                                <span>Dashboard</span>
                            </a>
                        </li>

                        @can('academic.settings.manage')
                            <li>
                                <a href="{{ route('academic.school') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('academic.school') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="account_balance" class="h-4 w-4 shrink-0" />
                                    <span>Profil {{ $institutionLabel }}</span>
                                </a>
                            </li>
                        @endcan

                        <li class="menu-title pt-3 text-[11px] font-semibold uppercase tracking-wider text-base-content/50">
                            Pengaturan
                        </li>

                        @if (auth()->user()?->can('academic.settings.manage') || auth()->user()?->can('academic.subjects.manage'))
                            <li>
                                <details @if (request()->routeIs('academic.index', 'academic.subjects*', 'academic.curriculums*', 'academic.subject-groups*', 'academic.classrooms*')) open @endif>
                                    <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                        <x-ui.icon name="domain" class="h-4 w-4 shrink-0 text-primary" />
                                        <span>Lembaga</span>
                                    </summary>
                                    <ul class="ml-3 border-l border-base-300 pl-2">
                                        @can('academic.settings.manage')
                                            <li><a href="{{ route('academic.index') }}" class="rdm-nav-item {{ request()->routeIs('academic.index') ? 'rdm-nav-active' : '' }}">Pengaturan</a></li>
                                        @endcan
                                        @can('academic.subjects.manage')
                                            <li><a href="{{ route('academic.subjects') }}" class="rdm-nav-item {{ request()->routeIs('academic.subjects*', 'academic.curriculums*', 'academic.subject-groups*') ? 'rdm-nav-active' : '' }}">Mata Pelajaran &amp; KKM</a></li>
                                            <li><a href="{{ route('academic.classrooms') }}" class="rdm-nav-item {{ request()->routeIs('academic.classrooms*') ? 'rdm-nav-active' : '' }}">Kelas / Rombel</a></li>
                                        @endcan
                                    </ul>
                                </details>
                            </li>
                        @endif

                        @if (auth()->user()?->can('access_control.users.manage') || auth()->user()?->can('academic.subjects.manage'))
                            <li>
                                <details @if (request()->routeIs('users.*', 'academic.assignments')) open @endif>
                                    <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                        <x-ui.icon name="badge" class="h-4 w-4 shrink-0 text-primary" />
                                        <span>Guru</span>
                                    </summary>
                                    <ul class="ml-3 border-l border-base-300 pl-2">
                                        @can('access_control.users.manage')
                                            <li><a href="{{ route('users.index') }}" class="rdm-nav-item {{ request()->routeIs('users.*') ? 'rdm-nav-active' : '' }}">Data Guru &amp; Akun</a></li>
                                        @endcan
                                        @can('academic.subjects.manage')
                                            <li><a href="{{ route('academic.assignments') }}" class="rdm-nav-item {{ request()->routeIs('academic.assignments') ? 'rdm-nav-active' : '' }}">Mengajar (Pengampu)</a></li>
                                        @endcan
                                    </ul>
                                </details>
                            </li>
                        @endif

                        @can('students.records.manage')
                            <li>
                                <details @if (request()->routeIs('students.*')) open @endif>
                                    <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                        <x-ui.icon name="groups" class="h-4 w-4 shrink-0 text-primary" />
                                        <span>Santri</span>
                                    </summary>
                                    <ul class="ml-3 border-l border-base-300 pl-2">
                                        <li><a href="{{ route('students.index') }}" class="rdm-nav-item {{ request()->routeIs('students.index') ? 'rdm-nav-active' : '' }}">Data Santri</a></li>
                                        <li><a href="{{ route('students.transfers') }}" class="rdm-nav-item {{ request()->routeIs('students.transfers') ? 'rdm-nav-active' : '' }}">Pindah Kelas</a></li>
                                        <li><a href="{{ route('students.alumni') }}" class="rdm-nav-item {{ request()->routeIs('students.alumni') ? 'rdm-nav-active' : '' }}">Alumni &amp; Mutasi Keluar</a></li>
                                    </ul>
                                </details>
                            </li>
                        @endcan

                        @if (auth()->user()?->can('report_cards.ledger.view') || auth()->user()?->can('academic.subjects.manage') || auth()->user()?->can('academic.settings.manage') || auth()->user()?->can('homeroom.progress.view'))
                            <li>
                                <details @if (request()->routeIs('homeroom.extracurriculars', 'report-cards.*', 'grading.status')) open @endif>
                                    <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                        <x-ui.icon name="assignment" class="h-4 w-4 shrink-0 text-primary" />
                                        <span>Rapor</span>
                                    </summary>
                                    <ul class="ml-3 border-l border-base-300 pl-2">
                                        @can('academic.subjects.manage')
                                            <li><a href="{{ route('homeroom.extracurriculars') }}" class="rdm-nav-item {{ request()->routeIs('homeroom.extracurriculars') ? 'rdm-nav-active' : '' }}">Ekstrakurikuler</a></li>
                                        @endcan
                                        @can('academic.settings.manage')
                                            <li><a href="{{ route('report-cards.settings') }}" class="rdm-nav-item {{ request()->routeIs('report-cards.settings') ? 'rdm-nav-active' : '' }}">Pengaturan Cetak</a></li>
                                        @endcan
                                        @can('homeroom.progress.view')
                                            <li><a href="{{ route('grading.status') }}" class="rdm-nav-item {{ request()->routeIs('grading.status') ? 'rdm-nav-active' : '' }}">Status Nilai</a></li>
                                        @endcan
                                        @can('report_cards.ledger.view')
                                            <li><a href="{{ route('report-cards.index') }}" class="rdm-nav-item {{ request()->routeIs('report-cards.index') ? 'rdm-nav-active' : '' }}">Leger &amp; Cetak Rapor</a></li>
                                            <li><a href="{{ route('report-cards.rankings') }}" class="rdm-nav-item {{ request()->routeIs('report-cards.rankings') ? 'rdm-nav-active' : '' }}">Peringkat Santri</a></li>
                                            <li><a href="{{ route('report-cards.archive') }}" class="rdm-nav-item {{ request()->routeIs('report-cards.archive') ? 'rdm-nav-active' : '' }}">Arsip Rapor</a></li>
                                        @endcan
                                    </ul>
                                </details>
                            </li>
                        @endif

                        @can('access_control.users.manage')
                            <li class="menu-title pt-3 text-[11px] font-semibold uppercase tracking-wider text-base-content/50">
                                Administrasi
                            </li>
                            <li>
                                <a href="{{ route('access-control.roles') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('access-control.roles') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="admin_panel_settings" class="h-4 w-4 shrink-0" />
                                    <span>Kelola Admin &amp; Peran</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('access-control.backup') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('access-control.backup') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="database" class="h-4 w-4 shrink-0" />
                                    <span>Backup &amp; Restore</span>
                                </a>
                            </li>
                        @endcan
                    @elseif ($activeMode === 'guru')
                        <li>
                            <a href="{{ route('dashboard') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('dashboard') ? 'rdm-nav-active' : '' }}">
                                <x-ui.icon name="dashboard" class="h-4 w-4 shrink-0" />
                                <span>Dashboard</span>
                            </a>
                        </li>

                        @can('grading.scores.input')
                            <li class="menu-title pt-3 text-[11px] font-semibold uppercase tracking-wider text-base-content/50">
                                Mata Pelajaran Diampu
                            </li>
                            @foreach ($teacherSidebar['subjects'] ?? [] as $subjectMenu)
                                <li>
                                    <details @if (request()->routeIs('grading.index', 'grading.weights', 'grading.sumatif', 'grading.sas') && request()->query('mapel') === $subjectMenu['code']) open @endif>
                                        <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                            <x-ui.icon name="menu_book" class="h-4 w-4 shrink-0 text-primary" />
                                            <span>{{ $subjectMenu['name'] }}</span>
                                        </summary>
                                        <ul class="ml-3 border-l border-base-300 pl-2">
                                            @foreach ($subjectMenu['classes'] as $classItem)
                                                @php
                                                    $isActiveClass = request()->routeIs('grading.index', 'grading.weights', 'grading.sumatif', 'grading.sas')
                                                        && request()->query('mapel') === $subjectMenu['code']
                                                        && request()->query('kelas') === $classItem['name'];
                                                @endphp
                                                <li>
                                                    <a
                                                        href="{{ route('grading.index', ['mapel' => $subjectMenu['code'], 'kelas' => $classItem['name'], 'tab' => 'beranda']) }}"
                                                        class="rdm-nav-item justify-between {{ $isActiveClass ? 'rdm-nav-active' : '' }}"
                                                    >
                                                        <span>{{ $classItem['name'] }}</span>
                                                        @if ($classItem['submitted'])
                                                            <x-ui.badge variant="success" size="xs">Terkirim</x-ui.badge>
                                                        @else
                                                            <x-ui.badge variant="error" size="xs">Belum</x-ui.badge>
                                                        @endif
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                </li>
                            @endforeach
                        @endcan

                        @php
                            $showEkskulMenu = auth()->user()?->can('homeroom.extracurricular.manage') && ! empty($teacherSidebar['extracurriculars']);
                            $showWalasMenu = auth()->user()?->can('homeroom.notes.edit') && ($teacherSidebar['homeroom_classroom'] ?? null) !== null;
                        @endphp
                        @if ($showEkskulMenu || $showWalasMenu)
                            <li class="menu-title pt-3 text-[11px] font-semibold uppercase tracking-wider text-base-content/50">
                                Tugas Tambahan
                            </li>

                            @if ($showEkskulMenu)
                                <li>
                                    <details @if (request()->routeIs('homeroom.extracurricular-duty')) open @endif>
                                        <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                            <x-ui.icon name="sports_martial_arts" class="h-4 w-4 shrink-0 text-primary" />
                                            <span>Ekstrakurikuler</span>
                                        </summary>
                                        <ul class="ml-3 border-l border-base-300 pl-2">
                                            @php($activeEkskulId = (int) request()->query('ekskul', $teacherSidebar['extracurriculars'][0]['id'] ?? 0))
                                            @foreach ($teacherSidebar['extracurriculars'] ?? [] as $ekskulItem)
                                                <li>
                                                    <a
                                                        href="{{ route('homeroom.extracurricular-duty', ['ekskul' => $ekskulItem['id']]) }}"
                                                        class="rdm-nav-item {{ request()->routeIs('homeroom.extracurricular-duty') && $activeEkskulId === (int) $ekskulItem['id'] ? 'rdm-nav-active' : '' }}"
                                                    >
                                                        {{ $ekskulItem['name'] }}
                                                    </a>
                                                </li>
                                            @endforeach
                                        </ul>
                                    </details>
                                </li>
                            @endif

                            @if ($showWalasMenu)
                                <li>
                                    <details @if (request()->routeIs('homeroom.index', 'homeroom.students', 'homeroom.attendance', 'homeroom.achievements', 'homeroom.notes', 'report-cards.index', 'report-cards.rankings')) open @endif>
                                        <summary class="rdm-nav-item flex items-center gap-2.5 font-medium">
                                            <x-ui.icon name="school" class="h-4 w-4 shrink-0 text-primary" />
                                            <span>Wali Kelas ({{ $teacherSidebar['homeroom_classroom'] ?? 'Kelas Binaan' }})</span>
                                        </summary>
                                        <ul class="ml-3 border-l border-base-300 pl-2">
                                            <li><a href="{{ route('homeroom.students') }}" class="rdm-nav-item {{ request()->routeIs('homeroom.students') ? 'rdm-nav-active' : '' }}">Data Santri Kelas</a></li>
                                            <li><a href="{{ route('homeroom.index') }}" class="rdm-nav-item {{ request()->routeIs('homeroom.index') ? 'rdm-nav-active' : '' }}">Status &amp; Nilai Kelas</a></li>
                                            <li><a href="{{ route('homeroom.attendance') }}" class="rdm-nav-item {{ request()->routeIs('homeroom.attendance') ? 'rdm-nav-active' : '' }}">Absensi Santri</a></li>
                                            <li><a href="{{ route('homeroom.achievements') }}" class="rdm-nav-item {{ request()->routeIs('homeroom.achievements') ? 'rdm-nav-active' : '' }}">Prestasi Santri</a></li>
                                            <li><a href="{{ route('homeroom.notes') }}" class="rdm-nav-item {{ request()->routeIs('homeroom.notes') ? 'rdm-nav-active' : '' }}">Catatan Wali Kelas</a></li>
                                            @can('report_cards.ledger.view')
                                                <li><a href="{{ route('report-cards.index') }}" class="rdm-nav-item {{ request()->routeIs('report-cards.index') ? 'rdm-nav-active' : '' }}">Leger &amp; Cetak Rapor</a></li>
                                                <li><a href="{{ route('report-cards.rankings') }}" class="rdm-nav-item {{ request()->routeIs('report-cards.rankings') ? 'rdm-nav-active' : '' }}">Peringkat Kelas</a></li>
                                            @endcan
                                        </ul>
                                    </details>
                                </li>
                            @endif
                        @endif

                        @if (auth()->user()?->can('report_cards.ledger.view_all') && ! ($workspaceContext['canAdmin'] ?? false))
                            <li class="menu-title pt-3 text-[11px] font-semibold uppercase tracking-wider text-base-content/50">
                                Monitoring Pimpinan
                            </li>
                            @can('homeroom.progress.view')
                                <li>
                                    <a href="{{ route('grading.status') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('grading.status') ? 'rdm-nav-active' : '' }}">
                                        <x-ui.icon name="fact_check" class="h-4 w-4 shrink-0" />
                                        <span>Status Nilai</span>
                                    </a>
                                </li>
                            @endcan
                            <li>
                                <a href="{{ route('report-cards.index') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('report-cards.index') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="assignment" class="h-4 w-4 shrink-0" />
                                    <span>Leger Nilai Semua Kelas</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-cards.rankings') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('report-cards.rankings') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="sports_martial_arts" class="h-4 w-4 shrink-0" />
                                    <span>Peringkat Semua Kelas</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-cards.archive') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('report-cards.archive') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="calendar" class="h-4 w-4 shrink-0" />
                                    <span>Arsip Rapor</span>
                                </a>
                            </li>
                        @endif
                    @else
                        <li>
                            <a href="{{ route('dashboard') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('dashboard') ? 'rdm-nav-active' : '' }}">
                                <x-ui.icon name="dashboard" class="h-4 w-4 shrink-0" />
                                <span>Dashboard</span>
                            </a>
                        </li>
                        @can('homeroom.progress.view')
                            <li>
                                <a href="{{ route('grading.status') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('grading.status') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="fact_check" class="h-4 w-4 shrink-0" />
                                    <span>Status Nilai</span>
                                </a>
                            </li>
                        @endcan
                        @can('report_cards.ledger.view')
                            <li>
                                <a href="{{ route('report-cards.index') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('report-cards.index') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="assignment" class="h-4 w-4 shrink-0" />
                                    <span>Leger &amp; Cetak Rapor</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-cards.rankings') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('report-cards.rankings') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="sports_martial_arts" class="h-4 w-4 shrink-0" />
                                    <span>Peringkat Santri</span>
                                </a>
                            </li>
                            <li>
                                <a href="{{ route('report-cards.archive') }}" class="rdm-nav-item flex items-center gap-2.5 {{ request()->routeIs('report-cards.archive') ? 'rdm-nav-active' : '' }}">
                                    <x-ui.icon name="calendar" class="h-4 w-4 shrink-0" />
                                    <span>Arsip Rapor</span>
                                </a>
                            </li>
                        @endcan
                    @endisset
                </nav>

                @isset($sidebarFooter)
                    <div class="border-t border-base-300 rdm-surface-low p-3 text-xs text-base-content/70">
                        {{ $sidebarFooter }}
                    </div>
                @else
                    <div class="border-t border-base-300 rdm-surface-low p-3 text-xs text-base-content/70">
                        <div class="flex items-center gap-2">
                            <span class="flex h-7 w-7 shrink-0 items-center justify-center rounded-md border border-base-300 bg-base-100 text-primary">
                                <x-ui.icon name="calendar" class="h-3.5 w-3.5" />
                            </span>
                            <div class="min-w-0 flex-1">
                                <p class="text-[11px] font-medium uppercase tracking-wider text-base-content/50">Periode Aktif</p>
                                <p class="truncate font-semibold text-base-content tabular-nums">{{ $resolvedPeriod }}</p>
                            </div>
                            <a
                                href="{{ route('release-notes.index') }}"
                                title="Lihat catatan rilis versi terbaru"
                                class="shrink-0 rounded px-1.5 py-0.5 font-mono text-[11px] tabular-nums transition-colors {{ request()->routeIs('release-notes.index') ? 'bg-primary/10 font-semibold text-primary' : 'text-base-content/55 hover:bg-base-200 hover:text-primary' }}"
                            >
                                v{{ config('app.version') }}
                            </a>
                        </div>
                    </div>
                @endisset
            </div>
        </aside>
    </div>

    @livewireScripts
</body>
</html>
