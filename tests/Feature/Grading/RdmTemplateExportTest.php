<?php

use App\Models\User;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\TeachingAssignment;
use App\Modules\AccessControl\Models\Role;
use App\Modules\Grading\Actions\StoreSumatifAssessmentAction;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Grading\Models\TermExamScore;
use App\Modules\Students\Models\Student;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function makeRdmTemplateUpload(array $sheets, string $filename = 'template-rdm.xlsx'): UploadedFile
{
    $binary = XlsxWorkbook::buildMultiSheetBinary($sheets);
    $tmpPath = tempnam(sys_get_temp_dir(), 'rdm_tpl_').'.xlsx';
    file_put_contents($tmpPath, $binary);

    return new UploadedFile(
        $tmpPath,
        $filename,
        'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        null,
        true,
    );
}

it('mengunggah template sumatif RDM per penugasan lalu mengekspor nilai dengan ID Siswa tetap utuh meski urutan siswa dan posisi kolom berubah', function () {
    Storage::fake('local');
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

    $assignment->sumatifAssessments()->delete();
    app(StoreSumatifAssessmentAction::class)->execute(
        assignment: $assignment,
        tpNumber: 1,
        materialSummary: 'Thaharah & Najis',
        thresholdScore: 78,
        scoresByStudent: [$s1->id => 87, $s2->id => 95],
    );

    // Template RDM sengaja: (a) urutan santri terbalik (s2 dulu lalu s1), (b) kolom L/P disisipkan sehingga Nilai bergeser,
    // (c) header ada di baris 7 bukan baris 6, dan (d) ada kolom ID Siswa terenkripsi yang wajib tidak berubah.
    $upload = makeRdmTemplateUpload([
        [
            'name' => 'SUM 1',
            'headerRowIndex' => 6,
            'textColumns' => [1, 2, 3],
            'rawRows' => [
                ['Template Nilai Sumatif RDM'],
                ['Nama', '1', '', 'Kelas/Mapel:', 'VII A/Fikih'],
                ['Materi', ''],
                [''],
                ['KKTP', '75'],
                [''],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'L/P', 'Nilai'],
                [1, 'ENC_RDM_S2_XYZ', $s2->nis, $s2->nisn, $s2->name, $s2->gender, ''],
                [2, 'ENC_RDM_S1_ABC', $s1->nis, $s1->nisn, $s1->name, $s1->gender, ''],
            ],
        ],
    ], 'rdm-sumatif-7a-fqh.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sumatif']), [
            'template_file' => $upload,
        ])
        ->assertRedirect(route('grading.sumatif', ['mapel' => 'FQH', 'kelas' => 'VII A']))
        ->assertSessionHas('status');

    $record = RdmTemplate::query()
        ->where('teaching_assignment_id', $assignment->id)
        ->where('type', 'sumatif')
        ->first();

    expect($record)->not->toBeNull()
        ->and($record->original_filename)->toBe('rdm-sumatif-7a-fqh.xlsx');
    Storage::disk('local')->assertExists($record->file_path);

    $exportResp = $this->actingAs($guru)
        ->get(route('grading.rdm-template.export', [$assignment, 'sumatif']));

    $exportResp->assertOk();

    $outTmp = tempnam(sys_get_temp_dir(), 'rdm_exp_').'.xlsx';
    file_put_contents($outTmp, $exportResp->streamedContent());
    $sheets = XlsxWorkbook::readSheets($outTmp, 'xlsx');
    @unlink($outTmp);

    $rows = $sheets[0]['rows'];
    expect($rows[2][1] ?? null)->toBe('Thaharah & Najis')
        ->and($rows[4][1] ?? null)->toBe('78');

    // Baris 1 data = s2 (ENC_RDM_S2_XYZ -> 95), baris 2 data = s1 (ENC_RDM_S1_ABC -> 87)
    expect($rows[7][1] ?? null)->toBe('ENC_RDM_S2_XYZ')
        ->and($rows[7][6] ?? null)->toBe('95')
        ->and($rows[8][1] ?? null)->toBe('ENC_RDM_S1_ABC')
        ->and($rows[8][6] ?? null)->toBe('87');
});

