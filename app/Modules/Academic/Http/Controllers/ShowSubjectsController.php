<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Modules\Academic\Queries\AcademicQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowSubjectsController
{
    public function __invoke(Request $request, AcademicQuery $query): View
    {
        $requestedTab = (string) $request->query('tab', 'mapel');
        $tab = in_array($requestedTab, ['kurikulum', 'kelompok', 'mapel'], true) ? $requestedTab : 'mapel';
        $selectedCurriculumId = $request->integer('kurikulum') ?: null;
        $data = $query->get(selectedCurriculumId: $selectedCurriculumId);

        if ($tab === 'mapel') {
            $data['subjects'] = TablePaginator::paginate($data['subjects'], $request);
        } elseif ($tab === 'kelompok') {
            $data['subjectGroups'] = TablePaginator::paginate($data['subjectGroups'], $request);
        }

        return view('academic.subjects', array_merge($data, [
            'activeTab' => $tab,
        ]));
    }
}
