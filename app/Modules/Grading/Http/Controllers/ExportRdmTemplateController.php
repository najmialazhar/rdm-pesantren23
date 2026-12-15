<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Actions\ExportRdmTemplateAction;
use App\Modules\Grading\Models\RdmTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportRdmTemplateController
{
    public function __invoke(
        TeachingAssignment $assignment,
        string $type,
        ExportRdmTemplateAction $action,
    ): StreamedResponse|RedirectResponse {
        Gate::authorize('view', $assignment);

        try {
            $result = $action->execute($assignment, $type);
        } catch (ValidationException $e) {
            $assignment->loadMissing(['subject:id,code', 'classroom:id,name']);
            $targetRoute = $type === RdmTemplate::TYPE_SUMATIF ? 'grading.sumatif' : 'grading.sas';

            return redirect()
                ->route($targetRoute, [
                    'mapel' => $assignment->subject?->code,
                    'kelas' => $assignment->classroom?->name,
                ])
                ->withErrors($e->errors());
        }

        $binary = $result['binary'];

        return response()->streamDownload(static function () use ($binary): void {
            echo $binary;
        }, $result['filename'], [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }
}
