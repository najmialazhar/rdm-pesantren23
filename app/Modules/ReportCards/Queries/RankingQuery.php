<?php

namespace App\Modules\ReportCards\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Homeroom\Models\StudentAttendance;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Support\Collection;

class RankingQuery
{
    /**
     * Susun data peringkat santri per kelas maupun paralel satu tingkat beserta statistik ringkas.
     *
     * @return array<string, mixed>
     */
    public function get(
        ?User $user = null,
        ?string $scope = null,
        ?string $gradeLevel = null,
        ?int $classroomId = null,
        ?string $search = null,
        ?int $periodId = null,
    ): array {
        $school = SchoolProfile::current();
        $systemActivePeriod = AcademicPeriod::active();
        $periods = AcademicPeriod::query()
            ->whereHas('classrooms')
            ->orderByDesc('academic_year')
            ->orderBy('semester')
            ->get();

        $activePeriod = $periodId !== null
            ? (AcademicPeriod::query()->find($periodId) ?? $systemActivePeriod)
            : ($classroomId !== null
                ? (AcademicPeriod::query()->find((int) Classroom::query()->whereKey($classroomId)->value('academic_period_id')) ?? $systemActivePeriod)
                : $systemActivePeriod);

        $canViewParallel = $this->hasSchoolWideReportAccess($user);
        $resolvedScope = ($canViewParallel && $scope === 'paralel') ? 'paralel' : 'kelas';
        $keyword = trim((string) $search);

        if ($activePeriod === null) {
            return $this->emptyResult($school, $periods, $canViewParallel, $resolvedScope, $keyword);
        }

        $isViewingArchive = $systemActivePeriod !== null && $activePeriod->id !== $systemActivePeriod->id;

        $classrooms = EducationLevel::sortClassrooms(
            Classroom::query()
                ->where('academic_period_id', $activePeriod->id)
                ->with('homeroomTeacher:id,name,nuptk')
                ->get(),
        );

        if ($user !== null && ! $canViewParallel) {
            $classrooms = $classrooms->where('homeroom_teacher_id', $user->id)->values();
        }

        $gradeLevels = $classrooms->pluck('grade_level')->unique()->values();
        $requestedClassroom = $classroomId !== null ? $classrooms->firstWhere('id', $classroomId) : null;
        $homeroomClassroom = $user !== null ? $classrooms->firstWhere('homeroom_teacher_id', $user->id) : null;

        $selectedGradeLevel = ($gradeLevel !== null && $gradeLevels->contains($gradeLevel))
            ? $gradeLevel
            : ($requestedClassroom?->grade_level ?? $homeroomClassroom?->grade_level ?? $gradeLevels->first());

        $filteredClassrooms = $selectedGradeLevel !== null
            ? $classrooms->where('grade_level', $selectedGradeLevel)->values()
            : $classrooms;

        $classroom = $classroomId !== null
            ? ($filteredClassrooms->firstWhere('id', $classroomId) ?? $filteredClassrooms->first())
            : ($homeroomClassroom && $homeroomClassroom->grade_level === $selectedGradeLevel
                ? $homeroomClassroom
                : $filteredClassrooms->first());

        $targetClassrooms = $resolvedScope === 'paralel'
            ? $filteredClassrooms
            : ($classroom !== null ? collect([$classroom]) : collect());

        if ($targetClassrooms->isEmpty()) {
            return $this->emptyResult(
                $school,
                $periods,
                $canViewParallel,
                $resolvedScope,
                $keyword,
                $activePeriod,
                $isViewingArchive,
                $gradeLevels,
                $selectedGradeLevel,
                $classrooms,
                $filteredClassrooms,
                $classroom,
            );
        }

        $isViewingArchivedPeriod = $systemActivePeriod !== null
            && ($activePeriod->startYear() < $systemActivePeriod->startYear() || $activePeriod->id !== $systemActivePeriod->id);

        ['rawRows' => $rawRows, 'unsubmittedSubjects' => $unsubmittedSubjects] = $this->collectStudentRows(
            $targetClassrooms,
            $activePeriod,
            $isViewingArchivedPeriod,
            $resolvedScope === 'paralel',
        );

        $topLimit = (int) $activePeriod->top_rank_limit;
        $rankedRows = $this->rankRows($rawRows, $resolvedScope, $topLimit);
        $filteredRows = $this->filterRows($rankedRows, $keyword);

        return [
            'school' => $school,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'isViewingArchive' => $isViewingArchive,
            'canViewParallel' => $canViewParallel,
            'scope' => $resolvedScope,
            'gradeLevels' => $gradeLevels,
            'selectedGradeLevel' => $selectedGradeLevel,
            'classrooms' => $classrooms,
            'filteredClassrooms' => $filteredClassrooms,
            'classroom' => $classroom,
            'targetClassrooms' => $targetClassrooms,
            'unsubmittedSubjects' => $unsubmittedSubjects,
            'rankedRows' => $rankedRows,
            'filteredRows' => $filteredRows,
            'podium' => $rankedRows->take(3)->values(),
            'summary' => $this->buildSummary($rankedRows, $targetClassrooms, $topLimit),
            'search' => $keyword,
        ];
    }

