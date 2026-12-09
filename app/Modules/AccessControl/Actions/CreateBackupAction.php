<?php

namespace App\Modules\AccessControl\Actions;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGradeLevel;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Models\TermExamScore;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Homeroom\Models\StudentAchievement;
use App\Modules\Homeroom\Models\StudentAttendance;
use App\Modules\Homeroom\Models\StudentExtracurricular;
use App\Modules\Homeroom\Models\StudentHomeroomNote;
use App\Modules\Homeroom\Models\StudentPersonality;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Modules\Students\Models\StudentMutation;
use App\Modules\Students\Models\StudentTransfer;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class CreateBackupAction
{
    public function __construct(private readonly RecordActivityAction $activity) {}

    /**
     * Buat arsip cadangan data akademik, santri, penilaian, dan wali kelas berformat `.rdm`.
     */
    public function execute(?User $actor = null): string
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $schoolSlug = Str::slug(SchoolProfile::current()->name ?: 'sekolah');
        if ($schoolSlug === '') {
            $schoolSlug = 'sekolah';
        }

        $classrooms = Classroom::query()->get();
        $assignments = TeachingAssignment::query()->get();
        $extracurriculars = Extracurricular::query()->get();

        $referencedUserIds = $classrooms->pluck('homeroom_teacher_id')
            ->merge($assignments->pluck('teacher_id'))
            ->merge($extracurriculars->pluck('coordinator_id'))
            ->filter()
            ->map(static fn ($id): int => (int) $id)
            ->unique()
            ->values()
            ->all();

        $userDirectory = $referencedUserIds === []
            ? []
            : User::query()
                ->whereIn('id', $referencedUserIds)
                ->orderBy('id')
                ->get(['id', 'email', 'nuptk'])
                ->map(static fn (User $user): array => [
                    'id' => (int) $user->id,
                    'email' => $user->email,
                    'nuptk' => $user->nuptk,
                ])
                ->values()
                ->all();

        $filename = "rdm-{$schoolSlug}-".now()->format('Y-m-d-His').'.rdm';
        $payload = [
            'app' => 'rdm-pesantren',
            'app_version' => config('app.version'),
            'version' => 1,
            'created_by' => $actor?->name ?? 'Proktor',
            'created_at' => now()->toIso8601String(),
            'user_directory' => $userDirectory,
            'tables' => [
                'school_profiles' => SchoolProfile::query()->get()->toArray(),
                'academic_periods' => AcademicPeriod::query()->get()->toArray(),
                'curriculums' => Curriculum::query()->get()->toArray(),
                'subject_groups' => SubjectGroup::query()->get()->toArray(),
                'subjects' => Subject::query()->get()->toArray(),
                'subject_grade_levels' => SubjectGradeLevel::query()->get()->toArray(),
                'classrooms' => $classrooms->toArray(),
                'teaching_assignments' => $assignments->toArray(),
                'students' => Student::query()->get()->toArray(),
                'student_enrollments' => StudentEnrollment::query()->get()->toArray(),
                'student_transfers' => StudentTransfer::query()->get()->toArray(),
                'student_mutations' => StudentMutation::query()->get()->toArray(),
                'sumatif_assessments' => SumatifAssessment::query()->get()->toArray(),
                'sumatif_scores' => SumatifScore::query()->get()->toArray(),
                'term_exam_scores' => TermExamScore::query()->get()->toArray(),
                'final_grades' => FinalGrade::query()->get()->toArray(),
                'extracurriculars' => Extracurricular::query()->get()->toArray(),
                'student_extracurriculars' => StudentExtracurricular::query()->get()->toArray(),
                'student_attendances' => StudentAttendance::query()->get()->toArray(),
                'student_personalities' => StudentPersonality::query()->get()->toArray(),
                'student_achievements' => StudentAchievement::query()->get()->toArray(),
                'student_homeroom_notes' => StudentHomeroomNote::query()->get()->toArray(),
            ],
        ];

        File::put($directory.DIRECTORY_SEPARATOR.$filename, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

        $this->activity->execute(
            $actor,
            $actor?->name ?? 'Sistem',
            'Proktor',
            'Membuat file cadangan '.$filename,
        );

        return $filename;
    }
}
