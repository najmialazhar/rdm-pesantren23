<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.document-title', ['documentType' => 'LEGER NILAI RAPOR', 'packets' => null, 'period' => $activePeriod ?? null])
    @include('pdf.partials.f4-styles', ['landscape' => true])
    @php
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
    @endphp
    <style>
        @page {
            size: {{ $isA4 ? '297mm 210mm' : '330mm 215mm' }};
            margin: 8mm 10mm;
        }
        .ledger-sheet {
            width: calc(100% - 24px);
            max-width: {{ $isA4 ? '297mm' : '330mm' }};
            min-width: 960px;
            min-height: auto;
            padding: 8mm 10mm 10mm;
        }
        @media print {
            .ledger-sheet {
                width: auto;
                max-width: none;
                min-width: 0;
                padding: 0 0 6mm;
            }
        }
        .ledger-sheet .kop-table {
            margin-bottom: 4px;
        }
        .ledger-sheet .kop-table td {
            padding-bottom: 4px;
        }
        .ledger-sheet .kop-logo {
            width: 62px;
            height: 62px;
        }
        .ledger-sheet .kop-center h2,
        .ledger-sheet .kop-center h3 {
            font-size: 10pt;
            line-height: 1.15;
        }
        .ledger-sheet .kop-center p {
            font-size: 8pt;
            line-height: 1.15;
        }
        .ledger-sheet .meta {
            margin-bottom: 4px;
            font-size: 8.5pt;
            line-height: 1.2;
        }
        .ledger-sheet .meta td {
            padding: 1px 3px;
        }
        .ledger-sheet .doc-title {
            margin: 3px 0 4px;
            font-size: 10.5pt;
            line-height: 1.2;
        }
        .ledger-continuation-header {
            display: flex;
            justify-content: space-between;
            align-items: baseline;
            border-bottom: 2px solid #000;
            padding-bottom: 4px;
            margin-bottom: 6px;
            font-size: 9pt;
            font-weight: 700;
        }
        .ledger-kkm-note {
            margin: 0 0 4px;
            font-size: 8pt;
            font-weight: 700;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        table.grid.ledger-grid {
            width: 100%;
            table-layout: fixed;
            font-size: 8.5pt;
            line-height: 1.2;
            margin-bottom: 6px;
        }
        table.grid.ledger-grid th,
        table.grid.ledger-grid td {
            padding: 3.5px 2px;
        }
        table.grid.ledger-grid thead th {
            font-size: 7.5pt;
            line-height: 1.1;
            overflow-wrap: break-word;
            word-break: normal;
            white-space: normal;
        }
        table.grid.ledger-grid thead th.ledger-group-th {
            font-size: 8pt;
            padding: 3px 4px;
        }
        table.grid.ledger-grid thead th.ledger-vertical-th {
            height: 84px;
            padding: 4px 1px;
            vertical-align: bottom;
            text-align: center;
        }
        .ledger-vertical-label {
            display: inline-block;
            writing-mode: vertical-rl;
            transform: rotate(180deg);
            max-height: 76px;
            font-size: 7.5pt;
            font-weight: 700;
            line-height: 1.05;
            text-align: left;
            white-space: normal;
            overflow-wrap: break-word;
            word-break: normal;
            margin: 0 auto;
        }
        table.grid.ledger-grid td.ledger-name-cell {
            text-align: left;
            font-size: 8pt;
            line-height: 1.15;
            padding: 3.5px 4px;
            overflow-wrap: break-word;
            word-break: break-word;
            white-space: normal;
        }
        .score-below-kkm {
            color: #b91c1c;
            font-weight: 700;
            text-decoration: underline;
        }
        .ledger-sheet .signatures {
            margin-top: 8px;
            font-size: 8.5pt;
            line-height: 1.25;
        }
        .ledger-sheet .sign-space {
            height: 32px;
        }
        .ledger-end-footer {
            margin-top: 6px;
            padding-top: 4px;
            border-top: 1px solid #cbd5e1;
            display: flex;
            justify-content: space-between;
            font-size: 7.5pt;
            color: #334155;
            break-inside: avoid;
        }
        @media print {
            .ledger-sheet {
                width: 100%;
                max-width: none;
                min-width: 0;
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

        $sortedLedgerRows = $ledgerRows
            ->sortBy(static fn (array $row): string => mb_strtolower($row['student']->name))
            ->values();

        $subjectColumns = [];
        foreach ($assignments as $assignment) {
            $groupId = (int) ($assignment->subject?->subject_group_id ?? 0);
            $groupName = $assignment->subject?->group?->name ?? 'Lainnya';
            $lastIndex = count($subjectColumns) - 1;

            if ($lastIndex >= 0 && $subjectColumns[$lastIndex]['group_id'] === $groupId) {
                $subjectColumns[$lastIndex]['items']->push($assignment);
            } else {
                $subjectColumns[] = [
                    'group_id' => $groupId,
                    'group_name' => $groupName,
                    'items' => collect([$assignment]),
                ];
            }
        }

        $hasGroupedHeaders = collect($subjectColumns)->contains(static fn (array $col): bool => $col['items']->count() > 1);
        $kkmValues = $assignments->map(static fn ($a): int => (int) ($a->subject?->kkmForGrade($classroom?->grade_level) ?? 75))->unique()->values();
        $kkmLabel = match (true) {
            $kkmValues->isEmpty() => 'KKM = 75',
            $kkmValues->count() === 1 => 'KKTP / KKM = '.$kkmValues->first(),
            default => 'KKTP / KKM = '.$kkmValues->min().'–'.$kkmValues->max(),
        };

        $subjectAverages = [];
        foreach ($assignments as $assignment) {
            $scores = $sortedLedgerRows
                ->map(static fn (array $row) => $row['scores_by_assignment'][$assignment->id] ?? null)
                ->filter(static fn ($v): bool => $v !== null);

            $subjectAverages[$assignment->id] = $scores->isNotEmpty()
                ? number_format($scores->avg(), 1)
                : '-';
        }

        $subjectCount = max(1, $assignments->count());
        $subjectColWidth = number_format(64.2 / $subjectCount, 3, '.', '');

        // Penuhi halaman awal terlebih dahulu, sambil menjamin halaman terakhir minimal 5 santri bersama TTD
        $indexedRows = $sortedLedgerRows->values()->map(static function (array $row, int $idx): array {
            $row['row_number'] = $idx + 1;

            return $row;
        });

        $totalStudents = $indexedRows->count();
        $pageChunks = \App\Modules\ReportCards\Support\PdfPageChunker::chunkFillFirst(
            rows: $indexedRows,
            singlePageLimit: $isA4 ? 15 : 16,
            maxFirstPage: $isA4 ? 19 : 21,
            maxMiddlePage: $isA4 ? 22 : 24,
            maxLastPage: $isA4 ? 17 : 19,
            minLastPage: 5,
        );
        $totalPages = count($pageChunks);
    @endphp

    <div class="no-print">
        <span>Legger Kelas {{ strtoupper($paperSize) }} Landscape — {{ $classroom?->name }} ({{ $totalStudents }} santri • {{ $totalPages }} halaman)</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @foreach ($pageChunks as $pageIndex => $chunkRows)
        @php($isFirstPage = $pageIndex === 0)
        @php($isLastPage = $pageIndex === ($totalPages - 1))

        <div class="sheet ledger-sheet @if (! $isLastPage) page-break @endif">
            @if ($isFirstPage)
                @include('pdf.partials.kop-surat')

                <table class="meta">
                    <tr>
                        <td style="width: 11%;">Kelas</td>
                        <td style="width: 2%;">:</td>
                        <td style="width: 55%;">{{ $classroom?->name }}</td>
                        <td style="width: 14%;">Tahun Pelajaran</td>
                        <td style="width: 2%;">:</td>
                        <td style="width: 16%;">{{ $activePeriod?->academic_year }}</td>
                    </tr>
                    <tr>
                        <td>Madrasah</td>
                        <td>:</td>
                        <td>{{ $kopLines['line2'] }}</td>
                        <td>Semester</td>
                        <td>:</td>
                        <td>{{ ucfirst($activePeriod?->semester ?? 'Ganjil') }}</td>
                    </tr>
                </table>

                <div class="doc-title">LEGGER KELAS</div>
            @else
                <div class="ledger-continuation-header">
                    <span>LEGGER KELAS {{ strtoupper($classroom?->name ?? '') }} — {{ strtoupper($kopLines['line2']) }}</span>
                    <span>Lanjutan (Halaman {{ $pageIndex + 1 }} dari {{ $totalPages }})</span>
                </div>
            @endif

            <div class="ledger-kkm-note">
                <span>{{ $kkmLabel }}</span>
                <span style="font-weight: 400; font-size: 8pt;">Wali Kelas: {{ $classroom?->homeroomTeacher?->name ?? '-' }} • Angka bergaris bawah menandakan di bawah KKM</span>
            </div>

            <table class="grid ledger-grid">
                <colgroup>
                    <col style="width: 2.3%;">
                    <col style="width: 17.5%;">
                    @foreach ($assignments as $assignment)
                        <col style="width: {{ $subjectColWidth }}%;">
                    @endforeach
                    <col style="width: 4.4%;">
                    <col style="width: 3.8%;">
                    <col style="width: 3.5%;">
                    <col style="width: 4.3%;">
                </colgroup>
                <thead>
                    <tr>
                        <th @if ($hasGroupedHeaders) rowspan="2" @endif>No</th>
                        <th @if ($hasGroupedHeaders) rowspan="2" @endif style="text-align: left;">Nama</th>
                        @foreach ($subjectColumns as $column)
                            @if ($column['items']->count() > 1)
                                <th colspan="{{ $column['items']->count() }}" class="ledger-group-th">{{ $column['group_name'] }}</th>
                            @else
                                @php($singleAssignment = $column['items']->first())
                                <th @if ($hasGroupedHeaders) rowspan="2" @endif class="ledger-vertical-th" title="{{ $singleAssignment?->subject?->name }}">
                                    <span class="ledger-vertical-label">{{ $singleAssignment?->subject?->code }}</span>
                                </th>
                            @endif
                        @endforeach
                        <th @if ($hasGroupedHeaders) rowspan="2" @endif>TOTAL</th>
                        <th @if ($hasGroupedHeaders) rowspan="2" @endif>RATA</th>
                        <th @if ($hasGroupedHeaders) rowspan="2" @endif>RANK</th>
                        <th @if ($hasGroupedHeaders) rowspan="2" @endif>S/I/A</th>
                    </tr>
                    @if ($hasGroupedHeaders)
                        <tr>
                            @foreach ($subjectColumns as $column)
                                @if ($column['items']->count() > 1)
                                    @foreach ($column['items'] as $assignment)
                                        <th class="ledger-vertical-th" title="{{ $assignment->subject?->name }}">
                                            <span class="ledger-vertical-label">{{ $assignment->subject?->code }}</span>
                                        </th>
                                    @endforeach
                                @endif
                            @endforeach
                        </tr>
                    @endif
                </thead>
                <tbody>
                    @forelse ($chunkRows as $row)
                        <tr>
                            <td class="text-center">{{ $row['row_number'] }}</td>
                            <td class="ledger-name-cell">{{ strtoupper($row['student']->name) }}</td>
                            @foreach ($assignments as $assignment)
                                @php($score = $row['scores_by_assignment'][$assignment->id] ?? null)
                                @php($kkm = (int) ($assignment->subject?->kkmForGrade($classroom?->grade_level) ?? 75))
                                <td class="text-center {{ $score !== null && $score < $kkm ? 'score-below-kkm' : '' }}">
                                    {{ $score ?? '-' }}
                                </td>
                            @endforeach
                            <td class="text-center font-bold">{{ $row['total'] }}</td>
                            <td class="text-center">{{ $row['avg'] }}</td>
                            <td class="text-center">{{ $row['rank'] }}</td>
                            <td class="text-center">{{ $row['sia'] }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ 6 + $assignments->count() }}" class="text-center">Belum ada data santri aktif pada kelas ini.</td>
                        </tr>
                    @endforelse
                    @if ($isLastPage && $sortedLedgerRows->isNotEmpty())
                        <tr style="background: #f8fafc;">
                            <td colspan="2" class="text-right font-bold">Rata-rata Kelas</td>
                            @foreach ($assignments as $assignment)
                                <td class="text-center font-bold">{{ $subjectAverages[$assignment->id] ?? '-' }}</td>
                            @endforeach
                            <td class="text-center font-bold">{{ number_format($sortedLedgerRows->avg('total'), 1) }}</td>
                            <td class="text-center font-bold">{{ number_format($sortedLedgerRows->avg('avg'), 1) }}</td>
                            <td colspan="2"></td>
                        </tr>
                    @endif
                </tbody>
            </table>

            @if ($isLastPage)
                <table class="signatures">
                    <tr>
                        <td style="width: 65%; padding-left: 16px;">
                            {{ $school->printSetting('print_sign_intro') }}<br>
                            {{ $school->printSetting('print_headmaster_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $school->mudir ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $school->mudir_nip ?: '-' }}
                        </td>
                        <td style="width: 35%;">
                            {{ $reportPlace }}, {{ $formattedDate }}<br>
                            {{ $school->printSetting('print_homeroom_label') }}:
                            <div class="sign-space"></div>
                            <strong>{{ $classroom?->homeroomTeacher?->name ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $classroom?->homeroomTeacher?->nuptk ?: '-' }}
                        </td>
                    </tr>
                </table>
            @endif

            <div class="ledger-end-footer">
                <span>LEGGER KELAS {{ strtoupper($classroom?->name ?? '') }}</span>
                <span>{{ $activePeriod?->label() }} • Halaman {{ $pageIndex + 1 }}/{{ $totalPages }}</span>
            </div>
        </div>
    @endforeach
</body>
</html>
