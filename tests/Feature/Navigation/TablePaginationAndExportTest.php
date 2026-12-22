<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

/**
 * @return list<list<string>>
 */
function parseExportedWorkbookRows(string $binary): array
{
    $tmpPath = tempnam(sys_get_temp_dir(), 'pag_exp_').'.xlsx';
    file_put_contents($tmpPath, $binary);

    try {
        return XlsxWorkbook::readRows($tmpPath, 'xlsx');
    } finally {
        @unlink($tmpPath);
    }
}

it('membatasi tampilan tabel santri maksimal 20 entri default, mendukung 50/100, namun mengekspor seluruh santri kelas terpilih', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $period = AcademicPeriod::active();
    $c8a = Classroom::query()->where('academic_period_id', $period->id)->where('name', 'VIII A')->firstOrFail();

    // Pastikan rombel VIII A memiliki lebih dari 20 santri (35 santri tambahan)
    for ($i = 1; $i <= 35; $i++) {
        $num = str_pad((string) $i, 3, '0', STR_PAD_LEFT);
        $student = Student::query()->create([
            'nis' => "8800{$num}",
            'nisn' => "008800{$num}",
            'name' => "Santri Delapan A {$num}",
            'gender' => $i % 2 === 0 ? 'P' : 'L',
            'status' => 'active',
        ]);

        StudentEnrollment::query()->create([
            'academic_period_id' => $period->id,
            'classroom_id' => $c8a->id,
            'student_id' => $student->id,
            'is_active' => true,
        ]);
    }

    $total8a = StudentEnrollment::query()
        ->where('academic_period_id', $period->id)
        ->where('classroom_id', $c8a->id)
        ->where('is_active', true)
        ->count();

    expect($total8a)->toBeGreaterThanOrEqual(35);

    // Halaman 1 default: hanya menampilkan maksimal 20 entri
    $page1 = $this->actingAs($proktor)
        ->get(route('students.index', ['rombel' => $c8a->id]))
        ->assertOk()
        ->assertSee('Menampilkan')
        ->assertSee("dari\n")
        ->assertSee('Tampilkan');

    $page1Paginator = $page1->viewData('enrollments');
    expect($page1Paginator->perPage())->toBe(20)
        ->and($page1Paginator->count())->toBe(20)
        ->and($page1Paginator->total())->toBe($total8a);

    // Halaman 2 default: menampilkan sisa entri (maks 20 per halaman)
    $page2 = $this->actingAs($proktor)
        ->get(route('students.index', ['rombel' => $c8a->id, 'page' => 2]))
        ->assertOk();

    $page2Paginator = $page2->viewData('enrollments');
    expect($page2Paginator->currentPage())->toBe(2)
        ->and($page2Paginator->count())->toBe($total8a - 20);

    // Opsi per_page=50 menampilkan seluruh santri VIII A dalam 1 halaman
    $page50 = $this->actingAs($proktor)
        ->get(route('students.index', ['rombel' => $c8a->id, 'per_page' => 50]))
        ->assertOk();

    expect($page50->viewData('enrollments')->perPage())->toBe(50)
        ->and($page50->viewData('enrollments')->count())->toBe($total8a);

    // Opsi per_page=100 diterima; nilai di luar [20, 50, 100] fallback ke 20
    $page100 = $this->actingAs($proktor)
        ->get(route('students.index', ['rombel' => $c8a->id, 'per_page' => 100]))
        ->assertOk();
    expect($page100->viewData('enrollments')->perPage())->toBe(100);

    $pageInvalid = $this->actingAs($proktor)
        ->get(route('students.index', ['rombel' => $c8a->id, 'per_page' => 999]))
        ->assertOk();
    expect($pageInvalid->viewData('enrollments')->perPage())->toBe(20);

    // Export Excel untuk kelas VIII A tetap mengekspor SELURUH santri VIII A (bukan 20 entri)
    $exportBinary = $this->actingAs($proktor)
        ->get(route('students.export', ['rombel' => $c8a->id, 'per_page' => 20, 'page' => 1]))
        ->assertOk()
        ->streamedContent();

    $rows = parseExportedWorkbookRows($exportBinary);
    $headerIdx = XlsxWorkbook::detectHeaderRowIndex($rows, ['NISN', 'Nama Lengkap Santri']);
    expect($headerIdx)->not->toBeNull();

    $exportedDataRows = array_slice($rows, $headerIdx + 1);
    expect($exportedDataRows)->toHaveCount($total8a);
    foreach ($exportedDataRows as $row) {
        expect($row[4])->toBe('VIII A');
    }
});

