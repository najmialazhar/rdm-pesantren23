<?php

namespace App\Modules\Grading\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Students\Models\StudentEnrollment;

class GradingStatusQuery
{
    /**
     * Ambil monitoring status pengisian dan pengiriman nilai seluruh mapel per rombel.
     *
     * @return array<string, mixed>
     */
    public function get(?int $classroomId = null, ?User $user = null): array
    {
        $activePeriod = AcademicPeriod::active();
        if ($activePeriod === null) {
            return [
                'activePeriod' => null,
                'classrooms' => collect(),
                'selectedClassroom' => null,
                'rows' => collect(),
                'totalSubjects' => 0,
                'submittedCount' => 0,
                'progressPercent' => 0,
                'canUnlock' => false,
            ];
        }

        $classrooms = EducationLevel::sortClassrooms(
            Classroom::query()
                ->where('academic_period_id', $activePeriod->id)
                ->get(),
        );

        $selectedClassroom = $classroomId !== null
            ? $classrooms->firstWhere('id', $classroomId)
            : ($user !== null ? $classrooms->firstWhere('homeroom_teacher_id', $user->id) : null)
            ?? $classrooms->first();

        if ($selectedClassroom === null) {
            return [
                'activePeriod' => $activePeriod,
                'classrooms' => $classrooms,
                'selectedClassroom' => null,
                'rows' => collect(),
                'totalSubjects' => 0,
                'submittedCount' => 0,
                'progressPercent' => 0,
                'canUnlock' => false,
            ];
        }

        $studentCount = StudentEnrollment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $selectedClassroom->id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->count();

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $selectedClassroom->id)
            ->with(['subject:id,code,name', 'teacher:id,name'])
            ->get()
            ->sortBy(static fn (TeachingAssignment $assignment): string => $assignment->subject?->code ?? '')
            ->values();

        $filledCounts = FinalGrade::query()
            ->whereIn('teaching_assignment_id', $assignments->pluck('id')->all())
            ->whereNotNull('hpa')
            ->selectRaw('teaching_assignment_id, COUNT(*) as filled_total')
            ->groupBy('teaching_assignment_id')
            ->pluck('filled_total', 'teaching_assignment_id');

        $rows = $assignments->map(static function (TeachingAssignment $assignment) use ($filledCounts, $studentCount): array {
            $filled = (int) ($filledCounts->get($assignment->id) ?? 0);

            return [
                'assignment' => $assignment,
                'filled_count' => $filled,
                'student_count' => $studentCount,
            ];
        });

        $totalSubjects = $assignments->count();
        $submittedCount = $assignments->where('status', 'submitted')->count();
        $progressPercent = $totalSubjects > 0 ? (int) round(($submittedCount / $totalSubjects) * 100) : 0;

        return [
            'activePeriod' => $activePeriod,
            'classrooms' => $classrooms,
            'selectedClassroom' => $selectedClassroom,
            'rows' => $rows,
            'totalSubjects' => $totalSubjects,
            'submittedCount' => $submittedCount,
            'progressPercent' => $progressPercent,
            'canUnlock' => $user?->can('grading.scores.unlock') ?? false,
        ];
    }
}
