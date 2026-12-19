<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menampilkan label dokumen dan nama santri di kiri footer serta nomor halaman di kanan footer pada seluruh cetakan santri kecuali sampul', function () {
    $this->seed();

    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $ahmad = Student::query()->where('nis', '2025001')->firstOrFail();
    $legacyFooterText = strtoupper($ahmad->name).' _ '.($ahmad->nisn ?? $ahmad->nis);

    $this->actingAs($proktor)
        ->get(route('report-cards.print.student', $ahmad))
        ->assertOk()
        ->assertDontSee($legacyFooterText)
        ->assertSee('justify-content: space-between;', false)
        ->assertSee('Rapor '.$ahmad->name)
        ->assertSee('Halaman 1')
        ->assertSee('Halaman 2');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.batch', $c7a))
        ->assertOk()
        ->assertDontSee($legacyFooterText)
        ->assertSee('Rapor '.$ahmad->name)
        ->assertSee('Halaman 1')
        ->assertSee('Halaman 2');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.scores', [$c7a, 'santri' => $ahmad->id]))
        ->assertOk()
        ->assertDontSee($legacyFooterText)
        ->assertSee('Nilai '.$ahmad->name)
        ->assertSee('Halaman 1');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.biodata', [$c7a, 'santri' => $ahmad->id]))
        ->assertOk()
        ->assertDontSee($legacyFooterText)
        ->assertSee('Identitas '.$ahmad->name)
        ->assertSee('Halaman 1');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.recap', $ahmad))
        ->assertOk()
        ->assertDontSee($legacyFooterText)
        ->assertSee('Rekap '.$ahmad->name)
        ->assertSee('Halaman 1');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.attachment', $ahmad))
        ->assertOk()
        ->assertDontSee($legacyFooterText)
        ->assertSee('Lampiran '.$ahmad->name)
        ->assertSee('Halaman 1')
        ->assertSee('Halaman 2')
        ->assertSee('Halaman 3');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.covers', [$c7a, 'santri' => $ahmad->id]))
        ->assertOk()
        ->assertDontSee('<div class="sheet-footer">', false)
        ->assertDontSee('Halaman 1');
});
