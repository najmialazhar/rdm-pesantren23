<?php

namespace App\Modules\Academic\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Students\Models\StudentEnrollment;

class AcademicQuery
{
    /**
     * Ambil seluruh data master modul Lembaga & Mengajar untuk periode aktif.
     *
     * @return array<string, mixed>
     */
    public function get(?int $selectedClassroomId = null, ?int $selectedCurriculumId = null): array
    {
        $school = SchoolProfile::current();
        $activePeriod = AcademicPeriod::active();
        $periods = AcademicPeriod::query()->orderByDesc('is_active')->orderByDesc('id')->get();
        $curriculums = Curriculum::query()
            ->withCount(['groups', 'subjects', 'classrooms'])
            ->orderByDesc('is_default')
            ->orderBy('id')
            ->get();

        $selectedCurriculum = ($selectedCurriculumId !== null ? $curriculums->firstWhere('id', $selectedCurriculumId) : null)
            ?? $curriculums->firstWhere('is_default', true)
            ?? $curriculums->first();

        $subjectGroups = SubjectGroup::query()
            ->when($selectedCurriculum !== null, static fn ($q) => $q->where('curriculum_id', $selectedCurriculum->id))
            ->withCount('subjects')
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get();

        $subjects = Subject::query()
            ->when($selectedCurriculum !== null, static fn ($q) => $q->where('curriculum_id', $selectedCurriculum->id))
            ->with([
                'curriculum:id,code,name',
                'group:id,name,sort_order',
                'gradeLevels:id,subject_id,grade_level,kkm',
                'teachingAssignments' => static fn ($q) => $activePeriod !== null
                    ? $q->where('academic_period_id', $activePeriod->id)->with(['teacher:id,name', 'classroom:id,name'])
                    : $q->whereRaw('1 = 0'),
            ])
            ->withCount('teachingAssignments')
            ->orderBy('subject_group_id')
            ->orderBy('code')
            ->get();

        $classrooms = $activePeriod !== null
            ? EducationLevel::sortClassrooms(
                Classroom::query()
                    ->where('academic_period_id', $activePeriod->id)
                    ->with(['homeroomTeacher:id,name', 'curriculum:id,code,name'])
                    ->withCount([
                        'enrollments' => static fn ($q) => $q->where('is_active', true),
                        'enrollments as total_enrollments_count',
                        'teachingAssignments',
                    ])
                    ->get(),
            )
            : collect();

        $teachers = User::query()
            ->assignableAsTeacher()
            ->orderBy('name')
            ->get(['id', 'name', 'nuptk']);

        $selectedClassroom = $selectedClassroomId !== null
            ? $classrooms->firstWhere('id', $selectedClassroomId)
            : $classrooms->first();

        $assignmentRows = collect();
        if ($selectedClassroom !== null && $activePeriod !== null) {
            $existingBySubject = TeachingAssignment::query()
                ->where('classroom_id', $selectedClassroom->id)
                ->get()
                ->keyBy('subject_id');

            $classroomCurriculumId = $selectedClassroom->curriculum_id ?? $selectedCurriculum?->id;
            $classroomSubjects = Subject::query()
                ->when($classroomCurriculumId !== null, static fn ($q) => $q->where('curriculum_id', $classroomCurriculumId))
                ->whereHas('gradeLevels', static fn ($q) => $q->where('grade_level', $selectedClassroom->grade_level))
                ->with([
                    'group:id,name,sort_order',
                    'gradeLevels' => static fn ($q) => $q->where('grade_level', $selectedClassroom->grade_level),
                ])
                ->orderBy('code')
                ->get();

            $assignmentRows = $classroomSubjects
                ->map(static function (Subject $subject) use ($existingBySubject): array {
                    $existing = $existingBySubject->get($subject->id);

                    return [
                        'subject' => $subject,
                        'teacher_id' => $existing?->teacher_id,
                        'status' => $existing?->status ?? 'draft',
                    ];
                });
        }

        return [
            'school' => $school,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'curriculums' => $curriculums,
            'selectedCurriculum' => $selectedCurriculum,
            'subjectGroups' => $subjectGroups,
            'subjects' => $subjects,
            'classrooms' => $classrooms,
            'teachers' => $teachers,
            'selectedClassroom' => $selectedClassroom,
            'assignmentRows' => $assignmentRows,
        ];
    }

