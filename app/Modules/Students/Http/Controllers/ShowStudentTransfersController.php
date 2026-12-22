<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Queries\StudentsQuery;
use App\Shared\Support\TablePaginator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class ShowStudentTransfersController
{
    public function __invoke(Request $request, StudentsQuery $query): View
    {
        $data = $query->get();
        $data['transfers'] = TablePaginator::paginate($data['transfers'], $request);

        $studentGrades = [];
        $studentClassrooms = [];
        foreach ($data['allActiveEnrollments'] as $enrollment) {
            /** @var StudentEnrollment $enrollment */
            $studentGrades[(string) $enrollment->student_id] = $enrollment->classroom?->grade_level;
            $studentClassrooms[(string) $enrollment->student_id] = $enrollment->classroom_id;
        }

        $classroomOptions = $data['classrooms']
            ->map(static fn (Classroom $classroom): array => [
                'id' => $classroom->id,
                'name' => $classroom->name,
                'grade_level' => $classroom->grade_level,
            ])
            ->values()
            ->all();

        return view('students.transfers', array_merge($data, [
            'studentGrades' => $studentGrades,
            'studentClassrooms' => $studentClassrooms,
            'classroomOptions' => $classroomOptions,
        ]));
    }
}
