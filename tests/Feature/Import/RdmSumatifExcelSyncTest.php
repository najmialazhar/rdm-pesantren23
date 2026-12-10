<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\Grading\Actions\StoreSumatifAssessmentAction;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\SumatifScore;
use App\Modules\Students\Models\Student;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

function makeUploadedMultiSheetXlsx(array $sheets, string $filename = 'rdm-sumatif.xlsx'): UploadedFile
{
    $binary = XlsxWorkbook::buildMultiSheetBinary($sheets);
    $tmpPath = tempnam(sys_get_temp_dir(), 'upl_rdm_').'.xlsx';
    file_put_contents($tmpPath, $binary);

    return new UploadedFile(
        $tmpPath,
        $filename,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('mengekspor nilai sumatif dalam format multi-sheet RDM lengkap dengan Nama TP, Materi, KKTP, dan Nilai urut abjad', function () {
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    $s1 = Student::query()->where('nis', '2025001')->firstOrFail();
    $s2 = Student::query()->where('nis', '2025002')->firstOrFail();

    // Pastikan kolom memiliki metadata materi & KKTP berbeda
    $storeAction = app(StoreSumatifAssessmentAction::class);
    $tp4 = $storeAction->execute(
        assignment: $assignment,
        tpNumber: 4,
        materialSummary: 'Thaharah & Adab Bersuci',
        thresholdScore: 78,
        scoresByStudent: [
            $s1->id => 86,
            $s2->id => 94,
        ],
    );

    $response = $this->actingAs($guru)
        ->get(route('grading.sumatif.export', $assignment));

    $response->assertOk();

    $tmpPath = tempnam(sys_get_temp_dir(), 'exp_rdm_').'.xlsx';
    file_put_contents($tmpPath, $response->streamedContent());

    $sheets = XlsxWorkbook::readSheets($tmpPath, 'xlsx');
    @unlink($tmpPath);

    expect(count($sheets))->toBeGreaterThanOrEqual(4);

    $lastSheet = collect($sheets)->firstWhere('name', 'SUM 4');
    expect($lastSheet)->not->toBeNull();

    $rows = $lastSheet['rows'];
    expect($rows[1][0] ?? null)->toBe('Nama')
        ->and($rows[1][1] ?? null)->toBe('4')
        ->and($rows[1][3] ?? null)->toBe('Kelas/Mapel:')
        ->and($rows[1][4] ?? null)->toBe('VII A/Fiqih')
        ->and($rows[2][0] ?? null)->toBe('Materi')
        ->and($rows[2][1] ?? null)->toBe('Thaharah & Adab Bersuci')
        ->and($rows[4][0] ?? null)->toBe('KKTP')
        ->and($rows[4][1] ?? null)->toBe('78')
        ->and($rows[5])->toBe(['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai']);

    // Cari baris Ahmad Fulan (2025001) & memastikan nilai TP 4 = 86
    $ahmadRow = collect(array_slice($rows, 6))->first(fn (array $row): bool => ($row[2] ?? '') === '2025001');
    expect($ahmadRow)->not->toBeNull()
        ->and($ahmadRow[3] ?? null)->toBe('0120000001')
        ->and($ahmadRow[5] ?? null)->toBe('86');

    expect($tp4->id)->toBeInt();
});

it('mengimpor file multi-sheet format RDM lengkap dengan Materi, KKTP, dan nilai lalu mengabaikan sheet kosong', function () {
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    // Hapus kolom lama agar pengujian murni dari awal seperti mapel baru
    $assignment->sumatifAssessments()->delete();

    $s1 = Student::query()->where('nis', '2025001')->firstOrFail();
    $s2 = Student::query()->where('nis', '2025002')->firstOrFail();

    $upload = makeUploadedMultiSheetXlsx([
        [
            'name' => '1',
            'rawRows' => [
                ['Nilai Sumatif-VII A-Fikih'],
                ['Nama', '1', '', 'Kelas/Mapel:', 'VII A/Fikih'],
                ['Materi', 'Pengantar Fikih Ibadah'],
                [''],
                ['KKTP', 76],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_ID_1', $s1->nis, $s1->nisn, $s1->name, 88],
                [2, 'ENC_ID_2', $s2->nis, $s2->nisn, $s2->name, 92],
            ],
        ],
        [
            'name' => '2',
            'rawRows' => [
                ['Nilai Sumatif-VII A-Fikih'],
                ['Nama', '2', '', 'Kelas/Mapel:', 'VII A/Fikih'],
                ['Materi', 'Berpikir Kritis &amp; Praktik Shalat'],
                [''],
                ['KKTP', 78],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_ID_1', $s1->nis, $s1->nisn, $s1->name, 90],
                [2, 'ENC_ID_2', $s2->nis, $s2->nisn, $s2->name, 96],
            ],
        ],
        [
            'name' => 'SUM 3',
            'rawRows' => [
                ['Template Nilai Sumatif'],
                ['Nama', '', '', 'Kelas/Mapel:', 'VII A/Fikih'],
                ['Materi', ''],
                [''],
                ['KKTP', ''],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_ID_1', $s1->nis, $s1->nisn, $s1->name, ''],
                [2, 'ENC_ID_2', $s2->nis, $s2->nisn, $s2->name, ''],
            ],
        ],
    ], 'Nilai Sumatif-VII A-Fikih.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.sumatif.import', $assignment), ['excel_file' => $upload])
        ->assertRedirect(route('grading.sumatif', ['mapel' => 'FQH', 'kelas' => 'VII A']))
        ->assertSessionHas('status');

    $assessments = SumatifAssessment::query()
        ->where('teaching_assignment_id', $assignment->id)
        ->orderBy('sort_order')
        ->get();

    // Sheet kosong (SUM 3) tidak boleh ikut dibuat
    expect($assessments)->toHaveCount(2)
        ->and($assessments[0]->title)->toBe('TP 1')
        ->and($assessments[0]->sort_order)->toBe(1)
        ->and($assessments[0]->material_summary)->toBe('Pengantar Fikih Ibadah')
        ->and($assessments[0]->threshold_score)->toBe(76)
        ->and($assessments[1]->title)->toBe('TP 2')
        ->and($assessments[1]->sort_order)->toBe(2)
        ->and($assessments[1]->material_summary)->toBe('Berpikir Kritis & Praktik Shalat')
        ->and($assessments[1]->threshold_score)->toBe(78);

    expect(SumatifScore::query()->where('sumatif_assessment_id', $assessments[0]->id)->where('student_id', $s1->id)->value('score'))->toBe(88)
        ->and(SumatifScore::query()->where('sumatif_assessment_id', $assessments[1]->id)->where('student_id', $s1->id)->value('score'))->toBe(90);

    $finalS1 = FinalGrade::query()
        ->where('teaching_assignment_id', $assignment->id)
        ->where('student_id', $s1->id)
        ->firstOrFail();

    expect($finalS1->rph)->toBe(89)
        ->and($finalS1->competency_description)->toContain('Berpikir Kritis & Praktik Shalat');
});

it('menolak file multi-sheet RDM yang seluruh sheet-nya kosong atau memuat nilai tidak valid', function () {
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    $s1 = Student::query()->where('nis', '2025001')->firstOrFail();

    $emptyUpload = makeUploadedMultiSheetXlsx([
        [
            'name' => 'SUM 1',
            'rawRows' => [
                ['Template Nilai Sumatif'],
                ['Nama', '1'],
                ['Materi', ''],
                [''],
                ['KKTP', ''],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_ID_1', $s1->nis, $s1->nisn, $s1->name, ''],
            ],
        ],
    ], 'kosong.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.sumatif.import', $assignment), ['excel_file' => $emptyUpload])
        ->assertSessionHasErrors('excel_file');

    $invalidScoreUpload = makeUploadedMultiSheetXlsx([
        [
            'name' => 'SUM 1',
            'rawRows' => [
                ['Template Nilai Sumatif'],
                ['Nama', '1'],
                ['Materi', 'Materi Valid'],
                [''],
                ['KKTP', 75],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_ID_1', $s1->nis, $s1->nisn, $s1->name, 105],
            ],
        ],
    ], 'nilai-ngawur.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.sumatif.import', $assignment), ['excel_file' => $invalidScoreUpload])
        ->assertSessionHasErrors('excel_file');
});

