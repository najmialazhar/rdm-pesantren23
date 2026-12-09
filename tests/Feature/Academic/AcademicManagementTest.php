<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Academic\Queries\AcademicQuery;
use App\Modules\AccessControl\Queries\SidebarNavigationQuery;
use App\Modules\ReportCards\Queries\ReportCardsQuery;
use Database\Seeders\CleanSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menyimpan profil madrasah dan pengaturan periode akademik ke database', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $this->actingAs($proktor)
        ->put(route('academic.school.update'), [
            'name' => 'MTs Contoh Terpadu',
            'nsm' => '121232049999',
            'npsn' => '20299999',
            'mudir' => 'Ustadz Mahmud Fulan',
            'mudir_nip' => '197501012005011001',
            'curriculum_head' => 'Ustadz Karim Fulan',
            'address' => 'Jl. Contoh No. 23',
            'phone' => '022-1234567',
        ])
        ->assertRedirect(route('academic.school'));

    expect(SchoolProfile::current()->name)->toBe('MTs Contoh Terpadu')
        ->and(SchoolProfile::current()->mudir)->toBe('Ustadz Mahmud Fulan')
        ->and(SchoolProfile::current()->mudir_nip)->toBe('197501012005011001');

    $this->actingAs($proktor)
        ->get(route('academic.school'))
        ->assertOk()
        ->assertSee('NIP Kepala Madrasah')
        ->assertSee('197501012005011001');

    $this->actingAs($proktor)
        ->post(route('academic.periods.store'), [
            'academic_year' => '2026/2027',
            'semester' => 'genap',
            'default_weight_nh' => 60,
            'default_weight_pts' => 10,
            'default_weight_pas' => 30,
            'min_attendance_percent' => 85,
            'max_unfinished_subjects' => 1,
            'min_attitude_score' => 75,
        ])
        ->assertRedirect(route('academic.index'));

    $activePeriod = AcademicPeriod::active();
    expect($activePeriod)->not->toBeNull()
        ->and($activePeriod?->academic_year)->toBe('2026/2027')
        ->and($activePeriod?->semester)->toBe('genap')
        ->and($activePeriod?->default_weight_nh)->toBe(60);
});

it('mengelola kelompok mapel, mata pelajaran, rombel, wali kelas, pengampu, dan cetak', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $this->actingAs($proktor)
        ->post(route('academic.subject-groups.store'), [
            'name' => 'Kelompok Muatan Contoh',
            'sort_order' => 5,
        ])
        ->assertRedirect(route('academic.subjects', ['tab' => 'kelompok']));

    $newGroup = SubjectGroup::query()->where('name', 'Kelompok Muatan Contoh')->firstOrFail();

    $this->actingAs($proktor)
        ->put(route('academic.subject-groups.update', $newGroup), [
            'name' => 'Kelompok Lokal Contoh',
            'sort_order' => 6,
        ])
        ->assertRedirect(route('academic.subjects', ['tab' => 'kelompok']));

    expect($newGroup->fresh()->name)->toBe('Kelompok Lokal Contoh');

    $usedGroup = SubjectGroup::query()->whereHas('subjects')->firstOrFail();
    $this->actingAs($proktor)
        ->delete(route('academic.subject-groups.destroy', $usedGroup))
        ->assertSessionHasErrors('group');

    $this->actingAs($proktor)
        ->post(route('academic.subjects.store'), [
            'subject_group_id' => $newGroup->id,
            'code' => 'MLK',
            'name' => 'Muatan Lokal Contoh',
            'grade_levels' => ['VII'],
            'kkm_by_level' => ['VII' => 76],
        ])
        ->assertRedirect(route('academic.subjects'));

    $newSubject = Subject::query()->where('code', 'MLK')->firstOrFail();

    $teacher = User::factory()->create(['is_active' => true]);
    $this->actingAs($proktor)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'VII',
            'name' => 'VII B',
            'homeroom_teacher_id' => $teacher->id,
        ])
        ->assertRedirect(route('academic.classrooms'));

    $newClassroom = Classroom::query()->where('name', 'VII B')->firstOrFail();
    expect($teacher->fresh()->roles->pluck('slug'))->toContain('wali_kelas');

    $this->actingAs($proktor)
        ->put(route('academic.assignments.update'), [
            'classroom_id' => $newClassroom->id,
            'teachers' => [
                $newSubject->id => $teacher->id,
            ],
        ])
        ->assertRedirect(route('academic.assignments', ['kelas' => $newClassroom->id]));

    expect(TeachingAssignment::query()
        ->where('classroom_id', $newClassroom->id)
        ->where('subject_id', $newSubject->id)
        ->value('teacher_id'))->toBe($teacher->id);
    expect($teacher->fresh()->roles->pluck('slug'))->toContain('guru_mapel');

    $this->actingAs($proktor)
        ->put(route('report-cards.settings.update'), [
            'report_place' => 'Cirengit Contoh',
            'report_date' => '2025-12-22',
            'top_rank_limit' => 3,
            'watermark_text' => 'RAHASIA CONTOH',
            'show_watermark' => '1',
        ])
        ->assertRedirect(route('report-cards.settings'));

    expect(AcademicPeriod::active()?->top_rank_limit)->toBe(3)
        ->and(AcademicPeriod::active()?->show_watermark)->toBeTrue();

    // Uji hapus kelompok setelah mapel dipindah tidak dilakukan, pastikan kelompok kosong terhapus
    $unusedGroup = SubjectGroup::query()->create(['name' => 'Kelompok Kosong Sementara', 'sort_order' => 9]);
    $this->actingAs($proktor)
        ->delete(route('academic.subject-groups.destroy', $unusedGroup))
        ->assertRedirect(route('academic.subjects', ['tab' => 'kelompok']));
    expect(SubjectGroup::query()->find($unusedGroup->id))->toBeNull();
});

