<?php

use App\Models\User;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Students\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('menolak tamu dan guru biasa mengakses pengaturan cetak rapor', function () {
    $this->seed();

    $this->get(route('report-cards.settings'))->assertRedirect(route('login'));
    $this->put(route('report-cards.settings.update'), [])->assertRedirect(route('login'));

    $waliKelas = User::query()->where('email', 'guru@contoh.test')->firstOrFail();

    $this->actingAs($waliKelas)->get(route('report-cards.settings'))->assertForbidden();
    $this->actingAs($waliKelas)->put(route('report-cards.settings.update'), [])->assertForbidden();
});

it('mengatur logo kiri/kanan, kop manual vs sinkron, titimangsa Indonesia, dan label tanda tangan secara global ke seluruh template cetak', function () {
    Storage::fake('public');
    $this->seed();

    $admin = User::query()->where('email', 'guru.admin@contoh.test')->firstOrFail();
    $classroom = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $student = Student::query()->where('nis', '2025001')->firstOrFail();

    $this->actingAs($admin)
        ->get(route('report-cards.settings'))
        ->assertOk()
        ->assertSee('Kop Surat & Logo Global')
        ->assertSee('Titimangsa & Label Tanda Tangan')
        ->assertSee('Kustomisasi Judul & Label Dokumen', false);

    $leftLogo = UploadedFile::fake()->image('logo-kiri.png', 120, 120);
    $rightLogo = UploadedFile::fake()->image('logo-kanan.png', 120, 120);

    $this->actingAs($admin)
        ->put(route('report-cards.settings.update'), [
            'report_place' => 'Cangkuang',
            'report_date' => '2026-12-19',
            'top_rank_limit' => 3,
            'watermark_text' => 'DOKUMEN CONTOH',
            'show_watermark' => '1',
            'print_logo_left_mode' => 'custom',
            'print_logo_left_file' => $leftLogo,
            'print_logo_right_mode' => 'custom',
            'print_logo_right_file' => $rightLogo,
            'print_kop_mode' => 'custom',
            'print_kop_line1' => 'PESANTREN PERSIS CONTOH',
            'print_kop_line2' => 'MTs PERSIS 23 KUSTOM',
            'print_kop_line3' => 'Jl. Raya Contoh No. 99 Cangkuang',
            'print_kop_line4' => 'Telp. (022) 999999',
            'print_cover_title' => 'RAPOR SANTRI FIKTIF',
            'print_cover_subtitle' => 'TSANAWIYAH',
            'print_cover_regency' => 'KABUPATEN CONTOH',
            'print_cover_province' => 'JAWA BARAT',
            'print_biodata_title' => 'BIODATA SANTRI BARU',
            'print_grades_title' => 'DAFTAR NILAI AKADEMIK',
            'print_recap_title' => 'REKAPITULASI NILAI LINTAS SEMESTER',
            'print_phase' => 'D-PLUS',
            'print_sign_intro' => 'Disahkan oleh',
            'print_headmaster_label' => 'Mudir Pesantren',
            'print_homeroom_label' => 'Musyrif Kelas',
            'print_parent_label' => 'Wali Santri',
            'print_id_prefix' => 'NUPTK.',
            'print_show_attachment_watermark' => '1',
        ])
        ->assertRedirect(route('report-cards.settings'))
        ->assertSessionHas('status');

    $school = SchoolProfile::current()->fresh();
    expect($school)->not->toBeNull()
        ->and($school->print_logo_left_mode)->toBe('custom')
        ->and($school->print_logo_right_mode)->toBe('custom')
        ->and($school->print_logo_left_path)->not->toBeNull()
        ->and($school->print_logo_right_path)->not->toBeNull();

    Storage::disk('public')->assertExists($school->print_logo_left_path);
    Storage::disk('public')->assertExists($school->print_logo_right_path);

    // Pastikan seluruh cetakan memantulkan konfigurasi global dan tanggal bahasa Indonesia
    $this->actingAs($admin)->get(route('report-cards.print.covers', $classroom))
        ->assertOk()
        ->assertSee('RAPOR SANTRI FIKTIF')
        ->assertSee('TSANAWIYAH')
        ->assertSee('KABUPATEN CONTOH')
        ->assertSee($school->print_logo_right_path);

    $this->actingAs($admin)->get(route('report-cards.print.biodata', $classroom))
        ->assertOk()
        ->assertSee('BIODATA SANTRI BARU')
        ->assertSee('PESANTREN PERSIS CONTOH')
        ->assertSee('MTS PERSIS 23 KUSTOM')
        ->assertSee('Mudir Pesantren')
        ->assertSee('19 Desember 2026');

    $this->actingAs($admin)->get(route('report-cards.print.scores', $classroom))
        ->assertOk()
        ->assertSee('DAFTAR NILAI AKADEMIK')
        ->assertSee('D-PLUS')
        ->assertSee('Disahkan oleh')
        ->assertSee('Musyrif Kelas')
        ->assertSee('NUPTK.')
        ->assertSee('19 Desember 2026');

    $this->actingAs($admin)->get(route('report-cards.print.student', $student))
        ->assertOk()
        ->assertSee('DAFTAR NILAI AKADEMIK')
        ->assertSee('Wali Santri')
        ->assertSee('Musyrif Kelas')
        ->assertSee('Mudir Pesantren');

    $this->actingAs($admin)->get(route('report-cards.print.recap', $student))
        ->assertOk()
        ->assertSee('REKAPITULASI NILAI LINTAS SEMESTER')
        ->assertSee('Mudir Pesantren');

    // Uji mode sinkron otomatis mengikuti update Profil Madrasah dan tombol reset default
    $this->actingAs($admin)
        ->put(route('report-cards.settings.update'), [
            'report_place' => 'Bandung',
            'report_date' => '2026-12-20',
            'top_rank_limit' => 5,
            'print_logo_left_mode' => 'none',
            'print_logo_right_mode' => 'default',
            'print_kop_mode' => 'sync',
            'print_kop_line1' => 'YAYASAN PESANTREN',
            'print_cover_title' => 'RAPOR',
            'print_cover_subtitle' => 'MTs',
            'print_biodata_title' => 'IDENTITAS PESERTA DIDIK',
            'print_grades_title' => 'CAPAIAN HASIL BELAJAR',
            'print_recap_title' => 'REKAP HASIL BELAJAR',
            'print_phase' => 'D',
            'print_sign_intro' => 'Mengetahui',
            'print_headmaster_label' => 'Kepala Madrasah',
            'print_homeroom_label' => 'Wali Kelas',
            'print_parent_label' => 'Orang Tua/Wali',
            'print_id_prefix' => 'NIP.',
        ])
        ->assertRedirect(route('report-cards.settings'));

    $school->update([
        'name' => 'MTs Sinkron Otomatis 23',
        'address' => 'Jl. Sinkron Profil No. 88',
    ]);

    $this->actingAs($admin)->get(route('report-cards.print.scores', $classroom))
        ->assertOk()
        ->assertSee('YAYASAN PESANTREN')
        ->assertSee('MTS SINKRON OTOMATIS 23')
        ->assertSee('Jl. Sinkron Profil No. 88')
        ->assertSee('20 Desember 2026');

    $period = AcademicPeriod::active();
    expect($period?->report_place)->toBe('Bandung');

    // Uji pergantian ukuran kertas cetak ke A4 mempengaruhi seluruh template PDF
    $this->actingAs($admin)
        ->put(route('report-cards.settings.update'), [
            'report_place' => 'Bandung',
            'report_date' => '2026-12-20',
            'top_rank_limit' => 5,
            'print_paper_size' => 'a4',
            'print_logo_left_mode' => 'none',
            'print_logo_right_mode' => 'default',
            'print_kop_mode' => 'sync',
        ])
        ->assertRedirect(route('report-cards.settings'));

    expect(SchoolProfile::current()->fresh()?->resolvedPaperSize())->toBe('a4');

    $this->actingAs($admin)->get(route('report-cards.print.student', $student))
        ->assertOk()
        ->assertSee('210mm 297mm')
        ->assertSee('Cetak Rapor Siswa A4');

    $this->actingAs($admin)->get(route('report-cards.print.ledger', $classroom))
        ->assertOk()
        ->assertSee('297mm 210mm')
        ->assertSee('Legger Kelas A4 Landscape');
});
