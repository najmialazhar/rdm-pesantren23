<?php

namespace App\Modules\Academic\Support;

use App\Modules\Academic\Models\Classroom;
use Illuminate\Support\Collection;
use Illuminate\Validation\Validator;

class HomeroomUniquenessValidator
{
    /**
     * Pastikan satu guru tidak ditugaskan sebagai wali kelas di lebih dari satu rombel pada periode yang sama.
     *
     * @param  array<int|string, mixed>  $submittedHomerooms
     * @param  Collection<int, Classroom>  $periodClassrooms
     */
    public static function validateMap(
        Validator $validator,
        array $submittedHomerooms,
        Collection $periodClassrooms,
    ): void {
        $effectiveByClassroom = [];

        foreach ($periodClassrooms as $classroom) {
            $effectiveByClassroom[(int) $classroom->id] = $classroom->homeroom_teacher_id !== null
                ? (int) $classroom->homeroom_teacher_id
                : null;
        }

        foreach ($submittedHomerooms as $classroomId => $teacherId) {
            $effectiveByClassroom[(int) $classroomId] = self::normalizeTeacherId($teacherId);
        }

        $classroomIdsByTeacher = [];
        foreach ($effectiveByClassroom as $cid => $tid) {
            if ($tid !== null) {
                $classroomIdsByTeacher[$tid][] = $cid;
            }
        }

        foreach ($submittedHomerooms as $classroomId => $teacherId) {
            $normalizedTeacherId = self::normalizeTeacherId($teacherId);
            if ($normalizedTeacherId === null) {
                continue;
            }

            if (count($classroomIdsByTeacher[$normalizedTeacherId] ?? []) > 1) {
                $validator->errors()->add(
                    "homerooms.{$classroomId}",
                    'Guru ini sudah dipilih sebagai wali kelas pada rombel lain.',
                );
            }
        }
    }

    private static function normalizeTeacherId(mixed $teacherId): ?int
    {
        if ($teacherId === null || $teacherId === '' || ! is_numeric($teacherId)) {
            return null;
        }

        return (int) $teacherId;
    }
}
