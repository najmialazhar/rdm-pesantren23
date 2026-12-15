<?php

namespace App\Shared\Support;

use DOMDocument;
use DOMElement;
use RuntimeException;
use SimpleXMLElement;
use ZipArchive;

class XlsxTemplatePatcher
{
    private const SPREADSHEET_NS = 'http://schemas.openxmlformats.org/spreadsheetml/2006/main';

    private const MAX_ZIP_ENTRIES = 500;

    private const MAX_UNCOMPRESSED_BYTES = 31457280; // 30 MB

    /**
     * Baca seluruh sheet dari file `.xlsx` dengan baris terindeks sesuai nomor baris Excel (1-based) dan kolom (0-based).
     *
     * @return list<array{name: string, path: string, rows: array<int, array<int, string>>}>
     */
    public static function inspectSheets(string $filePath): array
    {
        if ($filePath === '' || ! is_file($filePath)) {
            throw new RuntimeException('File template `.xlsx` tidak ditemukan atau tidak dapat dibaca.');
        }

        $zip = new ZipArchive;
        if ($zip->open($filePath) !== true) {
            throw new RuntimeException('File template `.xlsx` tidak dapat dibuka atau rusak.');
        }

        try {
            self::guardZipArchive($zip);
            $sharedStrings = self::readSharedStrings($zip);
            $descriptors = self::resolveWorkbookSheetDescriptors($zip);

            $sheets = [];
            foreach ($descriptors as $descriptor) {
                $sheetXml = $zip->getFromName($descriptor['path']);
                if (! is_string($sheetXml)) {
                    continue;
                }

                $sheets[] = [
                    'name' => $descriptor['name'],
                    'path' => $descriptor['path'],
                    'rows' => self::parseWorksheetRows($sheetXml, $sharedStrings),
                ];
            }

            if ($sheets === []) {
                throw new RuntimeException('Lembar kerja tidak ditemukan di dalam file template `.xlsx`.');
            }

            return $sheets;
        } finally {
            $zip->close();
        }
    }

    /**
     * Suntikkan nilai ke sel target pada salinan file template `.xlsx` tanpa mengubah struktur, style, atau sheet lain.
     *
     * @param  array<string, list<array{row: int, col: int, value: string|int|float|null}>>  $patchesBySheetPath
     */
    public static function patchFile(string $templatePath, array $patchesBySheetPath): string
    {
        if ($templatePath === '' || ! is_file($templatePath)) {
            throw new RuntimeException('File template `.xlsx` tidak ditemukan.');
        }

        $tempPath = tempnam(sys_get_temp_dir(), 'rdm_patch_');
        if ($tempPath === false || ! @copy($templatePath, $tempPath)) {
            if ($tempPath !== false) {
                @unlink($tempPath);
            }
            throw new RuntimeException('Gagal menyiapkan salinan file template `.xlsx`.');
        }

        $zip = new ZipArchive;
        if ($zip->open($tempPath) !== true) {
            @unlink($tempPath);
            throw new RuntimeException('Gagal membuka salinan file template `.xlsx`.');
        }

        try {
            self::guardZipArchive($zip);

            foreach ($patchesBySheetPath as $sheetPath => $patches) {
                if ($patches === []) {
                    continue;
                }

                $sheetXml = $zip->getFromName($sheetPath);
                if (! is_string($sheetXml)) {
                    throw new RuntimeException("Lembar kerja '{$sheetPath}' tidak ditemukan dalam template.");
                }

                $patchedXml = self::patchWorksheetXml($sheetXml, $patches);
                $zip->addFromString($sheetPath, $patchedXml);
            }
        } finally {
            $zip->close();
        }

        $binary = file_get_contents($tempPath);
        @unlink($tempPath);

        if ($binary === false) {
            throw new RuntimeException('Gagal membaca hasil ekspor template `.xlsx`.');
        }

        return $binary;
    }

