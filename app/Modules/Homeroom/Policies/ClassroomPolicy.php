<?php

namespace App\Modules\Homeroom\Policies;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;

class ClassroomPolicy
{
    public function manage(User $user, Classroom $classroom): bool
    {
        $activePeriodId = AcademicPeriod::active()?->id;

        return $activePeriodId !== null
            && (int) $classroom->academic_period_id === (int) $activePeriodId
            && (int) $classroom->homeroom_teacher_id === (int) $user->id;
    }

    public function exportReportCards(User $user, Classroom $classroom): bool
    {
        if (! $user->can('report_cards.pdf.export')) {
            return false;
        }

        if ($this->hasSchoolWideAcademicAccess($user)) {
            return true;
        }

        return $classroom->homeroom_teacher_id === $user->id;
    }

    public function viewLedger(User $user, Classroom $classroom): bool
    {
        if (! $user->can('report_cards.ledger.view')) {
            return false;
        }

        if ($this->hasSchoolWideAcademicAccess($user) || $user->can('report_cards.ledger.view_all')) {
            return true;
        }

        return $classroom->homeroom_teacher_id === $user->id;
    }

    private function hasSchoolWideAcademicAccess(User $user): bool
    {
        return $user->can('academic.settings.manage') || $user->can('access_control.users.manage');
    }
}
