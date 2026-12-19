<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.document-title', ['documentType' => 'Rapor', 'period' => $activePeriod ?? null])
    @include('pdf.partials.f4-styles')
    @php
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
        $printHeightMm = $isA4 ? 268 : 292;
        $maxInnerHeightMm = $isA4 ? 266 : 288;
    @endphp
    <style>
        .rapor-sheet .competency-cell { font-size: 8.8pt; line-height: 1.25; }

        .rapor-sheet.rapor-dense .kop-table { margin-bottom: 6px; }
        .rapor-sheet.rapor-dense .kop-table td { padding-bottom: 4px; }
        .rapor-sheet.rapor-dense .kop-logo { width: 76px; height: 76px; }
        .rapor-sheet.rapor-dense .doc-title { margin: 6px 0; font-size: 11pt; }
        .rapor-sheet.rapor-dense .meta { margin-bottom: 6px; font-size: 9.3pt; }
        .rapor-sheet.rapor-dense table.grid { margin-bottom: 6px; font-size: 9.2pt; }
        .rapor-sheet.rapor-dense table.grid th,
        .rapor-sheet.rapor-dense table.grid td { padding: 3.2px 5px; line-height: 1.24; }
        .rapor-sheet.rapor-dense .competency-cell { font-size: 8.4pt; line-height: 1.22; }
        .rapor-sheet.rapor-dense .section-heading { margin: 6px 0 3px; font-size: 9.5pt; }
        .rapor-sheet.rapor-dense .box-area { min-height: 38px; padding: 5px 7px; margin-bottom: 6px; font-size: 9pt; }
        .rapor-sheet.rapor-dense .signatures { margin-top: 12px; font-size: 9pt; }
        .rapor-sheet.rapor-dense .sign-space { height: 42px; }

        .rapor-sheet.rapor-compact .kop-table { margin-bottom: 5px; }
        .rapor-sheet.rapor-compact .kop-table td { padding-bottom: 3px; }
        .rapor-sheet.rapor-compact .kop-logo { width: 70px; height: 70px; }
        .rapor-sheet.rapor-compact .kop-center h2,
        .rapor-sheet.rapor-compact .kop-center h3 { font-size: 10.8pt; line-height: 1.18; }
        .rapor-sheet.rapor-compact .kop-center p { font-size: 8.6pt; }
        .rapor-sheet.rapor-compact .doc-title { margin: 5px 0; font-size: 10.8pt; }
        .rapor-sheet.rapor-compact .meta { margin-bottom: 5px; font-size: 9pt; }
        .rapor-sheet.rapor-compact .meta td { padding: 1.2px 3px; }
        .rapor-sheet.rapor-compact table.grid { margin-bottom: 5px; font-size: 8.8pt; }
        .rapor-sheet.rapor-compact table.grid th,
        .rapor-sheet.rapor-compact table.grid td { padding: 2.5px 4.5px; line-height: 1.2; }
        .rapor-sheet.rapor-compact .competency-cell { font-size: 8.1pt; line-height: 1.18; }
        .rapor-sheet.rapor-compact .section-heading { margin: 5px 0 3px; font-size: 9.2pt; }
        .rapor-sheet.rapor-compact .box-area { min-height: 34px; padding: 4px 6px; margin-bottom: 5px; font-size: 8.8pt; }
        .rapor-sheet.rapor-compact .signatures { margin-top: 10px; font-size: 8.8pt; }
        .rapor-sheet.rapor-compact .sign-space { height: 38px; }

        .rapor-sheet.rapor-ultra .kop-table { margin-bottom: 4px; }
        .rapor-sheet.rapor-ultra .kop-table td { padding-bottom: 3px; }
        .rapor-sheet.rapor-ultra .kop-logo { width: 64px; height: 64px; }
        .rapor-sheet.rapor-ultra .kop-center h2,
        .rapor-sheet.rapor-ultra .kop-center h3 { font-size: 10.5pt; line-height: 1.18; }
        .rapor-sheet.rapor-ultra .kop-center p { font-size: 8.5pt; }
        .rapor-sheet.rapor-ultra .doc-title { margin: 4px 0; font-size: 10.5pt; }
        .rapor-sheet.rapor-ultra .meta { margin-bottom: 5px; font-size: 8.8pt; }
        .rapor-sheet.rapor-ultra .meta td { padding: 1px 3px; }
        .rapor-sheet.rapor-ultra table.grid { margin-bottom: 5px; font-size: 8.5pt; }
        .rapor-sheet.rapor-ultra table.grid th,
        .rapor-sheet.rapor-ultra table.grid td { padding: 2px 4px; line-height: 1.16; }
        .rapor-sheet.rapor-ultra .competency-cell { font-size: 7.8pt; line-height: 1.15; }
        .rapor-sheet.rapor-ultra .section-heading { margin: 4px 0 2px; font-size: 9pt; }
        .rapor-sheet.rapor-ultra .box-area { min-height: 32px; padding: 4px 6px; margin-bottom: 5px; font-size: 8.8pt; }
        .rapor-sheet.rapor-ultra .signatures { margin-top: 8px; font-size: 8.8pt; }
        .rapor-sheet.rapor-ultra .sign-space { height: 36px; }

        @media print {
            .rapor-sheet {
                height: auto;
                max-height: none;
                min-height: {{ $printHeightMm }}mm;
                overflow: visible;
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
        <span>Cetak Rapor Siswa {{ strtoupper($paperSize) }} ({{ $packets->count() }} santri • maksimal 2 halaman per santri)</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @if ($activePeriod?->show_watermark && $activePeriod->watermark_text)
        <div class="watermark">{{ $activePeriod->watermark_text }}</div>
    @endif

    @foreach ($packets as $packet)
        @php($student = $packet['student'])
        @php($groupedScores = $packet['scores']->groupBy('group'))
        @php($page2Rows = $packet['extracurriculars']->count() + $packet['achievements']->count())

        {{-- Halaman 1: Capaian Hasil Belajar --}}
        <div class="sheet rapor-sheet page-break">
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
                            <th style="width: 4%;">No</th>
                            <th style="width: 29%;">Mata Pelajaran</th>
                            <th style="width: 11%;">Nilai Akhir</th>
                            <th style="width: 56%;">Capaian Kompetensi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($groupedScores as $groupName => $items)
                            <tr>
                                <td class="text-center" rowspan="{{ $items->count() + 1 }}" style="vertical-align: top;">{{ $loop->iteration }}</td>
                                <td class="font-bold">{{ $groupName }}</td>
                                <td></td>
                                <td></td>
                            </tr>
                            @foreach ($items as $item)
                                <tr>
                                    <td>{{ chr(64 + $loop->iteration) }}. {{ $item['subject'] }}</td>
                                    <td class="text-center font-bold">{{ $item['score'] ?? '-' }}</td>
                                    <td class="competency-cell">{{ $item['competency'] ?: '-' }}</td>
                                </tr>
                            @endforeach
                        @endforeach
                        <tr>
                            <td colspan="2" class="font-bold">Jumlah</td>
                            <td class="text-center font-bold">{{ $packet['total_score'] }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="2" class="font-bold">Rata-rata</td>
                            <td class="text-center font-bold">{{ number_format((float) $packet['avg_score'], 1) }}</td>
                            <td></td>
                        </tr>
                        <tr>
                            <td colspan="2" class="font-bold">Peringkat</td>
                            <td class="text-center font-bold">{{ $packet['show_rank'] ? $packet['rank'] : '—' }}</td>
                            <td class="competency-cell">{{ $packet['show_rank'] ? 'Peringkat ' . $packet['rank_label'] : '—' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @include('pdf.partials.sheet-footer', ['page' => 1, 'label' => 'Rapor ' . $student->name])
        </div>

        {{-- Halaman 2: Ekstrakurikuler, Prestasi, Ketidakhadiran, Catatan, & Tanda Tangan --}}
        <div class="sheet rapor-sheet {{ ! $loop->last ? 'page-break' : '' }}">
            <div class="sheet-inner">
                <p class="section-heading">Ekstrakurikuler</p>
                <table class="grid">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No</th>
                            <th style="width: 34%;">Kegiatan Ekstrakurikuler</th>
                            <th style="width: 12%;">Nilai</th>
                            <th style="width: 48%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($ekskulRows = $packet['extracurriculars'])
                        @for ($i = 0; $i < max(2, $ekskulRows->count()); $i++)
                            @php($ekskul = $ekskulRows->get($i))
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $ekskul['name'] ?? '' }}</td>
                                <td class="text-center">{{ $ekskul ? ($ekskul['predicate'] ?? $ekskul['score']) : '' }}</td>
                                <td>{{ $ekskul['note'] ?? '' }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <p class="section-heading">Prestasi</p>
                <table class="grid">
                    <thead>
                        <tr>
                            <th style="width: 6%;">No</th>
                            <th style="width: 30%;">Jenis Prestasi</th>
                            <th style="width: 64%;">Keterangan</th>
                        </tr>
                    </thead>
                    <tbody>
                        @php($achRows = $packet['achievements'])
                        @for ($i = 0; $i < max(3, $achRows->count()); $i++)
                            @php($ach = $achRows->get($i))
                            <tr>
                                <td class="text-center">{{ $i + 1 }}</td>
                                <td>{{ $ach?->type ?? '' }}</td>
                                <td>{{ $ach ? ($ach->title . ($ach->year ? ' (' . $ach->year . ')' : '')) : '' }}</td>
                            </tr>
                        @endfor
                    </tbody>
                </table>

                <p class="section-heading">Ketidakhadiran</p>
                <table class="grid">
                    <tr>
                        <td style="width: 35%;" class="font-bold">Sakit</td>
                        <td style="width: 12%;" class="text-center">{{ $packet['attendance']['sick'] }}</td>
                        <td style="width: 53%;">Hari</td>
                    </tr>
                    <tr>
                        <td class="font-bold">Izin</td>
                        <td class="text-center">{{ $packet['attendance']['permission'] }}</td>
                        <td>Hari</td>
                    </tr>
                    <tr>
                        <td class="font-bold">Alpa</td>
                        <td class="text-center">{{ $packet['attendance']['absent'] }}</td>
                        <td>Hari</td>
                    </tr>
                </table>

                <p class="section-heading">Catatan {{ $school->printSetting('print_homeroom_label') }}</p>
                <div class="box-area">{{ $packet['homeroom_note'] }}</div>

                <p class="section-heading">Tanggapan {{ $school->printSetting('print_parent_label') }}</p>
                <div class="box-area" style="min-height: 44px;"></div>

                <table class="signatures" style="margin-top: {{ $page2Rows > 5 ? '10px' : '16px' }};">
                    <tr>
                        <td style="width: 55%; padding-left: 24px;">
                            {{ $school->printSetting('print_parent_label') }}
                            <div class="sign-space"></div>
                            ______________________________
                        </td>
                        <td style="width: 45%;">
                            {{ $reportPlace }}, {{ $formattedDate }}<br>
                            {{ $school->printSetting('print_homeroom_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $classroom?->homeroomTeacher?->name ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $classroom?->homeroomTeacher?->nuptk ?: '-' }}
                        </td>
                    </tr>
                    <tr>
                        <td colspan="2" style="padding-top: {{ $page2Rows > 5 ? '10px' : '14px' }}; padding-left: 36%;">
                            {{ $school->printSetting('print_sign_intro') }}<br>
                            {{ $school->printSetting('print_headmaster_label') }}
                            <div class="sign-space"></div>
                            <strong>{{ $school->mudir ?? '....................................' }}</strong><br>
                            {{ $idPrefix }} {{ $school->mudir_nip ?: '-' }}
                        </td>
                    </tr>
                </table>
            </div>

            @include('pdf.partials.sheet-footer', ['page' => 2, 'label' => 'Rapor ' . $student->name])
        </div>
    @endforeach

    @include('pdf.partials.fit-single-page', [
        'selector' => '.rapor-sheet',
        'maxHeightMm' => $maxInnerHeightMm,
        'densitySteps' => ['rapor-dense', 'rapor-compact', 'rapor-ultra'],
    ])
</body>
</html>
