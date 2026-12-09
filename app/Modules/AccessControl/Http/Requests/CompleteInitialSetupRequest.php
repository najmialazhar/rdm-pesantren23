<?php

namespace App\Modules\AccessControl\Http\Requests;

use App\Modules\Academic\Support\EducationLevel;
use App\Modules\AccessControl\Support\InitialSetupState;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class CompleteInitialSetupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return InitialSetupState::needsSetup();
    }

    protected function prepareForValidation(): void
    {
        $adminEmail = $this->input('admin_email');
        $adminNuptk = $this->input('admin_nuptk');
        $npsn = $this->input('npsn');
        $nsm = $this->input('nsm');

        $this->merge([
            'name' => trim((string) $this->input('name')),
            'npsn' => self::nullableTrim($npsn),
            'nsm' => self::nullableTrim($nsm),
            'app_name' => self::nullableTrim($this->input('app_name')),
            'address' => self::nullableTrim($this->input('address')),
            'admin_name' => trim((string) $this->input('admin_name')),
            'admin_email' => Str::lower(trim((string) $adminEmail)),
            'admin_nuptk' => self::nullableTrim($adminNuptk) ?? self::nullableTrim($npsn) ?? self::nullableTrim($nsm),
        ]);
    }

    /**
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'school_type' => ['nullable', Rule::in(EducationLevel::slugs())],
            'npsn' => ['nullable', 'string', 'max:30'],
            'nsm' => ['nullable', 'string', 'max:30'],
            'app_name' => ['nullable', 'string', 'max:100'],
            'address' => ['nullable', 'string', 'max:255'],
            'app_logo_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'admin_name' => ['required', 'string', 'max:255'],
            'admin_email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'admin_nuptk' => ['nullable', 'string', 'max:30', Rule::unique('users', 'nuptk')],
            'admin_password' => ['required', 'string', 'min:8', 'confirmed'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'name.required' => 'Nama lembaga / sekolah wajib diisi.',
            'admin_name.required' => 'Nama lengkap akun Super Admin wajib diisi.',
            'admin_email.required' => 'Email akun Super Admin wajib diisi.',
            'admin_email.email' => 'Format email Super Admin tidak valid.',
            'admin_email.unique' => 'Email tersebut sudah terdaftar.',
            'admin_nuptk.unique' => 'ID/NUPTK/NPSN/NSM login tersebut sudah terdaftar.',
            'admin_password.required' => 'Kata sandi Super Admin wajib diisi.',
            'admin_password.min' => 'Kata sandi Super Admin minimal 8 karakter.',
            'admin_password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'app_logo_file.image' => 'Logo lembaga harus berupa file gambar.',
            'app_logo_file.mimes' => 'Format logo harus PNG, JPG, atau WEBP.',
            'app_logo_file.max' => 'Ukuran logo maksimal 2 MB.',
        ];
    }

    private static function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
