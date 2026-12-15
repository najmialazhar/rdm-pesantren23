<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.document-title', ['documentType' => 'Nilai Rapor', 'period' => $activePeriod ?? null])
    @include('pdf.partials.f4-styles')
    @php
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
        $printHeightMm = $isA4 ? 272 : 296;
        $maxInnerHeightMm = $isA4 ? 256 : 282;
    @endphp
    <style>
        .nilai-sheet.nilai-dense .kop-table { margin-bottom: 5px; }
        .nilai-sheet.nilai-dense .kop-table td { padding-bottom: 4px; }
        .nilai-sheet.nilai-dense .kop-logo { width: 68px; height: 68px; }
        .nilai-sheet.nilai-dense .doc-title { margin: 5px 0; font-size: 10.5pt; }
        .nilai-sheet.nilai-dense .meta { margin-bottom: 5px; font-size: 9pt; }
        .nilai-sheet.nilai-dense table.grid { margin-bottom: 6px; font-size: 8.8pt; }
        .nilai-sheet.nilai-dense table.grid th,
        .nilai-sheet.nilai-dense table.grid td { padding: 2.5px 5px; line-height: 1.2; }
        .nilai-sheet.nilai-dense .signatures { margin-top: 8px; font-size: 9pt; }
        .nilai-sheet.nilai-dense .sign-space { height: 38px; }

        .nilai-sheet.nilai-ultra .kop-table { margin-bottom: 4px; }
        .nilai-sheet.nilai-ultra .kop-table td { padding-bottom: 3px; }
        .nilai-sheet.nilai-ultra .kop-logo { width: 62px; height: 62px; }
        .nilai-sheet.nilai-ultra .kop-center h2,
        .nilai-sheet.nilai-ultra .kop-center h3 { font-size: 10.5pt; }
        .nilai-sheet.nilai-ultra .doc-title { margin: 4px 0; font-size: 10pt; }
        .nilai-sheet.nilai-ultra .meta { margin-bottom: 4px; font-size: 8.5pt; }
        .nilai-sheet.nilai-ultra .meta td { padding: 1px 3px; }
        .nilai-sheet.nilai-ultra table.grid { margin-bottom: 4px; font-size: 8.5pt; }
        .nilai-sheet.nilai-ultra table.grid th,
        .nilai-sheet.nilai-ultra table.grid td { padding: 2px 5px; line-height: 1.15; }
        .nilai-sheet.nilai-ultra .signatures { margin-top: 6px; font-size: 8.5pt; }
        .nilai-sheet.nilai-ultra .sign-space { height: 32px; }

        @media print {
            .nilai-sheet {
                height: {{ $printHeightMm }}mm;
                max-height: {{ $printHeightMm }}mm;
                min-height: {{ $printHeightMm }}mm;
                overflow: hidden;
                break-inside: avoid;
                page-break-inside: avoid;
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
    @endphp

    <div class="no-print">
        <span>Cetak Lembar Nilai Rapor {{ strtoupper($paperSize) }} ({{ $packets->count() }} santri)</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @if ($activePeriod?->show_watermark && $activePeriod->watermark_text)
        <div class="watermark">{{ $activePeriod->watermark_text }}</div>
    @endif

    @foreach ($packets as $packet)
        @php($student = $packet['student'])
        @php($groupedScores = $packet['scores']->groupBy('group'))
        @php($rowCount = $packet['scores']->count() + $groupedScores->count())
        @php($densityClass = $rowCount > 18 ? 'nilai-ultra' : ($rowCount > 12 ? 'nilai-dense' : ''))
        <div class="sheet nilai-sheet {{ $densityClass }} {{ ! $loop->last ? 'page-break' : '' }}">
            <div class="sheet-inner">
                @include('pdf.partials.kop-surat')

                <table class="meta">
                    <tr>
                        <td style="width: 13%;">NAMA</td><td style="width: 2%;">:</td><td style="width: 47%;" class="font-bold">{{ strtoupper($student->name) }}</td>
                        <td style="width: 15%;">Kelas</td><td style="width: 2%;">:</td><td style="width: 21%;">{{ $classroom?->name }}</td>
                    </tr>
                    <tr>
                        <td>NIS / NISN</td><td>:</td><td>{{ $student->nis ?: '-' }} / {{ $student->nisn ?? '-' }}</td>
                        <td>Fase</td><td>:</td><td>{{ $school->printSetting('print_phase') }}</td>
                    </tr>
                    <tr>
                        <td>Madrasah</td><td>:</td><td>{{ $kopLines['line2'] }}</td>
                        <td>Semester</td><td>:</td><td>{{ ucfirst($activePeriod?->semester ?? 'Ganjil') }}</td>
                    </tr>
                    <tr>
                        <td>Alamat</td><td>:</td><td>{{ $school->address ?: ($kopLines['line3'] ?? '-') }}</td>
                        <td>Tahun Ajaran</td><td>:</td><td>{{ $activePeriod?->academic_year }}</td>
                    </tr>
                </table>

                <div class="doc-title">{{ $school->printSetting('print_grades_title') }}</div>

                <table class="grid">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No</th>
                            <th style="width: 78%;">Mata Pelajaran</th>
                            <th style="width: 16%;">Nilai Akhir</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groupedScores as $groupName => $items)
                            <tr>
                                <td class="text-center" rowspan="{{ $items->count() + 1 }}" style="vertical-align: top;">{{ $loop->iteration }}</td>
                                <td class="font-bold">{{ $groupName }}</td>
                                <td></td>
                            </tr>
                            @foreach ($items as $item)
                                <tr>
                                    <td>{{ chr(64 + $loop->iteration) }}. {{ $item['subject'] }}</td>
                                    <td class="text-center font-bold">{{ $item['score'] ?? '-' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        <tr>
                            <td colspan="2" class="font-bold">Jumlah</td>
                            <td class="text-center font-bold">{{ $packet['total_score'] }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" class="font-bold">Rata-rata</td>
                            <td class="text-center font-bold">{{ number_format((float) $packet['avg_score'], 1) }}</td>
                        </tr>
                        <tr>
                            <td colspan="2" class="font-bold">Peringkat</td>
                            <td class="text-center font-bold">{{ $packet['show_rank'] ? $packet['rank_label'] : '—' }}</td>
                        </tr>
                    </tbody>
                </table>

                <table class="signatures">
                    <tr>
                        <td style="width: 55%; padding-left: 24px;">
                            {{ $school->printSetting('print_sign_intro') }}<br>
                            {{ $school->printSetting('print_headmaster_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $school->mudir ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $school->mudir_nip ?: '-' }}
                        </td>
                        <td style="width: 45%;">
                            {{ $reportPlace }}, {{ $formattedDate }}<br>
                            {{ $school->printSetting('print_homeroom_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $classroom?->homeroomTeacher?->name ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $classroom?->homeroomTeacher?->nuptk ?: '-' }}
                        </td>
                    </tr>
                </table>
            </div>

            @include('pdf.partials.sheet-footer', ['page' => 1])
        </div>
    @endforeach

    @include('pdf.partials.fit-single-page', ['selector' => '.nilai-sheet', 'maxHeightMm' => $maxInnerHeightMm])
</body>
</html>
