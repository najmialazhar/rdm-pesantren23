<?php

namespace App\Modules\Grading\Actions;

use App\Models\User;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Grading\Support\RdmTemplateInspector;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use InvalidArgumentException;
use RuntimeException;

class UploadRdmTemplateAction
{
    /**
     * Validasi dan simpan template `.xlsx` RDM per penugasan mengajar (menimpa file lama jika sudah ada).
     */
    public function execute(TeachingAssignment $assignment, string $type, UploadedFile $file, User $actor): RdmTemplate
    {
        if (! in_array($type, [RdmTemplate::TYPE_SUMATIF, RdmTemplate::TYPE_SAS], true)) {
            throw new InvalidArgumentException('Jenis template RDM tidak valid.');
        }

        $sourcePath = $file->getPathname();
        RdmTemplateInspector::validate($assignment, $type, $sourcePath);

        $binary = file_get_contents($sourcePath);
        if (! is_string($binary)) {
            throw new RuntimeException('Gagal membaca file template RDM yang diunggah.');
        }

        $targetPath = "rdm-templates/{$assignment->id}-{$type}.xlsx";
        $existing = RdmTemplate::query()
            ->where('teaching_assignment_id', $assignment->id)
            ->where('type', $type)
            ->first();

        Storage::disk('local')->put($targetPath, $binary);

        if ($existing !== null && $existing->file_path !== $targetPath) {
            Storage::disk('local')->delete($existing->file_path);
        }

        return RdmTemplate::query()->updateOrCreate(
            [
                'teaching_assignment_id' => $assignment->id,
                'type' => $type,
            ],
            [
                'file_path' => $targetPath,
                'original_filename' => $file->getClientOriginalName() ?: "{$type}-rdm.xlsx",
                'uploaded_by' => $actor->id,
            ],
        );
    }
}
