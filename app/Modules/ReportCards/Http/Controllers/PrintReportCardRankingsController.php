<?php

namespace App\Modules\ReportCards\Http\Controllers;

use App\Modules\Academic\Models\Classroom;
use App\Modules\ReportCards\Actions\AuthorizeReportCardRankingAction;
use App\Modules\ReportCards\Queries\RankingQuery;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class PrintReportCardRankingsController
{
    public function __invoke(
        Request $request,
        RankingQuery $query,
        AuthorizeReportCardRankingAction $authorizer,
    ): View {
        $requestedScope = $request->string('cakupan')->trim()->value() ?: 'kelas';
        $periodId = $request->integer('periode') ?: null;
        $gradeLevel = $request->string('tingkat')->trim()->value() ?: null;
        $classroomId = $request->integer('kelas') ?: null;
        $search = $request->string('q')->trim()->value() ?: null;

        $requestedClassroom = $classroomId !== null ? Classroom::query()->findOrFail($classroomId) : null;
        $authorizer->execute($request->user(), $requestedScope, $requestedClassroom);

        $data = $query->get(
            $request->user(),
            $requestedScope,
            $gradeLevel,
            $classroomId,
            $search,
            $periodId,
        );

        if ($requestedScope !== 'paralel' && $data['classroom'] !== null) {
            $authorizer->execute($request->user(), 'kelas', $data['classroom']);
        }

        return view('pdf.peringkat', $data);
    }
}
