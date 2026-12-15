<?php

namespace App\Modules\Grading\Support;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Models\TermExamScore;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\XlsxTemplatePatcher;
use Illuminate\Support\Collection;

class RdmTemplateExportBuilder
{
    /**
     * Suntikkan nilai santri dari penugasan ke salinan file template `.xlsx` RDM yang tersimpan.
     *
     * @return array{binary: string, filename: string, matched_students: int}
     */
    public static function build(TeachingAssignment $assignment, string $type, string $templateFullPath): array
    {
        $assignment->loadMissing(['subject:id,code,name', 'classroom:id,name']);
        $sheets = XlsxTemplatePatcher::inspectSheets($templateFullPath);
        [$studentIdByNisn, $studentIdByNis] = self::studentLookupMaps($assignment);

        $matchedStudents = [];
        $patchesBySheetPath = $type === RdmTemplate::TYPE_SUMATIF
            ? self::buildSumatifPatches($assignment, $sheets, $studentIdByNisn, $studentIdByNis, $matchedStudents)
            : self::buildSasPatches($assignment, $sheets, $studentIdByNisn, $studentIdByNis, $matchedStudents);

        $binary = XlsxTemplatePatcher::patchFile($templateFullPath, $patchesBySheetPath);

        $code = $assignment->subject?->code ?? 'MAPEL';
        $room = $assignment->classroom?->name ?? 'KELAS';
        $prefix = $type === RdmTemplate::TYPE_SUMATIF ? 'RDM-Sumatif-' : 'RDM-PAS-SAS-';
        $safeFilename = $prefix.preg_replace('/[^A-Za-z0-9_-]+/', '-', $code.'-'.$room).'.xlsx';

        return [
            'binary' => $binary,
            'filename' => $safeFilename,
            'matched_students' => count($matchedStudents),
        ];
    }

    /**
     * @param  list<array{name: string, path: string, rows: array<int, array<int, string>>}>  $sheets
     * @param  array<string, int>  $studentIdByNisn
     * @param  array<string, int>  $studentIdByNis
     * @param  array<int, bool>  $matchedStudents
     * @return array<string, list<array{row: int, col: int, value: string|int|float|null}>>
     */
    private static function buildSumatifPatches(
        TeachingAssignment $assignment,
        array $sheets,
        array $studentIdByNisn,
        array $studentIdByNis,
        array &$matchedStudents,
    ): array {
        $assessments = $assignment->sumatifAssessments()->get()->values();
        $byOrder = $assessments->keyBy('sort_order');
        $byTitle = $assessments->keyBy('title');

        $scoresByStudent = $assessments->isEmpty()
            ? collect()
            : SumatifScore::query()
                ->whereIn('sumatif_assessment_id', $assessments->pluck('id')->all())
                ->whereIn('student_id', array_values(array_unique(array_merge($studentIdByNisn, $studentIdByNis))))
                ->get()
                ->groupBy('student_id');

        $patchesBySheetPath = [];
        $sumatifSeq = 0;

        foreach ($sheets as $sheet) {
            $structure = RdmTemplateInspector::detectSheetStructure($sheet['rows'], RdmTemplate::TYPE_SUMATIF);
            if ($structure === null || $structure['score_col'] === null) {
                continue;
            }

            $sumatifSeq++;
            $headerRow = (int) $structure['header_row'];
            $meta = self::extractMetaTargets($sheet['rows'], $headerRow);
            $assessment = self::resolveAssessment($meta['raw_name'], $sheet['name'], $sumatifSeq, $assessments, $byOrder, $byTitle);

            if ($assessment === null) {
                continue;
            }

            $sheetPatches = [];
            if ($meta['materi_target'] !== null && filled($assessment->material_summary)) {
                $sheetPatches[] = [
                    'row' => $meta['materi_target']['row'],
                    'col' => $meta['materi_target']['col'],
                    'value' => (string) $assessment->material_summary,
                ];
            }

            if ($meta['kktp_target'] !== null && $assessment->threshold_score !== null) {
                $sheetPatches[] = [
                    'row' => $meta['kktp_target']['row'],
                    'col' => $meta['kktp_target']['col'],
                    'value' => (int) $assessment->threshold_score,
                ];
            }

            foreach ($sheet['rows'] as $rowNum => $row) {
                if ($rowNum <= $headerRow) {
                    continue;
                }

                $studentId = self::resolveRowStudentId($row, $structure['nisn_col'], $structure['nis_col'], $studentIdByNisn, $studentIdByNis);
                if ($studentId === null) {
                    continue;
                }

                $matchedStudents[$studentId] = true;
                $score = $scoresByStudent->get($studentId, collect())
                    ->firstWhere('sumatif_assessment_id', $assessment->id)?->score;

                $sheetPatches[] = [
                    'row' => $rowNum,
                    'col' => $structure['score_col'],
                    'value' => $score !== null ? (int) $score : null,
                ];
            }

            if ($sheetPatches !== []) {
                $patchesBySheetPath[$sheet['path']] = $sheetPatches;
            }
        }

        return $patchesBySheetPath;
    }

