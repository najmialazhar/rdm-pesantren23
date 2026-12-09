<?php

namespace App\Modules\Academic\Actions;

use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Support\EducationLevel;
use App\Shared\Support\XlsxWorkbook;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ImportSubjectsAction
{
    public function __construct(private readonly SaveSubjectAction $saveSubject) {}

    /**
     * Impor data mata pelajaran, kelompok mapel, tingkat (bisa multi-tingkat), dan KKM dari Excel.
     *
     * @return array{created: int, updated: int}
     */
    public function execute(string $filePath, ?string $extension, ?int $curriculumId = null): array
    {
        $rows = XlsxWorkbook::readRows($filePath, $extension);
        $headerIdx = XlsxWorkbook::detectHeaderRowIndex($rows, ['Kode Mapel', 'Nama Mata Pelajaran']);

        if ($headerIdx === null) {
            throw ValidationException::withMessages([
                'excel_file' => 'Header template tidak dikenali. Gunakan template resmi Mata Pelajaran & KKM.',
            ]);
        }

        $groupedByCode = $this->parseAndGroupRows(array_slice($rows, $headerIdx + 1), $headerIdx);
        $resolvedCurriculumId = $curriculumId ?? Curriculum::ensureDefaultExists()->id;

        return DB::transaction(function () use ($groupedByCode, $resolvedCurriculumId): array {
            $created = 0;
            $updated = 0;
            $nextSort = ((int) SubjectGroup::query()
                ->where('curriculum_id', $resolvedCurriculumId)
                ->max('sort_order')) + 1;

            foreach ($groupedByCode as $item) {
                $group = SubjectGroup::query()
                    ->where('curriculum_id', $resolvedCurriculumId)
                    ->whereRaw('LOWER(name) = ?', [Str::lower($item['group_name'])])
                    ->first();

                if ($group === null) {
                    $group = SubjectGroup::query()->create([
                        'curriculum_id' => $resolvedCurriculumId,
                        'name' => $item['group_name'],
                        'sort_order' => $nextSort++,
                    ]);
                }

                $existing = Subject::query()
                    ->where('curriculum_id', $resolvedCurriculumId)
                    ->whereRaw('LOWER(code) = ?', [Str::lower($item['code'])])
                    ->first();

                $this->saveSubject->execute([
                    'curriculum_id' => $resolvedCurriculumId,
                    'subject_group_id' => $group->id,
                    'code' => $existing !== null ? $existing->code : $item['code'],
                    'name' => $item['name'],
                    'grade_levels' => $item['grade_levels'],
                ], $existing);

                if ($existing === null) {
                    $created++;
                } else {
                    $updated++;
                }
            }

            return ['created' => $created, 'updated' => $updated];
        });
    }

    /**
     * @param  list<list<string>>  $dataRows
     * @return array<string, array{code: string, name: string, group_name: string, grade_levels: array<string, int>}>
     */
    private function parseAndGroupRows(array $dataRows, int $headerIdx): array
    {
        $groupedByCode = [];

        foreach ($dataRows as $offset => $row) {
            $rowNumber = $headerIdx + $offset + 2;
            $code = Str::upper(trim((string) ($row[0] ?? '')));
            $name = trim((string) ($row[1] ?? ''));
            $groupName = trim((string) ($row[2] ?? ''));
            $gradeRaw = Str::upper(trim((string) ($row[3] ?? '')));
            $kkmRaw = trim((string) ($row[4] ?? '75'));

            if ($code === '' && $name === '' && $groupName === '') {
                continue;
            }

            if ($code === '' || $name === '' || $groupName === '') {
                throw ValidationException::withMessages([
                    'excel_file' => "Baris {$rowNumber}: Kode Mapel, Nama Mata Pelajaran, dan Kelompok Mapel wajib diisi.",
                ]);
            }

            $levels = $this->parseGradeLevels($gradeRaw, $rowNumber);

            if (! is_numeric($kkmRaw) || (int) $kkmRaw < 0 || (int) $kkmRaw > 100) {
                throw ValidationException::withMessages([
                    'excel_file' => "Baris {$rowNumber}: KKM harus berupa angka antara 0 dan 100.",
                ]);
            }

            $kkm = (int) $kkmRaw;
            if (! isset($groupedByCode[$code])) {
                $groupedByCode[$code] = [
                    'code' => $code,
                    'name' => $name,
                    'group_name' => $groupName,
                    'grade_levels' => [],
                ];
            } else {
                $groupedByCode[$code]['name'] = $name;
                $groupedByCode[$code]['group_name'] = $groupName;
            }

            foreach ($levels as $level) {
                $groupedByCode[$code]['grade_levels'][$level] = $kkm;
            }
        }

        if ($groupedByCode === []) {
            throw ValidationException::withMessages([
                'excel_file' => 'Tidak ada data mata pelajaran di dalam file Excel.',
            ]);
        }

        return $groupedByCode;
    }

    /**
     * @return list<string>
     */
    private function parseGradeLevels(string $gradeRaw, int $rowNumber): array
    {
        $allowedLevels = EducationLevel::currentGrades();

        if ($gradeRaw === 'SEMUA' || $gradeRaw === 'ALL') {
            return $allowedLevels;
        }

        $allowedLabel = EducationLevel::gradesLabel();
        $tokens = preg_split('/[\s,;|\/]+/', $gradeRaw, -1, PREG_SPLIT_NO_EMPTY) ?: [];
        if ($tokens === []) {
            throw ValidationException::withMessages([
                'excel_file' => "Baris {$rowNumber}: Tingkat wajib diisi ({$allowedLabel}, atau dipisah koma).",
            ]);
        }

        $levels = [];
        foreach ($tokens as $token) {
            if (! in_array($token, $allowedLevels, true)) {
                throw ValidationException::withMessages([
                    'excel_file' => "Baris {$rowNumber}: Tingkat '{$token}' tidak valid (harus salah satu dari: {$allowedLabel}).",
                ]);
            }

            $levels[] = $token;
        }

        return array_values(array_unique($levels));
    }
}
