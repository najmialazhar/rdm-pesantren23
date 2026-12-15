<?php

namespace App\Modules\Grading\Policies;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\TeachingAssignment;

class TeachingAssignmentPolicy
{
    public function view(User $user, TeachingAssignment $assignment): bool
    {
        return $assignment->teacher_id === $user->id
            || $user->can('academic.subjects.manage')
            || $user->can('homeroom.progress.view');
    }

    public function update(User $user, TeachingAssignment $assignment): bool
    {
        return $user->can('grading.scores.input')
            && (int) $assignment->teacher_id === (int) $user->id
            && $this->isActivePeriod($assignment->academic_period_id);
    }

    public function manageRdmTemplate(User $user, TeachingAssignment $assignment): bool
    {
        return $this->isActivePeriod($assignment->academic_period_id)
            && (
                ($user->can('grading.scores.input') && (int) $assignment->teacher_id === (int) $user->id)
                || $user->can('academic.subjects.manage')
            );
    }

    public function unlock(User $user, TeachingAssignment $assignment): bool
    {
        if (! $user->can('grading.scores.unlock')) {
            return false;
        }

        if ($user->can('academic.settings.manage') || $user->can('access_control.users.manage')) {
            return true;
        }

        $assignment->loadMissing('classroom:id,homeroom_teacher_id,academic_period_id');

        return $assignment->classroom !== null
            && (int) $assignment->classroom->homeroom_teacher_id === (int) $user->id
            && $this->isActivePeriod($assignment->academic_period_id);
    }

    private function isActivePeriod(?int $periodId): bool
    {
        $activePeriodId = AcademicPeriod::active()?->id;

        return $activePeriodId !== null && $periodId !== null && (int) $periodId === (int) $activePeriodId;
    }
}
