<?php

namespace App\Modules\ReportCards\Http\Controllers;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\ReportCards\Queries\ReportCardsQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowReportCardArchiveController
{
    public function __invoke(Request $request, ReportCardsQuery $query): View
    {
        $user = $request->user();
        $hasSchoolWideAccess = $user === null
            || $user->can('academic.settings.manage')
            || $user->can('access_control.users.manage')
            || $user->can('report_cards.ledger.view_all');

        $archivePeriods = AcademicPeriod::query()
            ->where('is_active', false)
            ->whereHas('classrooms', static function ($query) use ($hasSchoolWideAccess, $user): void {
                if (! $hasSchoolWideAccess && $user !== null) {
                    $query->where('homeroom_teacher_id', $user->id);
                }
            })
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        if ($archivePeriods->isEmpty()) {
            return view('report-cards.archive', [
                'archivePeriods' => $archivePeriods,
                'activePeriod' => null,
                'classroom' => null,
                'gradeLevels' => collect(),
                'selectedGradeLevel' => null,
                'filteredClassrooms' => collect(),
                'filteredPackets' => collect(),
                'assignments' => collect(),
                'ledgerRows' => collect(),
                'search' => '',
                'perPage' => TablePaginator::DEFAULT_PER_PAGE,
                'ledgerPerPage' => TablePaginator::DEFAULT_PER_PAGE,
            ]);
        }

        $requestedPeriodId = $request->integer('periode') ?: null;
        $selectedPeriod = $requestedPeriodId !== null
            ? ($archivePeriods->firstWhere('id', $requestedPeriodId) ?? $archivePeriods->first())
            : $archivePeriods->first();

        $gradeLevel = $request->string('tingkat')->trim()->value() ?: null;
        $classroomId = $request->integer('kelas') ?: null;
        $search = $request->string('q')->trim()->value() ?: null;

        $data = $query->get(
            $request->user(),
            $classroomId,
            null,
            $gradeLevel,
            $search,
            $selectedPeriod->id,
        );
        $data['filteredPackets'] = TablePaginator::paginate($data['filteredPackets'], $request, 'page', 'per_page');
        $data['ledgerRows'] = TablePaginator::paginate($data['ledgerRows'], $request, 'ledger_page', 'ledger_per_page');

        return view('report-cards.archive', array_merge($data, [
            'archivePeriods' => $archivePeriods,
            'perPage' => TablePaginator::resolvePerPage($request, 'per_page'),
            'ledgerPerPage' => TablePaginator::resolvePerPage($request, 'ledger_per_page'),
        ]));
    }
}
