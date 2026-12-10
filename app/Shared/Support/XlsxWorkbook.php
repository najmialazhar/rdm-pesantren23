<?php

namespace App\Shared\Support;

use RuntimeException;
use SimpleXMLElement;
use Symfony\Component\HttpFoundation\StreamedResponse;
use XMLWriter;
use ZipArchive;

class XlsxWorkbook
{
    /**
     * Buat file Excel `.xlsx` bergaris tabel lengkap dengan header bergaya dan kolom terformat.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<int>  $textColumns  Indeks kolom (0-based) yang dipaksa berformat teks (@) agar nol di depan aman.
     */
    public static function download(
        string $filename,
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        int $emptyBorderedRows = 25,
        array $textColumns = [],
    ): StreamedResponse {
        $binary = self::buildBinary(
            title: $title,
            subtitle: $subtitle,
            headers: $headers,
            rows: $rows,
            emptyBorderedRows: $emptyBorderedRows,
            textColumns: $textColumns,
        );

        return self::streamXlsxResponse($filename, $binary);
    }

    /**
     * Unduh file `.xlsx` multi-sheet.
     *
     * @param  list<array{
     *     name: string,
     *     rawRows?: list<list<string|int|float|null>>,
     *     headerRowIndex?: int,
     *     textColumns?: list<int>,
     *     title?: string,
     *     subtitle?: string,
     *     headers?: list<string>,
     *     rows?: list<list<string|int|float|null>>,
     *     emptyBorderedRows?: int,
     * }>  $sheets
     */
    public static function downloadMultiSheet(string $filename, array $sheets): StreamedResponse
    {
        return self::streamXlsxResponse($filename, self::buildMultiSheetBinary($sheets));
    }

