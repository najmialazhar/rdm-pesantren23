<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Actions\DeleteRdmTemplateAction;
use App\Modules\Grading\Models\RdmTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DeleteRdmTemplateController
{
    public function __invoke(
        TeachingAssignment $assignment,
        string $type,
        DeleteRdmTemplateAction $action,
    ): RedirectResponse {
        Gate::authorize('manageRdmTemplate', $assignment);

        $action->execute($assignment, $type);

        $assignment->loadMissing(['subject:id,code', 'classroom:id,name']);
        $targetRoute = $type === RdmTemplate::TYPE_SUMATIF ? 'grading.sumatif' : 'grading.sas';
        $label = $type === RdmTemplate::TYPE_SUMATIF ? 'Sumatif' : 'PAS / SAS';

        return redirect()
            ->route($targetRoute, [
                'mapel' => $assignment->subject?->code,
                'kelas' => $assignment->classroom?->name,
            ])
            ->with('status', "Template RDM {$label} tersimpan telah dihapus.");
    }
}
