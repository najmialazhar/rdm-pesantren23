<?php

use App\Models\User;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use Database\Seeders\CleanSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('mengarahkan otomatis landing page dan login ke /setup saat database kosong, lalu menguncinya permanen setelah aktivasi atau ada data', function () {
    Storage::fake('public');

    // Database benar-benar kosong: / dan /masuk otomatis melempar ke /setup
    $this->get('/')->assertRedirect(route('setup.index'));
    $this->get(route('login'))->assertRedirect(route('setup.index'));

    $this->get(route('setup.index'))
        ->assertOk()
        ->assertSee('Aktivasi Awal Lembaga')
        ->assertSee('Identitas Lembaga')
        ->assertSee('Jenjang Lembaga')
        ->assertDontSee('Jenis Lembaga (Kelas VII–IX)')
        ->assertSee('Akun Super Admin Utama')
        ->assertDontSee('Kembali ke Masuk');

    // Validasi input wajib bekerja
    $this->from(route('setup.index'))
        ->post(route('setup.store'), [])
        ->assertRedirect(route('setup.index'))
        ->assertSessionHasErrors(['name', 'admin_name', 'admin_email', 'admin_password']);

    $logo = UploadedFile::fake()->image('logo-smpnusa.png', 160, 160);

    // Lakukan aktivasi awal lengkap sebagai MTs dengan NPSN dan NSM (tanpa mengisi ID Masuk admin agar fallback ke keduanya)
    $this->post(route('setup.store'), [
        'name' => 'SMP Islam Nusantara',
        'school_type' => 'smp',
        'npsn' => '20277777',
        'nsm' => '121232049999',
        'app_name' => 'Rapor Digital Nusantara',
        'address' => 'Jl. Merdeka No. 45',
        'app_logo_file' => $logo,
        'admin_name' => 'Kepala TU Nusantara',
        'admin_email' => 'admin@smpnusantara.sch.id',
        'admin_password' => 'Nusantara#2026',
        'admin_password_confirmation' => 'Nusantara#2026',
    ])->assertRedirect(route('dashboard'));

    $this->assertAuthenticated();

    $school = SchoolProfile::query()->firstOrFail();
    expect($school->name)->toBe('SMP Islam Nusantara')
        ->and($school->npsn)->toBe('20277777')
        ->and($school->nsm)->toBe('121232049999')
        ->and($school->school_type)->toBe('smp')
        ->and($school->resolvedInstitutionLabel())->toBe('Sekolah')
        ->and($school->resolvedStudentLabel())->toBe('Siswa')
        ->and($school->resolvedHeadmasterTitle())->toBe('Kepala Sekolah')
        ->and($school->print_cover_subtitle)->toBe('SEKOLAH MENENGAH PERTAMA (SMP)')
        ->and($school->setup_completed_at)->not->toBeNull()
        ->and($school->app_logo_path)->not->toBeNull();

    Storage::disk('public')->assertExists($school->app_logo_path);

    $admin = User::query()->where('email', 'admin@smpnusantara.sch.id')->firstOrFail();
    expect($admin->isLockedSuperAdmin())->toBeTrue()
        ->and($admin->nuptk)->toBe('20277777')
        ->and(Hash::check('Nusantara#2026', $admin->password))->toBeTrue()
        ->and(Curriculum::query()->exists())->toBeTrue();

    // Setelah selesai, Super Admin dapat masuk memakai Email, NPSN, maupun NSM
    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'login' => '121232049999',
        'password' => 'Nusantara#2026',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'login' => '20277777',
        'password' => 'Nusantara#2026',
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    $this->post(route('logout'));
    $this->get('/')->assertRedirect(route('login'));
    $this->get(route('login'))
        ->assertOk()
        ->assertDontSee('Aktivasi & Setup Awal Lembaga');

    $this->get(route('setup.index'))->assertRedirect(route('login'));
    $this->post(route('setup.store'), [])->assertForbidden();
});

it('mengunci halaman setup awal jika sudah ada pengguna biasa di database meskipun tanpa role superadmin', function () {
    User::factory()->create();

    $this->get('/')->assertRedirect(route('login'));
    $this->get(route('login'))->assertOk();
    $this->get(route('setup.index'))->assertRedirect(route('login'));
    $this->post(route('setup.store'), [])->assertForbidden();
});

it('mengunci halaman setup awal jika database sudah di-seed via CleanSetupSeeder', function () {
    $this->seed(CleanSetupSeeder::class);

    $this->get(route('setup.index'))->assertRedirect(route('login'));
    $this->post(route('setup.store'), [])->assertForbidden();
});

it('mengaktifkan instalasi baru sebagai jenjang SD dan MA melalui halaman /setup dengan pengaturan bawaan sesuai jenjang', function () {
    $this->get(route('setup.index'))
        ->assertOk()
        ->assertSee('SD / MI (Kelas I–VI)')
        ->assertSee('SMP / MTs (Kelas VII–IX)')
        ->assertSee('SMA / MA / SMK (Kelas X–XII)')
        ->assertDontSee('<option value="mi"', false)
        ->assertDontSee('<option value="smk"', false);

    $this->post(route('setup.store'), [
        'name' => 'SD Negeri Harapan 01',
        'school_type' => 'sd',
        'npsn' => '20211122',
        'admin_name' => 'Operator SD Harapan',
        'admin_email' => 'admin@sdharapan.sch.id',
        'admin_password' => 'Harapan#2026',
        'admin_password_confirmation' => 'Harapan#2026',
    ])->assertRedirect(route('dashboard'));

    $school = SchoolProfile::query()->firstOrFail();
    expect($school->school_type)->toBe('sd')
        ->and($school->resolvedInstitutionLabel())->toBe('Sekolah')
        ->and($school->resolvedStudentLabel())->toBe('Siswa')
        ->and($school->resolvedHeadmasterTitle())->toBe('Kepala Sekolah')
        ->and($school->print_cover_subtitle)->toBe('SEKOLAH DASAR (SD)')
        ->and($school->print_phase)->toBe('C');
});
