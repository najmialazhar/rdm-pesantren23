<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportSumatifExcelController
{
    public function __invoke(Request $request, TeachingAssignment $assignment): StreamedResponse
    {
        Gate::authorize('view', $assignment);

        $assignment->loadMissing(['subject:id,code,name', 'subject.gradeLevels', 'classroom:id,name,grade_level']);
        $assessments = $assignment->sumatifAssessments()->get();
        $defaultKkm = (int) ($assignment->subject?->kkmForGrade($assignment->classroom?->grade_level) ?? 75);

        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $assignment->academic_period_id)
            ->where('classroom_id', $assignment->classroom_id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->with('student:id,nis,nisn,name,gender')
            ->get()
            ->sortBy(static fn (StudentEnrollment $enrollment): string => $enrollment->student?->name ?? '')
            ->values();

        $scoresByStudent = $assessments->isEmpty() || $enrollments->isEmpty()
            ? collect()
            : SumatifScore::query()
                ->whereIn('sumatif_assessment_id', $assessments->pluck('id')->all())
                ->whereIn('student_id', $enrollments->pluck('student_id')->all())
                ->get()
                ->groupBy('student_id');

        $code = $assignment->subject?->code ?? 'MAPEL';
        $room = $assignment->classroom?->name ?? 'KELAS';
        $subjectName = $assignment->subject?->name ?? 'Mata Pelajaran';
        $safeFilename = 'Template-Nilai-Sumatif-'.preg_replace('/[^A-Za-z0-9_-]+/', '-', $code.'-'.$room).'.xlsx';

        if ($request->query('format') === 'flat') {
            return $this->downloadFlatWorkbook($safeFilename, $subjectName, $room, $assessments, $enrollments, $scoresByStudent);
        }

        $tpConfigs = $assessments->isNotEmpty()
            ? $assessments->values()->map(static fn ($assessment, int $idx): array => [
                'id' => $assessment->id,
                'tp_number' => (int) ($assessment->sort_order ?: ($idx + 1)),
                'material' => (string) ($assessment->material_summary ?? ''),
                'kktp' => (int) ($assessment->threshold_score ?? $defaultKkm),
            ])->all()
            : array_map(static fn (int $num): array => [
                'id' => null,
                'tp_number' => $num,
                'material' => '',
                'kktp' => $defaultKkm,
            ], [1, 2, 3]);

        $sheets = [];
        foreach ($tpConfigs as $config) {
            $studentRows = [];
            foreach ($enrollments as $rowIndex => $enrollment) {
                $student = $enrollment->student;
                $score = $config['id'] !== null
                    ? $scoresByStudent->get($student->id, collect())->firstWhere('sumatif_assessment_id', $config['id'])?->score
                    : null;

                $studentRows[] = [
                    $rowIndex + 1,
                    '',
                    $student->nis ?? '',
                    $student->nisn ?? '',
                    $student->name,
                    $score !== null ? (int) $score : '',
                ];
            }

            $sheets[] = [
                'name' => 'SUM '.$config['tp_number'],
                'headerRowIndex' => 5,
                'textColumns' => [1, 2, 3],
                'rawRows' => array_merge([
                    ["Nilai Sumatif-{$room}-{$subjectName}", '', '', '', '', ''],
                    ['Nama', (string) $config['tp_number'], '', 'Kelas/Mapel:', "{$room}/{$subjectName}", ''],
                    ['Materi', $config['material'], '', '', '', ''],
                    ['', '', '', '', '', ''],
                    ['KKTP', $config['kktp'], '', '', '', ''],
                    ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                ], $studentRows),
            ];
        }

        return XlsxWorkbook::downloadMultiSheet($safeFilename, $sheets);
    }

    private function downloadFlatWorkbook(
        string $filename,
        string $subjectName,
        string $room,
        mixed $assessments,
        mixed $enrollments,
        mixed $scoresByStudent,
    ): StreamedResponse {
        $assessmentTitles = $assessments->isNotEmpty()
            ? $assessments->pluck('title')->all()
            : ['Sumatif 1', 'Sumatif 2', 'Sumatif 3'];

        $rows = $enrollments->map(static function (StudentEnrollment $enrollment) use ($assessments, $assessmentTitles, $scoresByStudent): array {
            $student = $enrollment->student;
            $studentScores = $scoresByStudent->get($student->id, collect())->keyBy('sumatif_assessment_id');
            $row = [$student->nis ?? '', $student->nisn ?? '', $student->name, $student->gender];

            foreach ($assessments->isEmpty() ? $assessmentTitles : $assessments as $item) {
                $row[] = $assessments->isEmpty() ? '' : ($studentScores->get($item->id)?->score ?? '');
            }

            return $row;
        })->all();

        return XlsxWorkbook::download(
            filename: $filename,
            title: "TEMPLATE NILAI SUMATIF ({$subjectName} — {$room})",
            subtitle: 'Isi nilai angka bulat 0-100 pada kolom Sumatif. Jangan mengubah NISN santri.',
            headers: array_merge(['NIS', 'NISN *', 'Nama Santri', 'L/P'], $assessmentTitles),
            rows: $rows,
            emptyBorderedRows: 0,
            textColumns: [0, 1],
        );
    }
}
