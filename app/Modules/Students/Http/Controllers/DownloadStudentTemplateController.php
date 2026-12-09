<?php

namespace App\Modules\Students\Http\Controllers;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Support\EducationLevel;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadStudentTemplateController
{
    /** @var list<string> */
    public const HEADERS = [
        'NIS',
        'NISN *',
        'Nama Lengkap Santri *',
        'L/P *',
        'Rombel *',
        'Tempat Lahir',
        'Tanggal Lahir',
        'Agama',
        'Status Keluarga',
        'Anak Ke',
        'Telpon Santri',
        'Alamat Santri',
        'Sekolah Asal',
        'Tanggal Diterima',
        'Terima di Kelas',
        'Nama Ayah',
        'Pekerjaan Ayah',
        'Nama Ibu',
        'Pekerjaan Ibu',
        'Alamat Orang Tua',
        'Nama Wali',
        'Pekerjaan Wali',
        'Alamat Wali',
    ];

    /** @var list<int> */
    public const TEXT_COLUMNS = [0, 1, 10];

    public function __invoke(Request $request): StreamedResponse
    {
        Gate::authorize('students.records.manage');

        $activePeriod = AcademicPeriod::active();
        $selectedClassroom = null;
        if ($request->filled('rombel') && $activePeriod !== null) {
            $selectedClassroom = Classroom::query()
                ->where('academic_period_id', $activePeriod->id)
                ->find($request->integer('rombel'));
        }

        $classroomNames = $activePeriod !== null
            ? Classroom::query()
                ->where('academic_period_id', $activePeriod->id)
                ->orderBy('name')
                ->pluck('name')
                ->implode(' / ')
            : EducationLevel::entryGrade().' A';

        $rows = [];
        if ($selectedClassroom !== null) {
            for ($i = 0; $i < 15; $i++) {
                $rows[] = [
                    '', '', '', '', $selectedClassroom->name, '', '', 'Islam', 'Anak Kandung', '', '', '', '', '', $selectedClassroom->grade_level,
                    '', '', '', '', '', '', '', '',
                ];
            }
        }

        $school = SchoolProfile::current();
        $studentLabelUpper = Str::upper($school->resolvedStudentLabel());
        $schoolTitle = Str::upper($school->name);

        return XlsxWorkbook::download(
            filename: 'Template-Import-Santri.xlsx',
            title: "TEMPLATE IMPORT DATA LENGKAP {$studentLabelUpper} — {$schoolTitle}",
            subtitle: "Isi mulai baris ke-5. Kolom Tanggal gunakan YYYY-MM-DD atau DD/MM/YYYY. Rombel tersedia: {$classroomNames}.",
            headers: self::HEADERS,
            rows: $rows,
            emptyBorderedRows: $selectedClassroom !== null ? 15 : 30,
            textColumns: self::TEXT_COLUMNS,
        );
    }
}
