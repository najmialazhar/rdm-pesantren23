<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\AccessControl\Actions\CreateBackupAction;
use App\Modules\AccessControl\Actions\RestoreBackupAction;
use App\Modules\Grading\Actions\CalculateFinalGradeAction;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Grading\Models\TermExamScore;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\XlsxWorkbook;
use Database\Seeders\CleanSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function makeMultiGradeSubjectsXlsx(array $headers, array $rows, string $filename): UploadedFile
{
    $binary = XlsxWorkbook::buildBinary(
        title: 'UJI IMPOR MAPEL MULTI-TINGKAT',
        subtitle: 'Fixture pengujian fiktif',
        headers: $headers,
        rows: $rows,
        emptyBorderedRows: 2,
    );

    $xlsxPath = tempnam(sys_get_temp_dir(), 'rdm-test-').'.xlsx';
    file_put_contents($xlsxPath, $binary);

    return new UploadedFile(
        $xlsxPath,
        $filename,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('menyimpan satu mata pelajaran untuk beberapa tingkat dengan KKM masing-masing dan menampilkannya satu baris', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $group = SubjectGroup::query()->firstOrFail();

    $this->actingAs($proktor)
        ->post(route('academic.subjects.store'), [
            'curriculum_id' => $group->curriculum_id,
            'subject_group_id' => $group->id,
            'code' => 'TAFSIR',
            'name' => 'Tafsir',
            'grade_levels' => ['VII', 'VIII', 'IX'],
            'kkm_by_level' => [
                'VII' => 70,
                'VIII' => 72,
                'IX' => 75,
            ],
        ])
        ->assertRedirect(route('academic.subjects'));

    expect(Subject::query()->where('code', 'TAFSIR')->count())->toBe(1);

    $tafsir = Subject::query()->where('code', 'TAFSIR')->with('gradeLevels')->firstOrFail();
    expect($tafsir->gradeLevelLabels())->toBe(['VII', 'VIII', 'IX'])
        ->and($tafsir->kkmForGrade('VII'))->toBe(70)
        ->and($tafsir->kkmForGrade('VIII'))->toBe(72)
        ->and($tafsir->kkmForGrade('IX'))->toBe(75);

    $this->actingAs($proktor)
        ->get(route('academic.subjects'))
        ->assertOk()
        ->assertSee('TAFSIR')
        ->assertSee('Tafsir')
        ->assertSee('VII: 70 · VIII: 72 · IX: 75');
});

it('menggunakan KKM sesuai tingkat rombel saat hitung nilai akhir dan melarang hapus tingkat yang sudah dipakai pengampu', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $group = SubjectGroup::query()->firstOrFail();

    $this->actingAs($proktor)
        ->post(route('academic.subjects.store'), [
            'curriculum_id' => $group->curriculum_id,
            'subject_group_id' => $group->id,
            'code' => 'TAFSIR',
            'name' => 'Tafsir',
            'grade_levels' => ['VII', 'VIII'],
            'kkm_by_level' => [
                'VII' => 70,
                'VIII' => 78,
                'IX' => 80,
            ],
        ])
        ->assertRedirect(route('academic.subjects'));

    $tafsir = Subject::query()->where('code', 'TAFSIR')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c8a = Classroom::query()->where('name', 'VIII A')->firstOrFail();
    $c9a = Classroom::query()->where('name', 'IX A')->firstOrFail();

    // Tugaskan ke VII A dan VIII A memakai 1 subject_id yang sama
    $this->actingAs($proktor)
        ->put(route('academic.assignments.update'), [
            'classroom_id' => $c7a->id,
            'teachers' => [$tafsir->id => $guru->id],
        ])
        ->assertRedirect(route('academic.assignments', ['kelas' => $c7a->id]));

    $this->actingAs($proktor)
        ->put(route('academic.assignments.update'), [
            'classroom_id' => $c8a->id,
            'teachers' => [$tafsir->id => $guru->id],
        ])
        ->assertRedirect(route('academic.assignments', ['kelas' => $c8a->id]));

    // Ditolak menugaskan ke IX A karena IX tidak dipilih pada mapel Tafsir
    $this->actingAs($proktor)
        ->put(route('academic.assignments.update'), [
            'classroom_id' => $c9a->id,
            'teachers' => [$tafsir->id => $guru->id],
        ])
        ->assertSessionHasErrors('teachers');

    // Nilai 74: tuntas di VII A (KKM 70), belum tuntas di VIII A (KKM 78)
    $ta7 = TeachingAssignment::query()->where('classroom_id', $c7a->id)->where('subject_id', $tafsir->id)->firstOrFail();
    $ta8 = TeachingAssignment::query()->where('classroom_id', $c8a->id)->where('subject_id', $tafsir->id)->firstOrFail();

    $student7 = StudentEnrollment::query()->where('classroom_id', $c7a->id)->where('is_active', true)->firstOrFail()->student;
    $student8 = StudentEnrollment::query()->where('classroom_id', $c8a->id)->where('is_active', true)->firstOrFail()->student;

    $a7 = SumatifAssessment::query()->create(['teaching_assignment_id' => $ta7->id, 'title' => 'Sumatif 1', 'sort_order' => 1]);
    SumatifScore::query()->create(['sumatif_assessment_id' => $a7->id, 'student_id' => $student7->id, 'score' => 74]);
    TermExamScore::query()->create(['teaching_assignment_id' => $ta7->id, 'student_id' => $student7->id, 'pas_score' => 74]);

    $a8 = SumatifAssessment::query()->create(['teaching_assignment_id' => $ta8->id, 'title' => 'Sumatif 1', 'sort_order' => 1]);
    SumatifScore::query()->create(['sumatif_assessment_id' => $a8->id, 'student_id' => $student8->id, 'score' => 74]);
    TermExamScore::query()->create(['teaching_assignment_id' => $ta8->id, 'student_id' => $student8->id, 'pas_score' => 74]);

    $calculator = app(CalculateFinalGradeAction::class);
    $calculator->execute($ta7);
    $calculator->execute($ta8);

    expect(FinalGrade::query()->where('teaching_assignment_id', $ta7->id)->where('student_id', $student7->id)->firstOrFail()->is_passed)->toBeTrue()
        ->and(FinalGrade::query()->where('teaching_assignment_id', $ta8->id)->where('student_id', $student8->id)->firstOrFail()->is_passed)->toBeFalse();

    // Boleh menambah tingkat IX pada mapel yang sudah dipakai VII A & VIII A
    $this->actingAs($proktor)
        ->put(route('academic.subjects.update', $tafsir), [
            'curriculum_id' => $tafsir->curriculum_id,
            'subject_group_id' => $tafsir->subject_group_id,
            'code' => 'TAFSIR',
            'name' => 'Tafsir Al-Quran',
            'grade_levels' => ['VII', 'VIII', 'IX'],
            'kkm_by_level' => ['VII' => 70, 'VIII' => 78, 'IX' => 80],
        ])
        ->assertRedirect(route('academic.subjects'));

    expect($tafsir->fresh()->supportsGradeLevel('IX'))->toBeTrue();

    // Ditolak menghapus tingkat VII karena sudah dipakai di teaching_assignments VII A
    $this->actingAs($proktor)
        ->put(route('academic.subjects.update', $tafsir), [
            'curriculum_id' => $tafsir->curriculum_id,
            'subject_group_id' => $tafsir->subject_group_id,
            'code' => 'TAFSIR',
            'name' => 'Tafsir Al-Quran',
            'grade_levels' => ['VIII', 'IX'],
            'kkm_by_level' => ['VIII' => 78, 'IX' => 80],
        ])
        ->assertSessionHasErrors('grade_levels');

    expect($tafsir->fresh()->supportsGradeLevel('VII'))->toBeTrue();
});

