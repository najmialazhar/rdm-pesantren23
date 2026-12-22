<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Students\Queries\StudentsQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowStudentsController
{
    public function __invoke(Request $request, StudentsQuery $query): View
    {
        $classroomId = StudentsQuery::resolveClassroomId($request->query('rombel'));
        $search = trim((string) $request->query('q', ''));
        $data = $query->get($classroomId, $search);
        $data['enrollments'] = TablePaginator::paginate($data['enrollments'], $request);
        $data['perPage'] = TablePaginator::resolvePerPage($request);

        return view('students.index', $data);
    }
}
