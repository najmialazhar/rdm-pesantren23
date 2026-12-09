<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ExportSubjectsController
{
    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('academic.subjects.manage');

        $requestedCurriculumId = $request->integer('kurikulum') ?: null;
        $curriculum = ($requestedCurriculumId !== null ? Curriculum::query()->find($requestedCurriculumId) : null)
            ?? Curriculum::ensureDefaultExists();

        $rows = DownloadSubjectTemplateController::buildRows($curriculum->id);
        $schoolTitle = Str::upper(SchoolProfile::current()->name);
        $safeCode = preg_replace('/[^A-Za-z0-9_-]+/', '-', $curriculum->code);

        return XlsxWorkbook::download(
            filename: "Export-Data-Mapel-{$safeCode}.xlsx",
            title: "EXPORT DATA MATA PELAJARAN ({$curriculum->name}) — {$schoolTitle}",
            subtitle: 'Struktur kolom sama dengan Template Import Excel. Dapat diedit lalu diimpor ulang melalui menu Import Excel.',
            headers: DownloadSubjectTemplateController::headers(),
            rows: $rows,
            emptyBorderedRows: 0,
            textColumns: DownloadSubjectTemplateController::TEXT_COLUMNS,
        );
    }
}
