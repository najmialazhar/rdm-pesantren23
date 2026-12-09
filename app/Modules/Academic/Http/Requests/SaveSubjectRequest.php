<?php

namespace App\Modules\Academic\Http\Requests;

use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\Subject;
use App\Modules\Academic\Models\SubjectGroup;
use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveSubjectRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academic.subjects.manage') ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        $subject = $this->route('subject');
        $subjectId = $subject instanceof Subject ? $subject->id : null;
        $curriculumId = $this->integer('curriculum_id');

        if ($curriculumId <= 0 && $this->filled('subject_group_id')) {
            $curriculumId = (int) (SubjectGroup::query()
                ->whereKey($this->integer('subject_group_id'))
                ->value('curriculum_id') ?? 0);
        }

        if ($curriculumId <= 0) {
            $curriculumId = $subject instanceof Subject
                ? (int) $subject->curriculum_id
                : Curriculum::ensureDefaultExists()->id;
        }

        return [
            'curriculum_id' => ['nullable', 'integer', Rule::exists('curriculums', 'id')],
            'subject_group_id' => [
                'required',
                'integer',
                Rule::exists('subject_groups', 'id')->where('curriculum_id', $curriculumId),
            ],
            'code' => [
                'required',
                'string',
                'max:30',
                Rule::unique('subjects', 'code')
                    ->where('curriculum_id', $curriculumId)
                    ->ignore($subjectId),
            ],
            'name' => ['required', 'string', 'max:120'],
            'grade_levels' => ['required', 'array', 'min:1'],
            'grade_levels.*' => ['required', 'string', Rule::in(EducationLevel::currentGrades())],
            'kkm_by_level' => ['required', 'array'],
            'kkm_by_level.*' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $selectedLevels = $this->input('grade_levels', []);
            $kkmByLevel = $this->input('kkm_by_level', []);
            $allowedLevels = EducationLevel::currentGrades();

            if (! is_array($selectedLevels)) {
                return;
            }

            foreach ($selectedLevels as $level) {
                if (! in_array($level, $allowedLevels, true)) {
                    continue;
                }

                $raw = is_array($kkmByLevel) ? ($kkmByLevel[$level] ?? null) : null;
                if ($raw === null || $raw === '' || ! is_numeric($raw) || (int) $raw < 0 || (int) $raw > 100) {
                    $validator->errors()->add('kkm_by_level', "Nilai KKM untuk kelas {$level} wajib diisi (0–100).");
                }
            }
        });
    }

    /**
     * Susun peta KKM per tingkat yang dipilih oleh pengguna.
     *
     * @return array<string, int>
     */
    public function gradeLevelKkmMap(): array
    {
        $allowedLevels = EducationLevel::currentGrades();
        $selectedLevels = array_values(array_unique(array_filter(
            (array) $this->validated('grade_levels', []),
            static fn (mixed $level): bool => in_array($level, $allowedLevels, true),
        )));

        $kkmByLevel = (array) $this->validated('kkm_by_level', []);
        $result = [];

        foreach ($allowedLevels as $level) {
            if (in_array($level, $selectedLevels, true)) {
                $result[$level] = (int) ($kkmByLevel[$level] ?? 75);
            }
        }

        return $result;
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'subject_group_id.required' => 'Kelompok mata pelajaran wajib dipilih.',
            'code.required' => 'Kode mata pelajaran wajib diisi.',
            'code.unique' => 'Kode mata pelajaran sudah terdaftar.',
            'name.required' => 'Nama mata pelajaran wajib diisi.',
            'grade_levels.required' => 'Pilih minimal satu tingkat kelas untuk mata pelajaran ini.',
            'grade_levels.min' => 'Pilih minimal satu tingkat kelas untuk mata pelajaran ini.',
            'grade_levels.*.in' => 'Tingkat harus salah satu dari: '.EducationLevel::gradesLabel().'.',
            'kkm_by_level.required' => 'Nilai KKM wajib diisi.',
        ];
    }
}