    /**
     * Kumpulkan baris nilai akhir dan absensi untuk seluruh santri pada daftar rombel target.
     *
     * @param  Collection<int, Classroom>  $targetClassrooms
     * @return array{rawRows: Collection<int, array<string, mixed>>, unsubmittedSubjects: Collection<int, string>}
     */
    private function collectStudentRows(
        Collection $targetClassrooms,
        AcademicPeriod $activePeriod,
        bool $isViewingArchivedPeriod,
        bool $includeClassLabel,
    ): array {
        $classroomIds = $targetClassrooms->pluck('id')->all();
        $classroomsById = $targetClassrooms->keyBy('id');

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('classroom_id', $classroomIds)
            ->with('subject:id,name,code')
            ->get();

        $assignmentsByClassroom = $assignments->groupBy('classroom_id');

        $unsubmittedSubjects = $assignments
            ->filter(static fn (TeachingAssignment $assignment): bool => $assignment->status !== 'submitted')
            ->map(static function (TeachingAssignment $assignment) use ($classroomsById, $includeClassLabel): string {
                $subjectName = $assignment->subject?->name ?? 'Mapel';
                if (! $includeClassLabel) {
                    return $subjectName;
                }

                $className = $classroomsById->get($assignment->classroom_id)?->name;

                return $className !== null ? "{$subjectName} ({$className})" : $subjectName;
            })
            ->unique()
            ->values();

        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('classroom_id', $classroomIds)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->whereIn(
                'status',
                $isViewingArchivedPeriod ? ['active', 'graduated'] : ['active'],
            ))
            ->with('student')
            ->get();

        $studentIds = $enrollments->pluck('student_id')->unique()->values()->all();
        $assignmentIds = $assignments->pluck('id')->all();

        $finalGradesByStudent = $studentIds === [] || $assignmentIds === []
            ? collect()
            : FinalGrade::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('hpa')
                ->get()
                ->groupBy('student_id');

