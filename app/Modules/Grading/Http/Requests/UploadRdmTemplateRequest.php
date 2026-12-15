<?php

namespace App\Modules\Grading\Http\Requests;

use App\Modules\Academic\Models\TeachingAssignment;
use Illuminate\Foundation\Http\FormRequest;

class UploadRdmTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        $assignment = $this->route('assignment');

        return $assignment instanceof TeachingAssignment
            && ($this->user()?->can('manageRdmTemplate', $assignment) ?? false);
    }

    /**
     * @return array<string, list<string>>
     */
    public function rules(): array
    {
        return [
            'template_file' => ['required', 'file', 'mimes:xlsx', 'max:2048'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'template_file.required' => 'Pilih file template Excel (.xlsx) dari RDM terlebih dahulu.',
            'template_file.mimes' => 'Template RDM wajib berformat .xlsx.',
            'template_file.max' => 'Ukuran file template RDM maksimal 2 MB.',
        ];
    }
}
