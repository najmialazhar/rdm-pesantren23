<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

it('menggunakan auto-fit bertahap dan kompensasi lebar saat mencetak rapor ukuran A4', function () {
    $this->seed();

    SchoolProfile::current()->update(['print_paper_size' => 'a4']);
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $ahmad = Student::query()->where('nis', '2025001')->firstOrFail();

    $raporResponse = $this->actingAs($proktor)
        ->get(route('report-cards.print.student', $ahmad))
        ->assertOk();

    $raporResponse
        ->assertSee('Cetak Rapor Siswa A4')
        ->assertSee('266mm')
        ->assertSee('rapor-dense')
        ->assertSee('rapor-compact')
        ->assertSee('rapor-ultra')
        ->assertSee('competency-cell')
        ->assertDontSee('rapor-balanced')
        ->assertDontSee('font-size: 7.5pt')
        ->assertDontSee('overflow: hidden');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.scores', [$c7a, 'santri' => $ahmad->id]))
        ->assertOk()
        ->assertSee('266mm')
        ->assertSee('nilai-dense')
        ->assertSee('nilai-ultra')
        ->assertDontSee('overflow: hidden');

    $this->actingAs($proktor)
        ->get(route('report-cards.print.recap', $ahmad))
        ->assertOk()
        ->assertSee('266mm')
        ->assertSee('rekap-dense')
        ->assertSee('rekap-ultra')
        ->assertDontSee('overflow: hidden');
});

it('menghindari double padding print pada sampul dan leger serta menjaga keterbacaan biodata dan lampiran A4', function () {
    $this->seed();

    SchoolProfile::current()->update(['print_paper_size' => 'a4']);
    $proktor = User::query()->where('email', 'proktor@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $ahmad = Student::query()->where('nis', '2025001')->firstOrFail();

    $this->actingAs($proktor)
        ->get(route('report-cards.print.covers', [$c7a, 'santri' => $ahmad->id]))
        ->assertOk()
        ->assertSee('Cetak Sampul Rapor A4')
        ->assertSee('@media print', false)
        ->assertSee('padding: 6mm 8mm;', false);

    $this->actingAs($proktor)
        ->get(route('report-cards.print.ledger', $c7a))
        ->assertOk()
        ->assertSee('Legger Kelas A4 Landscape')
        ->assertSee('padding: 0 0 6mm;', false);

    $this->actingAs($proktor)
        ->get(route('report-cards.print.biodata', [$c7a, 'santri' => $ahmad->id]))
        ->assertOk()
        ->assertSee('font-size: 9.8pt;', false);

    $this->actingAs($proktor)
        ->get(route('report-cards.print.attachment', $ahmad))
        ->assertOk()
        ->assertSee('font-size: 10.5pt;', false);
});
