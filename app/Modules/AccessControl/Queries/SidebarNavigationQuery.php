<?php

namespace App\Modules\AccessControl\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Homeroom\Models\Extracurricular;
use Illuminate\Support\Facades\Schema;

class SidebarNavigationQuery
{
    /**
     * Ambil daftar mapel yang diampu, ekstrakurikuler binaan, dan kelas wali untuk sidebar guru.
     *
     * @return array<string, mixed>
     */
    public function forTeacherSidebar(?User $user = null): array
    {
        $empty = [
            'subjects' => [],
            'extracurriculars' => [],
            'homeroom_classroom' => null,
        ];

        if ($user === null || ! Schema::hasTable('academic_periods')) {
            return $empty;
        }

        $activePeriod = AcademicPeriod::active();
        if ($activePeriod === null) {
            return $empty;
        }

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('teacher_id', $user->id)
            ->with(['subject:id,curriculum_id,code,name', 'subject.curriculum:id,code,name', 'classroom:id,name,grade_level'])
            ->get()
            ->filter(static fn (TeachingAssignment $assignment): bool => $assignment->subject !== null && $assignment->classroom !== null);

        $subjects = $assignments
            ->groupBy(static fn (TeachingAssignment $assignment): int => (int) $assignment->subject_id)
            ->map(static function ($group): array {
                /** @var TeachingAssignment $first */
                $first = $group->first();

                return [
                    'code' => $first->subject->code,
                    'name' => $first->subject->name,
                    'curriculum' => $first->subject->curriculum?->name,
                    'classes' => $group
                        ->sort(static function (TeachingAssignment $left, TeachingAssignment $right): int {
                            $rankCmp = EducationLevel::gradeRank((string) $left->classroom->grade_level)
                                <=> EducationLevel::gradeRank((string) $right->classroom->grade_level);

                            return $rankCmp !== 0
                                ? $rankCmp
                                : strnatcasecmp((string) $left->classroom->name, (string) $right->classroom->name);
                        })
                        ->map(static fn (TeachingAssignment $item): array => [
                            'name' => $item->classroom->name,
                            'submitted' => $item->status === 'submitted',
                        ])
                        ->values()
                        ->all(),
                ];
            })
            ->sortBy('name')
            ->values()
            ->all();

        $extracurriculars = Schema::hasTable('extracurriculars')
            ? Extracurricular::query()
                ->where('coordinator_id', $user->id)
                ->orderBy('name')
                ->get(['id', 'name'])
                ->map(static fn (Extracurricular $ekskul): array => [
                    'id' => $ekskul->id,
                    'name' => $ekskul->name,
                ])
                ->all()
            : [];

        $homeroomClassroom = Classroom::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('homeroom_teacher_id', $user->id)
            ->value('name');

        return [
            'subjects' => $subjects,
            'extracurriculars' => $extracurriculars,
            'homeroom_classroom' => $homeroomClassroom,
        ];
    }
}
