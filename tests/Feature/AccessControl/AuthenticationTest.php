<?php

use App\Models\User;
use App\Modules\AccessControl\Models\Role;
use Database\Seeders\AccessControlSeeder;
use Database\Seeders\CleanSetupSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('mengarahkan tamu dari beranda ke halaman masuk', function () {
    $this->seed(CleanSetupSeeder::class);

    $this->get('/')->assertRedirect(route('login'));
    $this->get('/beranda')->assertRedirect(route('login'));
});

it('menampilkan halaman masuk dengan label berbahasa Indonesia', function () {
    $this->seed(CleanSetupSeeder::class);

    $this->get(route('login'))
        ->assertOk()
        ->assertSee('Email, NUPTK, NIK, NPSN, atau NSM')
        ->assertSee('Masukkan Email, NUPTK, NIK, NPSN, atau NSM')
        ->assertDontSee('121232040168')
        ->assertSee('Kata Sandi')
        ->assertDontSee('Ingat saya di perangkat ini')
        ->assertSee('Lupa kata sandi?')
        ->assertSee('Silakan menghubungi Admin / Operator Lembaga Pendidikan untuk pengaturan ulang kata sandi.');
});

it('mengizinkan superadmin masuk menggunakan NPSN sekolah dan email bawaan setelah reset bersih', function () {
    $this->seed(CleanSetupSeeder::class);

    $response = $this->post(route('login.store'), [
        'login' => '121232040168',
        'password' => User::DEFAULT_PASSWORD,
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
    expect(auth()->user()?->email)->toBe('adminrapordigitalmts@ppi23.com');

    $this->post(route('logout'));

    $this->post(route('login.store'), [
        'login' => 'adminrapordigitalmts@ppi23.com',
        'password' => User::DEFAULT_PASSWORD,
    ])->assertRedirect(route('dashboard'));
    $this->assertAuthenticated();
});

it('mengizinkan guru fresh graduate tanpa NUPTK atau NIK masuk menggunakan email', function () {
    $user = User::factory()->create([
        'email' => 'guru.baru@contoh.test',
        'nuptk' => null,
        'nik' => null,
        'password' => 'rahasia123',
    ]);

    $response = $this->post(route('login.store'), [
        'login' => 'guru.baru@contoh.test',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('mengizinkan pengguna masuk menggunakan NUPTK', function () {
    $user = User::factory()->create([
        'nuptk' => '1234567890123456',
        'password' => 'rahasia123',
    ]);

    $response = $this->post(route('login.store'), [
        'login' => '1234567890123456',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('mengizinkan pengguna masuk menggunakan NIK', function () {
    $user = User::factory()->create([
        'nik' => '3204010101900001',
        'password' => 'rahasia123',
    ]);

    $response = $this->post(route('login.store'), [
        'login' => '3204010101900001',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('dashboard'));
    $this->assertAuthenticatedAs($user);
});

it('menolak akun nonaktif meskipun kredensial benar', function () {
    User::factory()->inactive()->create([
        'nuptk' => '9999888877776666',
        'password' => 'rahasia123',
    ]);

    $response = $this->from(route('login'))->post(route('login.store'), [
        'login' => '9999888877776666',
        'password' => 'rahasia123',
    ]);

    $response->assertRedirect(route('login'));
    $response->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('menolak kata sandi salah dan membatasi percobaan berulang', function () {
    User::factory()->create([
        'email' => 'uji.rate@contoh.test',
        'password' => 'rahasia123',
    ]);

    for ($i = 0; $i < 5; $i++) {
        $this->from(route('login'))->post(route('login.store'), [
            'login' => 'uji.rate@contoh.test',
            'password' => 'salah-terus',
        ])->assertSessionHasErrors('login');
    }

    $blocked = $this->from(route('login'))->post(route('login.store'), [
        'login' => 'uji.rate@contoh.test',
        'password' => 'rahasia123',
    ]);

    $blocked->assertSessionHasErrors('login');
    $this->assertGuest();
});

it('menampilkan menu beranda sesuai izin granular pengguna yang masuk', function () {
    $this->seed(AccessControlSeeder::class);

    $guru = User::factory()->create();
    $guruRole = Role::query()->where('slug', 'guru_mapel')->firstOrFail();
    $guru->roles()->attach($guruRole);

    $this->actingAs($guru)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Input Nilai Mapel')
        ->assertDontSee('Pengaturan Akademik');
});

it('menampilkan dropdown profil pengguna dan tombol keluar terpusat di navbar tanpa badge periode di header', function () {
    $this->seed(AccessControlSeeder::class);

    $user = User::factory()->create(['name' => 'Ustadz Navbar Fulan']);

    $response = $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Ustadz Navbar Fulan')
        ->assertSee('Keluar')
        ->assertDontSee('Periode:');

    expect(substr_count($response->getContent(), route('logout')))->toBe(1);
});

it('menampilkan nama lengkap beserta gelar tanpa pemotongan truncate pada header dan dropdown profil', function () {
    $this->seed(AccessControlSeeder::class);

    $longName = 'Prof. Dr. H. Fulan Al-Farisi Ad-Dimasyqi, S.Pd.I., M.Pd.';
    $user = User::factory()->create(['name' => $longName]);

    $response = $this->actingAs($user)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee($longName);

    $html = $response->getContent();

    expect($html)
        ->not->toContain('max-w-36 truncate')
        ->toMatch('/<p[^>]*class="[^"]*whitespace-normal[^"]*"[^>]*>\s*'.preg_quote(e($longName), '/').'\s*<\/p>/');
});

it('mengeluarkan sesi pengguna saat tombol keluar dikirim', function () {
    $user = User::factory()->create();

    $this->actingAs($user)
        ->post(route('logout'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