it('membatasi tampilan tabel guru, mapel, dan peringkat ke 20/50/100 entri sementara ekspor Excel tetap penuh', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guruRole = Role::query()->where('slug', 'guru_mapel')->firstOrFail();

    for ($i = 1; $i <= 26; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $teacher = User::factory()->create([
            'name' => "Ustadz Paginasi {$num}",
            'email' => "paginasi.guru.{$num}@contoh.test",
            'is_active' => true,
        ]);
        $teacher->roles()->sync([$guruRole->id]);
    }

    $totalUsers = User::query()->count();
    expect($totalUsers)->toBeGreaterThan(25);

    $usersPage1 = $this->actingAs($proktor)->get(route('users.index'))->assertOk();
    expect($usersPage1->viewData('users')->perPage())->toBe(20)
        ->and($usersPage1->viewData('users')->count())->toBe(20)
        ->and($usersPage1->viewData('users')->total())->toBe($totalUsers);

    $usersPage2 = $this->actingAs($proktor)->get(route('users.index', ['page' => 2]))->assertOk();
    expect($usersPage2->viewData('users')->count())->toBe($totalUsers - 20);

    $usersPage50 = $this->actingAs($proktor)->get(route('users.index', ['per_page' => 50]))->assertOk();
    expect($usersPage50->viewData('users')->count())->toBe($totalUsers);

    $usersExportRows = parseExportedWorkbookRows(
        $this->actingAs($proktor)->get(route('users.export', ['per_page' => 20]))->assertOk()->streamedContent(),
    );
    $userHeaderIdx = XlsxWorkbook::detectHeaderRowIndex($usersExportRows, ['Nama Lengkap', 'Alamat Email']);
    expect(array_slice($usersExportRows, $userHeaderIdx + 1))->toHaveCount($totalUsers);

    // Tambah mapel pada kurikulum kustom hingga 25 baris
    $curriculum = Curriculum::query()->create(['code' => 'KUR-PAG', 'name' => 'Kurikulum Paginasi', 'is_default' => false]);
    $group = SubjectGroup::query()->create(['curriculum_id' => $curriculum->id, 'name' => 'Kelompok Paginasi', 'sort_order' => 1]);
    for ($i = 1; $i <= 25; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $subject = Subject::query()->create([
            'curriculum_id' => $curriculum->id,
            'subject_group_id' => $group->id,
            'code' => "PAG-{$num}",
            'name' => "Mapel Paginasi {$num}",
            'kkm' => 75,
        ]);
        $subject->gradeLevels()->create(['grade_level' => 'VIII', 'kkm' => 75]);
    }

    $subjectsPage1 = $this->actingAs($proktor)
        ->get(route('academic.subjects', ['kurikulum' => $curriculum->id]))
        ->assertOk();
    expect($subjectsPage1->viewData('subjects')->perPage())->toBe(20)
        ->and($subjectsPage1->viewData('subjects')->count())->toBe(20)
        ->and($subjectsPage1->viewData('subjects')->total())->toBe(25);

    $subjectsExportRows = parseExportedWorkbookRows(
        $this->actingAs($proktor)->get(route('academic.subjects.export', ['kurikulum' => $curriculum->id]))->assertOk()->streamedContent(),
    );
    $subjHeaderIdx = XlsxWorkbook::detectHeaderRowIndex($subjectsExportRows, ['Kode Mapel', 'Nama Mata Pelajaran']);
    expect(array_slice($subjectsExportRows, $subjHeaderIdx + 1))->toHaveCount(25);

    // Tambah santri di VIII A dan verifikasi peringkat + ekspor peringkat penuh
    $period = AcademicPeriod::active();
    $c8a = Classroom::query()->where('academic_period_id', $period->id)->where('name', 'VIII A')->firstOrFail();
    for ($i = 1; $i <= 25; $i++) {
        $num = str_pad((string) $i, 2, '0', STR_PAD_LEFT);
        $st = Student::query()->create([
            'nis' => "891{$num}",
            'nisn' => "00891000{$num}",
            'name' => "Santri Rank {$num}",
            'gender' => 'L',
            'status' => 'active',
        ]);
        StudentEnrollment::query()->create([
            'academic_period_id' => $period->id,
            'classroom_id' => $c8a->id,
            'student_id' => $st->id,
            'is_active' => true,
        ]);
    }

    $rankingsPage1 = $this->actingAs($proktor)
        ->get(route('report-cards.rankings', ['tingkat' => 'VIII', 'kelas' => $c8a->id]))
        ->assertOk();
    $totalRankRows = $rankingsPage1->viewData('filteredRows')->total();
    expect($totalRankRows)->toBeGreaterThanOrEqual(25)
        ->and($rankingsPage1->viewData('filteredRows')->perPage())->toBe(20)
        ->and($rankingsPage1->viewData('filteredRows')->count())->toBe(20);

    $rankExportRows = parseExportedWorkbookRows(
        $this->actingAs($proktor)
            ->get(route('report-cards.rankings.export', ['tingkat' => 'VIII', 'kelas' => $c8a->id, 'per_page' => 20]))
            ->assertOk()
            ->streamedContent(),
    );
    $rankHeaderIdx = XlsxWorkbook::detectHeaderRowIndex($rankExportRows, ['Peringkat', 'Nama Santri']);
    expect(array_slice($rankExportRows, $rankHeaderIdx + 1))->toHaveCount($totalRankRows);
});

it('tidak menampilkan detail teknologi database MariaDB pada teks kartu informasi dashboard admin', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $this->actingAs($proktor)
        ->withSession(['workspace_mode' => 'admin'])
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Aplikasi rapor digital terpadu untuk pengelolaan nilai harian')
        ->assertDontSee('MariaDB');
});
