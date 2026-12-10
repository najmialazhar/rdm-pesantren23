<?php

namespace App\Modules\Grading\Support;

use App\Shared\Support\XlsxWorkbook;
use Illuminate\Validation\ValidationException;

class RdmSumatifExcelParser
{
    /**
     * Ekstrak seluruh kolom/sheet sumatif dari workbook 1-sheet RDP atau multi-sheet RDM menjadi format seragam.
     *
     * @param  list<array{name: string, rows: list<list<string>>}>  $sheets
     * @return list<array{
     *     sort_order: ?int,
     *     title: string,
     *     material_summary: ?string,
     *     threshold_score: ?int,
     *     entries: list<array{nis: string, nisn: string, score: ?int}>,
     * }>
     */
    public static function parseWorkbook(array $sheets): array
    {
        if (self::isRdmWorkbook($sheets)) {
            return self::parseRdmSheets($sheets);
        }

        return self::parseFlatSheet($sheets[0]['rows'] ?? []);
    }

    /**
     * @param  list<array{name: string, rows: list<list<string>>}>  $sheets
     */
    private static function isRdmWorkbook(array $sheets): bool
    {
        foreach ($sheets as $sheet) {
            $rows = $sheet['rows'];
            if (XlsxWorkbook::detectHeaderRowIndex($rows, ['NISN', 'Nama Santri']) !== null) {
                continue;
            }

            if (self::detectRdmHeaderRow($rows) !== null) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  list<array{name: string, rows: list<list<string>>}>  $sheets
     * @return list<array{
     *     sort_order: int,
     *     title: string,
     *     material_summary: ?string,
     *     threshold_score: ?int,
     *     entries: list<array{nis: string, nisn: string, score: ?int}>,
     * }>
     */
    private static function parseRdmSheets(array $sheets): array
    {
        $parsed = [];

        foreach ($sheets as $sheetPos => $sheet) {
            $sheetName = $sheet['name'];
            $rows = $sheet['rows'];
            $headerIdx = self::detectRdmHeaderRow($rows);

            if ($headerIdx === null) {
                continue;
            }

            $columns = self::resolveColumnIndexes($rows[$headerIdx]);
            if ($columns['score'] === null || ($columns['nis'] === null && $columns['nisn'] === null)) {
                continue;
            }

            $meta = self::extractMetadata(array_slice($rows, 0, $headerIdx), $sheetName);
            $entries = [];
            $hasAnyScore = false;

            foreach (array_slice($rows, $headerIdx + 1) as $rowOffset => $row) {
                $rowNumber = $headerIdx + $rowOffset + 2;
                $nis = $columns['nis'] !== null ? trim((string) ($row[$columns['nis']] ?? '')) : '';
                $nisn = $columns['nisn'] !== null ? trim((string) ($row[$columns['nisn']] ?? '')) : '';
                $rawScore = trim((string) ($row[$columns['score']] ?? ''));

                if ($nis === '' && $nisn === '' && $rawScore === '') {
                    continue;
                }

                $score = self::validateScore($rawScore, "Sheet '{$sheetName}' baris {$rowNumber}");
                if ($score !== null) {
                    $hasAnyScore = true;
                }

                $entries[] = ['nis' => $nis, 'nisn' => $nisn, 'score' => $score];
            }

            if (! $hasAnyScore && $meta['material_summary'] === null) {
                continue;
            }

            [$sortOrder, $title] = self::resolveTpIdentity($meta['raw_name'], $sheetName, $sheetPos + 1);

            $parsed[] = [
                'sort_order' => $sortOrder,
                'title' => $title,
                'material_summary' => $meta['material_summary'],
                'threshold_score' => $meta['threshold_score'],
                'entries' => $entries,
            ];
        }

        if ($parsed === []) {
            throw ValidationException::withMessages([
                'excel_file' => 'Tidak ditemukan nilai sumatif atau ringkasan materi yang terisi pada file Excel.',
            ]);
        }

        return $parsed;
    }

    /**
     * @param  list<list<string>>  $rows
     * @return list<array{
     *     sort_order: ?int,
     *     title: string,
     *     material_summary: ?string,
     *     threshold_score: ?int,
     *     entries: list<array{nis: string, nisn: string, score: ?int}>,
     * }>
     */
    private static function parseFlatSheet(array $rows): array
    {
        $headerIdx = XlsxWorkbook::detectHeaderRowIndex($rows, ['NISN', 'Nama Santri']);
        if ($headerIdx === null) {
            throw ValidationException::withMessages([
                'excel_file' => 'Header template sumatif tidak dikenali. Gunakan template hasil ekspor halaman ini atau file Sumatif RDM.',
            ]);
        }

        $scoreHeaders = array_slice($rows[$headerIdx], 4);
        $columns = [];
        foreach ($scoreHeaders as $offset => $rawTitle) {
            $title = trim($rawTitle);
            if ($title !== '') {
                $columns[$offset + 4] = ['title' => $title, 'entries' => []];
            }
        }

        if ($columns === []) {
            throw ValidationException::withMessages([
                'excel_file' => 'Tidak ditemukan kolom nilai sumatif setelah kolom L/P.',
            ]);
        }

        foreach (array_slice($rows, $headerIdx + 1) as $rowOffset => $row) {
            $rowNumber = $headerIdx + $rowOffset + 2;
            $nis = trim((string) ($row[0] ?? ''));
            $nisn = trim((string) ($row[1] ?? ''));

            if ($nis === '' && $nisn === '') {
                continue;
            }

            foreach ($columns as $colIdx => $_column) {
                $rawScore = trim((string) ($row[$colIdx] ?? ''));
                $score = self::validateScore($rawScore, "Baris {$rowNumber}");
                $columns[$colIdx]['entries'][] = ['nis' => $nis, 'nisn' => $nisn, 'score' => $score];
            }
        }

        return array_values(array_map(static fn (array $col): array => [
            'sort_order' => null,
            'title' => $col['title'],
            'material_summary' => null,
            'threshold_score' => null,
            'entries' => $col['entries'],
        ], $columns));
    }

    private static function validateScore(string $rawScore, string $context): ?int
    {
        if ($rawScore === '') {
            return null;
        }

        if (! is_numeric($rawScore) || (int) round((float) $rawScore) < 0 || (int) round((float) $rawScore) > 100) {
            throw ValidationException::withMessages([
                'excel_file' => "{$context}: Nilai '{$rawScore}' harus antara 0 dan 100.",
            ]);
        }

        return (int) round((float) $rawScore);
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private static function detectRdmHeaderRow(array $rows): ?int
    {
        return XlsxWorkbook::detectHeaderRowIndex($rows, ['Nisn', 'Nama', 'Nilai'])
            ?? XlsxWorkbook::detectHeaderRowIndex($rows, ['NIS', 'Nama', 'Nilai']);
    }

    /**
     * @param  list<string>  $headerRow
     * @return array{nis: ?int, nisn: ?int, score: ?int}
     */
    private static function resolveColumnIndexes(array $headerRow): array
    {
        $nis = null;
        $nisn = null;
        $score = null;

        foreach ($headerRow as $index => $cell) {
            $token = strtolower(trim(str_replace('*', '', $cell)));
            if ($token === 'nis') {
                $nis = $index;
            } elseif ($token === 'nisn') {
                $nisn = $index;
            } elseif ($token === 'nilai') {
                $score = $index;
            }
        }

        return ['nis' => $nis, 'nisn' => $nisn, 'score' => $score];
    }

    /**
     * @param  list<list<string>>  $metaRows
     * @return array{raw_name: string, material_summary: ?string, threshold_score: ?int}
     */
    private static function extractMetadata(array $metaRows, string $sheetName): array
    {
        $rawName = '';
        $materialSummary = null;
        $thresholdScore = null;

        foreach ($metaRows as $row) {
            $label = strtolower(trim((string) ($row[0] ?? '')));
            $value = trim((string) ($row[1] ?? ''));

            if ($label === 'nama') {
                $rawName = $value;
            } elseif ($label === 'materi' && $value !== '') {
                $decoded = trim(html_entity_decode($value, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $materialSummary = $decoded !== '' ? $decoded : null;
            } elseif ($label === 'kktp' && $value !== '') {
                $thresholdScore = self::validateScore($value, "Sheet '{$sheetName}' (KKTP)");
            }
        }

        return [
            'raw_name' => $rawName,
            'material_summary' => $materialSummary,
            'threshold_score' => $thresholdScore,
        ];
    }

    /**
     * @return array{0: int, 1: string}
     */
    private static function resolveTpIdentity(string $rawName, string $sheetName, int $fallbackNumber): array
    {
        if ($rawName !== '' && ctype_digit($rawName)) {
            $num = max(1, (int) $rawName);

            return [$num, 'TP '.$num];
        }

        if ($rawName !== '' && preg_match('/^(?:TP|SUM)\s*(\d+)$/i', $rawName, $matches) === 1) {
            $num = max(1, (int) $matches[1]);

            return [$num, 'TP '.$num];
        }

        if (preg_match('/^(?:SUM\s*)?(\d+)$/i', trim($sheetName), $matches) === 1) {
            $num = max(1, (int) $matches[1]);

            return [$num, $rawName !== '' ? $rawName : 'TP '.$num];
        }

        return [$fallbackNumber, $rawName !== '' ? $rawName : 'TP '.$fallbackNumber];
    }
}