        $attendances = $studentIds === []
            ? collect()
            : StudentAttendance::query()
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $rawRows = $enrollments->map(static function (StudentEnrollment $enrollment) use (
            $classroomsById,
            $assignmentsByClassroom,
            $finalGradesByStudent,
            $attendances,
        ): array {
            $student = $enrollment->student;
            $studentClassroom = $classroomsById->get($enrollment->classroom_id);
            $classAssignments = $assignmentsByClassroom->get($enrollment->classroom_id, collect());
            $classAssignmentIds = $classAssignments->pluck('id')->flip();

            $studentGrades = $finalGradesByStudent
                ->get($student->id, collect())
                ->filter(static fn (FinalGrade $grade): bool => $classAssignmentIds->has($grade->teaching_assignment_id));

            $numericScores = $studentGrades
                ->pluck('hpa')
                ->filter(static fn ($v): bool => $v !== null)
                ->map(static fn ($v): int => (int) $v)
                ->values()
                ->all();

            $total = array_sum($numericScores);
            $gradedCount = count($numericScores);
            $rawAvg = $gradedCount > 0 ? ($total / $gradedCount) : 0.0;
            $avg = $gradedCount > 0 ? round($rawAvg, 1) : 0.0;

            $attendance = $attendances->get($student->id);
            $sia = ($attendance?->sick ?? 0).'/'.($attendance?->permission ?? 0).'/'.($attendance?->absent ?? 0);

            return [
                'student' => $student,
                'classroom' => $studentClassroom,
                'subject_count' => $classAssignments->count(),
                'graded_count' => $gradedCount,
                'total' => $total,
                'raw_avg' => $rawAvg,
                'avg' => $avg,
                'sia' => $sia,
            ];
        });

