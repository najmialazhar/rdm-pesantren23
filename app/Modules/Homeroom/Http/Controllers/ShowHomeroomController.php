<?php

namespace App\Modules\Homeroom\Http\Controllers;

use App\Modules\Homeroom\Queries\HomeroomQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowHomeroomController
{
    public function __invoke(Request $request, HomeroomQuery $query): View
    {
        $classroomId = $request->integer('kelas') ?: null;
        $data = $query->get($request->user(), $classroomId);
        $data['subjectProgress'] = TablePaginator::paginate($data['subjectProgress'] ?? collect(), $request, 'page', 'per_page');
        $data['students'] = TablePaginator::paginate($data['students'] ?? collect(), $request, 'students_page', 'students_per_page');

        return view('homeroom.index', $data);
    }
}
