<?php

namespace App\Modules\Academic\Http\Controllers;

use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Support\EducationLevel;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DownloadSubjectTemplateController
{
    /** @var list<string> */
    public const HEADERS = [
        'Kode Mapel *',
        'Nama Mata Pelajaran *',
        'Kelompok Mapel *',
        'Tingkat * (VII/VIII/IX)',
        'KKM * (0-100)',
    ];

    /** @var list<int> */
    public const TEXT_COLUMNS = [0];

    /**
     * @return list<string>
     */
    public static function headers(): array
    {
        $levelsSlash = EducationLevel::gradesLabel(separator: '/');

        return [
            'Kode Mapel *',
            'Nama Mata Pelajaran *',
            'Kelompok Mapel *',
            "Tingkat * ({$levelsSlash})",
            'KKM * (0-100)',
        ];
    }

    /**
     * @return list<list<string|int>>
     */
    public static function buildRows(?int $curriculumId = null): array
    {
        $rows = [];

        Subject::query()
            ->when($curriculumId !== null, static fn ($q) => $q->where('curriculum_id', $curriculumId))
            ->with(['group:id,name', 'gradeLevels'])
            ->orderBy('code')
            ->get()
            ->each(static function (Subject $subject) use (&$rows): void {
                $levels = $subject->orderedGradeLevels();
                $groupName = $subject->group?->name ?? 'Umum';

                if ($levels->isEmpty()) {
                    return;
                }

                if ($levels->pluck('kkm')->unique()->count() === 1) {
                    $rows[] = [
                        $subject->code,
                        $subject->name,
                        $groupName,
                        $levels->pluck('grade_level')->implode(', '),
                        (int) $levels->first()->kkm,
                    ];

                    return;
                }

                foreach ($levels as $level) {
                    $rows[] = [
                        $subject->code,
                        $subject->name,
                        $groupName,
                        $level->grade_level,
                        (int) $level->kkm,
                    ];
                }
            });

        return $rows;
    }

    public function __invoke(): StreamedResponse
    {
        Gate::authorize('academic.subjects.manage');

        $groups = SubjectGroup::query()->orderBy('sort_order')->pluck('name')->implode(' / ');
        $existingRows = self::buildRows();

        $hintGroups = $groups !== '' ? "Kelompok tersedia: {$groups}." : 'Kelompok baru akan dibuat otomatis.';
        $schoolTitle = Str::upper(SchoolProfile::current()->name);

        $levelsSlash = EducationLevel::gradesLabel(separator: '/');
        $levelsComma = EducationLevel::gradesLabel();

        return XlsxWorkbook::download(
            filename: 'Template-Import-Mapel.xlsx',
            title: "TEMPLATE IMPORT MATA PELAJARAN & KKM — {$schoolTitle}",
            subtitle: "Isi mulai baris ke-5. Tingkat diisi {$levelsSlash} atau pisahkan koma (mis. {$levelsComma}). {$hintGroups}",
            headers: self::headers(),
            rows: $existingRows,
            emptyBorderedRows: 25,
            textColumns: self::TEXT_COLUMNS,
        );
    }
}
