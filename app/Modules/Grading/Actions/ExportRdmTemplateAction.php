<?php

namespace App\Modules\Grading\Actions;

use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Grading\Support\RdmTemplateExportBuilder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class ExportRdmTemplateAction
{
    /**
     * Bangun file `.xlsx` hasil injeksi nilai ke salinan template RDM milik penugasan.
     *
     * @return array{binary: string, filename: string, matched_students: int}
     */
    public function execute(TeachingAssignment $assignment, string $type): array
    {
        if (! in_array($type, [RdmTemplate::TYPE_SUMATIF, RdmTemplate::TYPE_SAS], true)) {
            throw new InvalidArgumentException('Jenis template RDM tidak valid.');
        }

        $template = RdmTemplate::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('type', $type)
            ->first();

        if ($template === null || ! Storage::disk('local')->exists($template->file_path)) {
            throw ValidationException::withMessages([
                'template_file' => 'Template RDM belum tersedia untuk penugasan ini. Silakan unggah template .xlsx dari RDM terlebih dahulu.',
            ]);
        }

        $fullPath = Storage::disk('local')->path($template->file_path);

        return RdmTemplateExportBuilder::build($assignment, $type, $fullPath);
    }
}
