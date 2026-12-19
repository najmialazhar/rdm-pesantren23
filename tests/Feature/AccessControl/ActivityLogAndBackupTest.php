<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\AccessControl\Actions\CreateBackupAction;
use App\Modules\AccessControl\Models\ActivityLog;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Homeroom\Models\Extracurricular;
use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

it('mencatat aktivitas login ke database dan menampilkan riwayat penugasan pada detail pengguna', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();

    $this->post(route('login.store'), [
        'login' => $guru->email,
        'password' => User::DEFAULT_PASSWORD,
    ])->assertRedirect(route('dashboard'));

    expect(ActivityLog::query()
        ->where('user_id', $guru->id)
        ->where('description', 'Masuk ke dalam aplikasi')
        ->exists())->toBeTrue();

    $this->actingAs($proktor)
        ->get(route('users.show', $guru))
        ->assertOk()
        ->assertSee('Ringkasan Penugasan Aktif')
        ->assertSee('VII A')
        ->assertSee('Pramuka')
        ->assertSee('Fiqih');
});

it('membuat cadangan .rdm, mengunduhnya, dan memulihkan data melalui restore', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $backupDir = storage_path('app/backups');
    $beforeFiles = File::isDirectory($backupDir) ? collect(File::files($backupDir))->map->getFilename()->all() : [];

    $this->actingAs($proktor)
        ->post(route('access-control.backup.store'))
        ->assertRedirect(route('access-control.backup'));

    $afterFiles = collect(File::files($backupDir))->map->getFilename()->all();
    $createdFiles = array_values(array_diff($afterFiles, $beforeFiles));
    expect($createdFiles)->not->toBeEmpty();

    $backupFilename = $createdFiles[0];
    $backupPath = $backupDir.DIRECTORY_SEPARATOR.$backupFilename;

    $download = $this->actingAs($proktor)
        ->get(route('access-control.backup.download', $backupFilename));
    $download->assertOk();

    // Ubah data santri lalu pulihkan dari file backup
    Student::query()->where('nis', '2025001')->update(['name' => 'Nama Sebelum Restore']);
    expect(Student::query()->where('nis', '2025001')->value('name'))->toBe('Nama Sebelum Restore');

    $upload = new UploadedFile($backupPath, $backupFilename, 'application/json', null, true);

    $this->actingAs($proktor)
        ->post(route('access-control.backup.restore'), [
            'backup_file' => $upload,
        ])
        ->assertRedirect(route('access-control.backup'));

    expect(Student::query()->where('nis', '2025001')->value('name'))->toBe('Ahmad Fulan');

    // Bersihkan file backup uji agar workspace bersih
    File::delete($backupPath);
});