it('mengunggah template PAS/SAS RDM (format kolom Nilai tunggal maupun PTS+PAS) dan mengekspor nilai dengan ID Siswa utuh', function () {
    Storage::fake('local');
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

    TermExamScore::query()->updateOrCreate(
        ['teaching_assignment_id' => $assignment->id, 'student_id' => $s1->id],
        ['pts_score' => 82, 'pas_score' => 91],
    );
    TermExamScore::query()->updateOrCreate(
        ['teaching_assignment_id' => $assignment->id, 'student_id' => $s2->id],
        ['pts_score' => 88, 'pas_score' => 94],
    );

    // 1. Format RDM PAS dengan kolom Nilai tunggal
    $uploadSingle = makeRdmTemplateUpload([
        [
            'name' => 'PAS',
            'headerRowIndex' => 2,
            'textColumns' => [1, 2, 3],
            'rawRows' => [
                ['Nilai PAS-VII A-Fikih'],
                [''],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_PAS_S1', $s1->nis, $s1->nisn, $s1->name, ''],
                [2, 'ENC_PAS_S2', $s2->nis, $s2->nisn, $s2->name, ''],
            ],
        ],
    ], 'rdm-pas-tunggal.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sas']), [
            'template_file' => $uploadSingle,
        ])
        ->assertRedirect(route('grading.sas', ['mapel' => 'FQH', 'kelas' => 'VII A']));

    $respSingle = $this->actingAs($guru)
        ->get(route('grading.rdm-template.export', [$assignment, 'sas']));
    $respSingle->assertOk();

    $tmp1 = tempnam(sys_get_temp_dir(), 'pas1_').'.xlsx';
    file_put_contents($tmp1, $respSingle->streamedContent());
    $sheets1 = XlsxWorkbook::readSheets($tmp1, 'xlsx');
    @unlink($tmp1);

    expect($sheets1[0]['rows'][3][1] ?? null)->toBe('ENC_PAS_S1')
        ->and($sheets1[0]['rows'][3][5] ?? null)->toBe('91')
        ->and($sheets1[0]['rows'][4][1] ?? null)->toBe('ENC_PAS_S2')
        ->and($sheets1[0]['rows'][4][5] ?? null)->toBe('94');

    // 2. Upload ulang menimpa file lama dengan format PTS + PAS / SAS
    $uploadDual = makeRdmTemplateUpload([
        [
            'name' => 'PAS',
            'headerRowIndex' => 1,
            'textColumns' => [1, 2, 3],
            'rawRows' => [
                ['Template Ujian RDM'],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai PTS', 'Nilai PAS / SAS'],
                [1, 'ENC_DUAL_S2', $s2->nis, $s2->nisn, $s2->name, '', ''],
                [2, 'ENC_DUAL_S1', $s1->nis, $s1->nisn, $s1->name, '', ''],
            ],
        ],
    ], 'rdm-pas-dual.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sas']), [
            'template_file' => $uploadDual,
        ])
        ->assertRedirect(route('grading.sas', ['mapel' => 'FQH', 'kelas' => 'VII A']));

    expect(RdmTemplate::query()->where('teaching_assignment_id', $assignment->id)->where('type', 'sas')->count())->toBe(1);

    $respDual = $this->actingAs($guru)
        ->get(route('grading.rdm-template.export', [$assignment, 'sas']));
    $respDual->assertOk();

    $tmp2 = tempnam(sys_get_temp_dir(), 'pas2_').'.xlsx';
    file_put_contents($tmp2, $respDual->streamedContent());
    $sheets2 = XlsxWorkbook::readSheets($tmp2, 'xlsx');
    @unlink($tmp2);

    expect($sheets2[0]['rows'][2][1] ?? null)->toBe('ENC_DUAL_S2')
        ->and($sheets2[0]['rows'][2][5] ?? null)->toBe('88')
        ->and($sheets2[0]['rows'][2][6] ?? null)->toBe('94')
        ->and($sheets2[0]['rows'][3][1] ?? null)->toBe('ENC_DUAL_S1')
        ->and($sheets2[0]['rows'][3][5] ?? null)->toBe('82')
        ->and($sheets2[0]['rows'][3][6] ?? null)->toBe('91');
});

it('mengizinkan guru pengganti memakai template yang sudah diunggah dan tetap dapat ekspor walau nilai sudah dikirim', function () {
    Storage::fake('local');
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $guruLain = User::query()->where('email', 'fatimah@contoh.test')->firstOrFail();

    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    $s1 = Student::query()->where('nis', '2025001')->firstOrFail();

    $upload = makeRdmTemplateUpload([
        [
            'name' => 'SUM 1',
            'headerRowIndex' => 2,
            'textColumns' => [1, 2, 3],
            'rawRows' => [
                ['Template RDM'],
                ['Nama', '1'],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_SHARED_1', $s1->nis, $s1->nisn, $s1->name, ''],
            ],
        ],
    ]);

    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sumatif']), [
            'template_file' => $upload,
        ])
        ->assertRedirect();

    // Kunci nilai & ganti pengampu ke guruLain -> template tetap melekat ke assignment dan bisa dipakai ekspor
    $assignment->update([
        'status' => 'submitted',
        'submitted_at' => now(),
        'teacher_id' => $guruLain->id,
    ]);

    $this->actingAs($guruLain)
        ->get(route('grading.rdm-template.export', [$assignment, 'sumatif']))
        ->assertOk();

    // Guru sebelumnya tidak lagi berhak mengelola (upload/hapus) template assignment ini
    $this->actingAs($guru)
        ->delete(route('grading.rdm-template.destroy', [$assignment, 'sumatif']))
        ->assertForbidden();

    // Guru mapel murni yang tidak mengampu tidak dapat ekspor template milik guru lain
    $pureGuruRole = Role::query()->where('slug', 'guru_mapel')->firstOrFail();
    $guruPihakKetiga = User::factory()->create();
    $guruPihakKetiga->roles()->sync([$pureGuruRole->id]);

    $this->actingAs($guruPihakKetiga)
        ->get(route('grading.rdm-template.export', [$assignment, 'sumatif']))
        ->assertForbidden();
});

