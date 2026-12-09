<?php

namespace App\Modules\Academic\Actions;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentMutation;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class TransitionAcademicYearAction
{
    public function __construct(
        private readonly CarryForwardPeriodStructureAction $carryForward,
        private readonly SyncPeriodAcademicRolesAction $syncRoles,
    ) {}

    /**
     * Buka tahun ajaran baru dengan kenaikan kelas otomatis tanpa duplikasi biodata santri.
     *
     * @param  array{academic_year: string, semester: string, homerooms?: array<int|string, int|string|null>, curriculums?: array<int|string, int|string|null>, retained_student_ids?: list<int|string>, copy_assignments?: bool}  $data
     * @return array{period: AcademicPeriod, promoted_count: int, retained_count: int, graduated_count: int}
     */
    public function execute(AcademicPeriod $sourcePeriod, array $data): array
    {
        $targetYear = trim($data['academic_year']);
        $targetSemester = $data['semester'];
        $this->ensureTargetPeriodIsClean($sourcePeriod, $targetYear, $targetSemester);

        $homeroomOverrides = $data['homerooms'] ?? [];
        $curriculumOverrides = $data['curriculums'] ?? [];
        $retainedIds = array_map('intval', $data['retained_student_ids'] ?? []);
        $copyAssignments = (bool) ($data['copy_assignments'] ?? true);

        return DB::transaction(function () use ($sourcePeriod, $targetYear, $targetSemester, $homeroomOverrides, $curriculumOverrides, $retainedIds, $copyAssignments): array {
            AcademicPeriod::query()->update(['is_active' => false]);

            $targetPeriod = AcademicPeriod::query()->updateOrCreate(
                ['academic_year' => $targetYear, 'semester' => $targetSemester],
                [
                    'is_active' => true,
                    'report_place' => SchoolProfile::current()->resolvePrintReportPlace($sourcePeriod),
                    'report_date' => null,
                    'top_rank_limit' => $sourcePeriod->top_rank_limit,
                    'default_weight_nh' => $sourcePeriod->default_weight_nh,
                    'default_weight_pts' => $sourcePeriod->default_weight_pts,
                    'default_weight_pas' => $sourcePeriod->default_weight_pas,
                    'min_attendance_percent' => $sourcePeriod->min_attendance_percent,
                    'max_unfinished_subjects' => $sourcePeriod->max_unfinished_subjects,
                    'min_attitude_score' => $sourcePeriod->min_attitude_score,
                ],
            );

            $schoolType = EducationLevel::currentSlug();
            $sourceClassrooms = EducationLevel::sortClassrooms(
                Classroom::query()
                    ->where('academic_period_id', $sourcePeriod->id)
                    ->get(),
                $schoolType,
            );

            $defaultCurriculumId = Curriculum::ensureDefaultExists()->id;
            $newClassrooms = collect();
            foreach ($sourceClassrooms as $sourceClassroom) {
                $rawTeacher = $homeroomOverrides[$sourceClassroom->id] ?? null;
                $rawCurriculum = $curriculumOverrides[$sourceClassroom->id] ?? null;
                $resolvedCurriculumId = ($rawCurriculum !== null && $rawCurriculum !== '')
                    ? (int) $rawCurriculum
                    : Curriculum::resolveCohortDefaultId($sourceClassroom, $sourceClassrooms, $defaultCurriculumId);

                $newClassroom = Classroom::query()->create([
                    'academic_period_id' => $targetPeriod->id,
                    'curriculum_id' => $resolvedCurriculumId,
                    'grade_level' => $sourceClassroom->grade_level,
                    'name' => $sourceClassroom->name,
                    'homeroom_teacher_id' => $rawTeacher !== null && $rawTeacher !== '' ? (int) $rawTeacher : null,
                ]);
                $newClassrooms->put($sourceClassroom->id, $newClassroom);

                if ($copyAssignments && (int) $newClassroom->curriculum_id === (int) $sourceClassroom->curriculum_id) {
                    $this->carryForward->copyTeachingAssignments($sourceClassroom, $newClassroom, $targetPeriod);
                }
            }

            $counts = $this->transitionStudents($sourcePeriod, $targetPeriod, $newClassrooms, $retainedIds);
            $this->syncRoles->execute($targetPeriod);

            return [
                'period' => $targetPeriod,
                'promoted_count' => $counts['promoted'],
                'retained_count' => $counts['retained'],
                'graduated_count' => $counts['graduated'],
            ];
        });
    }

