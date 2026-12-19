<?php

use App\Models\User;
use App\Modules\AccessControl\Actions\CreateBackupAction;
use App\Modules\AccessControl\Queries\ReleaseNotesQuery;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

it('mewajibkan autentikasi untuk membuka halaman Catatan Rilis', function () {
    $this->get('/catatan-rilis')->assertRedirect(route('login'));
});

it('menampilkan halaman Catatan Rilis berbahasa Indonesia untuk guru maupun proktor dan versi dinamis di UI serta backup', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $version = config('app.version');

    $releaseData = app(ReleaseNotesQuery::class)->get();
    expect($releaseData['previousReleases'])->toHaveCount(ReleaseNotesQuery::PREVIOUS_RELEASES_LIMIT)
        ->and($releaseData['hiddenPreviousCount'])->toBeGreaterThan(0);

    $this->actingAs($guru)
        ->get(route('release-notes.index'))
        ->assertOk()
        ->assertSee("Apa yang Baru di Versi {$version}")
        ->assertSee('Pembaruan Utama')
        ->assertSee('Peningkatan')
        ->assertSee('Minor Update')
        ->assertSee('Major Update')
        ->assertSee('Patch')
        ->assertSee('Riwayat Pembaruan Sebelumnya (5 Versi Terakhir)')
        ->assertDontSee('Kontributor:')
        ->assertSee($releaseData['previousReleases'][0]['version'])
        ->assertDontSee('Inisialisasi Fondasi & Tata Kelola Proyek');

    $this->actingAs($proktor)
        ->get(route('dashboard'))
        ->assertOk()
        ->assertSee("Raport Digital v.{$version}")
        ->assertSee(route('release-notes.index'));

    $backupFile = app(CreateBackupAction::class)->execute($proktor);
    $backupPath = storage_path('app/backups/'.$backupFile);
    $decoded = json_decode(File::get($backupPath), true);

    expect($decoded)->toBeArray()
        ->and($decoded['app_version'] ?? null)->toBe($version);

    @unlink($backupPath);
});

it('menentukan label jenis rilis Major Update, Minor Update, Patch, dan Pra-Rilis secara otomatis dari SemVer', function () {
    expect(ReleaseNotesQuery::resolveReleaseType('1.0.0'))->toMatchArray([
        'type' => 'major',
        'label' => 'Major Update',
        'variant' => 'secondary',
    ]);

    expect(ReleaseNotesQuery::resolveReleaseType('1.2.0'))->toMatchArray([
        'type' => 'minor',
        'label' => 'Minor Update',
        'variant' => 'info',
    ]);

    expect(ReleaseNotesQuery::resolveReleaseType('1.2.1'))->toMatchArray([
        'type' => 'patch',
        'label' => 'Patch',
        'variant' => 'warning',
    ]);

    expect(ReleaseNotesQuery::resolveReleaseType('0.1.9'))->toMatchArray([
        'type' => 'prerelease',
        'label' => 'Pra-Rilis',
        'variant' => 'neutral',
    ]);
});