        return [
            'rawRows' => $rawRows,
            'unsubmittedSubjects' => $unsubmittedSubjects,
        ];
    }

    /**
     * Urutkan baris nilai dan tetapkan peringkat kompetisi standar (1, 1, 3) saat nilai seri.
     *
     * @param  Collection<int, array<string, mixed>>  $rawRows
     * @return Collection<int, array<string, mixed>>
     */
    private function rankRows(Collection $rawRows, string $scope, int $topLimit): Collection
    {
        $sorted = $rawRows->sort(static function (array $left, array $right) use ($scope): int {
            if ($scope === 'paralel') {
                $avgCmp = $right['raw_avg'] <=> $left['raw_avg'];
                if ($avgCmp !== 0) {
                    return $avgCmp;
                }

                $totalCmp = $right['total'] <=> $left['total'];
                if ($totalCmp !== 0) {
                    return $totalCmp;
                }
            } else {
                $totalCmp = $right['total'] <=> $left['total'];
                if ($totalCmp !== 0) {
                    return $totalCmp;
                }

                $avgCmp = $right['raw_avg'] <=> $left['raw_avg'];
                if ($avgCmp !== 0) {
                    return $avgCmp;
                }
            }

            return strnatcasecmp((string) $left['student']->name, (string) $right['student']->name);
        })->values();

        $topTotal = (int) ($sorted->first()['total'] ?? 0);
        $topAvg = (float) ($sorted->first()['avg'] ?? 0.0);

        $previousKey = null;
        $currentRank = 0;

        $ranked = $sorted->map(static function (array $row, int $index) use (
            $scope,
            $topLimit,
            $topTotal,
            $topAvg,
            &$previousKey,
            &$currentRank,
        ): array {
            $avgKey = number_format((float) $row['raw_avg'], 4, '.', '');
            $scoreKey = $scope === 'paralel'
                ? "{$avgKey}|{$row['total']}"
                : "{$row['total']}|{$avgKey}";

            if ($scoreKey !== $previousKey) {
                $currentRank = $index + 1;
                $previousKey = $scoreKey;
            }

            $row['rank'] = $currentRank;
            $row['show_rank'] = $currentRank <= $topLimit;
            $row['total_gap'] = $topTotal - (int) $row['total'];
            $row['avg_gap'] = round($topAvg - (float) $row['avg'], 1);

            return $row;
        });

        $rankCounts = $ranked->countBy('rank');

        return $ranked->map(static function (array $row) use ($rankCounts): array {
            $row['is_tied'] = ($rankCounts->get($row['rank'], 0)) > 1;

            return $row;
        });
    }

    /**
     * Saring daftar peringkat berdasarkan kata kunci tanpa mengubah nomor peringkat asli.
     *
     * @param  Collection<int, array<string, mixed>>  $rankedRows
     * @return Collection<int, array<string, mixed>>
     */
    private function filterRows(Collection $rankedRows, string $keyword): Collection
    {
        if ($keyword === '') {
            return $rankedRows;
        }

        $needle = mb_strtolower($keyword);

        return $rankedRows->filter(static function (array $row) use ($needle): bool {
            $student = $row['student'];
            $classroomName = $row['classroom']?->name ?? '';

            return str_contains(mb_strtolower((string) $student->name), $needle)
                || str_contains(mb_strtolower((string) ($student->nisn ?? '')), $needle)
                || str_contains(mb_strtolower((string) ($student->nis ?? '')), $needle)
                || str_contains(mb_strtolower((string) $classroomName), $needle);
        })->values();
    }

    /**
     * Hitung ringkasan statistik nilai pada cakupan yang dipilih.
     *
     * @param  Collection<int, array<string, mixed>>  $rankedRows
     * @param  Collection<int, Classroom>  $targetClassrooms
     * @return array<string, int|float>
     */
    private function buildSummary(Collection $rankedRows, Collection $targetClassrooms, int $topLimit): array
    {
        $gradedRows = $rankedRows->filter(static fn (array $row): bool => $row['graded_count'] > 0);

        return [
            'total_students' => $rankedRows->count(),
            'classrooms_count' => $targetClassrooms->count(),
            'highest_total' => (int) ($rankedRows->max('total') ?? 0),
            'highest_avg' => $gradedRows->isNotEmpty() ? round((float) $gradedRows->max('avg'), 1) : 0.0,
            'lowest_avg' => $gradedRows->isNotEmpty() ? round((float) $gradedRows->min('avg'), 1) : 0.0,
            'class_avg' => $gradedRows->isNotEmpty() ? round((float) $gradedRows->avg('avg'), 1) : 0.0,
            'top_limit' => $topLimit,
            'top_limit_count' => $rankedRows->where('show_rank', true)->count(),
        ];
    }

    /**
     * Kembalikan struktur kosong standar bila periode atau rombel belum tersedia.
     *
     * @param  Collection<int, AcademicPeriod>  $periods
     * @param  Collection<int, string>|null  $gradeLevels
     * @param  Collection<int, Classroom>|null  $classrooms
     * @param  Collection<int, Classroom>|null  $filteredClassrooms
     * @return array<string, mixed>
     */
    private function emptyResult(
        SchoolProfile $school,
        Collection $periods,
        bool $canViewParallel,
        string $scope,
        string $keyword,
        ?AcademicPeriod $activePeriod = null,
        bool $isViewingArchive = false,
        ?Collection $gradeLevels = null,
        ?string $selectedGradeLevel = null,
        ?Collection $classrooms = null,
        ?Collection $filteredClassrooms = null,
        ?Classroom $classroom = null,
    ): array {
        $topLimit = (int) ($activePeriod?->top_rank_limit ?? 5);

        return [
            'school' => $school,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'isViewingArchive' => $isViewingArchive,
            'canViewParallel' => $canViewParallel,
            'scope' => $scope,
            'gradeLevels' => $gradeLevels ?? collect(),
            'selectedGradeLevel' => $selectedGradeLevel,
            'classrooms' => $classrooms ?? collect(),
            'filteredClassrooms' => $filteredClassrooms ?? collect(),
            'classroom' => $classroom,
            'targetClassrooms' => collect(),
            'unsubmittedSubjects' => collect(),
            'rankedRows' => collect(),
            'filteredRows' => collect(),
            'podium' => collect(),
            'summary' => [
                'total_students' => 0,
                'classrooms_count' => 0,
                'highest_total' => 0,
                'highest_avg' => 0.0,
                'lowest_avg' => 0.0,
                'class_avg' => 0.0,
                'top_limit' => $topLimit,
                'top_limit_count' => 0,
            ],
            'search' => $keyword,
        ];
    }

    private function hasSchoolWideReportAccess(?User $user): bool
    {
        if ($user === null) {
            return false;
        }

        return $user->can('academic.settings.manage')
            || $user->can('access_control.users.manage')
            || $user->can('report_cards.ledger.view_all');
    }
}
