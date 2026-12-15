<?php

namespace App\Modules\Grading\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Models\TermExamScore;
use App\Modules\Grading\Support\CompetencyNarrativeBuilder;
use App\Modules\Students\Models\StudentEnrollment;

class GradingQuery
{
    /**
     * Ambil seluruh konteks penugasan mengajar, kolom sumatif, nilai PTS/PAS, dan rekap HPA santri.
     *
     * @return array<string, mixed>
     */
    public function get(
        ?string $subjectCode = null,
        ?string $classroomName = null,
        ?User $user = null,
        ?string $tab = null,
    ): array {
        $activePeriod = AcademicPeriod::active();
        $activeTab = $tab === 'beranda' ? 'beranda' : 'penilaian';

        if ($activePeriod === null) {
            return [
                'activePeriod' => null,
                'activeTab' => $activeTab,
                'assignments' => collect(),
                'activeAssignment' => null,
                'assessments' => collect(),
                'rows' => collect(),
                'canEdit' => false,
                'canCancelSubmission' => false,
                'rdmTemplates' => collect(),
                'canManageRdmTemplate' => false,
            ];
        }

        $assignmentsQuery = TeachingAssignment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereNotNull('teacher_id')
            ->with(['subject:id,code,name', 'subject.gradeLevels:id,subject_id,grade_level,kkm', 'classroom:id,name,grade_level', 'teacher:id,name']);

        if ($user !== null) {
            $assignmentsQuery->where('teacher_id', $user->id);
        }

        $assignments = $assignmentsQuery->get()
            ->sort(static function (TeachingAssignment $left, TeachingAssignment $right): int {
                $rankCmp = EducationLevel::gradeRank((string) ($left->classroom?->grade_level ?? ''))
                    <=> EducationLevel::gradeRank((string) ($right->classroom?->grade_level ?? ''));

                if ($rankCmp !== 0) {
                    return $rankCmp;
                }

                $roomCmp = strnatcasecmp((string) ($left->classroom?->name ?? ''), (string) ($right->classroom?->name ?? ''));

                return $roomCmp !== 0
                    ? $roomCmp
                    : strnatcasecmp((string) ($left->subject?->name ?? ''), (string) ($right->subject?->name ?? ''));
            })
            ->values();

        $activeAssignment = null;
        if ($subjectCode !== null && $classroomName !== null) {
            $activeAssignment = $assignments->first(static fn (TeachingAssignment $item): bool => $item->subject?->code === $subjectCode
                && $item->classroom?->name === $classroomName);
        }
        $activeAssignment ??= $assignments->first();

        if ($activeAssignment === null) {
            return [
                'activePeriod' => $activePeriod,
                'activeTab' => $activeTab,
                'assignments' => $assignments,
                'activeAssignment' => null,
                'assessments' => collect(),
                'rows' => collect(),
                'canEdit' => false,
                'canCancelSubmission' => false,
                'rdmTemplates' => collect(),
                'canManageRdmTemplate' => false,
            ];
        }

        $assessments = $activeAssignment->sumatifAssessments()->get();
        $assessmentIds = $assessments->pluck('id')->all();

        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $activeAssignment->classroom_id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->with('student:id,nis,nisn,name,gender')
            ->get()
            ->sortBy(static fn (StudentEnrollment $enrollment): string => $enrollment->student?->name ?? '')
            ->values();

        $studentIds = $enrollments->pluck('student_id')->all();

        $sumatifScores = $assessmentIds === [] || $studentIds === []
            ? collect()
            : SumatifScore::query()
                ->whereIn('sumatif_assessment_id', $assessmentIds)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->groupBy('student_id');

        $termExamScores = $studentIds === []
            ? collect()
            : TermExamScore::query()
                ->where('teaching_assignment_id', $activeAssignment->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $finalGrades = $studentIds === []
            ? collect()
            : FinalGrade::query()
                ->where('teaching_assignment_id', $activeAssignment->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $subjectName = $activeAssignment->subject?->name ?? 'Mata Pelajaran';
        $kkm = $activeAssignment->subject?->kkmForGrade($activeAssignment->classroom?->grade_level) ?? 75;

        $rows = $enrollments->map(static function (StudentEnrollment $enrollment, int $index) use (
            $assessments,
            $sumatifScores,
            $termExamScores,
            $finalGrades,
            $subjectName,
            $kkm,
        ): array {
            $student = $enrollment->student;
            $studentDaily = $sumatifScores->get($student->id, collect())->keyBy('sumatif_assessment_id');
            $termExam = $termExamScores->get($student->id);
            $final = $finalGrades->get($student->id);

            $dailyMap = [];
            foreach ($assessments as $assessment) {
                $dailyMap[$assessment->id] = $studentDaily->get($assessment->id)?->score;
            }

            $autoCompetency = CompetencyNarrativeBuilder::build(
                subjectName: $subjectName,
                score: $final?->hpa !== null ? (int) $final->hpa : null,
                kkm: $kkm,
                assessments: $assessments,
                studentSumatif: $studentDaily,
            );
            $savedCompetency = trim((string) ($final?->competency_description ?? ''));
            $resolvedCompetency = $savedCompetency !== '' ? $savedCompetency : $autoCompetency;

            return [
                'no' => $index + 1,
                'student' => $student,
                'daily_scores' => $dailyMap,
                'pts' => $termExam?->pts_score,
                'pas' => $termExam?->pas_score,
                'rph' => $final?->rph,
                'hpa' => $final?->hpa,
                'predicate' => $final?->predicate ?? '—',
                'is_passed' => (bool) ($final?->is_passed ?? false),
                'competency' => $resolvedCompetency,
                'auto_competency' => $autoCompetency,
                'is_competency_customized' => (bool) ($final?->is_competency_customized ?? false),
            ];
        });

        $canEdit = $user !== null
            && $user->can('update', $activeAssignment)
            && $activeAssignment->status !== 'submitted';

        $canCancelSubmission = $user !== null
            && $user->can('update', $activeAssignment)
            && $activeAssignment->status === 'submitted';

        $rdmTemplates = RdmTemplate::query()
            ->where('teaching_assignment_id', $activeAssignment->id)
            ->with('uploader:id,name')
            ->get()
            ->keyBy('type');

        $canManageRdmTemplate = $user !== null
            && $user->can('manageRdmTemplate', $activeAssignment);

        return [
            'activePeriod' => $activePeriod,
            'activeTab' => $activeTab,
            'assignments' => $assignments,
            'activeAssignment' => $activeAssignment,
            'assessments' => $assessments,
            'rows' => $rows,
            'canEdit' => $canEdit,
            'canCancelSubmission' => $canCancelSubmission,
            'rdmTemplates' => $rdmTemplates,
            'canManageRdmTemplate' => $canManageRdmTemplate,
        ];
    }
}
