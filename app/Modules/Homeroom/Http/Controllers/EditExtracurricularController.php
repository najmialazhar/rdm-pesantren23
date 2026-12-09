<?php

namespace App\Modules\Homeroom\Http\Controllers;

use App\Models\User;
use App\Modules\Homeroom\Models\Extracurricular;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class EditExtracurricularController
{
    public function __invoke(Extracurricular $extracurricular): View
    {
        Gate::authorize('academic.subjects.manage');

        return view('homeroom.extracurriculars-edit', [
            'extracurricular' => $extracurricular,
            'teachers' => User::query()->assignableAsTeacher()->orderBy('name')->get(['id', 'name']),
        ]);
    }
}
