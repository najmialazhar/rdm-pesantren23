<?php

namespace App\Modules\Homeroom\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Homeroom\Models\StudentAchievement;
use App\Modules\Homeroom\Models\StudentAttendance;
use App\Modules\Homeroom\Models\StudentExtracurricular;
use App\Modules\Homeroom\Models\StudentHomeroomNote;
use App\Modules\Homeroom\Models\StudentPersonality;
use App\Modules\Students\Models\StudentEnrollment;

class HomeroomQuery
{
    /**
     * Ambil seluruh konteks wali kelas, progres setoran nilai, non-akademik, dan pembina ekstrakurikuler.
     *
     * @return array<string, mixed>
     */
    public function get(?User $user = null, ?int $classroomId = null, ?int $extracurricularId = null): array
    {
        $activePeriod = AcademicPeriod::active();
        $teachers = User::query()
            ->assignableAsTeacher()
            ->orderBy('name')
            ->get(['id', 'name']);

        $extracurricularsMaster = Extracurricular::query()
            ->with('coordinator:id,name')
            ->withCount('records')
            ->orderBy('name')
            ->get();

        $myExtracurriculars = $user !== null
            ? $extracurricularsMaster->where('coordinator_id', $user->id)->values()
            : collect();

        $activeExtracurricular = $extracurricularId !== null
            ? ($myExtracurriculars->firstWhere('id', $extracurricularId) ?? $myExtracurriculars->first())
            : $myExtracurriculars->first();

        if ($activePeriod === null) {
            return [
                'activePeriod' => null,
                'classrooms' => collect(),
                'myClassrooms' => collect(),
                'classroom' => null,
                'subjectProgress' => collect(),
                'students' => collect(),
                'achievements' => collect(),
                'teachers' => $teachers,
                'extracurricularsMaster' => $extracurricularsMaster,
                'myExtracurriculars' => $myExtracurriculars,
                'activeExtracurricular' => $activeExtracurricular,
                'extracurricularMembers' => collect(),
                'availableStudentsForExtracurricular' => collect(),
                'canUnlock' => false,
            ];
        }

        $classrooms = EducationLevel::sortClassrooms(
            Classroom::query()
                ->where('academic_period_id', $activePeriod->id)
                ->with('homeroomTeacher:id,name')
                ->get(),
        );

        $myClassrooms = $user !== null
            ? $classrooms->where('homeroom_teacher_id', $user->id)->values()
            : collect();

        $classroom = $classroomId !== null
            ? ($myClassrooms->firstWhere('id', $classroomId) ?? $myClassrooms->first())
            : $myClassrooms->first();

        $extracurricularMembers = collect();
        $availableStudentsForExtracurricular = collect();
        if ($activeExtracurricular !== null) {
            $extracurricularMembers = StudentExtracurricular::query()
                ->where('academic_period_id', $activePeriod->id)
                ->where('extracurricular_id', $activeExtracurricular->id)
                ->with([
                    'student:id,nis,nisn,name,status',
                    'student.enrollments' => static fn ($q) => $q
                        ->where('academic_period_id', $activePeriod->id)
                        ->where('is_active', true)
                        ->with('classroom:id,name'),
                ])
                ->get()
                ->filter(static fn (StudentExtracurricular $record): bool => $record->student?->status === 'active')
                ->sortBy(static fn (StudentExtracurricular $record): string => $record->student?->name ?? '')
                ->values();

            $memberStudentIds = $extracurricularMembers->pluck('student_id')->all();

            $availableStudentsForExtracurricular = StudentEnrollment::query()
                ->where('academic_period_id', $activePeriod->id)
                ->where('is_active', true)
                ->whereNotIn('student_id', $memberStudentIds)
                ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
                ->with(['student:id,nis,nisn,name', 'classroom:id,name'])
                ->get()
                ->sortBy(static fn (StudentEnrollment $enrollment): string => $enrollment->student?->name ?? '')
                ->values();
        }

        if ($classroom === null) {
            return [
                'activePeriod' => $activePeriod,
                'classrooms' => $classrooms,
                'myClassrooms' => $myClassrooms,
                'classroom' => null,
                'subjectProgress' => collect(),
                'students' => collect(),
                'achievements' => collect(),
                'teachers' => $teachers,
                'extracurricularsMaster' => $extracurricularsMaster,
                'myExtracurriculars' => $myExtracurriculars,
                'activeExtracurricular' => $activeExtracurricular,
                'extracurricularMembers' => $extracurricularMembers,
                'availableStudentsForExtracurricular' => $availableStudentsForExtracurricular,
                'canUnlock' => $user?->can('grading.scores.unlock') ?? false,
            ];
        }

        $enrollments = StudentEnrollment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $classroom->id)
            ->where('is_active', true)
            ->whereHas('student', static fn ($q) => $q->where('status', 'active'))
            ->with('student')
            ->get()
            ->sortBy(static fn (StudentEnrollment $enrollment): string => $enrollment->student?->name ?? '')
            ->values();

        $studentIds = $enrollments->pluck('student_id')->all();
        $studentCount = count($studentIds);

