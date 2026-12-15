<?php

namespace App\Modules\Grading\Support;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\XlsxTemplatePatcher;
use Illuminate\Validation\ValidationException;
use Throwable;

class RdmTemplateInspector
{
    /**
     * Validasi struktur sheet dan kecocokan santri pada file template `.xlsx` RDM sebelum disimpan.
     */
    public static function validate(TeachingAssignment $assignment, string $type, string $filePath): void
    {
        try {
            $sheets = XlsxTemplatePatcher::inspectSheets($filePath);
        } catch (Throwable $e) {
            throw ValidationException::withMessages([
                'template_file' => $e->getMessage(),
            ]);
        }

        $matchedSheets = [];
        foreach ($sheets as $sheet) {
            $structure = self::detectSheetStructure($sheet['rows'], $type);
            if ($structure !== null) {
                $matchedSheets[] = ['rows' => $sheet['rows'], 'structure' => $structure];
            }
        }

        if ($matchedSheets === []) {
            $label = $type === RdmTemplate::TYPE_SUMATIF ? 'Sumatif' : 'PAS / SAS';
            throw ValidationException::withMessages([
                'template_file' => "Header template RDM {$label} tidak dikenali. Pastikan file memiliki kolom NISN/NIS dan kolom nilai (Nilai / PTS / PAS).",
            ]);
        }

        self::validateClassroomStudentMatch($assignment, $matchedSheets);
    }

    /**
     * Deteksi baris header dan indeks kolom kunci (NIS, NISN, dan target nilai) secara dinamis.
     *
     * @param  array<int, array<int, string>>  $rows
     * @return array{
     *     header_row: int,
     *     nis_col: ?int,
     *     nisn_col: ?int,
     *     score_col: ?int,
     *     pts_col: ?int,
     *     pas_col: ?int,
     *     nilai_col: ?int,
     * }|null
     */
    public static function detectSheetStructure(array $rows, string $type): ?array
    {
        ksort($rows);

        foreach ($rows as $rowNumber => $row) {
            $nisCol = null;
            $nisnCol = null;
            $scoreCol = null;
            $ptsCol = null;
            $pasCol = null;
            $nilaiCol = null;

            foreach ($row as $colIndex => $cell) {
                $token = self::normalizeHeaderToken($cell);
                if ($token === '') {
                    continue;
                }

                if ($nisCol === null && in_array($token, ['nis', 'nis santri', 'nis siswa'], true)) {
                    $nisCol = $colIndex;
                } elseif ($nisnCol === null && in_array($token, ['nisn', 'nisn santri', 'nisn siswa'], true)) {
                    $nisnCol = $colIndex;
                } elseif ($type === RdmTemplate::TYPE_SUMATIF && $scoreCol === null && in_array($token, ['nilai', 'nilai sumatif', 'nilai akhir', 'skor', 'nilai harian'], true)) {
                    $scoreCol = $colIndex;
                } elseif ($type === RdmTemplate::TYPE_SAS) {
                    if ($ptsCol === null && in_array($token, ['pts', 'nilai pts', 'uts', 'nilai uts'], true)) {
                        $ptsCol = $colIndex;
                    } elseif ($pasCol === null && in_array($token, ['pas', 'sas', 'nilai pas', 'nilai sas', 'nilai pas / sas', 'pas / sas', 'pas/sas', 'uas', 'nilai uas'], true)) {
                        $pasCol = $colIndex;
                    } elseif ($nilaiCol === null && in_array($token, ['nilai', 'nilai ujian', 'nilai akhir', 'skor'], true)) {
                        $nilaiCol = $colIndex;
                    }
                }
            }

            if ($nisCol === null && $nisnCol === null) {
                continue;
            }

            if ($type === RdmTemplate::TYPE_SUMATIF && $scoreCol !== null) {
                return [
                    'header_row' => $rowNumber,
                    'nis_col' => $nisCol,
                    'nisn_col' => $nisnCol,
                    'score_col' => $scoreCol,
                    'pts_col' => null,
                    'pas_col' => null,
                    'nilai_col' => null,
                ];
            }

            if ($type === RdmTemplate::TYPE_SAS && ($ptsCol !== null || $pasCol !== null || $nilaiCol !== null)) {
                return [
                    'header_row' => $rowNumber,
                    'nis_col' => $nisCol,
                    'nisn_col' => $nisnCol,
                    'score_col' => null,
                    'pts_col' => $ptsCol,
                    'pas_col' => $pasCol,
                    'nilai_col' => $nilaiCol,
                ];
            }
        }

        return null;
    }

    /**
     * @param  list<array{rows: array<int, array<int, string>>, structure: array<string, ?int>}>  $matchedSheets
     */
    private static function validateClassroomStudentMatch(TeachingAssignment $assignment, array $matchedSheets): void
    {
        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $assignment->academic_period_id)
            ->where('classroom_id', $assignment->classroom_id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->with('student:id,nis,nisn')
            ->get();

        if ($enrollments->isEmpty()) {
            return;
        }

        $knownNisn = [];
        $knownNis = [];
        foreach ($enrollments as $enrollment) {
            $nisn = trim((string) ($enrollment->student?->nisn ?? ''));
            if ($nisn !== '') {
                $knownNisn[$nisn] = true;
            }
            $nis = trim((string) ($enrollment->student?->nis ?? ''));
            if ($nis !== '') {
                $knownNis[$nis] = true;
            }
        }

        $templateHasStudentIds = false;
        $matchedCount = 0;

        foreach ($matchedSheets as $sheet) {
            $headerRow = (int) $sheet['structure']['header_row'];
            $nisnCol = $sheet['structure']['nisn_col'];
            $nisCol = $sheet['structure']['nis_col'];

            foreach ($sheet['rows'] as $rowNum => $row) {
                if ($rowNum <= $headerRow) {
                    continue;
                }

                $nisn = $nisnCol !== null ? trim((string) ($row[$nisnCol] ?? '')) : '';
                $nis = $nisCol !== null ? trim((string) ($row[$nisCol] ?? '')) : '';

                if ($nisn === '' && $nis === '') {
                    continue;
                }

                $templateHasStudentIds = true;
                if (($nisn !== '' && isset($knownNisn[$nisn])) || ($nis !== '' && isset($knownNis[$nis]))) {
                    $matchedCount++;
                }
            }
        }

        if ($templateHasStudentIds && $matchedCount === 0) {
            $assignment->loadMissing('classroom:id,name');
            $roomName = $assignment->classroom?->name ?? 'kelas ini';

            throw ValidationException::withMessages([
                'template_file' => "Template RDM tidak cocok dengan daftar santri di {$roomName}. Pastikan Anda mengunggah template untuk rombel yang sesuai.",
            ]);
        }
    }

    public static function normalizeHeaderToken(string $cell): string
    {
        $cleaned = str_replace('*', '', $cell);
        $cleaned = preg_replace('/\s+/', ' ', trim($cleaned)) ?? '';

        return strtolower($cleaned);
    }
}
