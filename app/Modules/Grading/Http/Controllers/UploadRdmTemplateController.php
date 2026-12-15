<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Actions\UploadRdmTemplateAction;
use App\Modules\Grading\Http\Requests\UploadRdmTemplateRequest;
use App\Modules\Grading\Models\RdmTemplate;
use Illuminate\Http\RedirectResponse;

class UploadRdmTemplateController
{
    public function __invoke(
        UploadRdmTemplateRequest $request,
        TeachingAssignment $assignment,
        string $type,
        UploadRdmTemplateAction $action,
    ): RedirectResponse {
        $file = $request->file('template_file');
        $action->execute($assignment, $type, $file, $request->user());

        $assignment->loadMissing(['subject:id,code', 'classroom:id,name']);
        $targetRoute = $type === RdmTemplate::TYPE_SUMATIF ? 'grading.sumatif' : 'grading.sas';
        $label = $type === RdmTemplate::TYPE_SUMATIF ? 'Sumatif' : 'PAS / SAS';

        return redirect()
            ->route($targetRoute, [
                'mapel' => $assignment->subject?->code,
                'kelas' => $assignment->classroom?->name,
            ])
            ->with('status', "Template RDM {$label} berhasil disimpan dan siap digunakan untuk ekspor.");
    }
}