        $assignments = TeachingAssignment::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $classroom->id)
            ->with(['subject:id,code,name', 'teacher:id,name'])
            ->get()
            ->sortBy(static fn (TeachingAssignment $assignment): string => $assignment->subject?->code ?? '')
            ->values();

        $filledCounts = $assignments->isEmpty()
            ? collect()
            : FinalGrade::query()
                ->whereIn('teaching_assignment_id', $assignments->pluck('id')->all())
                ->whereNotNull('hpa')
                ->selectRaw('teaching_assignment_id, COUNT(*) as filled_total')
                ->groupBy('teaching_assignment_id')
                ->pluck('filled_total', 'teaching_assignment_id');

        $subjectProgress = $assignments->map(static function (TeachingAssignment $assignment) use ($filledCounts, $studentCount): array {
            return [
                'assignment' => $assignment,
                'filled_count' => (int) ($filledCounts->get($assignment->id) ?? 0),
                'student_count' => $studentCount,
            ];
        });

        $attendances = StudentAttendance::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $personalities = StudentPersonality::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $studentExtracurriculars = StudentExtracurricular::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('student_id', $studentIds)
            ->with('extracurricular:id,name')
            ->get()
            ->groupBy('student_id');

        $notes = StudentHomeroomNote::query()
            ->where('academic_period_id', $activePeriod->id)
            ->whereIn('student_id', $studentIds)
            ->get()
            ->keyBy('student_id');

        $unfinishedCounts = $assignments->isEmpty() || $studentIds === []
            ? collect()
            : FinalGrade::query()
                ->whereIn('teaching_assignment_id', $assignments->pluck('id')->all())
                ->whereIn('student_id', $studentIds)
                ->whereNotNull('hpa')
                ->where('is_passed', false)
                ->selectRaw('student_id, COUNT(*) as unfinished_total')
                ->groupBy('student_id')
                ->pluck('unfinished_total', 'student_id');

        $students = $enrollments->map(static function (StudentEnrollment $enrollment) use (
            $activePeriod,
            $attendances,
            $personalities,
            $studentExtracurriculars,
            $notes,
            $unfinishedCounts,
        ): array {
            $student = $enrollment->student;
            $attendance = $attendances->get($student->id);
            $personality = $personalities->get($student->id);
            $ekskuls = $studentExtracurriculars->get($student->id, collect());
            $noteRecord = $notes->get($student->id);

            $sick = (int) ($attendance?->sick ?? 0);
            $permission = (int) ($attendance?->permission ?? 0);
            $absent = (int) ($attendance?->absent ?? 0);

            $ibadah = (int) ($personality?->ibadah ?? 80);
            $akhlaq = (int) ($personality?->akhlaq ?? 80);
            $kerajinan = (int) ($personality?->kerajinan ?? 80);
            $kedisiplinan = (int) ($personality?->kedisiplinan ?? 80);
            $kerapihan = (int) ($personality?->kerapihan ?? 80);
            $kebersihan = (int) ($personality?->kebersihan ?? 80);

            $attitudeAvg = (int) round(($ibadah + $akhlaq + $kerajinan + $kedisiplinan + $kerapihan + $kebersihan) / 6);
            $unfinishedCount = (int) ($unfinishedCounts->get($student->id) ?? 0);
            $attendancePercent = max(0, 100 - $absent);

            $eligible = $attendancePercent >= $activePeriod->min_attendance_percent
                && $unfinishedCount <= $activePeriod->max_unfinished_subjects
                && $attitudeAvg >= $activePeriod->min_attitude_score;

            $promotionStatus = $noteRecord?->promotion_status ?? 'auto';
            $decision = match ($promotionStatus) {
                'promoted' => 'Memenuhi Syarat',
                'retained' => 'Perlu Pembinaan',
                default => $eligible ? 'Memenuhi Syarat' : 'Perlu Pembinaan',
            };

            return [
                'student' => $student,
                'sick' => $sick,
                'permission' => $permission,
                'absent' => $absent,
                'ibadah' => $ibadah,
                'akhlaq' => $akhlaq,
                'kerajinan' => $kerajinan,
                'kedisiplinan' => $kedisiplinan,
                'kerapihan' => $kerapihan,
                'kebersihan' => $kebersihan,
                'attitude_avg' => $attitudeAvg,
                'unfinished_count' => $unfinishedCount,
                'extracurriculars' => $ekskuls
                    ->map(static fn (StudentExtracurricular $item): string => trim(
                        ($item->extracurricular?->name ?? 'Ekskul').' ('.($item->predicate ?? 'Baik').')',
                    ))
                    ->implode(', ') ?: '—',
                'note' => $noteRecord?->note ?? '',
                'promotion_status' => $promotionStatus,
                'decision' => $decision,
                'eligible' => $eligible,
            ];
        });

        $achievements = StudentAchievement::query()
            ->where('academic_period_id', $activePeriod->id)
            ->where('classroom_id', $classroom->id)
            ->with('student:id,nis,name')
            ->orderByDesc('id')
            ->get();

        return [
            'activePeriod' => $activePeriod,
            'classrooms' => $classrooms,
            'myClassrooms' => $myClassrooms,
            'classroom' => $classroom,
            'subjectProgress' => $subjectProgress,
            'students' => $students,
            'achievements' => $achievements,
            'teachers' => $teachers,
            'extracurricularsMaster' => $extracurricularsMaster,
            'myExtracurriculars' => $myExtracurriculars,
            'activeExtracurricular' => $activeExtracurricular,
            'extracurricularMembers' => $extracurricularMembers,
            'availableStudentsForExtracurricular' => $availableStudentsForExtracurricular,
            'canUnlock' => $user?->can('grading.scores.unlock') ?? false,
        ];
    }
}