    /**
     * Ambil data ringkas halaman Pengaturan Tahun Pelajaran, Semester, dan Pergantian TA.
     *
     * @return array<string, mixed>
     */
    public function settings(string $activeTab = 'pengaturan'): array
    {
        $activePeriod = AcademicPeriod::active();
        $periods = AcademicPeriod::query()
            ->withCount('classrooms')
            ->orderByDesc('is_active')
            ->orderByDesc('academic_year')
            ->orderBy('semester')
            ->get();

        $academicYears = $periods
            ->groupBy('academic_year')
            ->filter(static function ($yearPeriods, string $year) use ($activePeriod): bool {
                if ($activePeriod !== null && AcademicPeriod::parseStartYear($year) < $activePeriod->startYear()) {
                    return false;
                }

                return ($activePeriod !== null && $year === $activePeriod->academic_year) || (int) $yearPeriods->sum('classrooms_count') > 0;
            })
            ->keys()
            ->values();

        if ($academicYears->isEmpty()) {
            $academicYears = $periods->pluck('academic_year')->unique()->values();
        }

        $targetAcademicYears = $periods
            ->groupBy('academic_year')
            ->filter(static function ($yearPeriods, string $year) use ($activePeriod): bool {
                if ($activePeriod !== null && $year === $activePeriod->academic_year) {
                    return false;
                }

                return (int) $yearPeriods->sum('classrooms_count') === 0;
            })
            ->keys()
            ->values();

        $classrooms = $activePeriod !== null
            ? EducationLevel::sortClassrooms(
                Classroom::query()
                    ->where('academic_period_id', $activePeriod->id)
                    ->with(['homeroomTeacher:id,name', 'curriculum:id,code,name'])
                    ->withCount(['enrollments' => static fn ($q) => $q->where('is_active', true)])
                    ->get(),
            )
            : collect();

        $curriculums = Curriculum::query()->orderByDesc('is_default')->orderBy('id')->get();
        $defaultCurriculumId = Curriculum::ensureDefaultExists()->id;
        $transitionCurriculumDefaults = [];
        foreach ($classrooms as $classroom) {
            $transitionCurriculumDefaults[$classroom->id] = Curriculum::resolveCohortDefaultId($classroom, $classrooms, $defaultCurriculumId);
        }

        $retainingCandidates = $activePeriod !== null
            ? StudentEnrollment::query()
                ->where('academic_period_id', $activePeriod->id)
                ->where('is_active', true)
                ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
                ->with(['student:id,nis,name', 'classroom:id,name,grade_level'])
                ->get()
                ->sortBy(static fn (StudentEnrollment $enrollment): string => sprintf(
                    '%s-%s',
                    $enrollment->classroom?->name ?? '',
                    $enrollment->student?->name ?? '',
                ))
                ->values()
            : collect();

        $gradingReadiness = $activePeriod !== null
            ? [
                'total' => TeachingAssignment::query()->where('academic_period_id', $activePeriod->id)->count(),
                'submitted' => TeachingAssignment::query()->where('academic_period_id', $activePeriod->id)->where('status', 'submitted')->count(),
            ]
            : ['total' => 0, 'submitted' => 0];

        return [
            'activeTab' => $activeTab,
            'activePeriod' => $activePeriod,
            'periods' => $periods,
            'academicYears' => $academicYears,
            'targetAcademicYears' => $targetAcademicYears,
            'nextAcademicYear' => $this->suggestNextAcademicYear($activePeriod?->academic_year),
            'curriculums' => $curriculums,
            'transitionCurriculumDefaults' => $transitionCurriculumDefaults,
            'classrooms' => $classrooms,
            'teachers' => User::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'retainingCandidates' => $retainingCandidates,
            'gradingReadiness' => $gradingReadiness,
        ];
    }

    private function suggestNextAcademicYear(?string $currentYear): string
    {
        if (is_string($currentYear) && preg_match('/^(\d{4})\/(\d{4})$/', $currentYear, $matches) === 1) {
            return ((int) $matches[1] + 1).'/'.((int) $matches[2] + 1);
        }

        return ((int) now()->format('Y')).'/'.((int) now()->format('Y') + 1);
    }
}
