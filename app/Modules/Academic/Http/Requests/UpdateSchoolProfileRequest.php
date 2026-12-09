<?php

namespace App\Modules\Academic\Http\Requests;

use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateSchoolProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('academic.settings.manage') ?? false;
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'nsm' => ['nullable', 'string', 'max:30'],
            'npsn' => ['nullable', 'string', 'max:30'],
            'mudir' => ['nullable', 'string', 'max:120'],
            'mudir_nip' => ['nullable', 'string', 'max:30'],
            'curriculum_head' => ['nullable', 'string', 'max:120'],
            'address' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:40'],
            'app_name' => ['nullable', 'string', 'max:100'],
            'app_tagline' => ['nullable', 'string', 'max:150'],
            'login_help_text' => ['nullable', 'string', 'max:255'],
            'school_type' => ['nullable', Rule::in(EducationLevel::slugs())],
            'institution_label' => ['nullable', 'string', 'max:40'],
            'student_label' => ['nullable', 'string', 'max:40'],
            'headmaster_title' => ['nullable', 'string', 'max:50'],
            'default_user_password' => ['nullable', 'string', 'min:8', 'max:100'],
            'app_logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'remove_app_logo' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lembaga / sekolah wajib diisi.',
            'default_user_password.min' => 'Kata sandi bawaan akun baru minimal 8 karakter.',
            'app_logo_file.image' => 'Logo utama lembaga harus berupa file gambar.',
            'app_logo_file.mimes' => 'Format logo utama harus PNG, JPG, atau WEBP.',
            'app_logo_file.max' => 'Ukuran logo utama maksimal 2 MB.',
        ];
    }
}