    private function ensureTargetPeriodIsClean(AcademicPeriod $sourcePeriod, string $targetYear, string $targetSemester): void
    {
        if ($sourcePeriod->semester !== 'genap') {
            throw ValidationException::withMessages([
                'academic_year' => 'Buka Tahun Ajaran Baru hanya dapat diproses setelah Semester Genap berjalan.',
            ]);
        }

        if ($targetYear === $sourcePeriod->academic_year) {
            throw ValidationException::withMessages([
                'academic_year' => 'Tahun pelajaran baru harus berbeda dari tahun pelajaran yang sedang aktif.',
            ]);
        }

        if (AcademicPeriod::parseStartYear($targetYear) !== $sourcePeriod->startYear() + 1) {
            throw ValidationException::withMessages([
                'academic_year' => 'Tahun pelajaran baru harus berurutan tepat +1 tahun setelah tahun pelajaran aktif.',
            ]);
        }

        $existing = AcademicPeriod::query()->where('academic_year', $targetYear)->where('semester', $targetSemester)->first();
        if ($existing !== null && Classroom::query()->where('academic_period_id', $existing->id)->exists()) {
            throw ValidationException::withMessages([
                'academic_year' => "Periode {$targetYear} sudah memiliki data rombel.",
            ]);
        }
    }

    /**
     * @param  Collection<int, Classroom>  $newClassrooms
     * @param  list<int>  $retainedIds
     * @return array{promoted: int, retained: int, graduated: int}
     */
    private function transitionStudents(AcademicPeriod $sourcePeriod, AcademicPeriod $targetPeriod, Collection $newClassrooms, array $retainedIds): array
    {
        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $sourcePeriod->id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->with(['student', 'classroom'])
            ->get();

        $schoolType = EducationLevel::currentSlug();
        $graduationGrade = EducationLevel::graduationGrade($schoolType);
        $counts = ['promoted' => 0, 'retained' => 0, 'graduated' => 0];

        foreach ($enrollments as $enrollment) {
            $student = $enrollment->student;
            $sourceClassroom = $enrollment->classroom;
            if ($student === null || $sourceClassroom === null) {
                continue;
            }

            $isRetained = in_array($student->id, $retainedIds, true);
            $sourceGrade = $sourceClassroom->grade_level;

            if ($sourceGrade === $graduationGrade && ! $isRetained) {
                $student->update(['status' => 'graduated']);
                StudentMutation::query()->create([
                    'student_id' => $student->id,
                    'academic_period_id' => $sourcePeriod->id,
                    'last_classroom_name' => $sourceClassroom->name,
                    'category' => 'graduated',
                    'mutation_date' => now()->toDateString(),
                    'reason' => 'Lulus pada penutupan tahun ajaran '.$sourcePeriod->academic_year,
                ]);
                $counts['graduated']++;

                continue;
            }

            $targetGrade = $isRetained
                ? $sourceGrade
                : EducationLevel::nextGrade($sourceGrade, $schoolType);
            $suffix = trim(str_starts_with($sourceClassroom->name, $sourceGrade.' ')
                ? substr($sourceClassroom->name, strlen($sourceGrade.' '))
                : $sourceClassroom->name);

            $targetClassroom = $targetGrade !== null
                ? ($newClassrooms->first(static fn (Classroom $c): bool => $c->grade_level === $targetGrade && $c->name === "{$targetGrade} {$suffix}")
                    ?? $newClassrooms->first(static fn (Classroom $c): bool => $c->grade_level === $targetGrade))
                : null;

            if ($targetClassroom === null) {
                continue;
            }

            StudentEnrollment::query()->updateOrCreate(
                ['academic_period_id' => $targetPeriod->id, 'student_id' => $student->id],
                ['classroom_id' => $targetClassroom->id, 'is_active' => true],
            );

            $isRetained ? $counts['retained']++ : $counts['promoted']++;
        }

        return $counts;
    }
}