    /**
     * @param  list<array{name: string, path: string, rows: array<int, array<int, string>>}>  $sheets
     * @param  array<string, int>  $studentIdByNisn
     * @param  array<string, int>  $studentIdByNis
     * @param  array<int, bool>  $matchedStudents
     * @return array<string, list<array{row: int, col: int, value: string|int|float|null}>>
     */
    private static function buildSasPatches(
        TeachingAssignment $assignment,
        array $sheets,
        array $studentIdByNisn,
        array $studentIdByNis,
        array &$matchedStudents,
    ): array {
        $studentIds = array_values(array_unique(array_merge($studentIdByNisn, $studentIdByNis)));
        $examScores = $studentIds === []
            ? collect()
            : TermExamScore::query()
                ->where('teaching_assignment_id', $assignment->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $patchesBySheetPath = [];

        foreach ($sheets as $sheet) {
            $structure = RdmTemplateInspector::detectSheetStructure($sheet['rows'], RdmTemplate::TYPE_SAS);
            if ($structure === null) {
                continue;
            }

            $headerRow = (int) $structure['header_row'];
            $sheetPatches = [];

            foreach ($sheet['rows'] as $rowNum => $row) {
                if ($rowNum <= $headerRow) {
                    continue;
                }

                $studentId = self::resolveRowStudentId($row, $structure['nisn_col'], $structure['nis_col'], $studentIdByNisn, $studentIdByNis);
                if ($studentId === null) {
                    continue;
                }

                $matchedStudents[$studentId] = true;
                $exam = $examScores->get($studentId);

                if ($structure['pts_col'] !== null) {
                    $sheetPatches[] = [
                        'row' => $rowNum,
                        'col' => $structure['pts_col'],
                        'value' => $exam?->pts_score !== null ? (int) $exam->pts_score : null,
                    ];
                }

                if ($structure['pas_col'] !== null) {
                    $sheetPatches[] = [
                        'row' => $rowNum,
                        'col' => $structure['pas_col'],
                        'value' => $exam?->pas_score !== null ? (int) $exam->pas_score : null,
                    ];
                } elseif ($structure['nilai_col'] !== null) {
                    $sheetPatches[] = [
                        'row' => $rowNum,
                        'col' => $structure['nilai_col'],
                        'value' => $exam?->pas_score !== null ? (int) $exam->pas_score : null,
                    ];
                }
            }

            if ($sheetPatches !== []) {
                $patchesBySheetPath[$sheet['path']] = $sheetPatches;
            }
        }

        return $patchesBySheetPath;
    }

    /**
     * @param  array<int, array<int, string>>  $rows
     * @return array{raw_name: string, materi_target: ?array{row: int, col: int}, kktp_target: ?array{row: int, col: int}}
     */
    private static function extractMetaTargets(array $rows, int $headerRow): array
    {
        $rawName = '';
        $materiTarget = null;
        $kktpTarget = null;

        foreach ($rows as $rowNum => $row) {
            if ($rowNum >= $headerRow) {
                continue;
            }

            foreach ($row as $colIndex => $cell) {
                $label = rtrim(RdmTemplateInspector::normalizeHeaderToken($cell), ': ');
                if ($label === 'nama' && $rawName === '') {
                    $rawName = trim((string) ($row[$colIndex + 1] ?? ''));
                } elseif (in_array($label, ['materi', 'lingkup materi'], true) && $materiTarget === null) {
                    $materiTarget = ['row' => $rowNum, 'col' => $colIndex + 1];
                } elseif (in_array($label, ['kktp', 'kkm'], true) && $kktpTarget === null) {
                    $kktpTarget = ['row' => $rowNum, 'col' => $colIndex + 1];
                }
            }
        }

        return [
            'raw_name' => $rawName,
            'materi_target' => $materiTarget,
            'kktp_target' => $kktpTarget,
        ];
    }

    /**
     * @param  Collection<int, SumatifAssessment>  $assessments
     * @param  Collection<int, SumatifAssessment>  $byOrder
     * @param  Collection<string, SumatifAssessment>  $byTitle
     */
    private static function resolveAssessment(
        string $rawName,
        string $sheetName,
        int $seq,
        Collection $assessments,
        Collection $byOrder,
        Collection $byTitle,
    ): ?SumatifAssessment {
        $sortOrder = $seq;
        $title = 'TP '.$seq;
        $hasExplicitNumber = false;

        if ($rawName !== '' && ctype_digit($rawName)) {
            $sortOrder = max(1, (int) $rawName);
            $title = 'TP '.$sortOrder;
            $hasExplicitNumber = true;
        } elseif ($rawName !== '' && preg_match('/^(?:TP|SUM)\s*(\d+)$/i', $rawName, $matches) === 1) {
            $sortOrder = max(1, (int) $matches[1]);
            $title = 'TP '.$sortOrder;
            $hasExplicitNumber = true;
        } elseif (preg_match('/^(?:SUM\s*)?(\d+)$/i', trim($sheetName), $matches) === 1) {
            $sortOrder = max(1, (int) $matches[1]);
            $title = $rawName !== '' ? $rawName : 'TP '.$sortOrder;
            $hasExplicitNumber = true;
        } elseif ($rawName !== '') {
            $title = $rawName;
        }

        $matched = $byOrder->get($sortOrder) ?? $byTitle->get($title);
        if ($matched !== null || $hasExplicitNumber) {
            return $matched;
        }

        return $assessments->get($seq - 1);
    }

    /**
     * @return array{0: array<string, int>, 1: array<string, int>}
     */
    private static function studentLookupMaps(TeachingAssignment $assignment): array
    {
        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $assignment->academic_period_id)
            ->where('classroom_id', $assignment->classroom_id)
            ->where('is_active', true)
            ->with('student:id,nis,nisn')
            ->get();

        $byNisn = [];
        $byNis = [];
        foreach ($enrollments as $enrollment) {
            if ($enrollment->student === null) {
                continue;
            }

            $nisn = trim((string) ($enrollment->student->nisn ?? ''));
            if ($nisn !== '') {
                $byNisn[$nisn] = $enrollment->student_id;
            }

            $nis = trim((string) ($enrollment->student->nis ?? ''));
            if ($nis !== '') {
                $byNis[$nis] = $enrollment->student_id;
            }
        }

        return [$byNisn, $byNis];
    }

    /**
     * @param  array<int, string>  $row
     * @param  array<string, int>  $byNisn
     * @param  array<string, int>  $byNis
     */
    private static function resolveRowStudentId(
        array $row,
        ?int $nisnCol,
        ?int $nisCol,
        array $byNisn,
        array $byNis,
    ): ?int {
        $nisn = $nisnCol !== null ? trim((string) ($row[$nisnCol] ?? '')) : '';
        if ($nisn !== '' && isset($byNisn[$nisn])) {
            return $byNisn[$nisn];
        }

        $nis = $nisCol !== null ? trim((string) ($row[$nisCol] ?? '')) : '';
        if ($nis !== '' && isset($byNis[$nis])) {
            return $byNis[$nis];
        }

        return null;
    }
}
