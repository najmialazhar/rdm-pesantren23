<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\AccessControl\Actions\CreateBackupAction;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Students\Models\Student;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Hash;

uses(RefreshDatabase::class);

function makeHardeningXlsx(array $headers, array $rows, string $name = 'test.xlsx'): UploadedFile
{
    $binary = XlsxWorkbook::buildBinary(
        title: 'TEST AUDIT',
        subtitle: 'Uji otomatis',
        headers: $headers,
        rows: $rows,
        emptyBorderedRows: 1,
    );

    $tmpPath = tempnam(sys_get_temp_dir(), 'audit_xlsx_').'.xlsx';
    file_put_contents($tmpPath, $binary);

    return new UploadedFile(
        $tmpPath,
        $name,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('menolak impor Excel santri atau guru jika urutan kolom bergeser atau melebihi batas karakter', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    // Kolom bergeser: Alamat Santri diletakkan pada posisi Status Keluarga (kolom ke-9)
    $shiftedStudents = makeHardeningXlsx(
        [
            'NIS', 'NISN *', 'Nama Lengkap Santri *', 'L/P *', 'Rombel *',
            'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Alamat Santri', 'Telpon Santri',
        ],
        [
            ['2026901', '0129901001', 'Santri Kolom Geser', 'L', 'VII A', 'Bandung', '2014-02-14', 'Islam', 'Kp. Panjang Sekali Melebihi Batas Status Keluarga 40 Karakter', '08123456789'],
        ],
        'shifted-students.xlsx',
    );

    $this->actingAs($proktor)
        ->post(route('students.import'), ['excel_file' => $shiftedStudents])
        ->assertSessionHasErrors('excel_file');

    expect(Student::query()->where('nisn', '0129901001')->exists())->toBeFalse();

    // Panjang kolom melebihi batas DB ditolak bersih (bukan 500 SQLSTATE)
    $oversizedStudents = makeHardeningXlsx(
        [
            'NIS', 'NISN *', 'Nama Lengkap Santri *', 'L/P *', 'Rombel *',
            'Tempat Lahir', 'Tanggal Lahir', 'Agama', 'Status Keluarga',
        ],
        [
            ['2026902', '0129901002', 'Santri Kepanjangan', 'L', 'VII A', 'Bandung', '2014-02-14', 'Islam', str_repeat('X', 45)],
        ],
        'oversized-students.xlsx',
    );

    $this->actingAs($proktor)
        ->post(route('students.import'), ['excel_file' => $oversizedStudents])
        ->assertSessionHasErrors('excel_file');

    expect(Student::query()->where('nisn', '0129901002')->exists())->toBeFalse();

    // Impor guru dengan kolom bergeser atau NUPTK > 30 karakter ditolak dengan ValidationException
    $shiftedUsers = makeHardeningXlsx(
        ['Nama Lengkap *', 'Alamat Email *', 'NIK', 'NUPTK', 'Status Aktif'],
        [['Guru Geser', 'guru.geser@contoh.test', '3201000000000001', '999900001111', 'YA']],
        'shifted-users.xlsx',
    );

    $this->actingAs($proktor)
        ->post(route('users.import'), ['excel_file' => $shiftedUsers])
        ->assertSessionHasErrors('excel_file');

    expect(User::query()->where('email', 'guru.geser@contoh.test')->exists())->toBeFalse();
});

it('membatasi CRUD master ekstrakurikuler hanya untuk admin/proktor dan menyembunyikan superadmin dari dropdown edit', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $walas = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $ekskul = Extracurricular::query()->where('name', 'Pramuka')->firstOrFail();
    $superadmin = User::query()->where('is_system_superadmin', true)->firstOrFail();

    // Wali kelas / pembina ekskul ditolak mengakses CRUD master ekstrakurikuler
    $this->actingAs($walas)->get(route('homeroom.extracurriculars'))->assertForbidden();
    $this->actingAs($walas)->post(route('homeroom.extracurriculars.store'), [
        'name' => 'Ekskul Ilegal',
        'coordinator_id' => $walas->id,
    ])->assertForbidden();
    $this->actingAs($walas)->get(route('homeroom.extracurriculars.edit', $ekskul))->assertForbidden();
    $this->actingAs($walas)->put(route('homeroom.extracurriculars.update', $ekskul), [
        'name' => 'Pramuka Diambil',
        'coordinator_id' => $walas->id,
    ])->assertForbidden();
    $this->actingAs($walas)->delete(route('homeroom.extracurriculars.destroy', $ekskul))->assertForbidden();

    // Pembina tetap dapat mengakses workspace tugas tambahan ekskulnya sendiri
    $this->actingAs($walas)->get(route('homeroom.extracurricular-duty'))->assertOk();

    // Proktor tetap bisa mengelola master ekstrakurikuler & dropdown edit tidak menampilkan Super Admin
    $editHtml = $this->actingAs($proktor)
        ->get(route('homeroom.extracurriculars.edit', $ekskul))
        ->assertOk()
        ->getContent();

    expect($editHtml)->not->toContain($superadmin->name);
});

