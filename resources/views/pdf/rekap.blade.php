<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.document-title', ['documentType' => 'Rekap Hasil Belajar'])
    @include('pdf.partials.f4-styles')
    @php
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
        $printHeightMm = $isA4 ? 272 : 296;
        $maxInnerHeightMm = $isA4 ? 256 : 282;
    @endphp
    <style>
        .rekap-sheet.rekap-dense .kop-table { margin-bottom: 5px; }
        .rekap-sheet.rekap-dense .kop-table td { padding-bottom: 4px; }
        .rekap-sheet.rekap-dense .kop-logo { width: 68px; height: 68px; }
        .rekap-sheet.rekap-dense .doc-title { margin: 5px 0; font-size: 10.5pt; }
        .rekap-sheet.rekap-dense .meta { margin-bottom: 5px; font-size: 9pt; }
        .rekap-sheet.rekap-dense table.grid { margin-bottom: 6px; font-size: 8.6pt; }
        .rekap-sheet.rekap-dense table.grid th,
        .rekap-sheet.rekap-dense table.grid td { padding: 2.2px 4px; line-height: 1.18; }
        .rekap-sheet.rekap-dense .signatures { margin-top: 8px; font-size: 9pt; }
        .rekap-sheet.rekap-dense .sign-space { height: 38px; }

        .rekap-sheet.rekap-ultra .kop-table { margin-bottom: 4px; }
        .rekap-sheet.rekap-ultra .kop-table td { padding-bottom: 3px; }
        .rekap-sheet.rekap-ultra .kop-logo { width: 62px; height: 62px; }
        .rekap-sheet.rekap-ultra .kop-center h2,
        .rekap-sheet.rekap-ultra .kop-center h3 { font-size: 10.5pt; }
        .rekap-sheet.rekap-ultra .doc-title { margin: 4px 0; font-size: 10pt; }
        .rekap-sheet.rekap-ultra .meta { margin-bottom: 4px; font-size: 8.5pt; }
        .rekap-sheet.rekap-ultra .meta td { padding: 1px 3px; }
        .rekap-sheet.rekap-ultra table.grid { margin-bottom: 4px; font-size: 8.2pt; }
        .rekap-sheet.rekap-ultra table.grid th,
        .rekap-sheet.rekap-ultra table.grid td { padding: 1.8px 4px; line-height: 1.14; }
        .rekap-sheet.rekap-ultra .signatures { margin-top: 6px; font-size: 8.5pt; }
        .rekap-sheet.rekap-ultra .sign-space { height: 32px; }

        @media print {
            .rekap-sheet {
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
        <span>Cetak Rekap Hasil Belajar {{ strtoupper($paperSize) }}</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @foreach ($packets as $packet)
        @php($student = $packet['student'])
        @php($recapRows = collect($recap['rows'] ?? [])->groupBy('group'))
        @php($totals = $recap['column_totals'] ?? [])
        @php($rowCount = collect($recap['rows'] ?? [])->count() + $recapRows->count())
        @php($densityClass = $rowCount > 20 ? 'rekap-ultra' : ($rowCount > 14 ? 'rekap-dense' : ''))
        <div class="sheet rekap-sheet {{ $densityClass }} {{ ! $loop->last ? 'page-break' : '' }}">
            <div class="sheet-inner">
                @include('pdf.partials.kop-surat')

                <table class="meta">
                    <tr>
                        <td style="width: 13%;">NAMA</td><td style="width: 2%;">:</td><td style="width: 41%;" class="font-bold">{{ strtoupper($student->name) }}</td>
                        <td style="width: 14%;">Madrasah</td><td style="width: 2%;">:</td><td style="width: 28%;">{{ $kopLines['line2'] }}</td>
                    </tr>
                    <tr>
                        <td>NIS</td><td>:</td><td>{{ $student->nis ?: '-' }}</td>
                        <td>NISN</td><td>:</td><td>{{ $student->nisn ?? '-' }}</td>
                    </tr>
                </table>

                <div class="doc-title">{{ $school->printSetting('print_recap_title') }}</div>

                <table class="grid">
                    <thead>
                        <tr>
                            <th colspan="2" rowspan="2" style="width: 44%;">Mata Pelajaran</th>
                            <th colspan="2">VII</th>
                            <th colspan="2">VIII</th>
                            <th colspan="2">IX</th>
                            <th rowspan="2" style="width: 8%;">Rata-rata</th>
                        </tr>
                        <tr>
                            <th style="width: 8%;">Ganjil</th>
                            <th style="width: 8%;">Genap</th>
                            <th style="width: 8%;">Ganjil</th>
                            <th style="width: 8%;">Genap</th>
                            <th style="width: 8%;">Ganjil</th>
                            <th style="width: 8%;">Genap</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recapRows as $groupName => $items)
                            <tr>
                                <td class="text-center" rowspan="{{ $items->count() + 1 }}" style="width: 5%; vertical-align: top;">{{ $loop->iteration }}</td>
                                <td class="font-bold">{{ $groupName }}</td>
                                <td></td><td></td><td></td><td></td><td></td><td></td><td></td>
                            </tr>
                            @foreach ($items as $item)
                                @php($scores = $item['scores'] ?? [])
                                <tr>
                                    <td>{{ chr(64 + $loop->iteration) }}. {{ $item['name'] }}</td>
                                    <td class="text-center">{{ $scores['VII_ganjil'] ?? '-' }}</td>
                                    <td class="text-center">{{ $scores['VII_genap'] ?? '-' }}</td>
                                    <td class="text-center">{{ $scores['VIII_ganjil'] ?? '-' }}</td>
                                    <td class="text-center">{{ $scores['VIII_genap'] ?? '-' }}</td>
                                    <td class="text-center">{{ $scores['IX_ganjil'] ?? '-' }}</td>
                                    <td class="text-center">{{ $scores['IX_genap'] ?? '-' }}</td>
                                    <td class="text-center font-bold">{{ $item['avg'] ?? 0 }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        <tr>
                            <td colspan="2" class="text-right font-bold">Jumlah</td>
                            <td class="text-center font-bold">{{ ($totals['VII_ganjil'] ?? 0) ?: '' }}</td>
                            <td class="text-center font-bold">{{ ($totals['VII_genap'] ?? 0) ?: '' }}</td>
                            <td class="text-center font-bold">{{ ($totals['VIII_ganjil'] ?? 0) ?: '' }}</td>
                            <td class="text-center font-bold">{{ ($totals['VIII_genap'] ?? 0) ?: '' }}</td>
                            <td class="text-center font-bold">{{ ($totals['IX_ganjil'] ?? 0) ?: '' }}</td>
                            <td class="text-center font-bold">{{ ($totals['IX_genap'] ?? 0) ?: '' }}</td>
                            <td class="text-center font-bold">{{ $recap['overall_total'] ?? 0 }}</td>
                        </tr>
                    </tbody>
                </table>

                <table class="signatures">
                    <tr>
                        <td style="width: 58%;"></td>
                        <td style="width: 42%;">
                            {{ $reportPlace }}, {{ $formattedDate }}<br>
                            {{ $school->printSetting('print_headmaster_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $school->mudir ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $school->mudir_nip ?: '-' }}
                        </td>
                    </tr>
                </table>
            </div>

            @include('pdf.partials.sheet-footer', ['page' => 1])
        </div>
    @endforeach

    @include('pdf.partials.fit-single-page', ['selector' => '.rekap-sheet', 'maxHeightMm' => $maxInnerHeightMm])
</body>
</html>
