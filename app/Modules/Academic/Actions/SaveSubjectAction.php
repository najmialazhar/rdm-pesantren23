<?php

namespace App\Modules\Academic\Actions;

use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaveSubjectAction
{
    /**
     * Tambah atau perbarui data master mata pelajaran beserta tingkat dan KKM masing-masing.
     *
     * @param  array{curriculum_id?: int, subject_group_id: int, code: string, name: string, grade_levels: array<string, int>}  $data
     */
    public function execute(array $data, ?Subject $subject = null): Subject
    {
        if (! isset($data['curriculum_id'])) {
            $data['curriculum_id'] = (int) (SubjectGroup::query()
                ->whereKey($data['subject_group_id'])
                ->value('curriculum_id') ?? Curriculum::ensureDefaultExists()->id);
        }

        $gradeLevels = $this->normalizeGradeLevels($data['grade_levels']);
        if ($gradeLevels === []) {
            throw ValidationException::withMessages([
                'grade_levels' => 'Pilih minimal satu tingkat kelas untuk mata pelajaran ini.',
            ]);
        }

        return DB::transaction(function () use ($data, $gradeLevels, $subject): Subject {
            if ($subject === null) {
                $created = Subject::query()->create([
                    'curriculum_id' => $data['curriculum_id'],
                    'subject_group_id' => $data['subject_group_id'],
                    'code' => $data['code'],
                    'name' => $data['name'],
                ]);

                $this->syncGradeLevels($created, $gradeLevels);

                return $created->load('gradeLevels');
            }

            if ((int) $data['curriculum_id'] !== (int) $subject->curriculum_id && $subject->teachingAssignments()->exists()) {
                throw ValidationException::withMessages([
                    'curriculum_id' => 'Kurikulum mata pelajaran tidak dapat diubah karena sudah digunakan pada penugasan mengajar.',
                ]);
            }

            $existingLevels = $subject->gradeLevels()->pluck('grade_level')->all();
            $removedLevels = array_values(array_diff($existingLevels, array_keys($gradeLevels)));

            if ($removedLevels !== []) {
                $blockedLevels = $subject->teachingAssignments()
                    ->with('classroom:id,grade_level')
                    ->get()
                    ->pluck('classroom.grade_level')
                    ->filter()
                    ->unique()
                    ->intersect($removedLevels)
                    ->values()
                    ->all();

                if ($blockedLevels !== []) {
                    $label = implode(', ', $blockedLevels);

                    throw ValidationException::withMessages([
                        'grade_levels' => "Tingkat {$label} tidak dapat dihapus karena sudah digunakan pada penugasan mengajar.",
                    ]);
                }
            }

            $subject->update([
                'curriculum_id' => $data['curriculum_id'],
                'subject_group_id' => $data['subject_group_id'],
                'code' => $data['code'],
                'name' => $data['name'],
            ]);

            $this->syncGradeLevels($subject, $gradeLevels, $removedLevels);

            return $subject->load('gradeLevels');
        });
    }

    /**
     * @param  array<string, int>  $gradeLevels
     * @return array<string, int>
     */
    private function normalizeGradeLevels(array $gradeLevels): array
    {
        $normalized = [];
        foreach (EducationLevel::currentGrades() as $level) {
            if (array_key_exists($level, $gradeLevels)) {
                $normalized[$level] = (int) $gradeLevels[$level];
            }
        }

        return $normalized;
    }

    /**
     * @param  array<string, int>  $gradeLevels
     * @param  list<string>  $removedLevels
     */
    private function syncGradeLevels(Subject $subject, array $gradeLevels, array $removedLevels = []): void
    {
        if ($removedLevels !== []) {
            $subject->gradeLevels()->whereIn('grade_level', $removedLevels)->delete();
        }

        foreach ($gradeLevels as $level => $kkm) {
            $subject->gradeLevels()->updateOrCreate(
                ['grade_level' => $level],
                ['kkm' => $kkm],
            );
        }
    }
}