    private static function guardZipArchive(ZipArchive $zip): void
    {
        if ($zip->numFiles <= 0 || $zip->numFiles > self::MAX_ZIP_ENTRIES) {
            throw new RuntimeException('Struktur arsip `.xlsx` tidak valid atau melebihi batas entri aman.');
        }

        if ($zip->locateName('xl/workbook.xml') === false) {
            throw new RuntimeException('File yang diunggah bukan dokumen Excel `.xlsx` yang valid.');
        }

        $totalUncompressed = 0;
        for ($i = 0; $i < $zip->numFiles; $i++) {
            $stat = $zip->statIndex($i);
            if ($stat === false) {
                continue;
            }
            $totalUncompressed += max(0, (int) ($stat['size'] ?? 0));
            if ($totalUncompressed > self::MAX_UNCOMPRESSED_BYTES) {
                throw new RuntimeException('Ukuran isi file `.xlsx` terlalu besar untuk diproses dengan aman.');
            }
        }
    }

    /**
     * @return list<string>
     */
    private static function readSharedStrings(ZipArchive $zip): array
    {
        $sharedStrings = [];
        $xml = $zip->getFromName('xl/sharedStrings.xml');
        if (! is_string($xml)) {
            return $sharedStrings;
        }

        $sst = @simplexml_load_string($xml, SimpleXMLElement::class, LIBXML_NONET);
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
            $rels = @simplexml_load_string($relsXml, SimpleXMLElement::class, LIBXML_NONET);
            if ($rels instanceof SimpleXMLElement) {
                foreach ($rels->Relationship as $rel) {
                    $id = (string) ($rel['Id'] ?? '');
                    $target = ltrim((string) ($rel['Target'] ?? ''), '/');
                    if (str_starts_with($target, './')) {
                        $target = substr($target, 2);
                    }
                    if ($id !== '' && $target !== '') {
                        $relsMap[$id] = str_starts_with($target, 'xl/') ? $target : 'xl/'.$target;
                    }
                }
            }
        }