it('menolak template yang tidak cocok dengan santri kelas tersebut, menolak format non-xlsx, dan dapat menghapus template', function () {
    Storage::fake('local');
    $this->seed();

    $guru = User::query()->where('email', 'guru@contoh.test')->firstOrFail();
    $c7a = Classroom::query()->where('name', 'VII A')->firstOrFail();
    $fqh = Subject::query()->where('code', 'FQH')->firstOrFail();
    $assignment = TeachingAssignment::query()
        ->where('classroom_id', $c7a->id)
        ->where('subject_id', $fqh->id)
        ->firstOrFail();

    // 1. Export sebelum ada template tidak crash 500 -> redirect dengan error
    $this->actingAs($guru)
        ->get(route('grading.rdm-template.export', [$assignment, 'sumatif']))
        ->assertRedirect()
        ->assertSessionHasErrors('template_file');

    // 2. Tolak template dengan NISN kelas lain / tidak dikenal
    $wrongClassUpload = makeRdmTemplateUpload([
        [
            'name' => 'SUM 1',
            'headerRowIndex' => 2,
            'textColumns' => [1, 2, 3],
            'rawRows' => [
                ['Template Salah Kelas'],
                ['Nama', '1'],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_WRONG', '9999999', '9999999999', 'Santri Kelas Lain', ''],
            ],
        ],
    ], 'salah-kelas.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sumatif']), [
            'template_file' => $wrongClassUpload,
        ])
        ->assertSessionHasErrors('template_file');

    expect(RdmTemplate::query()->where('teaching_assignment_id', $assignment->id)->count())->toBe(0);

    // 3. Tolak file non-.xlsx (misal .csv)
    $csvFile = UploadedFile::fake()->createWithContent('template.csv', "NIS,NISN,Nilai\n2025001,0120000001,90");
    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sumatif']), [
            'template_file' => $csvFile,
        ])
        ->assertSessionHasErrors('template_file');

    // 4. Upload valid lalu cek tampilan halaman Sumatif & SAS menampilkan status template, lalu hapus template
    $s1 = Student::query()->where('nis', '2025001')->firstOrFail();
    $validUpload = makeRdmTemplateUpload([
        [
            'name' => 'SUM 1',
            'headerRowIndex' => 2,
            'textColumns' => [1, 2, 3],
            'rawRows' => [
                ['Template Valid'],
                ['Nama', '1'],
                ['No', 'ID Siswa', 'NIS', 'Nisn', 'Nama', 'Nilai'],
                [1, 'ENC_OK', $s1->nis, $s1->nisn, $s1->name, ''],
            ],
        ],
    ], 'valid.xlsx');

    $this->actingAs($guru)
        ->post(route('grading.rdm-template.upload', [$assignment, 'sumatif']), [
            'template_file' => $validUpload,
        ])
        ->assertRedirect();

    $this->actingAs($guru)
        ->get(route('grading.sumatif', ['mapel' => 'FQH', 'kelas' => 'VII A']))
        ->assertOk()
        ->assertSee('Export Format RDM')
        ->assertSee('valid.xlsx');

    $this->actingAs($guru)
        ->get(route('grading.sas', ['mapel' => 'FQH', 'kelas' => 'VII A']))
        ->assertOk()
        ->assertSee('Export Format RDM');

    $record = RdmTemplate::query()->where('teaching_assignment_id', $assignment->id)->firstOrFail();
    $storedPath = $record->file_path;
    Storage::disk('local')->assertExists($storedPath);

    $this->actingAs($guru)
        ->delete(route('grading.rdm-template.destroy', [$assignment, 'sumatif']))
        ->assertRedirect(route('grading.sumatif', ['mapel' => 'FQH', 'kelas' => 'VII A']))
        ->assertSessionHas('status');

    expect(RdmTemplate::query()->where('teaching_assignment_id', $assignment->id)->count())->toBe(0);
    Storage::disk('local')->assertMissing($storedPath);
});
