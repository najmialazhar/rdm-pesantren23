<?php

namespace App\Modules\Students\Queries;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentMutation;
use App\Modules\Students\Models\StudentTransfer;

class StudentsQuery
{
    public static function resolveClassroomId(mixed $rawClassroom): ?int
    {
        if (is_numeric($rawClassroom)) {
            return (int) $rawClassroom;
        }

        if (is_string($rawClassroom) && trim($rawClassroom) !== '') {
            $activePeriod = AcademicPeriod::active();

            return Classroom::query()
                ->when($activePeriod !== null, static fn ($q) => $q->where('academic_period_id', $activePeriod->id))
                ->where('name', trim($rawClassroom))
                ->value('id');
        }

        return null;
    }

    /**
     * Ambil data santri aktif, perpindahan kelas, dan arsip mutasi untuk periode aktif.
     *
     * @return array<string, mixed>
     */
    public function get(?int $classroomId = null, string $search = ''): array
    {
        $activePeriod = AcademicPeriod::active();
        $periods = AcademicPeriod::query()
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderByDesc('semester')
            ->get();

        $classrooms = $activePeriod !== null
            ? EducationLevel::sortClassrooms(
                Classroom::query()
                    ->where('academic_period_id', $activePeriod->id)
                    ->with('homeroomTeacher:id,name')
                    ->get(),
            )
            : collect();

        $activeEnrollments = collect();
        $allActiveEnrollments = collect();

        if ($activePeriod !== null) {
            $allActiveEnrollments = StudentEnrollment::query()
                ->where('academic_period_id', $activePeriod->id)
                ->where('is_active', true)
                ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
                ->with(['student', 'classroom:id,name,grade_level'])
                ->get()
                ->sortBy(static fn (StudentEnrollment $enrollment): string => sprintf(
                    '%s-%s',
                    $enrollment->classroom?->name ?? '',
                    $enrollment->student?->name ?? '',
                ))
                ->values();

            $activeEnrollments = $allActiveEnrollments
                ->filter(static function (StudentEnrollment $enrollment) use ($classroomId, $search): bool {
                    if ($classroomId !== null && $enrollment->classroom_id !== $classroomId) {
                        return false;
                    }

                    if ($search !== '') {
                        $needle = mb_strtolower(trim($search));
                        $student = $enrollment->student;
                        $haystack = mb_strtolower(
                            ($student?->nis ?? '').' '.($student?->nisn ?? '').' '.($student?->name ?? ''),
                        );

                        return str_contains($haystack, $needle);
                    }

                    return true;
                })
                ->values();
        }

        $transfers = $activePeriod !== null
            ? StudentTransfer::query()
                ->where('academic_period_id', $activePeriod->id)
                ->with(['student:id,nis,name', 'fromClassroom:id,name', 'toClassroom:id,name'])
                ->orderByDesc('transfer_date')
                ->orderByDesc('id')
                ->get()
            : collect();

        $mutations = StudentMutation::query()
            ->with('student:id,nis,nisn,name')
            ->orderByDesc('mutation_date')
            ->orderByDesc('id')
            ->get();

        return [
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'classrooms' => $classrooms,
            'selectedClassroomId' => $classroomId,
            'search' => $search,
            'enrollments' => $activeEnrollments,
            'allActiveEnrollments' => $allActiveEnrollments,
            'transfers' => $transfers,
            'mutations' => $mutations,
        ];
    }
}
