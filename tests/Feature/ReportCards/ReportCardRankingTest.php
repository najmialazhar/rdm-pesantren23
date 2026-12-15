<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\ReportCards\Queries\RankingQuery;
use App\Modules\Students\Models\Student;
use App\Modules\Students\Models\StudentEnrollment;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menampilkan halaman peringkat kelas, podium 3 besar, batas top rank, dan pencarian yang mempertahankan peringkat asli', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $period = AcademicPeriod::active();
    $period->update(['top_rank_limit' => 2]);

    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();

    $response = $this->actingAs($proktor)
        ->get(route('report-cards.rankings', ['tingkat' => 'VII', 'kelas' => $c7a->id]));

    $response->assertOk()
        ->assertSee('Peringkat Santri')
        ->assertSee('VII A')
        ->assertSee('Podium 3 Besar')
        ->assertSee('Tampil di Rapor')
        ->assertSee('Di luar 2 besar');

    $data = app(RankingQuery::class)->get(user: $proktor, scope: 'kelas', gradeLevel: 'VII', classroomId: $c7a->id);
    $rankThird = $data['rankedRows']->firstWhere('rank', 3);

    if ($rankThird !== null) {
        $filtered = $this->actingAs($proktor)
            ->get(route('report-cards.rankings', [
                'tingkat' => 'VII',
                'kelas' => $c7a->id,
                'q' => $rankThird['student']->name,
            ]));

        $filtered->assertOk()
            ->assertSee($rankThird['student']->name)
            ->assertSee('#3');
    }
});

it('menghitung peringkat kompetisi standar saat nilai total dan rata-rata seri', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $period = AcademicPeriod::active();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $assignments = TeachingAssignment::query()
        ->where('academic_period_id', $period->id)
        ->where('classroom_id', $c7a->id)
        ->get();

    $students = StudentEnrollment::query()
        ->where('academic_period_id', $period->id)
        ->where('classroom_id', $c7a->id)
        ->where('is_active', true)
        ->with('student')
        ->get()
        ->pluck('student')
        ->take(3)
        ->values();

    expect($students)->toHaveCount(3);

    // Setel 2 santri pertama nilai identik 95 pada seluruh mapel, santri ke-3 nilai 80
    foreach ($assignments as $assignment) {
        foreach ([0 => 95, 1 => 95, 2 => 80] as $idx => $score) {
            FinalGrade::query()->updateOrCreate(
                ['teaching_assignment_id' => $assignment->id, 'student_id' => $students[$idx]->id],
                ['rph' => $score, 'pas' => $score, 'hpa' => $score, 'predicate' => $score >= 90 ? 'A' : 'B', 'is_passed' => true],
            );
        }
    }

    $data = app(RankingQuery::class)->get(user: $proktor, scope: 'kelas', gradeLevel: 'VII', classroomId: $c7a->id);
    $rows = $data['rankedRows'];

    $row0 = $rows->firstWhere('student.id', $students[0]->id);
    $row1 = $rows->firstWhere('student.id', $students[1]->id);
    $row2 = $rows->firstWhere('student.id', $students[2]->id);

    expect($row0['rank'])->toBe(1)
        ->and($row0['is_tied'])->toBeTrue()
        ->and($row1['rank'])->toBe(1)
        ->and($row1['is_tied'])->toBeTrue()
        ->and($row2['rank'])->toBe(3);

    $this->actingAs($proktor)
        ->get(route('report-cards.rankings', ['tingkat' => 'VII', 'kelas' => $c7a->id]))
        ->assertOk()
        ->assertSee('Seri');
});

it('mendukung mode peringkat paralel satu tingkat untuk admin dan pimpinan', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $period = AcademicPeriod::active();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();

    $c7b = Classroom::query()->create([
        'academic_period_id' => $period->id,
        'curriculum_id' => $c7a->curriculum_id,
        'name' => 'VII B',
        'grade_level' => 'VII',
    ]);

    $subject = Subject::query()->firstOrFail();
    $ta7b = TeachingAssignment::query()->create([
        'academic_period_id' => $period->id,
        'classroom_id' => $c7b->id,
        'subject_id' => $subject->id,
        'teacher_id' => $proktor->id,
        'status' => 'submitted',
    ]);

    $student7b = Student::query()->create([
        'nis' => '2025999',
        'nisn' => '0129999999',
        'name' => 'Zaid Paralel Unggul',
        'gender' => 'L',
        'status' => 'active',
    ]);

    StudentEnrollment::query()->create([
        'academic_period_id' => $period->id,
        'classroom_id' => $c7b->id,
        'student_id' => $student7b->id,
        'is_active' => true,
    ]);

    FinalGrade::query()->create([
        'teaching_assignment_id' => $ta7b->id,
        'student_id' => $student7b->id,
        'rph' => 99,
        'pas' => 99,
        'hpa' => 99,
        'predicate' => 'A',
        'is_passed' => true,
    ]);

    $response = $this->actingAs($proktor)
        ->get(route('report-cards.rankings', ['cakupan' => 'paralel', 'tingkat' => 'VII']));

    $response->assertOk()
        ->assertSee('Paralel Tingkat VII')
        ->assertSee('Zaid Paralel Unggul')
        ->assertSee('VII A')
        ->assertSee('VII B');

    $data = app(RankingQuery::class)->get(user: $proktor, scope: 'paralel', gradeLevel: 'VII');
    expect($data['rankedRows']->first()['student']->id)->toBe($student7b->id)
        ->and($data['rankedRows']->first()['rank'])->toBe(1);
});

