<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menolak penugasan satu guru sebagai wali kelas di lebih dari satu rombel pada periode aktif', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $walas7a = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $walas8a = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();
    $freeTeacher = User::factory()->create(['is_active' => true, 'name' => 'Ustadz Bebas Contoh']);

    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c8a = Classroom::query()->where('name', 'VIII A')->firstOrFail();

    // 1. Tambah rombel baru tidak boleh memilih guru yang sudah menjadi wali kelas di periode aktif
    $this->actingAs($proktor)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'VII',
            'name' => 'VII B',
            'homeroom_teacher_id' => $walas7a->id,
        ])
        ->assertSessionHasErrors('homeroom_teacher_id');

    expect(Classroom::query()->where('name', 'VII B')->exists())->toBeFalse();

    // Membuat rombel tanpa wali kelas (null) tetap diizinkan walau ada rombel lain tanpa wali kelas
    $this->actingAs($proktor)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'VII',
            'name' => 'VII B',
            'homeroom_teacher_id' => '',
        ])
        ->assertRedirect(route('academic.classrooms'));

    $c7b = Classroom::query()->where('name', 'VII B')->firstOrFail();

    $this->actingAs($proktor)
        ->post(route('academic.classrooms.store'), [
            'grade_level' => 'VII',
            'name' => 'VII C',
            'homeroom_teacher_id' => '',
        ])
        ->assertRedirect(route('academic.classrooms'));

    // 2. Ubah rombel tidak boleh memilih wali kelas yang sudah mengampu rombel lain
    $this->actingAs($proktor)
        ->put(route('academic.classrooms.update', $c7b), [
            'curriculum_id' => $c7b->curriculum_id,
            'grade_level' => 'VII',
            'name' => 'VII B',
            'homeroom_teacher_id' => $walas7a->id,
        ])
        ->assertSessionHasErrors('homeroom_teacher_id');

    expect($c7b->fresh()->homeroom_teacher_id)->toBeNull();

    // Menyimpan ulang rombel dengan wali kelas miliknya sendiri tetap diizinkan
    $this->actingAs($proktor)
        ->put(route('academic.classrooms.update', $c7a), [
            'curriculum_id' => $c7a->curriculum_id,
            'grade_level' => 'VII',
            'name' => 'VII A',
            'homeroom_teacher_id' => $walas7a->id,
        ])
        ->assertRedirect(route('academic.classrooms'));

    // 3. Pengaturan massal wali kelas menolak duplikat dalam payload maupun bentrok parsial dengan kelas lain
    $this->actingAs($proktor)
        ->put(route('academic.classrooms.homerooms.update'), [
            'homerooms' => [
                $c7a->id => $freeTeacher->id,
                $c7b->id => $freeTeacher->id,
            ],
        ])
        ->assertSessionHasErrors(["homerooms.{$c7a->id}", "homerooms.{$c7b->id}"]);

    $this->actingAs($proktor)
        ->put(route('academic.classrooms.homerooms.update'), [
            'homerooms' => [
                $c7b->id => $walas8a->id,
            ],
        ])
        ->assertSessionHasErrors("homerooms.{$c7b->id}");

    // Tukar wali kelas antar 2 rombel sekaligus tetap diperbolehkan
    $this->actingAs($proktor)
        ->put(route('academic.classrooms.homerooms.update'), [
            'homerooms' => [
                $c7a->id => $walas8a->id,
                $c8a->id => $walas7a->id,
            ],
        ])
        ->assertRedirect(route('academic.classrooms'));

    expect($c7a->fresh()->homeroom_teacher_id)->toBe($walas8a->id)
        ->and($c8a->fresh()->homeroom_teacher_id)->toBe($walas7a->id);
});

it('menolak duplikasi wali kelas saat buka tahun ajaran baru dan menonaktifkan opsi guru yang sudah bertugas di UI', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $walas7a = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $walas8a = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();

    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c8a = Classroom::query()->where('name', 'VIII A')->firstOrFail();
    $c9a = Classroom::query()->where('name', 'IX A')->firstOrFail();

    // Cek UI /lembaga/kelas dan /lembaga/kelas/{id}/edit menandai guru yang sudah terpilih sebagai disabled
    $classroomsHtml = $this->actingAs($proktor)
        ->get(route('academic.classrooms'))
        ->assertOk()
        ->getContent();

    expect($classroomsHtml)->toContain($walas7a->name.' (Wali VII A)')
        ->and($classroomsHtml)->toContain('data-homeroom-select')
        ->and($classroomsHtml)->toMatch('/<option[^>]*value="'.$walas7a->id.'"[^>]*disabled[^>]*>\s*'.preg_quote($walas7a->name.' (Wali VII A)', '/').'/');

    $editHtml = $this->actingAs($proktor)
        ->get(route('academic.classrooms.edit', $c8a))
        ->assertOk()
        ->getContent();

    expect($editHtml)->toContain($walas7a->name.' (Wali VII A)')
        ->and($editHtml)->toMatch('/<option[^>]*value="'.$walas7a->id.'"[^>]*disabled[^>]*>/')
        ->and($editHtml)->not->toContain($walas8a->name.' (Wali VIII A)');

    // Pindah ke semester genap dan siapkan TA berikutnya
    $this->actingAs($proktor)->post(route('academic.periods.switch-semester'), [
        'semester' => 'genap',
    ])->assertRedirect();

    $genapPeriod = AcademicPeriod::active();
    $g7a = Classroom::query()->where('academic_period_id', $genapPeriod->id)->where('name', 'VII A')->firstOrFail();
    $g8a = Classroom::query()->where('academic_period_id', $genapPeriod->id)->where('name', 'VIII A')->firstOrFail();
    $g9a = Classroom::query()->where('academic_period_id', $genapPeriod->id)->where('name', 'IX A')->firstOrFail();

    $this->actingAs($proktor)->post(route('academic.periods.master.store'), [
        'academic_year' => '2026/2027',
        'semester' => 'ganjil',
    ])->assertRedirect();

    $transitionHtml = $this->actingAs($proktor)
        ->get(route('academic.index', ['tab' => 'tahun-pelajaran']))
        ->assertOk()
        ->getContent();

    expect($transitionHtml)->toContain('data-homeroom-group="transition"');

    $this->actingAs($proktor)
        ->post(route('academic.periods.transition'), [
            'academic_year' => '2026/2027',
            'confirm_academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'homerooms' => [
                $g7a->id => $walas7a->id,
                $g8a->id => $walas7a->id,
                $g9a->id => null,
            ],
        ])
        ->assertSessionHasErrors(["homerooms.{$g7a->id}", "homerooms.{$g8a->id}"]);

    // Tetap diizinkan jika masing-masing kelas di TA baru memilih guru yang berbeda (termasuk guru dari TA lama)
    $this->actingAs($proktor)
        ->post(route('academic.periods.transition'), [
            'academic_year' => '2026/2027',
            'confirm_academic_year' => '2026/2027',
            'semester' => 'ganjil',
            'homerooms' => [
                $g7a->id => $walas7a->id,
                $g8a->id => $walas8a->id,
                $g9a->id => null,
            ],
        ])
        ->assertRedirect(route('academic.index'));
});
