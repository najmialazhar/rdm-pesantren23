<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Actions\UnlockAssignmentScoresAction;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class CancelAssignmentSubmissionController
{
    public function __invoke(
        TeachingAssignment $assignment,
        UnlockAssignmentScoresAction $action,
    ): RedirectResponse {
        Gate::authorize('update', $assignment);

        $action->execute($assignment);
        $assignment->loadMissing(['subject:id,code,name', 'classroom:id,name']);

        return redirect()
            ->route('grading.index', [
                'mapel' => $assignment->subject?->code,
                'kelas' => $assignment->classroom?->name,
            ])
            ->with('status', 'Pengiriman nilai '.$assignment->subject?->name.' ('.$assignment->classroom?->name.') dibatalkan. Nilai kini dapat diubah kembali.');
    }
}
