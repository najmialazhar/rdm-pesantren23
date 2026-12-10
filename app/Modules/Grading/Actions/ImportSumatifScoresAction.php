<?php

namespace App\Modules\Grading\Actions;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Support\RdmSumatifExcelParser;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ImportSumatifScoresAction
{
    public function __construct(private readonly CalculateFinalGradeAction $calculator) {}

    /**
     * Impor nilai harian/sumatif dari template Excel (1-sheet RDP atau multi-sheet RDM) dan hitung ulang RPH serta HPA.
     */
    public function execute(TeachingAssignment $assignment, string $filePath, ?string $extension): int
    {
        if ($assignment->status === 'submitted') {
            throw ValidationException::withMessages([
                'status' => 'Nilai sudah dikirim dan dikunci. Buka kunci terlebih dahulu untuk mengimpor nilai.',
            ]);
        }

        $sheets = XlsxWorkbook::readSheets($filePath, $extension);
        $parsedAssessments = RdmSumatifExcelParser::parseWorkbook($sheets);
        [$studentIdByNisn, $studentIdByNis] = $this->studentLookupMaps($assignment);

        $assignment->loadMissing(['subject.gradeLevels', 'classroom:id,grade_level']);
        $defaultKkm = (int) ($assignment->subject?->kkmForGrade($assignment->classroom?->grade_level) ?? 75);

        return DB::transaction(function () use ($assignment, $parsedAssessments, $studentIdByNisn, $studentIdByNis, $defaultKkm): int {
            $existing = $assignment->sumatifAssessments()->get();
            $byOrder = $existing->keyBy('sort_order');
            $byTitle = $existing->keyBy('title');
            $nextSort = ((int) $existing->max('sort_order')) + 1;
            $touchedStudents = [];

            foreach ($parsedAssessments as $item) {
                $assessment = ($item['sort_order'] !== null ? $byOrder->get($item['sort_order']) : null)
                    ?? $byTitle->get($item['title']);

                if ($assessment === null) {
                    $sortOrder = $item['sort_order'] ?? $nextSort++;
                    $assessment = SumatifAssessment::query()->create([
                        'teaching_assignment_id' => $assignment->id,
                        'title' => $item['title'],
                        'material_summary' => $item['material_summary'],
                        'threshold_score' => $item['threshold_score'] ?? ($item['sort_order'] !== null ? $defaultKkm : null),
                        'sort_order' => $sortOrder,
                    ]);
                } else {
                    $updates = array_filter([
                        'material_summary' => $item['material_summary'],
                        'threshold_score' => $item['threshold_score'],
                    ], static fn ($value): bool => $value !== null);

                    if ($updates !== []) {
                        $assessment->update($updates);
                    }
                }

                $byOrder->put($assessment->sort_order, $assessment);
                $byTitle->put($assessment->title, $assessment);

                foreach ($item['entries'] as $entry) {
                    $studentId = $this->resolveStudentId($entry['nisn'], $entry['nis'], $studentIdByNisn, $studentIdByNis);
                    if ($studentId === null || $entry['score'] === null) {
                        continue;
                    }

                    SumatifScore::query()->updateOrCreate(
                        [
                            'sumatif_assessment_id' => $assessment->id,
                            'student_id' => $studentId,
                        ],
                        [
                            'score' => $entry['score'],
                        ],
                    );

                    $touchedStudents[$studentId] = true;
                }
            }

            $this->calculator->execute($assignment);

            return count($touchedStudents);
        });
    }

    /**
     * @return array{0: array<string, int>, 1: array<string, int>}
     */
    private function studentLookupMaps(TeachingAssignment $assignment): array
    {
        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $assignment->academic_period_id)
            ->where('classroom_id', $assignment->classroom_id)
            ->where('is_active', true)
            ->with('student:id,nis,nisn')
            ->get();

        $studentIdByNisn = [];
        $studentIdByNis = [];
        foreach ($enrollments as $enrollment) {
            if ($enrollment->student === null) {
                continue;
            }

            $nisn = trim((string) ($enrollment->student->nisn ?? ''));
            if ($nisn !== '') {
                $studentIdByNisn[$nisn] = $enrollment->student_id;
            }

            $nis = trim((string) ($enrollment->student->nis ?? ''));
            if ($nis !== '') {
                $studentIdByNis[$nis] = $enrollment->student_id;
            }
        }

        return [$studentIdByNisn, $studentIdByNis];
    }

    /**
     * @param  array<string, int>  $studentIdByNisn
     * @param  array<string, int>  $studentIdByNis
     */
    private function resolveStudentId(string $nisn, string $nis, array $studentIdByNisn, array $studentIdByNis): ?int
    {
        if ($nisn !== '' && isset($studentIdByNisn[$nisn])) {
            return $studentIdByNisn[$nisn];
        }

        if ($nis !== '' && isset($studentIdByNis[$nis])) {
            return $studentIdByNis[$nis];
        }

        return null;
    }
}