it('mengimpor Excel multi-tingkat dalam satu baris maupun beberapa baris berkode sama serta menyertakan grade level saat backup dan restore', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $upload = makeMultiGradeSubjectsXlsx(
        ['Kode Mapel *', 'Nama Mata Pelajaran *', 'Kelompok Mapel *', 'Tingkat * (VII/VIII/IX)', 'KKM * (0-100)'],
        [
            ['TAFSIR', 'Tafsir', "Al-Ulum Asy-Syar'iyyah", 'VII, VIII, IX', 70],
            ['HADITS', 'Hadits', "Al-Ulum Asy-Syar'iyyah", 'VII', 72],
            ['HADITS', 'Hadits', "Al-Ulum Asy-Syar'iyyah", 'VIII', 75],
        ],
        'mapel-multi.xlsx',
    );

    $this->actingAs($proktor)
        ->post(route('academic.subjects.import'), ['excel_file' => $upload])
        ->assertRedirect(route('academic.subjects'))
        ->assertSessionHas('status');

    $tafsir = Subject::query()->where('code', 'TAFSIR')->with('gradeLevels')->firstOrFail();
    $hadits = Subject::query()->where('code', 'HADITS')->with('gradeLevels')->firstOrFail();

    expect($tafsir->gradeLevelLabels())->toBe(['VII', 'VIII', 'IX'])
        ->and($tafsir->kkmForGrade('VII'))->toBe(70)
        ->and($tafsir->kkmForGrade('IX'))->toBe(70)
        ->and($hadits->gradeLevelLabels())->toBe(['VII', 'VIII'])
        ->and($hadits->kkmForGrade('VII'))->toBe(72)
        ->and($hadits->kkmForGrade('VIII'))->toBe(75);

    // Backup & Restore tetap menjaga subject_grade_levels
    $backupFile = app(CreateBackupAction::class)->execute($proktor);
    $backupPath = storage_path('app/backups/'.$backupFile);
    $content = File::get($backupPath);

    $tafsir->delete();
    expect(Subject::query()->where('code', 'TAFSIR')->exists())->toBeFalse();

    app(RestoreBackupAction::class)->execute($content, $proktor);
    $restored = Subject::query()->where('code', 'TAFSIR')->with('gradeLevels')->firstOrFail();
    expect($restored->gradeLevelLabels())->toBe(['VII', 'VIII', 'IX'])
        ->and($restored->kkmForGrade('VIII'))->toBe(70);

    @unlink($backupPath);
});

