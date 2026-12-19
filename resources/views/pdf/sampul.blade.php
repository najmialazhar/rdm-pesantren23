<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    @include('pdf.partials.document-title', ['documentType' => 'Sampul Rapor'])
    @include('pdf.partials.f4-styles')
    @php
        $paperSize = $school->resolvedPaperSize();
        $isA4 = $paperSize === 'a4';
    @endphp
    <style>
        .cover-sheet {
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            text-align: center;
            min-height: {{ $isA4 ? 268 : 295 }}mm;
            padding: {{ $isA4 ? '12mm 16mm 14mm' : '18mm 20mm 22mm' }};
        }
        .cover-top-logo {
            width: {{ $isA4 ? 86 : 92 }}px;
            height: {{ $isA4 ? 86 : 92 }}px;
            object-fit: contain;
            margin: 0 auto 8px;
        }
        .cover-main-logo {
            width: {{ $isA4 ? 136 : 145 }}px;
            height: {{ $isA4 ? 136 : 145 }}px;
            object-fit: contain;
            margin: 0 auto;
        }
        .cover-title {
            margin: 0;
            font-size: 15.5pt;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.4px;
            line-height: 1.45;
        }
        .cover-subtitle {
            margin: 4px 0 0;
            font-size: 15pt;
            font-weight: 700;
            line-height: 1.45;
        }
        .cover-identity {
            width: 78%;
            margin: 0 auto;
            border-collapse: collapse;
            text-align: left;
            font-size: 12pt;
            font-weight: 700;
            line-height: 1.65;
        }
        .cover-identity td {
            padding: 4px 6px;
            vertical-align: top;
        }
        .cover-footer {
            line-height: 1.45;
        }
        @media print {
            .cover-sheet {
                min-height: {{ $isA4 ? 273 : 298 }}mm;
                padding: 6mm 8mm;
            }
        }
    </style>
</head>
<body>
    @php
        $kopLines = $school->resolvedKopLines();
        $leftLogoUrl = $school->resolvedLogoUrl('left');
        $rightLogoUrl = $school->resolvedLogoUrl('right');
        $centerLogoUrl = $rightLogoUrl ?? $leftLogoUrl;
        $showTopLogo = $leftLogoUrl && $rightLogoUrl;
        $coverTitle = $school->printSetting('print_cover_title');
        $rawSubtitle = trim($school->printSetting('print_cover_subtitle'));
        $subtitleLines = preg_match('/^(.+?)\s*(\([^)]+\))$/', $rawSubtitle, $matches) === 1
            ? [$matches[1], $matches[2]]
            : [$rawSubtitle];
    @endphp

    <div class="no-print">
        <span>Cetak Sampul Rapor {{ strtoupper($paperSize) }} ({{ $packets->count() }} santri)</span>
        <button type="button" class="btn-print" onclick="window.print()">Cetak / Simpan PDF</button>
    </div>

    @foreach ($packets as $packet)
        @php($student = $packet['student'])
        <div class="sheet cover-sheet {{ ! $loop->last ? 'page-break' : '' }}">
            <div>
                @if ($showTopLogo)
                    <img src="{{ $leftLogoUrl }}" alt="Logo Instansi" class="cover-top-logo" />
                @endif
                @if ($kopLines['line1'])
                    <p style="margin: 0; font-size: 11pt; font-weight: 700; text-transform: uppercase;">
                        {{ $kopLines['line1'] }}
                    </p>
                @endif

                <div style="margin-top: {{ $showTopLogo || $kopLines['line1'] ? '28px' : '42px' }};">
                    <h2 class="cover-title">{{ $coverTitle }}</h2>
                    @foreach ($subtitleLines as $subLine)
                        <h3 class="cover-subtitle">{{ $subLine }}</h3>
                    @endforeach
                </div>
            </div>

            <div>
                @if ($centerLogoUrl)
                    <img src="{{ $centerLogoUrl }}" alt="Logo Madrasah" class="cover-main-logo" />
                @endif
            </div>

            <div>
                <table class="cover-identity">
                    <tr>
                        <td style="width: 33%;">NAMA</td>
                        <td style="width: 4%;">:</td>
                        <td>{{ strtoupper($student->name) }}</td>
                    </tr>
                    <tr>
                        <td>NIS MADRASAH</td>
                        <td>:</td>
                        <td>{{ $student->nis ?: '-' }}</td>
                    </tr>
                    <tr>
                        <td>NIS NASIONAL</td>
                        <td>:</td>
                        <td>{{ $student->nisn ?? '-' }}</td>
                    </tr>
                </table>
            </div>

            <div class="cover-footer">
                <p style="margin: 0; font-weight: 700; font-size: 14pt; text-transform: uppercase;">{{ strtoupper($kopLines['line2']) }}</p>
                @if ($school->print_cover_regency)
                    <p style="margin: 4px 0 0; font-weight: 700; font-size: 12.5pt; text-transform: uppercase;">{{ strtoupper($school->print_cover_regency) }}</p>
                @endif
                @if ($school->print_cover_province)
                    <p style="margin: 4px 0 0; font-weight: 700; font-size: 12.5pt; text-transform: uppercase;">{{ strtoupper($school->print_cover_province) }}</p>
                @endif
            </div>
        </div>
    @endforeach
</body>
</html>
