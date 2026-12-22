<?php

namespace App\Modules\Homeroom\Http\Controllers;

use App\Modules\Homeroom\Queries\HomeroomQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowHomeroomStudentsController
{
    public function __invoke(Request $request, HomeroomQuery $query): View
    {
        $classroomId = $request->integer('kelas') ?: null;
        $data = $query->get($request->user(), $classroomId);
        $data['students'] = TablePaginator::paginate($data['students'] ?? collect(), $request);

        return view('homeroom.students', $data);
    }
}
