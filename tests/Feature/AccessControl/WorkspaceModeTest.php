<?php

use App\Models\User;
use App\Modules\AccessControl\Models\ActivityLog;
use App\Modules\AccessControl\Models\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menampilkan dashboard admin bersih tanpa menu guru untuk akun proktor murni', function () {
    $this->seed();

    $proktor = User::factory()->create();
    $proktor->roles()->attach(Role::query()->where('slug', 'proktor')->firstOrFail());

    $this->actingAs($proktor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Admin')
        ->assertSee('Raport Digital')
        ->assertSee('Aktivitas')
        ->assertSee('Profil Madrasah')
        ->assertDontSee('Mata Pelajaran Diampu')
        ->assertDontSee('Tugas Tambahan')
        ->assertDontSee('Mode Guru');
});

it('memfilter tabel aktivitas di dashboard admin berdasarkan kata kunci', function () {
    $this->seed();

    ActivityLog::query()->create([
        'actor_label' => 'Ustadzah Fatimah Fulanah',
        'level' => 'Guru',
        'description' => 'Mengirim nilai Bahasa Arab VII A',
        'status' => 'Berhasil',
    ]);
    ActivityLog::query()->create([
        'actor_label' => 'Percobaan masuk 9000000000009999',
        'level' => '—',
        'description' => 'Gagal masuk dari IP 192.0.2.15',
        'status' => 'Gagal',
    ]);

    $proktor = User::factory()->create();
    $proktor->roles()->attach(Role::query()->where('slug', 'proktor')->firstOrFail());

    $this->actingAs($proktor)
        ->get(route('dashboard', ['q' => 'Fatimah']))
        ->assertOk()
        ->assertSee('Fatimah Fulanah')
        ->assertDontSee('Percobaan masuk 9000000000009999');
});

it('menolak guru murni berpindah ke mode admin', function () {
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();

    $this->actingAs($guru)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Periode Aktif')
        ->assertSee('Rombel Diampu')
        ->assertSee('Wali VII A')
        ->assertSee('Ekskul Binaan')
        ->assertSee('Mata Pelajaran Diampu')
        ->assertSee('sumatif')
        ->assertSee('Tugas Tambahan — Pembina Ekstrakurikuler')
        ->assertSee('Pramuka')
        ->assertSee('Tugas Tambahan — Wali Kelas (VII A)')
        ->assertSee('Leger &amp; Cetak Rapor', false)
        ->assertDontSee('Mode Admin')
        ->assertDontSee('Dashboard Admin');

    $this->actingAs($guru)
        ->post(route('workspace-mode.store'), ['mode' => 'admin'])
        ->assertForbidden();
});

it('mengizinkan guru yang merangkap admin berpindah antara mode admin dan mode guru', function () {
    $this->seed();

    $guruAdmin = User::query()->where('email', 'guru.admin@contoh.test')->firstOrFail();

    $this->actingAs($guruAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Mode Admin')
        ->assertSee('Mode Guru')
        ->assertSee('Dashboard Admin')
        ->assertDontSee('Mata Pelajaran Diampu');

    $this->actingAs($guruAdmin)
        ->post(route('workspace-mode.store'), ['mode' => 'guru'])
        ->assertRedirect(route('dashboard'));

    $this->actingAs($guruAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Mata Pelajaran Diampu')
        ->assertSee('Aqidah Akhlaq')
        ->assertDontSee('Raport Digital');

    $this->actingAs($guruAdmin)
        ->post(route('workspace-mode.store'), ['mode' => 'admin'])
        ->assertRedirect(route('dashboard'));

    $this->actingAs($guruAdmin)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Dashboard Admin');
});

it('menampilkan empty state dan menyembunyikan kartu wali kelas bila guru belum ditugaskan', function () {
    $this->seed();

    $guruBaru = User::factory()->create();
    $guruBaru->roles()->attach(Role::query()->where('slug', 'guru_mapel')->firstOrFail());

    $this->actingAs($guruBaru)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee('Belum ada mata pelajaran yang ditugaskan kepada Anda pada periode aktif.')
        ->assertDontSee('Tugas Tambahan — Wali Kelas')
        ->assertDontSee('Tugas Tambahan — Pembina Ekstrakurikuler');
});