    private static function streamXlsxResponse(string $filename, string $binary): StreamedResponse
    {
        return response()->streamDownload(static function () use ($binary): void {
            echo $binary;
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    /**
     * Hasilkan konten biner `.xlsx` valid.
     *
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<int>  $textColumns
     */
    public static function buildBinary(
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        int $emptyBorderedRows = 25,
        array $textColumns = [],
    ): string {
        return self::buildMultiSheetBinary([
            [
                'name' => 'Data RDM',
                'title' => $title,
                'subtitle' => $subtitle,
                'headers' => $headers,
                'rows' => $rows,
                'emptyBorderedRows' => $emptyBorderedRows,
                'textColumns' => $textColumns,
            ],
        ]);
    }

    /**
     * Hasilkan konten biner `.xlsx` valid dengan satu atau banyak lembar kerja.
     *
     * @param  list<array{
     *     name: string,
     *     rawRows?: list<list<string|int|float|null>>,
     *     headerRowIndex?: int,
     *     textColumns?: list<int>,
     *     title?: string,
     *     subtitle?: string,
     *     headers?: list<string>,
     *     rows?: list<list<string|int|float|null>>,
     *     emptyBorderedRows?: int,
     * }>  $sheets
     */
    public static function buildMultiSheetBinary(array $sheets): string
    {
        if ($sheets === []) {
            throw new RuntimeException('Minimal harus ada satu lembar kerja Excel.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'rdm_xlsx_');
        if ($tempPath === false) {
            throw new RuntimeException('Gagal membuat file sementara untuk Excel.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal menginisialisasi arsip `.xlsx`.');
        }

        $sheetNames = self::uniqueSheetNames(array_map(
            static fn (array $sheet): string => (string) ($sheet['name'] ?? 'Sheet'),
            $sheets,
        ));
        $sheetCount = count($sheets);

        $zip->addFromString('[Content_Types].xml', self::contentTypesXml($sheetCount));
        $zip->addFromString('_rels/.rels', self::rootRelsXml());
        $zip->addFromString('xl/workbook.xml', self::workbookXml($sheetNames));
        $zip->addFromString('xl/_rels/workbook.xml.rels', self::workbookRelsXml($sheetCount));
        $zip->addFromString('xl/styles.xml', self::stylesXml());

        foreach ($sheets as $idx => $sheet) {
            $sheetIndex = $idx + 1;
            $xml = isset($sheet['rawRows'])
                ? self::rawWorksheetXml(
                    rawRows: $sheet['rawRows'],
                    headerRowIndex: $sheet['headerRowIndex'] ?? null,
                    textColumns: $sheet['textColumns'] ?? [],
                )
                : self::worksheetXml(
                    title: (string) ($sheet['title'] ?? ''),
                    subtitle: (string) ($sheet['subtitle'] ?? ''),
                    headers: $sheet['headers'] ?? [],
                    rows: $sheet['rows'] ?? [],
                    emptyBorderedRows: (int) ($sheet['emptyBorderedRows'] ?? 25),
                    textColumns: $sheet['textColumns'] ?? [],
                );

            $zip->addFromString("xl/worksheets/sheet{$sheetIndex}.xml", $xml);
        }

        $zip->close();

        $content = file_get_contents($tempPath);
        @unlink($tempPath);

        if ($content === false) {
            throw new RuntimeException('Gagal membaca hasil ekspor `.xlsx`.');
        }

        return $content;
    }

    /**
     * Baca baris tabel dari file `.xlsx` atau `.csv` menjadi array baris 0-indexed (kolom A..N).
     *
     * @return list<list<string>>
     */
    public static function readRows(string $filePath, ?string $extension = null): array
    {
        $sheets = self::readSheets($filePath, $extension);

        return $sheets[0]['rows'] ?? [];
    }

    /**
     * Baca seluruh lembar kerja dari file `.xlsx` atau `.csv` beserta nama tab sheet-nya.
     *
     * @return list<array{name: string, rows: list<list<string>>}>
     */
    public static function readSheets(string $filePath, ?string $extension = null): array
    {
        $ext = strtolower($extension ?? pathinfo($filePath, PATHINFO_EXTENSION));
        if ($ext === 'csv' || $ext === 'txt') {
            return [[
                'name' => 'Sheet1',
                'rows' => self::readCsvRows($filePath),
            ]];
        }

        return self::readXlsxSheets($filePath);
    }

    /**
     * Cari indeks baris header tabel (baris yang berisi kecocokan kolom kunci) dan kembalikan [headerIndex, rows].
     *
     * @param  list<list<string>>  $rows
     * @param  list<string>  $requiredTokens
     */
    public static function detectHeaderRowIndex(array $rows, array $requiredTokens): ?int
    {
        foreach ($rows as $rowIndex => $row) {
            $normalizedCells = array_map(
                static fn (string $cell): string => strtolower(trim(str_replace('*', '', $cell))),
                $row,
            );

            $allFound = true;
            foreach ($requiredTokens as $token) {
                $needle = strtolower($token);
                $matched = false;
                foreach ($normalizedCells as $cell) {
                    if ($cell === $needle || str_starts_with($cell, $needle.' ')) {
                        $matched = true;
                        break;
                    }
                }
                if (! $matched) {
                    $allFound = false;
                    break;
                }
            }

            if ($allFound) {
                return $rowIndex;
            }
        }

        return null;
    }

    /**
     * Konversi nilai tanggal dari Excel (YYYY-MM-DD, dd/mm/yyyy, dd-mm-yyyy, atau serial number Excel) ke Y-m-d.
     */
    public static function parseDateValue(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);
        if ($trimmed === '' || $trimmed === '-') {
            return null;
        }

        if (is_numeric($trimmed)) {
            $serial = (float) $trimmed;
            if ($serial > 1000 && $serial < 100000) {
                $unixSeconds = (int) round(($serial - 25569) * 86400);

                return gmdate('Y-m-d', $unixSeconds);
            }
        }

        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $trimmed, $m) === 1) {
            return checkdate((int) $m[2], (int) $m[3], (int) $m[1]) ? $trimmed : null;
        }

        if (preg_match('/^(\d{1,2})[\/\-](\d{1,2})[\/\-](\d{4})$/', $trimmed, $m) === 1) {
            $day = (int) $m[1];
            $month = (int) $m[2];
            $year = (int) $m[3];

            return checkdate($month, $day, $year)
                ? sprintf('%04d-%02d-%02d', $year, $month, $day)
                : null;
        }

        return null;
    }

    /**
     * @return list<array{name: string, rows: list<list<string>>}>
     */
    private static function readXlsxSheets(string $filePath): array
    {
        if ($filePath === '' || ! is_file($filePath)) {
            throw new RuntimeException('File Excel `.xlsx` tidak ditemukan atau tidak dapat dibaca.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File Excel `.xlsx` tidak dapat dibuka atau rusak.');
        }

        $sharedStrings = self::readSharedStrings($zip);
        $sheetDescriptors = self::resolveWorkbookSheetDescriptors($zip);

        $sheets = [];
        foreach ($sheetDescriptors as $descriptor) {
            $sheetXml = $zip->getFromName($descriptor['path']);
            if (! is_string($sheetXml)) {
                continue;
            }

            $sheets[] = [
                'name' => $descriptor['name'],
                'rows' => self::parseWorksheetXml($sheetXml, $sharedStrings),
            ];
        }

        $zip->close();

        if ($sheets === []) {
            throw new RuntimeException('Lembar kerja utama (sheet1) tidak ditemukan di dalam file Excel.');
        }

        return $sheets;
    }

    /**
     * @return list<string>
     */
    private static function readSharedStrings(ZipArchive $zip): array
    {
        $sharedStrings = [];
        $sharedStringsXml = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($sharedStringsXml)) {
            return $sharedStrings;
        }

        $sst = @simplexml_load_string($sharedStringsXml);
        if (! $sst instanceof SimpleXMLElement) {
            return $sharedStrings;
        }

        foreach ($sst->si as $si) {
            if (isset($si->t)) {
                $sharedStrings[] = (string) $si->t;
            } else {
                $parts = [];
                foreach ($si->r as $run) {
                    $parts[] = (string) $run->t;
                }
                $sharedStrings[] = implode('', $parts);
            }
        }

        return $sharedStrings;
    }

    /**
     * @return list<array{name: string, path: string}>
     */
    private static function resolveWorkbookSheetDescriptors(ZipArchive $zip): array
    {
        $relsMap = [];
        $relsXml = $zip->getFromName('xl/_rels/workbook.xml.rels');
        if (is_string($relsXml)) {
            $rels = @simplexml_load_string($relsXml);
            if ($rels instanceof SimpleXMLElement) {
                foreach ($rels->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                    if ($id !== '' && $target !== '') {
                        $relsMap[$id] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
        }

        $descriptors = [];
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        if (is_string($workbookXml)) {
            $wb = @simplexml_load_string($workbookXml);
            if ($wb instanceof SimpleXMLElement && isset($wb->sheets->sheet)) {
                $fallbackIndex = 1;
                foreach ($wb->sheets->sheet as $sheetEl) {
                    $name = trim((string) ($sheetEl['name'] ?? ''));
                    if ($name === '') {
                        $name = 'Sheet'.$fallbackIndex;
                    }

                    $rAttrs = $sheetEl->attributes('http://schemas.openxmlformats.org/officeDocument/2006/relationships');
                    $relId = (string) ($rAttrs['id'] ?? '');
                    $path = $relsMap[$relId] ?? "xl/worksheets/sheet{$fallbackIndex}.xml";
                    $descriptors[] = ['name' => $name, 'path' => $path];
                    $fallbackIndex++;
                }
            }
        }

        if ($descriptors === []) {
            $descriptors[] = ['name' => 'Sheet1', 'path' => 'xl/worksheets/sheet1.xml'];
        }

        return $descriptors;
    }

    /**
     * @param  list<string>  $sharedStrings
     * @return list<list<string>>
     */
    private static function parseWorksheetXml(string $sheetXml, array $sharedStrings): array
    {
        $sheet = @simplexml_load_string($sheetXml);
        if (! $sheet instanceof SimpleXMLElement || ! isset($sheet->sheetData)) {
            throw new RuntimeException('Struktur XML lembar kerja Excel tidak valid.');
        }

        $rows = [];
        foreach ($sheet->sheetData->row as $xmlRow) {
            $rowCells = [];
            $maxCol = -1;

            foreach ($xmlRow->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIndex = self::columnIndexFromRef($ref);
                if ($colIndex < 0) {
                    $colIndex = $maxCol + 1;
                }
                $maxCol = max($maxCol, $colIndex);

                $type = (string) ($cell['t'] ?? '');
                $value = '';

                if ($type === 's') {
                    $idx = (int) ($cell->v ?? 0);
                    $value = $sharedStrings[$idx] ?? '';
                } elseif ($type === 'inlineStr') {
                    if (isset($cell->is->t)) {
                        $value = (string) $cell->is->t;
                    } elseif (isset($cell->is->r)) {
                        $parts = [];
                        foreach ($cell->is->r as $run) {
                            $parts[] = (string) $run->t;
                        }
                        $value = implode('', $parts);
                    }
                } else {
                    $value = isset($cell->v) ? (string) $cell->v : '';
                }

                $rowCells[$colIndex] = trim($value);
            }

            if ($maxCol < 0) {
                continue;
            }

            $denseRow = [];
            for ($i = 0; $i <= $maxCol; $i++) {
                $denseRow[] = $rowCells[$i] ?? '';
            }
            $rows[] = $denseRow;
        }

        return $rows;
    }

    /**
     * @return list<list<string>>
     */
    private static function readCsvRows(string $filePath): array
    {
        $content = file_get_contents($filePath);
        if (! is_string($content)) {
            return [];
        }

        $content = ltrim($content, "\xEF\xBB\xBF");
        $lines = preg_split('/\r\n|\r|\n/', $content) ?: [];
        $firstNonEmpty = '';
        foreach ($lines as $line) {
            if (trim($line) !== '') {
                $firstNonEmpty = $line;
                break;
            }
        }

        $delimiter = substr_count($firstNonEmpty, ';') > substr_count($firstNonEmpty, ',') ? ';' : ',';
        $rows = [];

        foreach ($lines as $line) {
            if (trim($line) === '') {
                continue;
            }
            $parsed = str_getcsv($line, $delimiter);
            $rows[] = array_map(static fn (?string $cell): string => trim((string) $cell), $parsed);
        }

        return $rows;
    }

    private static function columnIndexFromRef(string $cellRef): int
    {
        if (preg_match('/^([A-Z]+)\d+$/i', $cellRef, $matches) !== 1) {
            return -1;
        }

        $letters = strtoupper($matches[1]);
        $index = 0;
        $length = strlen($letters);
        for ($i = 0; $i < $length; $i++) {
            $index = ($index * 26) + (ord($letters[$i]) - ord('A') + 1);
        }

        return $index - 1;
    }

    private static function columnLetter(int $zeroBasedIndex): string
    {
        $letter = '';
        $num = $zeroBasedIndex + 1;

        while ($num > 0) {
            $mod = ($num - 1) % 26;
            $letter = chr(65 + $mod).$letter;
            $num = intdiv($num - 1, 26);
        }

        return $letter;
    }

    /**
     * @param  list<string>  $headers
     * @param  list<list<string|int|float|null>>  $rows
     * @param  list<int>  $textColumns
     */
    private static function worksheetXml(
        string $title,
        string $subtitle,
        array $headers,
        array $rows,
        int $emptyBorderedRows,
        array $textColumns,
    ): string {
        $colCount = max(1, count($headers));
        $lastColLetter = self::columnLetter($colCount - 1);

        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8', 'yes');

        $writer->startElement('worksheet');
        $writer->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        // Freeze baris judul + header agar tetap terlihat saat scroll
        $writer->startElement('sheetViews');
        $writer->startElement('sheetView');
        $writer->writeAttribute('workbookViewId', '0');
        $writer->startElement('pane');
        $writer->writeAttribute('ySplit', '4');
        $writer->writeAttribute('topLeftCell', 'A5');
        $writer->writeAttribute('activePane', 'bottomLeft');
        $writer->writeAttribute('state', 'frozen');
        $writer->endElement();
        $writer->endElement();
        $writer->endElement();

        // Hitung lebar tiap kolom berdasar panjang header dan data
        $writer->startElement('cols');
        for ($c = 0; $c < $colCount; $c++) {
            $maxLen = mb_strlen($headers[$c] ?? '');
            foreach ($rows as $r) {
                $cellVal = (string) ($r[$c] ?? '');
                $maxLen = max($maxLen, mb_strlen($cellVal));
            }
            $width = min(44, max(14, $maxLen + 5));

            $writer->startElement('col');
            $writer->writeAttribute('min', (string) ($c + 1));
            $writer->writeAttribute('max', (string) ($c + 1));
            $writer->writeAttribute('width', (string) $width);
            $writer->writeAttribute('customWidth', '1');
            $writer->endElement();
        }
        $writer->endElement();

        $writer->startElement('sheetData');

        // Baris 1: Judul dokumen
        self::writeInlineStringRow($writer, 1, 24, [$title], 1);
        // Baris 2: Petunjuk pengisian
        self::writeInlineStringRow($writer, 2, 19, [$subtitle], 2);
        // Baris 3: Spasi pemisah
        self::writeInlineStringRow($writer, 3, 10, [''], 0);

        // Baris 4: Header tabel bergaya & bergaris tebal
        self::writeInlineStringRow($writer, 4, 28, $headers, 3);

        // Baris data / contoh + baris kosong bergaris penuh
        $rowNumber = 5;
        foreach ($rows as $rowValues) {
            self::writeDataRow($writer, $rowNumber, $colCount, $rowValues, $textColumns);
            $rowNumber++;
        }

        for ($i = 0; $i < $emptyBorderedRows; $i++) {
            self::writeDataRow($writer, $rowNumber, $colCount, [], $textColumns);
            $rowNumber++;
        }

        $writer->endElement();

        // Merge sel judul & petunjuk membentang sepanjang kolom tabel
        if ($colCount > 1) {
            $writer->startElement('mergeCells');
            $writer->writeAttribute('count', '2');
            $writer->startElement('mergeCell');
            $writer->writeAttribute('ref', 'A1:'.$lastColLetter.'1');
            $writer->endElement();
            $writer->startElement('mergeCell');
            $writer->writeAttribute('ref', 'A2:'.$lastColLetter.'2');
            $writer->endElement();
            $writer->endElement();
        }

        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * @param  list<string>  $values
     */
    private static function writeInlineStringRow(
        XMLWriter $writer,
        int $rowNumber,
        int $height,
        array $values,
        int $styleIndex,
    ): void {
        $writer->startElement('row');
        $writer->writeAttribute('r', (string) $rowNumber);
        $writer->writeAttribute('ht', (string) $height);
        $writer->writeAttribute('customHeight', '1');

        foreach ($values as $colIdx => $text) {
            $writer->startElement('c');
            $writer->writeAttribute('r', self::columnLetter($colIdx).$rowNumber);
            $writer->writeAttribute('s', (string) $styleIndex);
            $writer->writeAttribute('t', 'inlineStr');
            $writer->startElement('is');
            $writer->writeElement('t', self::sanitizeXmlText($text));
            $writer->endElement();
            $writer->endElement();
        }

        $writer->endElement();
    }

    /**
     * @param  list<string|int|float|null>  $values
     * @param  list<int>  $textColumns
     */
    private static function writeDataRow(
        XMLWriter $writer,
        int $rowNumber,
        int $colCount,
        array $values,
        array $textColumns,
    ): void {
        $writer->startElement('row');
        $writer->writeAttribute('r', (string) $rowNumber);
        $writer->writeAttribute('ht', '21');
        $writer->writeAttribute('customHeight', '1');

        for ($c = 0; $c < $colCount; $c++) {
            $raw = $values[$c] ?? null;
            $isTextCol = in_array($c, $textColumns, true);

            $writer->startElement('c');
            $writer->writeAttribute('r', self::columnLetter($c).$rowNumber);

            if ($raw === null || $raw === '') {
                // Sel kosong tetap diberi style border (4 = bordered general, 5 = bordered text)
                $writer->writeAttribute('s', $isTextCol ? '5' : '4');
            } elseif (! $isTextCol && (is_int($raw) || is_float($raw))) {
                $writer->writeAttribute('s', '4');
                $writer->writeElement('v', (string) $raw);
            } else {
                $writer->writeAttribute('s', $isTextCol ? '5' : '4');
                $writer->writeAttribute('t', 'inlineStr');
                $writer->startElement('is');
                $writer->writeElement('t', self::sanitizeXmlText((string) $raw));
                $writer->endElement();
            }

            $writer->endElement();
        }

        $writer->endElement();
    }

    private static function sanitizeXmlText(string $text): string
    {
        return preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $text) ?? '';
    }

    private static function stylesXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">
    <numFmts count="1">
        <numFmt numFmtId="49" formatCode="@"/>
    </numFmts>
    <fonts count="4">
        <font><sz val="10"/><name val="Calibri"/></font>
        <font><b/><sz val="13"/><color rgb="FF0F766E"/><name val="Calibri"/></font>
        <font><i/><sz val="9.5"/><color rgb="FF475569"/><name val="Calibri"/></font>
        <font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>
    </fonts>
    <fills count="3">
        <fill><patternFill patternType="none"/></fill>
        <fill><patternFill patternType="gray125"/></fill>
        <fill><patternFill patternType="solid"><fgColor rgb="FF0F766E"/><bgColor indexed="64"/></patternFill></fill>
    </fills>
    <borders count="3">
        <border><left/><right/><top/><bottom/><diagonal/></border>
        <border>
            <left style="thin"><color rgb="FF94A3B8"/></left>
            <right style="thin"><color rgb="FF94A3B8"/></right>
            <top style="thin"><color rgb="FF94A3B8"/></top>
            <bottom style="thin"><color rgb="FF94A3B8"/></bottom>
        </border>
        <border>
            <left style="thin"><color rgb="FF0F5952"/></left>
            <right style="thin"><color rgb="FF0F5952"/></right>
            <top style="thin"><color rgb="FF0F5952"/></top>
            <bottom style="medium"><color rgb="FF0F5952"/></bottom>
        </border>
    </borders>
    <cellStyleXfs count="1">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0"/>
    </cellStyleXfs>
    <cellXfs count="6">
        <xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>
        <xf numFmtId="0" fontId="1" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="2" fillId="0" borderId="0" xfId="0" applyFont="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="0" fontId="3" fillId="2" borderId="2" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment horizontal="center" vertical="center" wrapText="1"/></xf>
        <xf numFmtId="0" fontId="0" fillId="0" borderId="1" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
        <xf numFmtId="49" fontId="0" fillId="0" borderId="1" xfId="0" applyNumberFormat="1" applyBorder="1" applyAlignment="1"><alignment vertical="center"/></xf>
    </cellXfs>
</styleSheet>
XML;
    }

    /**
     * Buat XML lembar kerja dengan baris kustom (mendukung metadata atas tabel seperti format RDM).
     *
     * @param  list<list<string|int|float|null>>  $rawRows
     * @param  list<int>  $textColumns
     */
    private static function rawWorksheetXml(
        array $rawRows,
        ?int $headerRowIndex,
        array $textColumns,
    ): string {
        $colCount = 1;
        foreach ($rawRows as $row) {
            $colCount = max($colCount, count($row));
        }

        $writer = new XMLWriter;
        $writer->openMemory();
        $writer->startDocument('1.0', 'UTF-8', 'yes');

        $writer->startElement('worksheet');
        $writer->writeAttribute('xmlns', 'http://schemas.openxmlformats.org/spreadsheetml/2006/main');

        if ($headerRowIndex !== null && $headerRowIndex >= 0) {
            $splitRow = $headerRowIndex + 1;
            $writer->startElement('sheetViews');
            $writer->startElement('sheetView');
            $writer->writeAttribute('workbookViewId', '0');
            $writer->startElement('pane');
            $writer->writeAttribute('ySplit', (string) $splitRow);
            $writer->writeAttribute('topLeftCell', 'A'.($splitRow + 1));
            $writer->writeAttribute('activePane', 'bottomLeft');
            $writer->writeAttribute('state', 'frozen');
            $writer->endElement();
            $writer->endElement();
            $writer->endElement();
        }

        $writer->startElement('cols');
        for ($c = 0; $c < $colCount; $c++) {
            $maxLen = 6;
            foreach ($rawRows as $rIdx => $r) {
                if ($rIdx === 0) {
                    continue;
                }
                $cellVal = (string) ($r[$c] ?? '');
                $maxLen = max($maxLen, mb_strlen($cellVal));
            }
            $width = min(44, max(10, $maxLen + 4));

            $writer->startElement('col');
            $writer->writeAttribute('min', (string) ($c + 1));
            $writer->writeAttribute('max', (string) ($c + 1));
            $writer->writeAttribute('width', (string) $width);
            $writer->writeAttribute('customWidth', '1');
            $writer->endElement();
        }
        $writer->endElement();

        $writer->startElement('sheetData');

        foreach ($rawRows as $rowIndex => $rowValues) {
            $excelRowNumber = $rowIndex + 1;
            if ($rowIndex === 0) {
                self::writeInlineStringRow($writer, $excelRowNumber, 24, array_map(static fn ($v): string => (string) ($v ?? ''), $rowValues), 1);
            } elseif ($headerRowIndex !== null && $rowIndex === $headerRowIndex) {
                $padded = array_pad(array_map(static fn ($v): string => (string) ($v ?? ''), $rowValues), $colCount, '');
                self::writeInlineStringRow($writer, $excelRowNumber, 26, $padded, 3);
            } elseif ($headerRowIndex !== null && $rowIndex > $headerRowIndex) {
                self::writeDataRow($writer, $excelRowNumber, $colCount, $rowValues, $textColumns);
            } else {
                self::writeRawMetaRow($writer, $excelRowNumber, $colCount, $rowValues, $textColumns);
            }
        }

        $writer->endElement();
        $writer->endElement();
        $writer->endDocument();

        return $writer->outputMemory();
    }

    /**
     * @param  list<string|int|float|null>  $values
     * @param  list<int>  $textColumns
     */
    private static function writeRawMetaRow(
        XMLWriter $writer,
        int $rowNumber,
        int $colCount,
        array $values,
        array $textColumns,
    ): void {
        $writer->startElement('row');
        $writer->writeAttribute('r', (string) $rowNumber);
        $writer->writeAttribute('ht', '20');
        $writer->writeAttribute('customHeight', '1');

        for ($c = 0; $c < $colCount; $c++) {
            $raw = $values[$c] ?? null;
            $writer->startElement('c');
            $writer->writeAttribute('r', self::columnLetter($c).$rowNumber);
            $writer->writeAttribute('s', in_array($c, $textColumns, true) ? '5' : '0');

            if ($raw !== null && $raw !== '') {
                if (! in_array($c, $textColumns, true) && (is_int($raw) || is_float($raw))) {
                    $writer->writeElement('v', (string) $raw);
                } else {
                    $writer->writeAttribute('t', 'inlineStr');
                    $writer->startElement('is');
                    $writer->writeElement('t', self::sanitizeXmlText((string) $raw));
                    $writer->endElement();
                }
            }

            $writer->endElement();
        }

        $writer->endElement();
    }

    private static function contentTypesXml(int $sheetCount = 1): string
    {
        $overrides = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $overrides .= "\n    <Override PartName=\"/xl/worksheets/sheet{$i}.xml\" ContentType=\"application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml\"/>";
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">
    <Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>
    <Default Extension="xml" ContentType="application/xml"/>
    <Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>{$overrides}
    <Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>
</Types>
XML;
    }

    private static function rootRelsXml(): string
    {
        return <<<'XML'
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">
    <Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>
</Relationships>
XML;
    }

    /**
     * @param  list<string>  $sheetNames
     */
    private static function workbookXml(array $sheetNames = ['Data RDM']): string
    {
        $sheetTags = '';
        foreach ($sheetNames as $idx => $name) {
            $sheetId = $idx + 1;
            $escaped = htmlspecialchars($name, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $sheetTags .= "\n        <sheet name=\"{$escaped}\" sheetId=\"{$sheetId}\" r:id=\"rId{$sheetId}\"/>";
        }

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">
    <sheets>{$sheetTags}
    </sheets>
</workbook>
XML;
    }

    private static function workbookRelsXml(int $sheetCount = 1): string
    {
        $rels = '';
        for ($i = 1; $i <= $sheetCount; $i++) {
            $rels .= "\n    <Relationship Id=\"rId{$i}\" Type=\"http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet\" Target=\"worksheets/sheet{$i}.xml\"/>";
        }
        $stylesId = $sheetCount + 1;

        return <<<XML
<?xml version="1.0" encoding="UTF-8" standalone="yes"?>
<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">{$rels}
    <Relationship Id="rId{$stylesId}" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>
</Relationships>
XML;
    }

    /**
     * @param  list<string>  $rawNames
     * @return list<string>
     */
    private static function uniqueSheetNames(array $rawNames): array
    {
        $used = [];
        $result = [];

        foreach ($rawNames as $index => $rawName) {
            $cleaned = preg_replace('/[\\\\\/\?\*\[\]:]+/', ' ', trim($rawName)) ?? '';
            $cleaned = trim($cleaned);
            if ($cleaned === '') {
                $cleaned = 'Sheet'.($index + 1);
            }

            $base = mb_substr($cleaned, 0, 31);
            $candidate = $base;
            $suffix = 2;

            while (in_array(mb_strtolower($candidate), $used, true)) {
                $tag = ' '.$suffix;
                $candidate = mb_substr($base, 0, 31 - mb_strlen($tag)).$tag;
                $suffix++;
            }

            $used[] = mb_strtolower($candidate);
            $result[] = $candidate;
        }

        return $result;
    }
}
