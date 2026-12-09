<?php

namespace App\Modules\Homeroom\Http\Requests;

use App\Modules\Homeroom\Models\Extracurricular;
use App\Shared\Rules\NotLockedSuperAdmin;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveExtracurricularRequest extends FormRequest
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
        $extracurricular = $this->route('extracurricular');
        $extracurricularId = $extracurricular instanceof Extracurricular ? $extracurricular->id : null;

        return [
            'name' => ['required', 'string', 'max:120', Rule::unique('extracurriculars', 'name')->ignore($extracurricularId)],
            'coordinator_id' => ['nullable', 'integer', Rule::exists('users', 'id'), new NotLockedSuperAdmin('pembina ekstrakurikuler')],
            'schedule' => ['nullable', 'string', 'max:120'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama ekstrakurikuler wajib diisi.',
            'name.unique' => 'Nama ekstrakurikuler sudah terdaftar.',
        ];
    }
}
