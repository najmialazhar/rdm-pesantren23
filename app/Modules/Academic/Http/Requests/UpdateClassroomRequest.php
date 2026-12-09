<?php

namespace App\Modules\Academic\Http\Requests;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Support\EducationLevel;
use App\Shared\Rules\NotLockedSuperAdmin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateClassroomRequest extends FormRequest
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
        $classroom = $this->route('classroom');
        $classroomId = $classroom instanceof Classroom ? $classroom->id : null;
        $periodId = $classroom instanceof Classroom ? $classroom->academic_period_id : null;

        return [
            'curriculum_id' => ['required', 'integer', Rule::exists('curriculums', 'id')],
            'grade_level' => ['required', 'string', Rule::in(EducationLevel::currentGrades())],
            'name' => [
                'required',
                'string',
                'max:40',
                Rule::unique('classrooms', 'name')
                    ->where('academic_period_id', $periodId)
                    ->ignore($classroomId),
            ],
            'homeroom_teacher_id' => [
                'nullable',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('classrooms', 'homeroom_teacher_id')
                    ->where('academic_period_id', $periodId)
                    ->ignore($classroomId),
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
            'curriculum_id.required' => 'Kurikulum wajib dipilih.',
            'homeroom_teacher_id.unique' => 'Guru ini sudah menjabat sebagai wali kelas di rombel lain pada periode aktif.',
        ];
    }
}
