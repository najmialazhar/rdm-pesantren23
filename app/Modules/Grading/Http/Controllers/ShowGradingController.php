<?php

namespace App\Modules\Grading\Http\Controllers;

use App\Modules\Grading\Queries\GradingQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowGradingController
{
    public function __invoke(Request $request, GradingQuery $query): View
    {
        $subject = $request->query('mapel');
        $classroom = $request->query('kelas');
        $tab = $request->query('tab');

        $data = $query->get(
            subjectCode: is_string($subject) ? $subject : null,
            classroomName: is_string($classroom) ? $classroom : null,
            user: $request->user(),
            tab: is_string($tab) ? $tab : null,
        );
        $data['paginatedRows'] = TablePaginator::paginate($data['rows'] ?? collect(), $request);

        return view('grading.index', $data);
    }
}
