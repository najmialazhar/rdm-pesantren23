<?php

namespace App\Modules\AccessControl\Actions;

use App\Models\User;
use App\Modules\Academic\Actions\SyncPeriodAcademicRolesAction;
use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Homeroom\Actions\SaveExtracurricularAction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RestoreBackupAction
{
    /**
     * Urutan tabel dari induk ke anak saat proses restore.
     *
     * @var list<string>
     */
    private const TABLES = [
        'school_profiles',
        'academic_periods',
        'curriculums',
        'subject_groups',
        'subjects',
        'subject_grade_levels',
        'classrooms',
        'teaching_assignments',
        'students',
        'student_enrollments',
        'student_transfers',
        'student_mutations',
        'sumatif_assessments',
        'sumatif_scores',
        'term_exam_scores',
        'final_grades',
        'extracurriculars',
        'student_extracurriculars',
        'student_attendances',
        'student_personalities',
        'student_achievements',
        'student_homeroom_notes',
    ];

    private const USER_FK_COLUMNS = [
        'classrooms' => 'homeroom_teacher_id',
        'teaching_assignments' => 'teacher_id',
        'extracurriculars' => 'coordinator_id',
    ];

    /**
     * Kolom bertipe DATE murni agar konversi zona waktu tidak terpotong mundur 1 hari.
     *
     * @var list<string>
     */
    private const DATE_COLUMNS = [
        'birth_date',
        'accepted_date',
        'transfer_date',
        'mutation_date',
        'report_date',
    ];

    public function __construct(
        private readonly RecordActivityAction $activity,
        private readonly SyncPeriodAcademicRolesAction $syncPeriodRoles,
        private readonly SaveExtracurricularAction $saveExtracurricular,
    ) {}

    /**
     * Pulihkan data domain dari isi JSON file `.rdm`.
     */
    public function execute(string $jsonContent, ?User $actor = null): void
    {
        $decoded = json_decode($jsonContent, true);
        if (! is_array($decoded) || ($decoded['app'] ?? null) !== 'rdm-pesantren' || ! is_array($decoded['tables'] ?? null)) {
            throw ValidationException::withMessages([
                'backup_file' => 'Format file cadangan `.rdm` tidak valid.',
            ]);
        }

        $userDirectory = is_array($decoded['user_directory'] ?? null) ? $decoded['user_directory'] : [];
        $tablesData = $this->sanitizeMissingUserReferences(
            $this->normalizeLegacySubjectTables($decoded['tables']),
            $userDirectory,
        );

        Schema::withoutForeignKeyConstraints(function () use ($tablesData): void {
            DB::transaction(function () use ($tablesData): void {
                foreach (array_reverse(self::TABLES) as $table) {
                    if (Schema::hasTable($table)) {
                        DB::table($table)->delete();
                    }
                }

                foreach (self::TABLES as $table) {
                    $rows = $tablesData[$table] ?? null;
                    if (! is_array($rows) || $rows === [] || ! Schema::hasTable($table)) {
                        continue;
                    }

                    $timezone = (string) config('app.timezone', 'Asia/Jakarta');
                    $normalizedRows = array_map(static function (array $row) use ($timezone): array {
                        foreach ($row as $key => $value) {
                            if (is_string($value) && preg_match('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}/', $value) === 1) {
                                $parsed = Carbon::parse($value)->setTimezone($timezone);
                                $row[$key] = in_array($key, self::DATE_COLUMNS, true)
                                    ? $parsed->format('Y-m-d')
                                    : $parsed->format('Y-m-d H:i:s');
                            }
                        }

                        return $row;
                    }, $rows);

                    foreach (array_chunk($normalizedRows, 200) as $chunk) {
                        DB::table($table)->insert($chunk);
                    }
                }
            });
        });

        $activePeriod = AcademicPeriod::active();
        if ($activePeriod !== null) {
            $this->syncPeriodRoles->execute($activePeriod);
        }

        $this->saveExtracurricular->syncCoordinatorRoles();

        $this->activity->execute(
            $actor,
            $actor?->name ?? 'Sistem',
            'Proktor',
            'Memulihkan data dari file cadangan `.rdm`',
        );
    }

    /**
     * Dukung file cadangan lama yang masih menyimpan grade_level & kkm langsung di tabel subjects.
     *
     * @param  array<string, mixed>  $tablesData
     * @return array<string, mixed>
     */
    private function normalizeLegacySubjectTables(array $tablesData): array
    {
        if (isset($tablesData['subject_grade_levels']) || ! is_array($tablesData['subjects'] ?? null)) {
            return $tablesData;
        }

        $subjects = [];
        $gradeLevels = [];
        foreach ($tablesData['subjects'] as $row) {
            if (! is_array($row)) {
                continue;
            }

            if (isset($row['id'], $row['grade_level'])) {
                $gradeLevels[] = [
                    'subject_id' => $row['id'],
                    'grade_level' => $row['grade_level'],
                    'kkm' => (int) ($row['kkm'] ?? 75),
                    'created_at' => $row['created_at'] ?? null,
                    'updated_at' => $row['updated_at'] ?? null,
                ];
            }

            unset($row['grade_level'], $row['kkm']);
            $subjects[] = $row;
        }

        $tablesData['subjects'] = $subjects;
        $tablesData['subject_grade_levels'] = $gradeLevels;

        return $tablesData;
    }

    /**
     * Petakan ulang referensi guru (via NUPTK/email) atau netralkan jika tidak ditemukan di DB tujuan.
     *
     * @param  array<string, mixed>  $tablesData
     * @param  list<array{id?: int|string, email?: ?string, nuptk?: ?string}>  $userDirectory
     * @return array<string, mixed>
     */
    private function sanitizeMissingUserReferences(array $tablesData, array $userDirectory = []): array
    {
        $validUserIds = [];
        $userIdByNuptk = [];
        $userIdByEmail = [];

        foreach (User::query()->get(['id', 'email', 'nuptk']) as $user) {
            $uid = (int) $user->id;
            $validUserIds[$uid] = true;

            $nuptk = trim((string) ($user->nuptk ?? ''));
            if ($nuptk !== '') {
                $userIdByNuptk[$nuptk] = $uid;
            }

            $email = Str::lower(trim((string) ($user->email ?? '')));
            if ($email !== '') {
                $userIdByEmail[$email] = $uid;
            }
        }

        $directoryByOldId = [];
        foreach ($userDirectory as $entry) {
            if (is_array($entry) && isset($entry['id'])) {
                $directoryByOldId[(int) $entry['id']] = [
                    'nuptk' => trim((string) ($entry['nuptk'] ?? '')),
                    'email' => Str::lower(trim((string) ($entry['email'] ?? ''))),
                ];
            }
        }

        foreach (self::USER_FK_COLUMNS as $table => $column) {
            if (! is_array($tablesData[$table] ?? null)) {
                continue;
            }

            foreach ($tablesData[$table] as $index => $row) {
                if (! is_array($row) || ! isset($row[$column]) || $row[$column] === null || $row[$column] === '') {
                    continue;
                }

                $oldId = (int) $row[$column];
                if (isset($directoryByOldId[$oldId])) {
                    $identity = $directoryByOldId[$oldId];
                    $resolvedId = ($identity['nuptk'] !== '' ? ($userIdByNuptk[$identity['nuptk']] ?? null) : null)
                        ?? ($identity['email'] !== '' ? ($userIdByEmail[$identity['email']] ?? null) : null);

                    $tablesData[$table][$index][$column] = $resolvedId;
                } elseif (! isset($validUserIds[$oldId])) {
                    $tablesData[$table][$index][$column] = null;
                }
            }
        }

        return $tablesData;
    }
}
