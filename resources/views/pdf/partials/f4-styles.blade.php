@php
    $isLandscape = $landscape ?? false;
    $paperSize = ($school ?? null)?->resolvedPaperSize() ?? 'f4';
    $isA4 = $paperSize === 'a4';
    $pageWidthMm = $isLandscape ? ($isA4 ? 297 : 330) : ($isA4 ? 210 : 215);
    $pageHeightMm = $isLandscape ? ($isA4 ? 210 : 215) : ($isA4 ? 297 : 330);
    $marginY = $isLandscape ? ($isA4 ? 8 : 10) : ($isA4 ? 8 : 14);
    $marginX = $isLandscape ? ($isA4 ? 9 : 12) : ($isA4 ? 9 : 16);
    $sheetMinHeightMm = $isLandscape ? ($pageHeightMm - 5) : ($pageHeightMm - 10);
    $printMinHeightMm = $isLandscape ? ($pageHeightMm - ($marginY * 2) - 8) : ($pageHeightMm - ($marginY * 2) - 12);
@endphp
<style>
    @page {
        size: {{ $pageWidthMm }}mm {{ $pageHeightMm }}mm;
        margin: {{ $marginY }}mm {{ $marginX }}mm;
    }
    * { box-sizing: border-box; }
    body {
        font-family: 'Times New Roman', Times, serif;
        color: #111;
        font-size: {{ $isLandscape ? '9pt' : '10pt' }};
        line-height: 1.35;
        margin: 0;
        background: #f5f5f5;
    }
    .no-print {
        font-family: system-ui, -apple-system, BlinkMacSystemFont, 'Segoe UI', sans-serif;
        background: #1f2937;
        color: #fff;
        padding: 10px 18px;
        display: flex;
        justify-content: space-between;
        align-items: center;
        font-size: 13px;
        position: sticky;
        top: 0;
        z-index: 20;
    }
    .btn-print {
        background: #0f766e;
        color: #fff;
        border: none;
        padding: 8px 16px;
        border-radius: 6px;
        cursor: pointer;
        font-weight: 600;
        font-size: 13px;
    }
    .sheet {
        position: relative;
        width: {{ $pageWidthMm }}mm;
        min-height: {{ $sheetMinHeightMm }}mm;
        margin: 14px auto;
        padding: {{ $marginY }}mm {{ $marginX }}mm {{ $marginY + 4 }}mm;
        background: #fff;
        box-shadow: 0 2px 10px rgba(0, 0, 0, 0.08);
    }
    .kop-table {
        width: 100%;
        border-collapse: collapse;
        border-bottom: 3px double #000;
        margin-bottom: 10px;
    }
    .kop-table td {
        vertical-align: middle;
        padding-bottom: 6px;
    }
    .kop-logo {
        width: 84px;
        height: 84px;
        object-fit: contain;
    }
    .kop-center {
        text-align: center;
        padding: 0 8px;
    }
    .kop-center h2 {
        margin: 0;
        font-size: 11.5pt;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 0.2px;
    }
    .kop-center h3 {
        margin: 1px 0;
        font-size: 11.5pt;
        font-weight: 700;
        text-transform: uppercase;
    }
    .kop-center p {
        margin: 1px 0 0;
        font-size: 9pt;
        font-style: italic;
    }
    .doc-title {
        text-align: center;
        font-size: 11.5pt;
        font-weight: 700;
        text-transform: uppercase;
        margin: 10px 0 10px;
    }
    .meta {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        font-size: 9.5pt;
    }
    .meta td {
        padding: 1.5px 4px;
        vertical-align: top;
    }
    table.grid {
        width: 100%;
        border-collapse: collapse;
        margin-bottom: 10px;
        font-size: 9.5pt;
    }
    table.grid th,
    table.grid td {
        border: 1px solid #000;
        padding: 4px 6px;
        vertical-align: middle;
    }
    table.grid th {
        text-align: center;
        font-weight: 700;
        background: #f8fafc;
    }
    .text-center { text-align: center; }
    .text-right { text-align: right; }
    .font-bold { font-weight: 700; }
    .group-row td { font-weight: 700; }
    .section-heading {
        font-size: 10pt;
        font-weight: 700;
        margin: 8px 0 4px;
    }
    .box-area {
        border: 1px solid #000;
        min-height: 44px;
        padding: 6px 8px;
        font-size: 9.5pt;
        margin-bottom: 8px;
    }
    .signatures {
        width: 100%;
        margin-top: 16px;
        border-collapse: collapse;
        font-size: 9.5pt;
        break-inside: avoid;
        page-break-inside: avoid;
    }
    .signatures td {
        vertical-align: top;
        padding: 2px 6px;
    }
    .sign-space { height: 52px; }
    .sheet-footer {
        position: absolute;
        left: {{ $marginX }}mm;
        right: {{ $marginX }}mm;
        bottom: {{ $isA4 ? 5 : 10 }}mm;
        display: flex;
        justify-content: space-between;
        align-items: center;
        gap: 12px;
        font-size: 8.5pt;
        color: #222;
    }
    .watermark {
        position: fixed;
        top: 46%;
        left: 50%;
        transform: translate(-50%, -50%) rotate(-30deg);
        font-size: 42pt;
        color: rgba(0, 0, 0, 0.06);
        pointer-events: none;
        z-index: 0;
        font-weight: 700;
        white-space: nowrap;
    }
    .page-break {
        page-break-after: always;
        break-after: page;
    }
    @media print {
        body { background: #fff; }
        .no-print { display: none; }
        thead { display: table-header-group; }
        table.grid tr {
            break-inside: avoid;
            page-break-inside: avoid;
        }
        .sheet {
            width: 100%;
            max-width: {{ $pageWidthMm - ($marginX * 2) }}mm;
            min-height: {{ $printMinHeightMm }}mm;
            margin: 0 auto;
            padding: 0;
            box-shadow: none;
            display: flex;
            flex-direction: column;
        }
        .sheet-footer {
            position: static;
            margin-top: auto;
            padding-top: 4px;
        }
    }
</style>