it('menetralkan referensi user yang sudah tidak ada saat restore file cadangan .rdm', function () {
    $this->seed();
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $backupFilename = app(CreateBackupAction::class)->execute($proktor);
    $backupPath = storage_path('app/backups/'.$backupFilename);
    $payload = json_decode(File::get($backupPath), true);

    $payload['tables']['classrooms'][0]['homeroom_teacher_id'] = 999999;
    $payload['tables']['teaching_assignments'][0]['teacher_id'] = 999998;
    $payload['tables']['extracurriculars'][0]['coordinator_id'] = 999997;

    $tamperedPath = storage_path('app/backups/tampered-'.$backupFilename);
    File::put($tamperedPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    $upload = new UploadedFile($tamperedPath, 'tampered.rdm', 'application/json', null, true);

    $this->actingAs($proktor)
        ->post(route('access-control.backup.restore'), [
            'backup_file' => $upload,
        ])
        ->assertRedirect(route('access-control.backup'));

    $restoredClassroomId = $payload['tables']['classrooms'][0]['id'];
    $restoredAssignmentId = $payload['tables']['teaching_assignments'][0]['id'];
    $restoredEkskulId = $payload['tables']['extracurriculars'][0]['id'];

    expect(Classroom::query()->findOrFail($restoredClassroomId)->homeroom_teacher_id)->toBeNull()
        ->and(TeachingAssignment::query()->findOrFail($restoredAssignmentId)->teacher_id)->toBeNull()
        ->and(Extracurricular::query()->findOrFail($restoredEkskulId)->coordinator_id)->toBeNull();

    File::delete([$backupPath, $tamperedPath]);
});

it('mensinkronkan ulang peran guru_mapel dan wali_kelas secara otomatis setelah restore file cadangan .rdm', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $guruAdmin = User::query()->where('email', 'guru.admin@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();

    $backupFilename = app(CreateBackupAction::class)->execute($proktor);
    $backupPath = storage_path('app/backups/'.$backupFilename);

    // Simulasikan perubahan penugasan & role sebelum restore dilakukan:
    // Ustadz Salman dicopot dari wali kelas & pengampu, sementara Ustadz Hasan dijadikan wali kelas VII A.
    $this->actingAs($proktor)->put(route('academic.classrooms.homerooms.update'), [
        'homerooms' => [$c7a->id => $guruAdmin->id],
    ])->assertRedirect();

    $guru->roles()->detach(Role::query()->whereIn('slug', ['wali_kelas', 'guru_mapel'])->pluck('id')->all());
    $guru->flushPermissionCache();

    expect($guru->fresh()->hasPermission('homeroom.attendance.manage'))->toBeFalse()
        ->and($guru->fresh()->hasPermission('grading.scores.input'))->toBeFalse()
        ->and($guruAdmin->fresh()->hasPermission('homeroom.attendance.manage'))->toBeTrue();

    $upload = new UploadedFile($backupPath, $backupFilename, 'application/json', null, true);
    $this->actingAs($proktor)
        ->post(route('access-control.backup.restore'), [
            'backup_file' => $upload,
        ])
        ->assertRedirect(route('access-control.backup'));

    $guru->refresh();
    $guru->flushPermissionCache();
    $guruAdmin->refresh();
    $guruAdmin->flushPermissionCache();

    expect($guru->hasPermission('homeroom.attendance.manage'))->toBeTrue()
        ->and($guru->hasPermission('grading.scores.input'))->toBeTrue()
        ->and($guruAdmin->hasPermission('homeroom.attendance.manage'))->toBeFalse();

    File::delete($backupPath);
});

it('menggunakan zona waktu Asia/Jakarta dan menandai arsip cadangan terbaru dengan label Terbaru', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    expect(config('app.timezone'))->toBe('Asia/Jakarta');

    $backupDir = storage_path('app/backups');
    File::ensureDirectoryExists($backupDir);

    $olderName = 'rdm-uji-lama-2026-12-05-204755.rdm';
    $newerName = 'rdm-uji-baru-2026-12-06-115911.rdm';
    $olderPath = $backupDir.DIRECTORY_SEPARATOR.$olderName;
    $newerPath = $backupDir.DIRECTORY_SEPARATOR.$newerName;

    File::put($olderPath, json_encode([
        'created_by' => $proktor->name,
        'created_at' => '2026-12-06T03:47:55+07:00',
    ]));
    File::put($newerPath, json_encode([
        'created_by' => $proktor->name,
        'created_at' => '2026-12-06T11:59:11+07:00',
    ]));
    touch($olderPath, strtotime('2026-12-05 20:47:55 UTC'));
    touch($newerPath, strtotime('2026-12-06 04:59:11 UTC'));

    try {
        $html = $this->actingAs($proktor)
            ->get(route('access-control.backup'))
            ->assertOk()
            ->getContent();

        expect($html)
            ->toContain($newerName)
            ->toContain('06/12/2026 11:59 WIB')
            ->toContain('Terbaru');

        expect(preg_match_all('/<span[^>]*>\s*Terbaru\s*<\/span>/s', $html))->toBe(1);
        expect(strpos($html, $newerName))->toBeLessThan(strpos($html, $olderName));
    } finally {
        File::delete([$olderPath, $newerPath]);
    }
});

it('mengonversi tanggal UTC dari file cadangan .rdm ke zona waktu aplikasi Asia/Jakarta saat restore', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $backupFilename = app(CreateBackupAction::class)->execute($proktor);
    $backupPath = storage_path('app/backups/'.$backupFilename);
    $payload = json_decode(File::get($backupPath), true);

    $payload['tables']['students'][0]['birth_date'] = '2014-02-13T17:00:00.000000Z';
    $payload['tables']['academic_periods'][0]['report_date'] = '2026-12-18T17:00:00.000000Z';
    $payload['tables']['teaching_assignments'][0]['submitted_at'] = '2026-12-16T12:39:21.000000Z';

    $utcPath = storage_path('app/backups/utc-'.$backupFilename);
    File::put($utcPath, json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

    try {
        $upload = new UploadedFile($utcPath, 'utc-backup.rdm', 'application/json', null, true);

        $this->actingAs($proktor)
            ->post(route('access-control.backup.restore'), [
                'backup_file' => $upload,
            ])
            ->assertRedirect(route('access-control.backup'));

        $studentId = $payload['tables']['students'][0]['id'];
        $periodId = $payload['tables']['academic_periods'][0]['id'];
        $assignmentId = $payload['tables']['teaching_assignments'][0]['id'];

        expect(Student::query()->findOrFail($studentId)->birth_date?->format('Y-m-d'))->toBe('2014-02-14')
            ->and(AcademicPeriod::query()->findOrFail($periodId)->report_date?->format('Y-m-d'))->toBe('2026-12-19')
            ->and(TeachingAssignment::query()->findOrFail($assignmentId)->submitted_at?->format('Y-m-d H:i:s'))->toBe('2026-12-16 19:39:21');
    } finally {
        File::delete([$backupPath, $utcPath]);
    }
});

it('menampilkan keterangan cakupan data yang di-backup dan di-restore di halaman backup-restore', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $this->actingAs($proktor)
        ->get(route('access-control.backup'))
        ->assertOk()
        ->assertSee('Cakupan Data Backup & Restore (.rdm)')
        ->assertSee('Data yang Di-backup & Di-restore')
        ->assertSee('Profil Lembaga & Pengaturan Cetak')
        ->assertSee('Akademik & Kurikulum')
        ->assertSee('Rombel & Penugasan Mengajar')
        ->assertSee('Data Santri & Mutasi')
        ->assertSee('Penilaian & Nilai Akhir')
        ->assertSee('Wali Kelas & Ekstrakurikuler')
        ->assertSee('Ketentuan Restore & Data Tidak Disertakan')
        ->assertSee('NUPTK atau email');
});
