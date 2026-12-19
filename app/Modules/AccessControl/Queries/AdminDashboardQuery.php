<?php

namespace App\Modules\AccessControl\Queries;

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\AccessControl\Models\ActivityLog;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Students\Models\Student;

class AdminDashboardQuery
{
    /**
     * Data live dashboard Admin/Proktor dari MariaDB.
     *
     * @return array<string, mixed>
     */
    public function get(?string $search = null): array
    {
        $activePeriod = AcademicPeriod::active();
        $school = SchoolProfile::current();
        $keyword = trim((string) $search);

        $teacherCount = User::query()->where('is_active', true)->count();
        $studentCount = Student::query()->where('status', 'active')->count();
        $classroomCount = $activePeriod !== null
            ? Classroom::query()->where('academic_period_id', $activePeriod->id)->count()
            : 0;
        $extracurricularCount = Extracurricular::query()->count();

        $activities = ActivityLog::query()
            ->when($keyword !== '', function ($query) use ($keyword): void {
                $like = '%'.$keyword.'%';
                $query->where(function ($subQuery) use ($like): void {
                    $subQuery->where('actor_label', 'like', $like)
                        ->orWhere('level', 'like', $like)
                        ->orWhere('description', 'like', $like);
                });
            })
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(static fn (ActivityLog $log): array => [
                'actor' => $log->actor_label.' — '.$log->description,
                'level' => $log->level,
                'status' => $log->status,
                'time' => $log->created_at?->diffForHumans() ?? 'baru saja',
            ])
            ->all();

        return [
            'stats' => [
                ['label' => 'Guru', 'count' => $teacherCount, 'hint' => 'Pendidik & staf aktif', 'route' => 'users.index'],
                ['label' => 'Santri', 'count' => $studentCount, 'hint' => 'Santri aktif VII–IX', 'route' => 'students.index'],
                ['label' => 'Kelas', 'count' => $classroomCount, 'hint' => 'Rombel periode aktif', 'route' => 'academic.classrooms'],
                ['label' => 'Ekstrakurikuler', 'count' => $extracurricularCount, 'hint' => 'Kegiatan terdaftar', 'route' => 'homeroom.extracurriculars'],
            ],
            'info' => [
                'title' => 'Raport Digital — '.$school->name,
                'period' => $activePeriod?->label() ?? 'Belum dikonfigurasi',
                'body' => 'Aplikasi terhubung penuh ke database MariaDB untuk pengelolaan nilai harian, PTS/PAS, rekap wali kelas, ekstrakurikuler, leger, dan cetak rapor internal '.$school->name.'.',
                'version' => 'Raport Digital v.'.config('app.version'),
            ],
            'search' => $keyword,
            'activities' => $activities,
        ];
    }
}
