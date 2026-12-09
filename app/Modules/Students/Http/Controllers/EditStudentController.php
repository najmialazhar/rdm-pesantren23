<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Students\Actions\UpdateStudentAction;
use App\Modules\Students\Models\Student;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Gate;

class EditStudentController
{
    public function __invoke(Student $student, UpdateStudentAction $action): View
    {
        Gate::authorize('update', $student);

        $activePeriod = AcademicPeriod::active();
        $classrooms = $activePeriod !== null
            ? EducationLevel::sortClassrooms(
                Classroom::query()
                    ->where('academic_period_id', $activePeriod->id)
                    ->get(),
            )
            : collect();

        $activeEnrollment = $activePeriod !== null
            ? $student->enrollments()
                ->with('classroom:id,name,grade_level')
                ->where('academic_period_id', $activePeriod->id)
                ->where('is_active', true)
                ->first()
            : null;

        return view('students.edit', [
            'student' => $student,
            'classrooms' => $classrooms,
            'currentClassroom' => $activeEnrollment?->classroom,
            'currentClassroomId' => $activeEnrollment?->classroom_id,
            'canEditClassroom' => $action->canRelocateClassroom($student, $activePeriod),
        ]);
    }
}
