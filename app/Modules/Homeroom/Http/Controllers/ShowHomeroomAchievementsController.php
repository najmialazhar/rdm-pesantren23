<?php

namespace App\Modules\Homeroom\Http\Controllers;

use App\Modules\Homeroom\Queries\HomeroomQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowHomeroomAchievementsController
{
    public function __invoke(Request $request, HomeroomQuery $query): View
    {
        $classroomId = $request->integer('kelas') ?: null;
        $data = $query->get($request->user(), $classroomId);
        $data['achievements'] = TablePaginator::paginate($data['achievements'] ?? collect(), $request);

        return view('homeroom.achievements', $data);
    }
}
