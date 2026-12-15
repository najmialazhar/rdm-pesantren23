<?php

namespace App\Modules\Grading\Actions;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\RdmTemplate;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;

class DeleteRdmTemplateAction
{
    /**
     * Hapus file dan metadata template RDM tersimpan untuk penugasan mengajar tertentu.
     */
    public function execute(TeachingAssignment $assignment, string $type): void
    {
        if (! in_array($type, [RdmTemplate::TYPE_SUMATIF, RdmTemplate::TYPE_SAS], true)) {
            throw new InvalidArgumentException('Jenis template RDM tidak valid.');
        }

        $template = RdmTemplate::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('type', $type)
            ->first();

        if ($template === null) {
            return;
        }

        if (Storage::disk('local')->exists($template->file_path)) {
            Storage::disk('local')->delete($template->file_path);
        }

        $template->delete();
    }
}