        $descriptors = [];
        $workbookXml = $zip->getFromName('xl/workbook.xml');
        if (is_string($workbookXml)) {
            $wb = @simplexml_load_string($workbookXml, SimpleXMLElement::class, LIBXML_NONET);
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
     * @return array<int, array<int, string>>
     */
    private static function parseWorksheetRows(string $sheetXml, array $sharedStrings): array
    {
        $sheet = @simplexml_load_string($sheetXml, SimpleXMLElement::class, LIBXML_NONET);
        if (! $sheet instanceof SimpleXMLElement || ! isset($sheet->sheetData)) {
            throw new RuntimeException('Struktur XML lembar kerja template `.xlsx` tidak valid.');
        }

        $rows = [];
        $lastRow = 0;

        foreach ($sheet->sheetData->row as $xmlRow) {
            $excelRow = (int) ($xmlRow['r'] ?? 0);
            if ($excelRow <= 0) {
                $excelRow = $lastRow + 1;
            }
            $lastRow = $excelRow;

            $rowCells = [];
            $lastCol = -1;

            foreach ($xmlRow->c as $cell) {
                $ref = (string) ($cell['r'] ?? '');
                $colIndex = self::columnIndexFromRef($ref);
                if ($colIndex < 0) {
                    $colIndex = $lastCol + 1;
                }
                $lastCol = $colIndex;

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

            if ($rowCells !== []) {
                $rows[$excelRow] = $rowCells;
            }
        }

        return $rows;
    }

    /**
     * @param  list<array{row: int, col: int, value: string|int|float|null}>  $patches
     */
    private static function patchWorksheetXml(string $sheetXml, array $patches): string
    {
        $dom = new DOMDocument('1.0', 'UTF-8');
        $dom->preserveWhiteSpace = true;
        $dom->formatOutput = false;

        if (@$dom->loadXML($sheetXml, LIBXML_NONET) === false || $dom->documentElement === null) {
            throw new RuntimeException('XML lembar kerja template `.xlsx` tidak dapat dimuat.');
        }

        $ns = $dom->documentElement->namespaceURI ?: self::SPREADSHEET_NS;
        $sheetData = $dom->getElementsByTagNameNS($ns, 'sheetData')->item(0)
            ?? $dom->getElementsByTagName('sheetData')->item(0);

        if (! $sheetData instanceof DOMElement) {
            throw new RuntimeException('Elemen sheetData tidak ditemukan pada lembar kerja template.');
        }

        $rowMap = [];
        $lastRow = 0;
        foreach ($sheetData->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'row') {
                $rowNum = (int) $child->getAttribute('r');
                if ($rowNum <= 0) {
                    $rowNum = $lastRow + 1;
                    $child->setAttribute('r', (string) $rowNum);
                }
                $lastRow = $rowNum;
                $rowMap[$rowNum] = $child;
            }
        }

        foreach ($patches as $patch) {
            $rowNum = $patch['row'];
            $colIdx = $patch['col'];
            $value = $patch['value'];

            $rowEl = self::ensureRowElement($dom, $sheetData, $rowMap, $ns, $rowNum);
            $cellEl = self::ensureCellElement($dom, $rowEl, $ns, $rowNum, $colIdx);
            self::writeCellValue($dom, $cellEl, $ns, $value);
        }

        $result = $dom->saveXML();
        if (! is_string($result)) {
            throw new RuntimeException('Gagal menyimpan XML lembar kerja hasil pengisian nilai.');
        }

        return $result;
    }

    /**
     * @param  array<int, DOMElement>  $rowMap
     */
    private static function ensureRowElement(
        DOMDocument $dom,
        DOMElement $sheetData,
        array &$rowMap,
        string $ns,
        int $rowNum,
    ): DOMElement {
        if (isset($rowMap[$rowNum])) {
            return $rowMap[$rowNum];
        }

        $newRow = $dom->createElementNS($ns, 'row');
        $newRow->setAttribute('r', (string) $rowNum);

        $insertBefore = null;
        foreach ($sheetData->childNodes as $child) {
            if ($child instanceof DOMElement && $child->localName === 'row' && (int) $child->getAttribute('r') > $rowNum) {
                $insertBefore = $child;
                break;
            }
        }

        if ($insertBefore !== null) {
            $sheetData->insertBefore($newRow, $insertBefore);
        } else {
            $sheetData->appendChild($newRow);
        }

        $rowMap[$rowNum] = $newRow;

        return $newRow;
    }

    private static function ensureCellElement(
        DOMDocument $dom,
        DOMElement $rowEl,
        string $ns,
        int $rowNum,
        int $colIdx,
    ): DOMElement {
        $targetRef = self::columnLetter($colIdx).$rowNum;
        $insertBefore = null;

        foreach ($rowEl->childNodes as $child) {
            if (! $child instanceof DOMElement || $child->localName !== 'c') {
                continue;
            }

            $existingRef = strtoupper($child->getAttribute('r'));
            if ($existingRef === $targetRef) {
                return $child;
            }

            $existingCol = self::columnIndexFromRef($existingRef);
            if ($existingCol > $colIdx && $insertBefore === null) {
                $insertBefore = $child;
            }
        }

        $newCell = $dom->createElementNS($ns, 'c');
        $newCell->setAttribute('r', $targetRef);

        if ($insertBefore !== null) {
            $rowEl->insertBefore($newCell, $insertBefore);
        } else {
            $rowEl->appendChild($newCell);
        }

        return $newCell;
    }

    private static function writeCellValue(
        DOMDocument $dom,
        DOMElement $cellEl,
        string $ns,
        string|int|float|null $value,
    ): void {
        while ($cellEl->firstChild !== null) {
            $cellEl->removeChild($cellEl->firstChild);
        }

        if ($cellEl->hasAttribute('t')) {
            $cellEl->removeAttribute('t');
        }

        if ($value === null || $value === '') {
            return;
        }

        if (is_int($value) || is_float($value)) {
            $vEl = $dom->createElementNS($ns, 'v', (string) $value);
            $cellEl->appendChild($vEl);

            return;
        }

        $cellEl->setAttribute('t', 'inlineStr');
        $isEl = $dom->createElementNS($ns, 'is');
        $tEl = $dom->createElementNS($ns, 't');
        $tEl->appendChild($dom->createTextNode(self::sanitizeXmlText($value)));
        $isEl->appendChild($tEl);
        $cellEl->appendChild($isEl);
    }

    private static function sanitizeXmlText(string $text): string
    {
        return preg_replace('/[^\x{0009}\x{000A}\x{000D}\x{0020}-\x{D7FF}\x{E000}-\x{FFFD}]+/u', '', $text) ?? '';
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
}
