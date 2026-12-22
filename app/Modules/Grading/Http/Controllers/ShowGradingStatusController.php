<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Grading\Queries\GradingStatusQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowGradingStatusController
{
    public function __invoke(Request $request, GradingStatusQuery $query): View
    {
        $classroomId = $request->integer('kelas') ?: null;
        $data = $query->get($classroomId, $request->user());
        $data['rows'] = TablePaginator::paginate($data['rows'], $request);

        return view('grading.status', $data);
    }
}
