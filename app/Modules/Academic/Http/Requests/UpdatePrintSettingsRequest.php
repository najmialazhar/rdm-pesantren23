<?php

namespace App\Modules\Academic\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePrintSettingsRequest extends FormRequest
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
        if ($this->boolean('reset_defaults')) {
            return [
                'reset_defaults' => ['nullable', 'boolean'],
            ];
        }

        return [
            'report_place' => ['required', 'string', 'max:100'],
            'report_date' => ['nullable', 'date'],
            'top_rank_limit' => ['required', 'integer', 'min:1', 'max:50'],
            'watermark_text' => ['nullable', 'string', 'max:120'],
            'show_watermark' => ['nullable', 'boolean'],
            'print_logo_left_mode' => ['nullable', Rule::in(['none', 'default', 'custom'])],
            'print_logo_left_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'print_logo_right_mode' => ['nullable', Rule::in(['none', 'default', 'custom'])],
            'print_logo_right_file' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:2048'],
            'print_kop_mode' => ['nullable', Rule::in(['sync', 'custom'])],
            'print_kop_line1' => ['nullable', 'string', 'max:180'],
            'print_kop_line2' => ['nullable', 'string', 'max:180'],
            'print_kop_line3' => ['nullable', 'string', 'max:255'],
            'print_kop_line4' => ['nullable', 'string', 'max:255'],
            'print_cover_title' => ['nullable', 'string', 'max:120'],
            'print_cover_subtitle' => ['nullable', 'string', 'max:120'],
            'print_cover_regency' => ['nullable', 'string', 'max:100'],
            'print_cover_province' => ['nullable', 'string', 'max:100'],
            'print_biodata_title' => ['nullable', 'string', 'max:120'],
            'print_grades_title' => ['nullable', 'string', 'max:120'],
            'print_recap_title' => ['nullable', 'string', 'max:120'],
            'print_phase' => ['nullable', 'string', 'max:20'],
            'print_sign_intro' => ['nullable', 'string', 'max:80'],
            'print_headmaster_label' => ['nullable', 'string', 'max:80'],
            'print_homeroom_label' => ['nullable', 'string', 'max:80'],
            'print_parent_label' => ['nullable', 'string', 'max:80'],
            'print_id_prefix' => ['nullable', 'string', 'max:20'],
            'print_paper_size' => ['nullable', Rule::in(['f4', 'a4'])],
            'print_show_attachment_watermark' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'report_place.required' => 'Tempat cetak rapor wajib diisi.',
            'top_rank_limit.required' => 'Batas peringkat wajib diisi.',
            'print_logo_left_file.image' => 'Logo kiri harus berupa gambar (PNG, JPG, atau WEBP).',
            'print_logo_left_file.max' => 'Ukuran logo kiri maksimal 2 MB.',
            'print_logo_right_file.image' => 'Logo kanan harus berupa gambar (PNG, JPG, atau WEBP).',
            'print_logo_right_file.max' => 'Ukuran logo kanan maksimal 2 MB.',
        ];
    }
}