it('menggabungkan mapel lama per tingkat menjadi satu master mapel saat migrasi skema dijalankan', function () {
    $this->seed();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c8a = Classroom::query()->where('name', 'VIII A')->firstOrFail();
    $group = SubjectGroup::query()->firstOrFail();

    $this->artisan('migrate:rollback', [
        '--path' => 'database/migrations/2026_12_04_020100_drop_legacy_grade_columns_from_subjects_table.php',
    ])->assertExitCode(0);
    $this->artisan('migrate:rollback', [
        '--path' => 'database/migrations/2026_12_04_020000_create_subject_grade_levels_table.php',
    ])->assertExitCode(0);

    $now = now();
    $id7 = DB::table('subjects')->insertGetId([
        'curriculum_id' => $group->curriculum_id,
        'subject_group_id' => $group->id,
        'code' => 'Tafsir7',
        'name' => 'Tafsir',
        'grade_level' => 'VII',
        'kkm' => 70,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $id8 = DB::table('subjects')->insertGetId([
        'curriculum_id' => $group->curriculum_id,
        'subject_group_id' => $group->id,
        'code' => 'Tafsir8',
        'name' => 'Tafsir',
        'grade_level' => 'VIII',
        'kkm' => 70,
        'created_at' => $now,
        'updated_at' => $now,
    ]);
    $id9 = DB::table('subjects')->insertGetId([
        'curriculum_id' => $group->curriculum_id,
        'subject_group_id' => $group->id,
        'code' => 'Tafsir9',
        'name' => 'Tafsir',
        'grade_level' => 'IX',
        'kkm' => 72,
        'created_at' => $now,
        'updated_at' => $now,
    ]);

    DB::table('teaching_assignments')->insert([
        [
            'academic_period_id' => $c7a->academic_period_id,
            'classroom_id' => $c7a->id,
            'subject_id' => $id7,
            'weekly_hours' => 2,
            'weight_nh' => 70,
            'weight_pts' => 0,
            'weight_pas' => 30,
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        ],
        [
            'academic_period_id' => $c8a->academic_period_id,
            'classroom_id' => $c8a->id,
            'subject_id' => $id8,
            'weekly_hours' => 2,
            'weight_nh' => 70,
            'weight_pts' => 0,
            'weight_pas' => 30,
            'status' => 'draft',
            'created_at' => $now,
            'updated_at' => $now,
        ],
    ]);

    $this->artisan('migrate')->assertExitCode(0);

    $merged = Subject::query()->where('name', 'Tafsir')->with('gradeLevels')->get();
    expect($merged)->toHaveCount(1);

    $tafsir = $merged->firstOrFail();
    expect($tafsir->code)->toBe('Tafsir')
        ->and($tafsir->gradeLevelLabels())->toBe(['VII', 'VIII', 'IX'])
        ->and($tafsir->kkmForGrade('VII'))->toBe(70)
        ->and($tafsir->kkmForGrade('VIII'))->toBe(70)
        ->and($tafsir->kkmForGrade('IX'))->toBe(72)
        ->and(TeachingAssignment::query()->where('classroom_id', $c7a->id)->where('subject_id', $tafsir->id)->exists())->toBeTrue()
        ->and(TeachingAssignment::query()->where('classroom_id', $c8a->id)->where('subject_id', $tafsir->id)->exists())->toBeTrue();
});

it('mendukung pembuatan mapel multi-tingkat dan impor excel SEMUA pada jenjang SD serta menolak tingkat di luar jenjang', function () {
    $this->seed(CleanSetupSeeder::class);
    $admin = User::query()->where('email', User::SUPERADMIN_EMAIL)->firstOrFail();

    SchoolProfile::query()->create(array_merge(
        SchoolProfile::defaultPrintSettings('sd'),
        ['name' => 'SD Contoh 01', 'school_type' => 'sd', 'setup_completed_at' => now()],
    ));

    $curriculum = Curriculum::ensureDefaultExists();
    $group = SubjectGroup::query()->create(['curriculum_id' => $curriculum->id, 'name' => 'Umum', 'sort_order' => 1]);

    // Tingkat di luar SD ditolak
    $this->actingAs($admin)
        ->post(route('academic.subjects.store'), [
            'curriculum_id' => $curriculum->id,
            'subject_group_id' => $group->id,
            'code' => 'IPS-SD',
            'name' => 'IPS',
            'grade_levels' => ['VII'],
            'kkm_by_level' => ['VII' => 75],
        ])
        ->assertSessionHasErrors('grade_levels.0');

    // Simpan mapel sebagian tingkat SD (I, IV, VI)
    $this->actingAs($admin)
        ->post(route('academic.subjects.store'), [
            'curriculum_id' => $curriculum->id,
            'subject_group_id' => $group->id,
            'code' => 'MTK-SD',
            'name' => 'Matematika',
            'grade_levels' => ['I', 'IV', 'VI'],
            'kkm_by_level' => ['I' => 70, 'IV' => 72, 'VI' => 75],
        ])
        ->assertRedirect(route('academic.subjects'));

    $mtk = Subject::query()->where('code', 'MTK-SD')->with('gradeLevels')->firstOrFail();
    expect($mtk->gradeLevelLabels())->toBe(['I', 'IV', 'VI'])
        ->and($mtk->kkmForGrade('VI'))->toBe(75);

    // Import Excel dengan token SEMUA -> otomatis 6 tingkat SD (I-VI)
    $upload = makeMultiGradeSubjectsXlsx(
        ['Kode Mapel *', 'Nama Mata Pelajaran *', 'Kelompok Mapel *', 'Tingkat *', 'KKM * (0-100)'],
        [['BIN-SD', 'Bahasa Indonesia', 'Umum', 'SEMUA', 74]],
        'mapel-sd.xlsx',
    );

    $this->actingAs($admin)
        ->post(route('academic.subjects.import'), [
            'curriculum_id' => $curriculum->id,
            'excel_file' => $upload,
        ])
        ->assertRedirect(route('academic.subjects'))
        ->assertSessionHas('status');

    $bin = Subject::query()->where('code', 'BIN-SD')->with('gradeLevels')->firstOrFail();
    expect($bin->gradeLevelLabels())->toBe(['I', 'II', 'III', 'IV', 'V', 'VI']);
});
