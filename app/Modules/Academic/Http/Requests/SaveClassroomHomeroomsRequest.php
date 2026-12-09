<?php

namespace App\Modules\Academic\Http\Requests;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Support\HomeroomUniquenessValidator;
use App\Shared\Rules\NotLockedSuperAdmin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class SaveClassroomHomeroomsRequest extends FormRequest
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
        return [
            'homerooms' => ['required', 'array'],
            'homerooms.*' => ['nullable', 'integer', Rule::exists('users', 'id'), new NotLockedSuperAdmin('wali kelas')],
            'curriculums' => ['nullable', 'array'],
            'curriculums.*' => ['nullable', 'integer', Rule::exists('curriculums', 'id')],
        ];
    }

    /**
     * @return list<callable(Validator): void>
     */
    public function after(): array
    {
        return [
            function (Validator $validator): void {
                $homerooms = $this->input('homerooms');
                $activePeriod = AcademicPeriod::active();
                if (! is_array($homerooms) || $activePeriod === null) {
                    return;
                }

                $periodClassrooms = Classroom::query()
                    ->where('academic_period_id', $activePeriod->id)
                    ->get(['id', 'homeroom_teacher_id']);

                HomeroomUniquenessValidator::validateMap($validator, $homerooms, $periodClassrooms);
            },
        ];
    }
}