it('mendukung ekspor template 3 sheet saat TP belum dibuat, ekspor ringkas 1-sheet, dan impor ulang hasil ekspor RDP', function () {
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    // 1. Ekspor format ringkas (1 sheet)
    $flatResp = $this->actingAs($guru)->get(route('grading.sumatif.export', [$assignment, 'format' => 'flat']));
    $flatResp->assertOk();
    $flatTmp = tempnam(sys_get_temp_dir(), 'exp_flat_').'.xlsx';
    file_put_contents($flatTmp, $flatResp->streamedContent());
    $flatSheets = XlsxWorkbook::readSheets($flatTmp, 'xlsx');
    @unlink($flatTmp);
    expect($flatSheets)->toHaveCount(1)
        ->and($flatSheets[0]['rows'][3][0] ?? null)->toBe('NIS')
        ->and($flatSheets[0]['rows'][3][1] ?? null)->toBe('NISN *');

    // 2. Hapus kolom agar menjadi mapel kosong -> ekspor default menghasilkan 3 template sheet (SUM 1..3)
    $assignment->sumatifAssessments()->delete();
    $emptyExp = $this->actingAs($guru)->get(route('grading.sumatif.export', $assignment));
    $emptyExp->assertOk();
    $emptyTmp = tempnam(sys_get_temp_dir(), 'exp_empty_').'.xlsx';
    file_put_contents($emptyTmp, $emptyExp->streamedContent());
    $emptySheets = XlsxWorkbook::readSheets($emptyTmp, 'xlsx');
    @unlink($emptyTmp);
    expect(collect($emptySheets)->pluck('name')->all())->toBe(['SUM 1', 'SUM 2', 'SUM 3']);

    // 3. Isi data pada hasil ekspor dan impor kembali ke mapel tujuan (round-trip)
    $s1 = Student::query()->where('nis', '2025001')->firstOrFail();
    app(StoreSumatifAssessmentAction::class)->execute(
        assignment: $assignment,
        tpNumber: 1,
        materialSummary: 'Ibadah Harian',
        thresholdScore: 80,
        scoresByStudent: [$s1->id => 91],
    );

    $roundTripResp = $this->actingAs($guru)->get(route('grading.sumatif.export', $assignment));
    $roundTripBinary = $roundTripResp->streamedContent();
    $roundTripTmp = tempnam(sys_get_temp_dir(), 'rt_rdm_').'.xlsx';
    file_put_contents($roundTripTmp, $roundTripBinary);

    $assignment->sumatifAssessments()->delete();

    $upload = new UploadedFile(
        $roundTripTmp,
        'roundtrip-rdm.xlsx',
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );

    $this->actingAs($guru)
        ->post(route('grading.sumatif.import', $assignment), ['excel_file' => $upload])
        ->assertRedirect(route('grading.sumatif', ['mapel' => 'FQH', 'kelas' => 'VII A']))
        ->assertSessionHas('status');

    @unlink($roundTripTmp);

    $reimported = SumatifAssessment::query()
        ->where('teaching_assignment_id', $assignment->id)
        ->where('sort_order', 1)
        ->firstOrFail();

    expect($reimported->material_summary)->toBe('Ibadah Harian')
        ->and($reimported->threshold_score)->toBe(80)
        ->and(SumatifScore::query()->where('sumatif_assessment_id', $reimported->id)->where('student_id', $s1->id)->value('score'))->toBe(91);
});