it('membatasi wali kelas hanya melihat peringkat kelas binaannya sendiri dan menolak ekspor kelas lain atau paralel', function () {
    $this->seed();

    $walas8a = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c8a = Classroom::query()->where('name', 'VIII A')->firstOrFail();

    // Walas VIII A tidak bisa beralih ke mode paralel atau kelas VII A
    $walasView = $this->actingAs($walas8a)
        ->get(route('report-cards.rankings', ['cakupan' => 'paralel', 'tingkat' => 'VII', 'kelas' => $c7a->id]));

    $walasView->assertOk()
        ->assertSee('VIII A')
        ->assertDontSee('Paralel Tingkat');

    // Dilarang cetak PDF atau export Excel kelas lain maupun paralel
    $this->actingAs($walas8a)
        ->get(route('report-cards.rankings.print', ['cakupan' => 'kelas', 'kelas' => $c7a->id]))
        ->assertForbidden();

    $this->actingAs($walas8a)
        ->get(route('report-cards.rankings.export', ['cakupan' => 'kelas', 'kelas' => $c7a->id]))
        ->assertForbidden();

    $this->actingAs($walas8a)
        ->get(route('report-cards.rankings.print', ['cakupan' => 'paralel', 'tingkat' => 'VIII']))
        ->assertForbidden();

    $this->actingAs($walas8a)
        ->get(route('report-cards.rankings.export', ['cakupan' => 'paralel', 'tingkat' => 'VIII']))
        ->assertForbidden();

    // Diizinkan cetak PDF dan export Excel untuk kelas binaannya (VIII A)
    $this->actingAs($walas8a)
        ->get(route('report-cards.rankings.print', ['cakupan' => 'kelas', 'kelas' => $c8a->id]))
        ->assertOk()
        ->assertSee('DAFTAR PERINGKAT SANTRI')
        ->assertSee('VIII A');

    $exportResponse = $this->actingAs($walas8a)
        ->get(route('report-cards.rankings.export', ['cakupan' => 'kelas', 'kelas' => $c8a->id]));

    $exportResponse->assertOk();
    expect($exportResponse->headers->get('content-type'))
        ->toContain('application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    // Mudir dapat melihat, mencetak, dan mengekspor peringkat paralel
    $mudir = User::factory()->create();
    $mudir->roles()->attach(Role::query()->where('slug', 'mudir')->firstOrFail());

    $this->actingAs($mudir)
        ->get(route('report-cards.rankings.print', ['cakupan' => 'paralel', 'tingkat' => 'VII']))
        ->assertOk()
        ->assertSee('DAFTAR PERINGKAT PARALEL TINGKAT VII');

    $this->actingAs($mudir)
        ->get(route('report-cards.rankings.export', ['cakupan' => 'paralel', 'tingkat' => 'VII']))
        ->assertOk();
});

it('menampilkan peringkat arsip periode sebelumnya, tautan sidebar sesuai peran, dan menolak tamu', function () {
    $this->get('/rapor/peringkat')->assertRedirect(route('login'));
    $this->get('/rapor/peringkat/cetak')->assertRedirect(route('login'));
    $this->get('/rapor/peringkat/export.xlsx')->assertRedirect(route('login'));

    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $walas7a = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $mudir = User::factory()->create();
    $mudir->roles()->attach(Role::query()->where('slug', 'mudir')->firstOrFail());

    // Cek sidebar sesuai peran
    $this->actingAs($proktor)
        ->get(route('report-cards.rankings'))
        ->assertOk()
        ->assertSee('Peringkat Santri');

    $this->actingAs($walas7a)
        ->get(route('report-cards.rankings'))
        ->assertOk()
        ->assertSee('Peringkat Kelas');

    $this->actingAs($mudir)
        ->get(route('report-cards.rankings'))
        ->assertOk()
        ->assertSee('Peringkat Santri');

    $walas7aMudir = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $walas7aMudir->roles()->syncWithoutDetaching([Role::query()->where('slug', 'mudir')->firstOrFail()->id]);

    $this->actingAs($walas7aMudir)
        ->get(route('report-cards.rankings'))
        ->assertOk()
        ->assertSee('Peringkat Semua Kelas');

    // Arsip periode terdahulu setelah pindah ke semester genap
    $oldPeriod = AcademicPeriod::active();
    $this->actingAs($proktor)->post(route('academic.periods.switch-semester'), [
        'semester' => 'genap',
    ])->assertRedirect();

    $this->actingAs($proktor)
        ->get(route('report-cards.rankings', ['periode' => $oldPeriod->id]))
        ->assertOk()
        ->assertSee('Arsip Periode ('.$oldPeriod->label().')');

    // Guru tanpa rombel binaan dengan permission ledger tetap tampil empty state aman
    $walasTanpaKelas = User::factory()->create();
    $walasTanpaKelas->roles()->attach(Role::query()->where('slug', 'wali_kelas')->firstOrFail());

    $this->actingAs($walasTanpaKelas)
        ->get(route('report-cards.rankings'))
        ->assertOk()
        ->assertSee('Belum ada rombel atau periode akademik aktif');
});