it('membatasi wali kelas membuka kunci nilai hanya untuk rombel binaannya sendiri pada periode aktif', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $walas7a = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $walas8a = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();

    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c8a = Classroom::query()->where('name', 'VIII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();

    $assignment8a = TeachingAssignment::query()
        ->where('classroom_id', $c8a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();
    $assignment8a->update(['status' => 'submitted', 'submitted_at' => now()]);

    // Wali kelas VII A ditolak membuka kunci nilai kelas VIII A
    $this->actingAs($walas7a)
        ->post(route('grading.unlock', $assignment8a))
        ->assertForbidden();
    expect($assignment8a->fresh()->status)->toBe('submitted');

    // Wali kelas VIII A diizinkan membuka kunci nilai kelas VIII A binaannya
    $this->actingAs($walas8a)
        ->post(route('grading.unlock', $assignment8a))
        ->assertRedirect();
    expect($assignment8a->fresh()->status)->toBe('draft');

    // Proktor tetap bisa membuka kunci nilai kelas manapun
    $assignment7a = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();
    $assignment7a->update(['status' => 'submitted', 'submitted_at' => now()]);

    $this->actingAs($proktor)
        ->post(route('grading.unlock', $assignment7a))
        ->assertRedirect();
    expect($assignment7a->fresh()->status)->toBe('draft');
});

it('memblokir mutasi nilai atau data wali kelas pada periode arsip dan menolak prestasi santri lintas kelas', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $walas7a = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $c7aOld = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $s7a = Student::query()->where('nis', '2025001')->firstOrFail();
    $s8a = Student::query()->where('nis', '2024014')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment7aOld = TeachingAssignment::query()
        ->where('classroom_id', $c7aOld->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    // Wali kelas VII A tidak boleh memasukkan prestasi untuk santri kelas VIII A ke rombel VII A
    $this->actingAs($walas7a)
        ->post(route('homeroom.achievements.store'), [
            'classroom_id' => $c7aOld->id,
            'student_id' => $s8a->id,
            'type' => 'Akademik',
            'title' => 'Prestasi Lintas Kelas',
            'year' => '2026',
        ])
        ->assertSessionHasErrors('student_id');

    // Simpan nilai sumatif mengabaikan student_id yang tidak terdaftar di rombel assignment
    $assessment = $assignment7aOld->sumatifAssessments()->firstOrCreate([
        'title' => 'TP Audit',
        'sort_order' => 99,
    ]);
    $this->actingAs($walas7a)
        ->put(route('grading.sumatif.save', $assignment7aOld), [
            'scores' => [
                $assessment->id => [
                    $s7a->id => 88,
                    $s8a->id => 77,
                ],
            ],
        ])
        ->assertRedirect();

    expect($assessment->scores()->where('student_id', $s7a->id)->value('score'))->toBe(88)
        ->and($assessment->scores()->where('student_id', $s8a->id)->exists())->toBeFalse();

    // Pindah ke semester genap agar semester ganjil menjadi arsip non-aktif
    $this->actingAs($proktor)->post(route('academic.periods.switch-semester'), [
        'semester' => 'genap',
    ])->assertRedirect();

    // Mutasi nilai atau data wali kelas pada rombel/penugasan periode arsip ditolak 403
    $this->actingAs($walas7a)
        ->put(route('grading.sas.save', $assignment7aOld), [
            'pas' => [$s7a->id => 99],
        ])
        ->assertForbidden();

    $this->actingAs($walas7a)
        ->put(route('homeroom.attendance.save'), [
            'classroom_id' => $c7aOld->id,
            'attendances' => [$s7a->id => ['sick' => 5, 'permission' => 0, 'absent' => 0]],
        ])
        ->assertForbidden();

    $this->actingAs($walas7a)
        ->put(route('homeroom.notes.save'), [
            'classroom_id' => $c7aOld->id,
            'notes' => [$s7a->id => 'Catatan Periode Lama'],
        ])
        ->assertForbidden();
});

it('memetakan ulang guru berdasarkan NUPTK atau email saat restore file cadangan .rdm ke database dengan ID berbeda', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $fatimah = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();

    $backupFilename = app(CreateBackupAction::class)->execute($proktor);
    $backupPath = storage_path('app/backups/'.$backupFilename);

    // Simulasikan database tujuan memiliki ID user yang bergeser/berbeda untuk guru yang sama
    $oldGuruId = $guru->id;
    $guruEmail = $guru->email;
    $guruNuptk = $guru->nuptk;

    $guru->update(['email' => 'sementara.guru@contoh.test', 'nuptk' => '9999999991']);

    $recreatedGuru = User::query()->create([
        'name' => 'Ustadz Salman Pengganti ID Baru',
        'email' => $guruEmail,
        'nuptk' => $guruNuptk,
        'password' => Hash::make(User::DEFAULT_PASSWORD),
        'is_active' => true,
    ]);
    expect($recreatedGuru->id)->not->toBe($oldGuruId);

    // Putuskan penugasan sementara sebelum restore agar diuji pemulihannya
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $c7a->update(['homeroom_teacher_id' => $fatimah->id]);

    $upload = new UploadedFile($backupPath, $backupFilename, 'application/json', null, true);
    $this->actingAs($proktor)
        ->post(route('access-control.backup.restore'), [
            'backup_file' => $upload,
        ])
        ->assertRedirect(route('access-control.backup'));

    expect($c7a->fresh()->homeroom_teacher_id)->toBe($recreatedGuru->id)
        ->and(TeachingAssignment::query()->where('classroom_id', $c7a->id)->where('teacher_id', $recreatedGuru->id)->exists())->toBeTrue()
        ->and(Extracurricular::query()->where('name', 'Pramuka')->value('coordinator_id'))->toBe($recreatedGuru->id);

    // Pastikan tidak menempel ke user ID lama yang email/NUPTK-nya berbeda
    expect($c7a->fresh()->homeroom_teacher_id)->not->toBe($oldGuruId);

    File::delete($backupPath);
});
