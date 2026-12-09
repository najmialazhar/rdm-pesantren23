<?php

namespace App\Modules\Academic\Actions;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Students\Models\StudentEnrollment;

class CarryForwardPeriodStructureAction
{
    /**
     * Salin atau sinkronkan rombel, anggota aktif, dan pengampu mapel ke semester lain pada TA yang sama.
     */
    public function execute(AcademicPeriod $sourcePeriod, AcademicPeriod $targetPeriod): void
    {
        if ($sourcePeriod->id === $targetPeriod->id || $sourcePeriod->academic_year !== $targetPeriod->academic_year) {
            return;
        }

        $validUserIds = $this->existingUserIdsMap();

        $sourceClassrooms = EducationLevel::sortClassrooms(
            Classroom::query()
                ->where('academic_period_id', $sourcePeriod->id)
                ->get(),
        );

        foreach ($sourceClassrooms as $sourceClassroom) {
            $targetClassroom = Classroom::query()->firstOrCreate(
                [
                    'academic_period_id' => $targetPeriod->id,
                    'name' => $sourceClassroom->name,
                ],
                [
                    'curriculum_id' => $sourceClassroom->curriculum_id ?? Curriculum::ensureDefaultExists()->id,
                    'grade_level' => $sourceClassroom->grade_level,
                    'homeroom_teacher_id' => $this->resolveExistingUserId($sourceClassroom->homeroom_teacher_id, $validUserIds),
                ],
            );

            $this->copyActiveEnrollments($sourceClassroom, $targetClassroom, $targetPeriod);
            $this->copyTeachingAssignments($sourceClassroom, $targetClassroom, $targetPeriod, $validUserIds);
        }
    }

    private function copyActiveEnrollments(Classroom $sourceClassroom, Classroom $targetClassroom, AcademicPeriod $targetPeriod): void
    {
        $enrollments = StudentEnrollment::query()
            ->where('classroom_id', $sourceClassroom->id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->get();

        foreach ($enrollments as $enrollment) {
            StudentEnrollment::query()->firstOrCreate(
                [
                    'academic_period_id' => $targetPeriod->id,
                    'student_id' => $enrollment->student_id,
                ],
                [
                    'classroom_id' => $targetClassroom->id,
                    'is_active' => true,
                ],
            );
        }
    }

    /**
     * @param  array<int, int>|null  $validUserIds
     */
    public function copyTeachingAssignments(
        Classroom $sourceClassroom,
        Classroom $targetClassroom,
        AcademicPeriod $targetPeriod,
        ?array $validUserIds = null,
    ): void {
        $validUserIds ??= $this->existingUserIdsMap();
        $assignments = TeachingAssignment::query()
            ->where('classroom_id', $sourceClassroom->id)
            ->get();

        foreach ($assignments as $assignment) {
            TeachingAssignment::query()->firstOrCreate(
                [
                    'classroom_id' => $targetClassroom->id,
                    'subject_id' => $assignment->subject_id,
                ],
                [
                    'academic_period_id' => $targetPeriod->id,
                    'teacher_id' => $this->resolveExistingUserId($assignment->teacher_id, $validUserIds),
                    'weekly_hours' => $assignment->weekly_hours,
                    'weight_nh' => $assignment->weight_nh,
                    'weight_pts' => $assignment->weight_pts,
                    'weight_pas' => $assignment->weight_pas,
                    'status' => 'draft',
                    'submitted_at' => null,
                ],
            );
        }
    }

    /**
     * @return array<int, int>
     */
    private function existingUserIdsMap(): array
    {
        return array_flip(
            User::query()->pluck('id')->map(static fn ($id): int => (int) $id)->all(),
        );
    }

    /**
     * @param  array<int, int>  $validUserIds
     */
    private function resolveExistingUserId(?int $userId, array $validUserIds): ?int
    {
        return ($userId !== null && isset($validUserIds[$userId])) ? $userId : null;
    }
}
