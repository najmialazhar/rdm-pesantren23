<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @php
        $isParallel = $scope === 'paralel';
        $docType = $isParallel
            ? 'DAFTAR PERINGKAT PARALEL TINGKAT '.strtoupper((string) $selectedGradeLevel)
            : 'DAFTAR PERINGKAT SANTRI';
        $printClassroom = $isParallel ? null : $classroom;
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
    @endphp
    @include('pdf.partials.document-title', ['documentType' => $docType, 'packets' => null, 'classroom' => $printClassroom, 'school' => $school, 'period' => $activePeriod ?? null])
    @include('pdf.partials.f4-styles', ['landscape' => false])
    <style>
        .rank-sheet {
            min-height: auto;
            padding-bottom: 12mm;
        }
        .rank-sheet .kop-table { margin-bottom: 5px; }
        .rank-sheet .kop-table td { padding-bottom: 4px; }
        .rank-sheet .kop-logo { width: 68px; height: 68px; }
        .rank-sheet .meta { margin-bottom: 5px; font-size: 9pt; }
        .rank-sheet .doc-title { margin: 5px 0; font-size: 11pt; }
        .rank-sheet table.grid { font-size: 8.8pt; margin-bottom: 6px; }
        .rank-sheet table.grid th,
        .rank-sheet table.grid td { padding: 3px 5px; line-height: 1.2; }
        .rank-continuation-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            border-bottom: 2px solid #000;
            padding-bottom: 4px;
            margin-bottom: 6px;
            font-size: 9pt;
            font-weight: 700;
        }
        .rank-note {
            margin: 0 0 6px;
            font-size: 8.8pt;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .rank-sheet .signatures { margin-top: 12px; font-size: 9pt; }
        .rank-sheet .sign-space { height: 38px; }
        .rank-end-footer {
            margin-top: 10px;
            padding-top: 5px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 8pt;
            color: #334155;
            break-inside: avoid;
        }
        @media print {
            .rank-sheet {
                min-height: auto;
                margin: 0;
                padding: 0;
            }
        }
    </style>
</head>
<body>
    @php
        $kopLines = $school->resolvedKopLines();
        $formattedDate = $activePeriod?->report_date?->locale('id')->translatedFormat('d F Y') ?? now()->locale('id')->translatedFormat('d F Y');
        $reportPlace = $school->resolvePrintReportPlace($activePeriod);
        $idPrefix = $school->printSetting('print_id_prefix');
        $topLimit = (int) ($summary['top_limit'] ?? 5);
        $scopeLabel = $isParallel ? 'Tingkat '.$selectedGradeLevel.' (Paralel)' : ($classroom?->name ?? '-');

        // Penuhi halaman awal terlebih dahulu, sambil menjamin halaman terakhir minimal 5 santri bersama TTD
        $totalRows = $filteredRows->count();
        $pageChunks = \App\Modules\ReportCards\Support\PdfPageChunker::chunkFillFirst(
            rows: $filteredRows,
            singlePageLimit: $isA4 ? 25 : 29,
            maxFirstPage: $isA4 ? 30 : 34,
            maxMiddlePage: $isA4 ? 33 : 38,
            maxLastPage: $isA4 ? 28 : 32,
            minLastPage: 5,
        );
        $totalPages = count($pageChunks);
    @endphp

    <div class="no-print">
        <span>Cetak Daftar Peringkat {{ strtoupper($paperSize) }} — {{ $scopeLabel }} ({{ $totalRows }} santri • {{ $totalPages }} halaman)</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @foreach ($pageChunks as $pageIndex => $chunkRows)
        @php($isFirstPage = $pageIndex === 0)
        @php($isLastPage = $pageIndex === ($totalPages - 1))

        <div class="sheet rank-sheet @if (! $isLastPage) page-break @endif">
            @if ($isFirstPage)
                @include('pdf.partials.kop-surat')

                <table class="meta">
                    <tr>
                        <td style="width: 15%;">{{ $isParallel ? 'Tingkat' : 'Kelas' }}</td>
                        <td style="width: 2%;">:</td>
                        <td style="width: 48%;">{{ $scopeLabel }}</td>
                        <td style="width: 16%;">Tahun Pelajaran</td>
                        <td style="width: 2%;">:</td>
                        <td style="width: 17%;">{{ $activePeriod?->academic_year }}</td>
                    </tr>
                    <tr>
                        <td>Madrasah</td>
                        <td>:</td>
                        <td>{{ $kopLines['line2'] }}</td>
                        <td>Semester</td>
                        <td>:</td>
                        <td>{{ ucfirst($activePeriod?->semester ?? 'Ganjil') }}</td>
                    </tr>
                    <tr>
                        <td>{{ $isParallel ? 'Jumlah Rombel' : 'Wali Kelas' }}</td>
                        <td>:</td>
                        <td>{{ $isParallel ? ($summary['classrooms_count'].' rombel') : ($classroom?->homeroomTeacher?->name ?? '-') }}</td>
                        <td>Batas Rapor</td>
                        <td>:</td>
                        <td>Top {{ $topLimit }} besar</td>
                    </tr>
                </table>

                <div class="doc-title">{{ $docType }}</div>
            @else
                <div class="rank-continuation-header">
                    <span>{{ $docType }} — {{ strtoupper($scopeLabel) }}</span>
                    <span>Lanjutan (Halaman {{ $pageIndex + 1 }} dari {{ $totalPages }})</span>
                </div>
            @endif

            <div class="rank-note">
                <span>Rata-rata {{ $isParallel ? 'Tingkat' : 'Kelas' }}: <strong>{{ number_format((float) ($summary['class_avg'] ?? 0), 1) }}</strong></span>
                <span>Tertinggi: <strong>{{ number_format((float) ($summary['highest_avg'] ?? 0), 1) }}</strong> • Santri: <strong>{{ $totalRows }}</strong></span>
            </div>

            <table class="grid">
                <thead>
                    <tr>
                        <th style="width: 44px;">Rank</th>
                        <th style="width: 76px;">NIS</th>
                        <th style="text-align: left;">Nama Santri</th>
                        <th style="width: 28px;">L/P</th>
                        @if ($isParallel)
                            <th style="width: 56px;">Kelas</th>
                        @endif
                        <th style="width: 46px;">Mapel</th>
                        <th style="width: 56px;">Total</th>
                        <th style="width: 54px;">Rata-rata</th>
                        <th style="width: 92px;">Keterangan</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($chunkRows as $row)
                        @php($student = $row['student'])
                        <tr>
                            <td class="text-center font-bold">{{ $row['rank'] }}</td>
                            <td class="text-center">{{ $student->nis ?? $student->nisn ?? '-' }}</td>
                            <td>{{ strtoupper((string) $student->name) }}</td>
                            <td class="text-center">{{ $student->gender }}</td>
                            @if ($isParallel)
                                <td class="text-center">{{ $row['classroom']?->name ?? '-' }}</td>
                            @endif
                            <td class="text-center">{{ $row['graded_count'] }}/{{ $row['subject_count'] }}</td>
                            <td class="text-center font-bold">{{ number_format((int) $row['total'], 0, ',', '.') }}</td>
                            <td class="text-center">{{ number_format((float) $row['avg'], 1) }}</td>
                            <td class="text-center">
                                @if ($row['is_tied'])
                                    Seri{{ $row['show_rank'] ? ' (Top '.$topLimit.')' : '' }}
                                @elseif ($row['show_rank'])
                                    Tampil di Rapor
                                @else
                                    Di luar Top {{ $topLimit }}
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ $isParallel ? 9 : 8 }}" class="text-center">Belum ada data peringkat santri untuk cakupan ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>

            @if ($isLastPage)
                <table class="signatures">
                    <tr>
                        <td style="width: 60%; padding-left: 16px;">
                            {{ $school->printSetting('print_sign_intro') }}<br>
                            {{ $school->printSetting('print_headmaster_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $school->mudir ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $school->mudir_nip ?: '-' }}
                        </td>
                        <td style="width: 40%;">
                            {{ $reportPlace }}, {{ $formattedDate }}<br>
                            @if ($isParallel)
                                Kurikulum / Proktor RDM:
                                <div class="sign-space"></div>
                                <strong>{{ auth()->user()?->name ?? '....................................' }}</strong><br>
                                {{ $idPrefix }} {{ auth()->user()?->nuptk ?: '-' }}
                            @else
                                {{ $school->printSetting('print_homeroom_label') }}:
                                <div class="sign-space"></div>
                                <strong>{{ $classroom?->homeroomTeacher?->name ?? '....................................' }}</strong><br>
                                {{ $idPrefix }} {{ $classroom?->homeroomTeacher?->nuptk ?: '-' }}
                            @endif
                        </td>
                    </tr>
                </table>
            @endif

            <div class="rank-end-footer">
                <span>{{ $docType }} — {{ strtoupper($scopeLabel) }}</span>
                <span>{{ $activePeriod?->label() }} • Halaman {{ $pageIndex + 1 }}/{{ $totalPages }}</span>
            </div>
        </div>
    @endforeach
</body>
</html>
