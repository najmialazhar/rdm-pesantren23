<?php

namespace App\Modules\Homeroom\Http\Controllers;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Homeroom\Actions\StoreStudentAchievementAction;
use App\Modules\Homeroom\Http\Requests\StoreStudentAchievementRequest;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class StoreStudentAchievementController
{
    public function __invoke(
        StoreStudentAchievementRequest $request,
        StoreStudentAchievementAction $action,
    ): RedirectResponse {
        $validated = $request->validated();
        $classroom = Classroom::query()->findOrFail((int) $validated['classroom_id']);
        Gate::authorize('manage', $classroom);

        $studentId = (int) $validated['student_id'];
        $isEnrolled = StudentEnrollment::query()
            ->where('academic_period_id', $classroom->academic_period_id)
            ->where('classroom_id', $classroom->id)
            ->where('student_id', $studentId)
            ->where('is_active', true)
            ->exists();

        if (! $isEnrolled) {
            throw ValidationException::withMessages([
                'student_id' => 'Santri tidak terdaftar aktif pada rombel yang dipilih.',
            ]);
        }

        $action->execute($classroom, [
            'student_id' => $studentId,
            'type' => (string) $validated['type'],
            'title' => (string) $validated['title'],
            'year' => (string) $validated['year'],
        ]);

        return redirect()
            ->route('homeroom.achievements', ['kelas' => $classroom->id])
            ->with('status', 'Catatan prestasi santri berhasil ditambahkan.');
    }
}
