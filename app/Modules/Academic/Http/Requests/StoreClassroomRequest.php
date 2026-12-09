<?php

namespace App\Modules\Academic\Http\Requests;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Support\EducationLevel;
use App\Shared\Rules\NotLockedSuperAdmin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreClassroomRequest extends FormRequest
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
        $activePeriodId = AcademicPeriod::active()?->id;

        return [
            'curriculum_id' => ['nullable', 'integer', Rule::exists('curriculums', 'id')],
            'grade_level' => ['required', 'string', Rule::in(EducationLevel::currentGrades())],
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('classrooms', 'name')->where('academic_period_id', $activePeriodId),
            ],
            'homeroom_teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('classrooms', 'homeroom_teacher_id')->where('academic_period_id', $activePeriodId),
                new NotLockedSuperAdmin('wali kelas'),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama rombel wajib diisi.',
            'name.unique' => 'Nama rombel sudah ada pada periode aktif.',
            'grade_level.in' => 'Tingkat harus salah satu dari: '.EducationLevel::gradesLabel().'.',
            'homeroom_teacher_id.unique' => 'Guru ini sudah menjabat sebagai wali kelas di rombel lain pada periode aktif.',
        ];
    }
}
