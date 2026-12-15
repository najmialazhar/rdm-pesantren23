<?php

namespace App\Modules\ReportCards\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Support\CompetencyNarrativeBuilder;
use App\Modules\Homeroom\Models\StudentAchievement;
use App\Modules\Homeroom\Models\StudentAttendance;
use App\Modules\Homeroom\Models\StudentExtracurricular;
use App\Modules\Homeroom\Models\StudentHomeroomNote;
use App\Modules\Homeroom\Models\StudentPersonality;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\TerbilangHelper;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class ReportCardsQuery
{
    /**
     * Susun data leger nilai kelas dan paket rapor santri siap tampil maupun siap cetak A4.
     *
     * @return array<string, mixed>
     */
    public function get(
        ?User $user = null,
        ?int $classroomId = null,
        ?int $previewStudentId = null,
        ?string $gradeLevel = null,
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

        $isViewingArchive = $systemActivePeriod !== null && $activePeriod !== null && $activePeriod->id !== $systemActivePeriod->id;
        $keyword = trim((string) $search);

        if ($activePeriod === null) {
            return [
                'school' => $school,
                'activePeriod' => null,
                'periods' => $periods,
                'isViewingArchive' => false,
                'gradeLevels' => collect(),
                'selectedGradeLevel' => null,
                'classrooms' => collect(),
                'filteredClassrooms' => collect(),
                'classroom' => null,
                'assignments' => collect(),
                'unsubmittedSubjects' => collect(),
                'ledgerRows' => collect(),
                'packets' => collect(),
                'filteredPackets' => collect(),
                'previewPacket' => null,
                'search' => $keyword,
            ];
        }

        $classrooms = EducationLevel::sortClassrooms(
            Classroom::query()
                ->where('academic_period_id', $activePeriod->id)
                ->with('homeroomTeacher:id,name,nuptk')
                ->get(),
        );

        if ($user !== null && ! $this->hasSchoolWideReportAccess($user)) {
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

        if ($classroom === null) {
            return [
                'school' => $school,
                'activePeriod' => $activePeriod,
                'periods' => $periods,
                'isViewingArchive' => $isViewingArchive,
                'gradeLevels' => $gradeLevels,
                'selectedGradeLevel' => $selectedGradeLevel,
                'classrooms' => $classrooms,
                'filteredClassrooms' => $filteredClassrooms,
                'classroom' => null,
                'assignments' => collect(),
                'unsubmittedSubjects' => collect(),
                'ledgerRows' => collect(),
                'packets' => collect(),
                'filteredPackets' => collect(),
                'previewPacket' => null,
                'search' => $keyword,
            ];
        }

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $classroom->id)
            ->with(['subject.group', 'subject.gradeLevels', 'teacher:id,name', 'sumatifAssessments'])
            ->get()
            ->sortBy(static fn (TeachingAssignment $assignment): string => sprintf(
                '%04d-%s',
                $assignment->subject?->group?->sort_order ?? 999,
                $assignment->subject?->code ?? '',
            ))
            ->values();

        $isViewingArchivedPeriod = $systemActivePeriod !== null
            && ($activePeriod->startYear() < $systemActivePeriod->startYear() || $activePeriod->id !== $systemActivePeriod->id);

        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $classroom->id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->whereIn(
                'status',
                $isViewingArchivedPeriod ? ['active', 'graduated'] : ['active'],
            ))
            ->with('student')
            ->get()
            ->sortBy(static fn (StudentEnrollment $enrollment): string => mb_strtolower((string) ($enrollment->student?->name ?? '')))
            ->values();

        $studentIds = $enrollments->pluck('student_id')->all();
        $assignmentIds = $assignments->pluck('id')->all();

        $finalGradesByStudent = $studentIds === [] || $assignmentIds === []
            ? collect()
            : FinalGrade::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->groupBy('student_id');

        $allAssessmentIds = $assignments
            ->flatMap(static fn (TeachingAssignment $assignment) => $assignment->sumatifAssessments->pluck('id'))
            ->all();

        $sumatifScoresByStudent = $studentIds === [] || $allAssessmentIds === []
            ? collect()
            : SumatifScore::query()
                ->whereIn('sumatif_assessment_id', $allAssessmentIds)
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('score')
                ->get()
                ->groupBy('student_id');

        $classAvgByAssignment = [];
        $allFinalGrades = $assignmentIds === [] || $studentIds === []
            ? collect()
            : FinalGrade::query()
                ->whereIn('teaching_assignment_id', $assignmentIds)
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('hpa')
                ->get()
                ->groupBy('teaching_assignment_id');

        foreach ($assignments as $assignment) {
            $scores = $allFinalGrades->get($assignment->id, collect())->pluck('hpa')->filter(static fn ($v): bool => $v !== null);
            $classAvgByAssignment[$assignment->id] = $scores->isNotEmpty()
                ? number_format((float) $scores->avg(), 1)
                : '—';
        }

        $attendances = $studentIds === []
            ? collect()
            : StudentAttendance::query()
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $personalities = $studentIds === []
            ? collect()
            : StudentPersonality::query()
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $extracurriculars = $studentIds === []
            ? collect()
            : StudentExtracurricular::query()
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('student_id', $studentIds)
                ->with('extracurricular:id,name')
                ->get()
                ->groupBy('student_id');

        $achievements = $studentIds === []
            ? collect()
            : StudentAchievement::query()
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('student_id', $studentIds)
                ->orderBy('id')
                ->get()
                ->groupBy('student_id');

        $notes = $studentIds === []
            ? collect()
            : StudentHomeroomNote::query()
                ->where('academic_period_id', $activePeriod->id)
                ->whereIn('student_id', $studentIds)
                ->get()
                ->keyBy('student_id');

        $rawRows = $enrollments->map(static function (StudentEnrollment $enrollment) use (
            $assignments,
            $finalGradesByStudent,
            $attendances,
        ): array {
            $student = $enrollment->student;
            $studentGrades = $finalGradesByStudent->get($student->id, collect())->keyBy('teaching_assignment_id');

            $scoresByAssignment = [];
            $numericScores = [];
            foreach ($assignments as $assignment) {
                $grade = $studentGrades->get($assignment->id);
                $hpa = $grade?->hpa;
                $scoresByAssignment[$assignment->id] = $hpa;
                if ($hpa !== null) {
                    $numericScores[] = (int) $hpa;
                }
            }

            $total = array_sum($numericScores);
            $avg = count($numericScores) > 0 ? round($total / count($numericScores), 1) : 0.0;
            $attendance = $attendances->get($student->id);
            $sia = ($attendance?->sick ?? 0).'/'.($attendance?->permission ?? 0).'/'.($attendance?->absent ?? 0);

            return [
                'student' => $student,
                'scores_by_assignment' => $scoresByAssignment,
                'total' => $total,
                'avg' => $avg,
                'sia' => $sia,
            ];
        });

        $rankedRows = $rawRows
            ->sortByDesc('total')
            ->values()
            ->map(static function (array $row, int $index): array {
                $row['rank'] = $index + 1;

                return $row;
            });

        $alphabeticalRows = $rankedRows
            ->sortBy(static fn (array $row): string => mb_strtolower((string) $row['student']->name))
            ->values();

        $totalStudents = $rankedRows->count();
        $topLimit = (int) $activePeriod->top_rank_limit;
        $studentLabelLower = Str::lower($school->resolvedStudentLabel());

        $packets = $alphabeticalRows->map(static function (array $row) use (
            $classroom,
            $assignments,
            $finalGradesByStudent,
            $sumatifScoresByStudent,
            $classAvgByAssignment,
            $attendances,
            $personalities,
            $extracurriculars,
            $achievements,
            $notes,
            $totalStudents,
            $topLimit,
            $studentLabelLower,
        ): array {
            $student = $row['student'];
            $studentGrades = $finalGradesByStudent->get($student->id, collect())->keyBy('teaching_assignment_id');
            $studentSumatif = $sumatifScoresByStudent->get($student->id, collect())->keyBy('sumatif_assessment_id');
            $attendance = $attendances->get($student->id);
            $personality = $personalities->get($student->id);
            $note = $notes->get($student->id);

            $scoreItems = $assignments->map(static function (TeachingAssignment $assignment) use (
                $classroom,
                $studentGrades,
                $studentSumatif,
                $classAvgByAssignment,
            ): array {
                $grade = $studentGrades->get($assignment->id);
                $hpa = $grade?->hpa !== null ? (int) $grade->hpa : null;
                $kkm = $assignment->subject?->kkmForGrade($classroom->grade_level) ?? 75;

                $savedCompetency = trim((string) ($grade?->competency_description ?? ''));
                $resolvedCompetency = $savedCompetency !== ''
                    ? $savedCompetency
                    : CompetencyNarrativeBuilder::build(
                        subjectName: $assignment->subject?->name ?? 'Mata Pelajaran',
                        score: $hpa,
                        kkm: $kkm,
                        assessments: $assignment->sumatifAssessments,
                        studentSumatif: $studentSumatif,
                    );

                return [
                    'group' => $assignment->subject?->group?->name ?? 'Umum',
                    'code' => $assignment->subject?->code ?? '—',
                    'subject' => $assignment->subject?->name ?? '—',
                    'kkm' => $kkm,
                    'score' => $hpa,
                    'words' => TerbilangHelper::scoreWords($hpa),
                    'predicate' => $hpa !== null ? ($grade->predicate ?? TerbilangHelper::mapelPredicate($hpa)) : '—',
                    'class_avg' => $classAvgByAssignment[$assignment->id] ?? '—',
                    'is_passed' => (bool) ($grade?->is_passed ?? false),
                    'competency' => $resolvedCompetency,
                ];
            });

            $personalityAspects = [
                'Ibadah' => (int) ($personality?->ibadah ?? 80),
                'Akhlaq' => (int) ($personality?->akhlaq ?? 80),
                'Kerajinan' => (int) ($personality?->kerajinan ?? 80),
                'Kedisiplinan' => (int) ($personality?->kedisiplinan ?? 80),
                'Kerapihan' => (int) ($personality?->kerapihan ?? 80),
                'Kebersihan' => (int) ($personality?->kebersihan ?? 80),
            ];

            $personalityItems = collect($personalityAspects)->map(static function (int $score, string $aspect): array {
                return [
                    'aspect' => $aspect,
                    'score' => $score,
                    'predicate' => TerbilangHelper::attitudePredicate($score),
                ];
            })->values();

            $ekskulItems = $extracurriculars->get($student->id, collect())->map(static function (StudentExtracurricular $item): array {
                return [
                    'name' => $item->extracurricular?->name ?? '—',
                    'score' => $item->score ?? 0,
                    'predicate' => $item->predicate ?? TerbilangHelper::attitudePredicate($item->score),
                    'note' => $item->note ?? '',
                ];
            })->values();

            $achievementItems = $achievements->get($student->id, collect());

            $rank = $row['rank'];
            $showRank = $rank <= $topLimit;
            $rankLabel = $showRank
                ? $rank.' dari '.$totalStudents.' '.$studentLabelLower
                : '—';

            return [
                'student' => $student,
                'classroom' => $classroom,
                'rank' => $rank,
                'show_rank' => $showRank,
                'rank_label' => $rankLabel,
                'total_score' => $row['total'],
                'avg_score' => $row['avg'],
                'scores' => $scoreItems,
                'personalities' => $personalityItems,
                'extracurriculars' => $ekskulItems,
                'achievements' => $achievementItems,
                'attendance' => [
                    'sick' => (int) ($attendance?->sick ?? 0),
                    'permission' => (int) ($attendance?->permission ?? 0),
                    'absent' => (int) ($attendance?->absent ?? 0),
                ],
                'homeroom_note' => $note?->note ?: 'Ananda menunjukkan perkembangan belajar dan sikap yang baik.',
            ];
        });

        $filteredPackets = $keyword === ''
            ? $packets
            : $packets->filter(static function (array $packet) use ($keyword): bool {
                $needle = mb_strtolower($keyword);
                $student = $packet['student'];

                return str_contains(mb_strtolower((string) $student->name), $needle)
                    || str_contains(mb_strtolower((string) ($student->nisn ?? '')), $needle)
                    || str_contains(mb_strtolower((string) $student->nis), $needle);
            })->values();

        $previewPacket = $previewStudentId !== null
            ? ($packets->first(static fn (array $packet): bool => $packet['student']->id === $previewStudentId) ?? $packets->first())
            : $packets->first();

        return [
            'school' => $school,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'isViewingArchive' => $isViewingArchive,
            'gradeLevels' => $gradeLevels,
            'selectedGradeLevel' => $selectedGradeLevel,
            'classrooms' => $classrooms,
            'filteredClassrooms' => $filteredClassrooms,
            'classroom' => $classroom,
            'assignments' => $assignments,
            'unsubmittedSubjects' => $assignments
                ->where('status', '!=', 'submitted')
                ->map(static fn (TeachingAssignment $assignment): string => $assignment->subject?->name ?? '—')
                ->values(),
            'ledgerRows' => $alphabeticalRows,
            'packets' => $packets,
            'filteredPackets' => $filteredPackets,
            'previewPacket' => $previewPacket,
            'search' => $keyword,
        ];
    }

    /**
     * Ambil paket rapor untuk satu santri pada periode tertentu atau periode aktif.
     *
     * @return array<string, mixed>
     */
    public function forStudent(int $studentId, ?int $periodId = null): array
    {
        $targetPeriod = $periodId !== null
            ? (AcademicPeriod::query()->find($periodId) ?? AcademicPeriod::active())
            : AcademicPeriod::active();

        $enrollment = $targetPeriod !== null
            ? StudentEnrollment::query()
                ->where('academic_period_id', $targetPeriod->id)
                ->where('student_id', $studentId)
                ->where('is_active', true)
                ->first()
            : null;

        $data = $this->get(
            classroomId: $enrollment?->classroom_id,
            previewStudentId: $studentId,
            periodId: $targetPeriod?->id,
        );
        $data['packets'] = $data['previewPacket'] !== null
            ? new Collection([$data['previewPacket']])
            : collect();
        $data['recap'] = $this->recapForStudent($studentId);

        return $data;
    }

    /**
     * Susun rekapitulasi nilai per mata pelajaran lintas tingkat VII–IX (Ganjil/Genap) untuk satu santri.
     *
     * @return array{rows: list<array<string, mixed>>, column_totals: array<string, int>, overall_total: int}
     */
    public function recapForStudent(int $studentId): array
    {
        $curriculumIds = StudentEnrollment::query()
            ->where('student_id', $studentId)
            ->join('classrooms', 'classrooms.id', '=', 'student_enrollments.classroom_id')
            ->whereNotNull('classrooms.curriculum_id')
            ->pluck('classrooms.curriculum_id')
            ->unique()
            ->values();

        $subjects = Subject::query()
            ->when($curriculumIds->isNotEmpty(), static fn ($q) => $q->whereIn('curriculum_id', $curriculumIds))
            ->with('group:id,name,sort_order')
            ->get()
            ->sortBy(static fn (Subject $subject): string => sprintf(
                '%04d-%s-%s',
                $subject->group?->sort_order ?? 999,
                $subject->name,
                $subject->code,
            ))
            ->values();

        $subjectTemplates = [];
        foreach ($subjects as $subject) {
            $key = $subject->name;
            if (! isset($subjectTemplates[$key])) {
                $subjectTemplates[$key] = [
                    'name' => $subject->name,
                    'group' => $subject->group?->name ?? 'Umum',
                ];
            }
        }

        $grades = FinalGrade::query()
            ->where('student_id', $studentId)
            ->whereNotNull('hpa')
            ->with([
                'teachingAssignment.subject:id,name',
                'teachingAssignment.classroom:id,grade_level',
                'teachingAssignment.period:id,semester',
            ])
            ->get();

        $scoresMatrix = [];
        foreach ($grades as $grade) {
            $assignment = $grade->teachingAssignment;
            $subjectName = $assignment?->subject?->name;
            $level = $assignment?->classroom?->grade_level;
            $semester = $assignment?->period?->semester;
            if (! $subjectName || ! $level || ! $semester) {
                continue;
            }

            $slotKey = "{$level}_{$semester}";
            $scoresMatrix[$subjectName][$slotKey] = (int) $grade->hpa;
        }

        $slots = ['VII_ganjil', 'VII_genap', 'VIII_ganjil', 'VIII_genap', 'IX_ganjil', 'IX_genap'];
        $columnTotals = array_fill_keys($slots, 0);
        $rows = [];

        foreach ($subjectTemplates as $subjectName => $meta) {
            $slotValues = [];
            $numeric = [];
            foreach ($slots as $slot) {
                $val = $scoresMatrix[$subjectName][$slot] ?? null;
                $slotValues[$slot] = $val;
                if ($val !== null) {
                    $numeric[] = $val;
                    $columnTotals[$slot] += $val;
                }
            }

            $rows[] = [
                'group' => $meta['group'],
                'name' => $meta['name'],
                'scores' => $slotValues,
                'avg' => $numeric !== [] ? (int) round(array_sum($numeric) / count($numeric)) : 0,
            ];
        }

        return [
            'rows' => $rows,
            'column_totals' => $columnTotals,
            'overall_total' => array_sum($columnTotals),
        ];
    }

    private function hasSchoolWideReportAccess(User $user): bool
    {
        return $user->can('academic.settings.manage')
            || $user->can('access_control.users.manage')
            || $user->can('report_cards.ledger.view_all');
    }
}
