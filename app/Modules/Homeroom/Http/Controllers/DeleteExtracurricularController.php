<?php

namespace App\Modules\Homeroom\Http\Controllers;

use App\Modules\Homeroom\Actions\DeleteExtracurricularAction;
use App\Modules\Homeroom\Models\Extracurricular;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;

class DeleteExtracurricularController
{
    public function __invoke(
        Extracurricular $extracurricular,
        DeleteExtracurricularAction $action,
    ): RedirectResponse {
        Gate::authorize('academic.subjects.manage');

        $name = $extracurricular->name;
        $action->execute($extracurricular);

        return redirect()
            ->route('homeroom.extracurriculars')
            ->with('status', 'Ekstrakurikuler "'.$name.'" berhasil dihapus.');
    }
}
