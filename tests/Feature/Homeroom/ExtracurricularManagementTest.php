<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Homeroom\Models\StudentExtracurricular;
use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;

uses(RefreshDatabase::class);

it('memperbarui pembina ekstrakurikuler dari data guru dan menyinkronkan izin pembina', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guruA = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $guruB = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();

    $ekskul = Extracurricular::query()->create([
        'name' => 'Karya Ilmiah Remaja',
        'coordinator_id' => $guruA->id,
        'schedule' => 'Sabtu, 14.00 WIB',
    ]);

    $this->actingAs($proktor)
        ->get(route('homeroom.extracurriculars'))
        ->assertOk()
        ->assertSee('Karya Ilmiah Remaja')
        ->assertSee($guruB->name);

    $this->actingAs($proktor)
        ->put(route('homeroom.extracurriculars.update', $ekskul), [
            'name' => $ekskul->name,
            'coordinator_id' => $guruB->id,
            'schedule' => $ekskul->schedule,
        ])
        ->assertRedirect(route('homeroom.extracurriculars'));

    $ekskul->refresh();
    expect($ekskul->coordinator_id)->toBe($guruB->id);
    expect($ekskul->coordinator?->name)->toBe($guruB->name);
});

it('menghapus ekstrakurikuler kosong dan menolak hapus jika sudah ada peserta santri', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $period = AcademicPeriod::active();
    $student = Student::query()->firstOrFail();

    $ekskulKosong = Extracurricular::query()->create([
        'name' => 'Klub Bahasa Arab',
        'coordinator_id' => $guru->id,
    ]);

    $this->actingAs($proktor)
        ->delete(route('homeroom.extracurriculars.destroy', $ekskulKosong))
        ->assertRedirect(route('homeroom.extracurriculars'));

    expect(Extracurricular::query()->find($ekskulKosong->id))->toBeNull();

    $ekskulTerpakai = Extracurricular::query()->create([
        'name' => 'Klub Jurnalistik',
        'coordinator_id' => $guru->id,
    ]);
    StudentExtracurricular::query()->create([
        'academic_period_id' => $period->id,
        'student_id' => $student->id,
        'extracurricular_id' => $ekskulTerpakai->id,
        'predicate' => 'A',
        'description' => 'Aktif mengikuti kegiatan.',
    ]);

    $this->actingAs($proktor)
        ->delete(route('homeroom.extracurriculars.destroy', $ekskulTerpakai))
        ->assertSessionHasErrors('extracurricular');

    expect(Extracurricular::query()->find($ekskulTerpakai->id))->not->toBeNull();
});

it('menampilkan halaman ekstrakurikuler untuk proktor dan halaman wali kelas tanpa error kolom kkm', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guruWalas = User::query()->where('email', 'guru@contoh.test')->firstOrFail();

    DB::flushQueryLog();
    DB::enableQueryLog();

    $this->actingAs($proktor)
        ->get(route('homeroom.extracurriculars'))
        ->assertOk()
        ->assertSee('Master Kegiatan Ekstrakurikuler');

    $this->actingAs($guruWalas)
        ->get(route('homeroom.extracurriculars'))
        ->assertForbidden();

    $this->actingAs($guruWalas)
        ->get(route('homeroom.index'))
        ->assertOk()
        ->assertSee('Pantau Progres Setoran Nilai');

    $queries = implode("\n", array_column(DB::getQueryLog(), 'query'));
    DB::disableQueryLog();

    expect($queries)->not->toMatch('/["`]kkm["`]\s+from\s+["`]subjects["`]/i');
});

it('mendaftarkan banyak santri sekaligus ke ekstrakurikuler oleh pembina terkait', function () {
    $this->seed();

    $pembina = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $pramuka = Extracurricular::query()->where('name', 'Pramuka')->firstOrFail();
    $s2 = Student::query()->where('nis', '2025002')->firstOrFail();
    $s3 = Student::query()->where('nis', '2025003')->firstOrFail();

    $this->actingAs($pembina)
        ->post(route('homeroom.extracurricular-duty.enroll', $pramuka), [
            'student_ids' => [$s2->id, $s3->id],
        ])
        ->assertRedirect(route('homeroom.extracurricular-duty', ['ekskul' => $pramuka->id]));

    expect(StudentExtracurricular::query()->where('extracurricular_id', $pramuka->id)->where('student_id', $s2->id)->exists())->toBeTrue()
        ->and(StudentExtracurricular::query()->where('extracurricular_id', $pramuka->id)->where('student_id', $s3->id)->exists())->toBeTrue();
});
