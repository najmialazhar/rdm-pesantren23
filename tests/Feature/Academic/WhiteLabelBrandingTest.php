<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\AccessControl\Actions\CreateBackupAction;
use App\Modules\AccessControl\Models\Role;
use App\Modules\AccessControl\Notifications\ResetPasswordNotification;
use Database\Seeders\CleanSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('tidak menampilkan logo PPI 23 atau teks MTs Persis 23 secara hardcoded saat aplikasi dalam mode white-label bersih', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();

    expect(file_exists(public_path('images/Logo PPI 23.png')))->toBeFalse()
        ->and(SchoolProfile::current()->resolvedAppLogoUrl())->toBeNull()
        ->and(SchoolProfile::current()->resolvedLogoUrl('right'))->toBeNull();

    $this->post(route('logout'));

    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Logo PPI 23.png')
        ->assertDontSee('MTs Persis 23');

    $this->actingAs($proktor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertDontSee('Logo PPI 23.png')
        ->assertDontSee('MTs Persis 23');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.covers', $c7a))
        ->assertOk()
        ->assertDontSee('Logo PPI 23.png');
});

it('menerapkan branding white-label global ke halaman login, sidebar, profil, pengatur cetak, backup, dan email reset', function () {
    Storage::fake('public');
    $this->seed();

    $admin = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guruRole = Role::query()->where('slug', 'guru_mapel')->firstOrFail();
    $classroom = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $logoFile = UploadedFile::fake()->image('logo-alfalah.png', 160, 160);

    $this->actingAs($admin)
        ->put(route('academic.school.update'), [
            'name' => 'SMP Islam Terpadu Al-Falah',
            'app_name' => 'Rapor Digital Al-Falah',
            'app_tagline' => 'Sistem Pengolahan Rapor SMPIT Al-Falah',
            'login_help_text' => 'Hubungi Operator TU Al-Falah di 0812-0000-1111 untuk reset kata sandi.',
            'school_type' => 'smp',
            'institution_label' => 'Sekolah',
            'student_label' => 'Siswa',
            'headmaster_title' => 'Kepala Sekolah',
            'default_user_password' => 'AlFalah@2026',
            'nsm' => '',
            'npsn' => '20299887',
            'mudir' => 'Bapak Ahmad Hidayat, M.Pd.',
            'mudir_nip' => '198001012005011002',
            'curriculum_head' => 'Ibu Siti Aminah, S.Pd.',
            'address' => 'Jl. Pendidikan No. 10 Kota Contoh',
            'phone' => '(022) 888999',
            'app_logo_file' => $logoFile,
        ])
        ->assertRedirect(route('academic.school'))
        ->assertSessionHas('status');

    $school = SchoolProfile::current()->fresh();
    expect($school->app_logo_path)->not->toBeNull()
        ->and($school->resolvedAppName())->toBe('Rapor Digital Al-Falah')
        ->and($school->resolvedStudentLabel())->toBe('Siswa')
        ->and($school->resolvedInstitutionLabel())->toBe('Sekolah')
        ->and($school->resolvedHeadmasterTitle())->toBe('Kepala Sekolah');

    Storage::disk('public')->assertExists($school->app_logo_path);

    // Dashboard & Sidebar & Profil Lembaga menampilkan branding kustom + istilah dinamis
    $this->actingAs($admin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Rapor Digital Al-Falah')
        ->assertSee('SMP Islam Terpadu Al-Falah')
        ->assertSee($school->app_logo_path);

    $this->actingAs($admin)
        ->get(route('academic.school'))
        ->assertOk()
        ->assertSee('Profil Sekolah')
        ->assertSee('Kepala Sekolah')
        ->assertSee($school->app_logo_path);

    // Sampul rapor dengan mode logo bawaan memakai app_logo_path secara otomatis
    $this->actingAs($admin)
        ->get(route('report-cards.print.covers', $classroom))
        ->assertOk()
        ->assertSee($school->app_logo_path);

    // Nama file backup .rdm memakai slug nama sekolah
    $backupFile = app(CreateBackupAction::class)->execute($admin);
    expect($backupFile)->toStartWith('rdm-smp-islam-terpadu-al-falah-');
    File::delete(storage_path('app/backups/'.$backupFile));

    // Subjek email reset password mengikuti nama aplikasi global
    $notifiable = User::factory()->create();
    $notifiable->roles()->attach($guruRole);
    $mail = (new ResetPasswordNotification('token-uji'))->toMail($notifiable);
    expect($mail->subject)->toContain('Rapor Digital Al-Falah');

    // Halaman login (tamu) menampilkan identitas, tagline, logo, dan pesan bantuan kustom
    $this->post(route('logout'));
    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Rapor Digital Al-Falah')
        ->assertSee('SMP Islam Terpadu Al-Falah')
        ->assertSee('Sistem Pengolahan Rapor SMPIT Al-Falah')
        ->assertSee('Hubungi Operator TU Al-Falah di 0812-0000-1111 untuk reset kata sandi.')
        ->assertSee($school->app_logo_path);
});

it('menolak perubahan jenjang lembaga yang tidak kompatibel saat sudah ada rombel atau mapel, namun mengizinkan jenjang setingkat', function () {
    $this->seed();
    $admin = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();

    $this->actingAs($admin)
        ->from(route('academic.school'))
        ->put(route('academic.school.update'), [
            'name' => 'SD Contoh Salah Jenjang',
            'school_type' => 'sd',
        ])
        ->assertRedirect(route('academic.school'))
        ->assertSessionHasErrors('school_type');

    expect(SchoolProfile::current()->fresh()->school_type)->toBe('mts');

    $this->actingAs($admin)
        ->put(route('academic.school.update'), [
            'name' => 'SMP Contoh Setingkat',
            'school_type' => 'smp',
        ])
        ->assertRedirect(route('academic.school'))
        ->assertSessionHasNoErrors();

    expect(SchoolProfile::current()->fresh()->school_type)->toBe('smp');
});

it('mengizinkan perubahan jenjang lembaga ke SD atau MA ketika database belum memiliki rombel atau mapel', function () {
    $this->seed(CleanSetupSeeder::class);
    $admin = User::query()->where('email', User::SUPERADMIN_EMAIL)->firstOrFail();

    $this->actingAs($admin)
        ->put(route('academic.school.update'), [
            'name' => 'MA Contoh Bersih',
            'school_type' => 'ma',
        ])
        ->assertRedirect(route('academic.school'))
        ->assertSessionHasNoErrors();

    expect(SchoolProfile::current()->fresh()->school_type)->toBe('ma');
});