it('mendukung pembuatan rombel tingkat I-VI untuk SD dan X-XII untuk SMA serta menolak tingkat di luar jenjang aktif', function () {
    $this->seed(CleanSetupSeeder::class);
    $admin = User::query()->where('email', User::SUPERADMIN_EMAIL)->firstOrFail();
    $period = AcademicPeriod::query()->create([
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'is_active' => true,
    ]);

    $school = SchoolProfile::query()->create(array_merge(
        SchoolProfile::defaultPrintSettings('sd'),
        ['name' => 'SD Contoh', 'school_type' => 'sd', 'setup_completed_at' => now()],
    ));

    $this->actingAs($admin)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'VII',
            'name' => 'VII A',
        ])
        ->assertSessionHasErrors('grade_level');

    $this->actingAs($admin)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'I',
            'name' => 'I A',
        ])
        ->assertRedirect(route('academic.classrooms'));

    $this->actingAs($admin)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'VI',
            'name' => 'VI A',
        ])
        ->assertRedirect(route('academic.classrooms'));

    expect(Classroom::query()->where('academic_period_id', $period->id)->where('grade_level', 'I')->exists())->toBeTrue()
        ->and(Classroom::query()->where('academic_period_id', $period->id)->where('grade_level', 'VI')->exists())->toBeTrue();

    // Uji jenjang SMA (X-XII) pada database bersih
    Classroom::query()->delete();
    $school->update(['school_type' => 'sma']);

    $this->actingAs($admin)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'I',
            'name' => 'I B',
        ])
        ->assertSessionHasErrors('grade_level');

    $this->actingAs($admin)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'X',
            'name' => 'X A',
        ])
        ->assertRedirect(route('academic.classrooms'));

    expect(Classroom::query()->where('academic_period_id', $period->id)->where('grade_level', 'X')->exists())->toBeTrue();
});

it('mengurutkan daftar rombel dan tingkat kelas SD I-VI sesuai urutan kelas asli bukan alfabet', function () {
    $this->seed(CleanSetupSeeder::class);
    $admin = User::query()->where('email', User::SUPERADMIN_EMAIL)->firstOrFail();

    SchoolProfile::query()->create(array_merge(
        SchoolProfile::defaultPrintSettings('sd'),
        ['name' => 'SD Urutan Contoh', 'school_type' => 'sd', 'setup_completed_at' => now()],
    ));

    $period = AcademicPeriod::query()->create([
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
        'is_active' => true,
    ]);
    $curriculum = Curriculum::ensureDefaultExists();

    foreach (['VI', 'IV', 'II', 'V', 'I', 'III'] as $grade) {
        Classroom::query()->create([
            'academic_period_id' => $period->id,
            'curriculum_id' => $curriculum->id,
            'grade_level' => $grade,
            'name' => "{$grade} A",
        ]);
    }

    $academicData = app(AcademicQuery::class)->get();
    expect($academicData['classrooms']->pluck('name')->all())
        ->toBe(['I A', 'II A', 'III A', 'IV A', 'V A', 'VI A']);

    $reportData = app(ReportCardsQuery::class)->get($admin);
    expect($reportData['gradeLevels']->all())
        ->toBe(['I', 'II', 'III', 'IV', 'V', 'VI'])
        ->and($reportData['classrooms']->pluck('name')->all())
        ->toBe(['I A', 'II A', 'III A', 'IV A', 'V A', 'VI A']);
});

it('mengurutkan tingkat MTs VII-VIII-IX sesuai urutan kelas bukan alfabet IX lebih dulu', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $academicData = app(AcademicQuery::class)->get();
    expect($academicData['classrooms']->pluck('name')->all())
        ->toBe(['VII A', 'VIII A', 'IX A']);

    $reportData = app(ReportCardsQuery::class)->get($proktor);
    expect($reportData['gradeLevels']->all())
        ->toBe(['VII', 'VIII', 'IX']);
});

it('mengurutkan daftar rombel di sidebar guru dan halaman penilaian berdasarkan urutan tingkat asli', function () {
    $this->seed();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $period = AcademicPeriod::active();
    $subject = Subject::query()->where('code', 'FQH')->firstOrFail();

    foreach (['IX A', 'VII A', 'VIII A'] as $roomName) {
        $room = Classroom::query()->where('academic_period_id', $period->id)->where('name', $roomName)->firstOrFail();
        TeachingAssignment::query()->updateOrCreate(
            ['classroom_id' => $room->id, 'subject_id' => $subject->id],
            ['academic_period_id' => $period->id, 'teacher_id' => $guru->id],
        );
    }

    $sidebar = app(SidebarNavigationQuery::class)->forTeacherSidebar($guru);
    $fqhEntry = collect($sidebar['subjects'])->firstWhere('code', 'FQH');
    expect(collect($fqhEntry['classes'])->pluck('name')->all())
        ->toBe(['VII A', 'VIII A', 'IX A']);
});
