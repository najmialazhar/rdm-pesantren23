<?php

namespace App\Modules\ReportCards\Http\Controllers;

use App\Modules\ReportCards\Queries\RankingQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowReportCardRankingsController
{
    public function __invoke(Request $request, RankingQuery $query): View
    {
        $periodId = $request->integer('periode') ?: null;
        $scope = $request->string('cakupan')->trim()->value() ?: null;
        $gradeLevel = $request->string('tingkat')->trim()->value() ?: null;
        $classroomId = $request->integer('kelas') ?: null;
        $search = $request->string('q')->trim()->value() ?: null;

        $data = $query->get(
            $request->user(),
            $scope,
            $gradeLevel,
            $classroomId,
            $search,
            $periodId,
        );
        $data['filteredRows'] = TablePaginator::paginate($data['filteredRows'], $request);
        $data['perPage'] = TablePaginator::resolvePerPage($request);

        return view('report-cards.rankings', $data);
    }
}
