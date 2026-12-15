<?php

namespace App\Modules\ReportCards\Actions;

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use Illuminate\Support\Facades\Gate;

class AuthorizeReportCardRankingAction
{
    /**
     * Pastikan pengguna berwenang melihat, mencetak, atau mengekspor peringkat sesuai cakupan kelas atau paralel.
     */
    public function execute(User $user, string $scope, ?Classroom $classroom = null): void
    {
        if (! $user->can('report_cards.ledger.view')) {
            abort(403);
        }

        if ($scope === 'paralel') {
            $hasSchoolWideAccess = $user->can('academic.settings.manage')
                || $user->can('access_control.users.manage')
                || $user->can('report_cards.ledger.view_all');

            abort_unless($hasSchoolWideAccess, 403);

            return;
        }

        if ($classroom !== null) {
            Gate::authorize('viewLedger', $classroom);
        }
    }
}
