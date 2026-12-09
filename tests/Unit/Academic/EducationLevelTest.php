<?php

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

it('memetakan seluruh jenjang lembaga beserta daftar tingkat, fase, dan label bawaan dengan tepat', function () {
    expect(EducationLevel::slugs())->toBe(['mi', 'sd', 'mts', 'smp', 'ma', 'sma', 'smk'])
        ->and(EducationLevel::gradesFor('mi'))->toBe(['I', 'II', 'III', 'IV', 'V', 'VI'])
        ->and(EducationLevel::gradesFor('sd'))->toBe(['I', 'II', 'III', 'IV', 'V', 'VI'])
        ->and(EducationLevel::gradesFor('mts'))->toBe(['VII', 'VIII', 'IX'])
        ->and(EducationLevel::gradesFor('smp'))->toBe(['VII', 'VIII', 'IX'])
        ->and(EducationLevel::gradesFor('ma'))->toBe(['X', 'XI', 'XII'])
        ->and(EducationLevel::gradesFor('sma'))->toBe(['X', 'XI', 'XII'])
        ->and(EducationLevel::gradesFor('smk'))->toBe(['X', 'XI', 'XII'])
        ->and(EducationLevel::gradesFor(null))->toBe(['VII', 'VIII', 'IX'])
        ->and(EducationLevel::gradesFor('tidak-dikenal'))->toBe(['VII', 'VIII', 'IX']);

    expect(EducationLevel::defaultsFor('mts'))->toMatchArray([
        'category' => 'madrasah',
        'institution_label' => 'Madrasah',
        'student_label' => 'Santri',
        'headmaster_title' => 'Kepala Madrasah',
        'kop_line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
        'cover_subtitle' => 'MADRASAH TSANAWIYAH (MTs)',
        'default_phase' => 'D',
    ]);

    expect(EducationLevel::defaultsFor('sd'))->toMatchArray([
        'category' => 'sekolah',
        'institution_label' => 'Sekolah',
        'student_label' => 'Siswa',
        'headmaster_title' => 'Kepala Sekolah',
        'kop_line1' => 'YAYASAN / DINAS PENDIDIKAN',
        'cover_subtitle' => 'SEKOLAH DASAR (SD)',
        'default_phase' => 'C',
    ]);

    expect(EducationLevel::defaultsFor('ma'))->toMatchArray([
        'category' => 'madrasah',
        'institution_label' => 'Madrasah',
        'student_label' => 'Santri',
        'headmaster_title' => 'Kepala Madrasah',
        'kop_line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
        'cover_subtitle' => 'MADRASAH ALIYAH (MA)',
        'default_phase' => 'F',
    ]);
});

it('menghitung tingkat awal, tingkat naik, tingkat sebelumnya, dan tingkat kelulusan untuk setiap jenjang', function () {
    expect(EducationLevel::entryGrade('sd'))->toBe('I')
        ->and(EducationLevel::graduationGrade('sd'))->toBe('VI')
        ->and(EducationLevel::nextGrade('I', 'sd'))->toBe('II')
        ->and(EducationLevel::nextGrade('V', 'sd'))->toBe('VI')
        ->and(EducationLevel::nextGrade('VI', 'sd'))->toBeNull()
        ->and(EducationLevel::previousGrade('I', 'sd'))->toBeNull()
        ->and(EducationLevel::previousGrade('IV', 'sd'))->toBe('III');

    expect(EducationLevel::entryGrade('sma'))->toBe('X')
        ->and(EducationLevel::graduationGrade('sma'))->toBe('XII')
        ->and(EducationLevel::nextGrade('X', 'sma'))->toBe('XI')
        ->and(EducationLevel::nextGrade('XI', 'sma'))->toBe('XII')
        ->and(EducationLevel::nextGrade('XII', 'sma'))->toBeNull()
        ->and(EducationLevel::previousGrade('XII', 'sma'))->toBe('XI');
});

it('mengurutkan rombel romawi I-VI dan X-XII berdasarkan urutan tingkat asli bukan alfabet', function () {
    $rombelSd = collect([
        new Classroom(['grade_level' => 'VI', 'name' => 'VI A']),
        new Classroom(['grade_level' => 'IV', 'name' => 'IV A']),
        new Classroom(['grade_level' => 'II', 'name' => 'II B']),
        new Classroom(['grade_level' => 'V', 'name' => 'V A']),
        new Classroom(['grade_level' => 'II', 'name' => 'II A']),
        new Classroom(['grade_level' => 'I', 'name' => 'I A']),
        new Classroom(['grade_level' => 'III', 'name' => 'III A']),
    ]);

    $sortedNames = EducationLevel::sortClassrooms($rombelSd, 'sd')
        ->pluck('name')
        ->all();

    expect($sortedNames)->toBe(['I A', 'II A', 'II B', 'III A', 'IV A', 'V A', 'VI A']);
});

it('mengintegrasikan defaultPrintSettings dan label SchoolProfile dengan semua jenjang lembaga', function () {
    $miDefaults = SchoolProfile::defaultPrintSettings('mi');
    expect($miDefaults['print_kop_line1'])->toBe('KEMENTERIAN AGAMA REPUBLIK INDONESIA')
        ->and($miDefaults['print_cover_subtitle'])->toBe('MADRASAH IBTIDAIYAH (MI)')
        ->and($miDefaults['print_phase'])->toBe('C')
        ->and($miDefaults['print_headmaster_label'])->toBe('Kepala Madrasah');

    $smkProfile = new SchoolProfile(['name' => 'SMK Contoh', 'school_type' => 'smk']);
    expect($smkProfile->resolvedInstitutionLabel())->toBe('Sekolah')
        ->and($smkProfile->resolvedStudentLabel())->toBe('Siswa')
        ->and($smkProfile->resolvedHeadmasterTitle())->toBe('Kepala Sekolah');

    $maProfile = new SchoolProfile(['name' => 'MA Contoh', 'school_type' => 'ma']);
    expect($maProfile->resolvedInstitutionLabel())->toBe('Madrasah')
        ->and($maProfile->resolvedStudentLabel())->toBe('Santri')
        ->and($maProfile->resolvedHeadmasterTitle())->toBe('Kepala Madrasah');
});

it('menyediakan tepat 3 opsi jenjang ringkas untuk UI dan mempertahankan slug aktif saat edit profil', function () {
    expect(EducationLevel::options())->toBe([
        'sd' => 'SD / MI (Kelas I–VI)',
        'mts' => 'SMP / MTs (Kelas VII–IX)',
        'sma' => 'SMA / MA / SMK (Kelas X–XII)',
    ]);

    expect(EducationLevel::options('smp'))->toBe([
        'sd' => 'SD / MI (Kelas I–VI)',
        'smp' => 'SMP / MTs (Kelas VII–IX)',
        'sma' => 'SMA / MA / SMK (Kelas X–XII)',
    ]);

    expect(EducationLevel::resolveFromSetup('sd', 'MI Persis Contoh'))->toBe('mi')
        ->and(EducationLevel::resolveFromSetup('sd', 'SDN 01 Contoh'))->toBe('sd')
        ->and(EducationLevel::resolveFromSetup('mts', 'SMP Islam Contoh'))->toBe('smp')
        ->and(EducationLevel::resolveFromSetup('mts', 'MTs Contoh'))->toBe('mts')
        ->and(EducationLevel::resolveFromSetup('sma', 'MA Al-Falah'))->toBe('ma')
        ->and(EducationLevel::resolveFromSetup('sma', 'SMK Telkom Contoh'))->toBe('smk');
});
