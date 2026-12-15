<?php

namespace App\Modules\Academic\Actions;

use App\Modules\Academic\Models\AcademicPeriod;
use App\Modules\Academic\Models\SchoolProfile;
use App\Shared\Support\PublicUploadHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class UpdatePrintSettingsAction
{
    /**
     * Simpan pengaturan cetak rapor periode aktif dan template global lembaga.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(
        AcademicPeriod $period,
        SchoolProfile $school,
        array $data,
        ?UploadedFile $leftLogoFile = null,
        ?UploadedFile $rightLogoFile = null,
    ): void {
        if ((bool) ($data['reset_defaults'] ?? false)) {
            $this->resetSchoolTemplate($school);

            return;
        }

        $leftResult = $this->resolveLogoUpload(
            mode: (string) ($data['print_logo_left_mode'] ?? ($school->print_logo_left_mode ?? 'none')),
            file: $leftLogoFile,
            currentPath: $school->print_logo_left_path,
            fieldName: 'print_logo_left_file',
            label: 'Logo kiri',
        );

        $rightResult = $this->resolveLogoUpload(
            mode: (string) ($data['print_logo_right_mode'] ?? ($school->print_logo_right_mode ?? 'default')),
            file: $rightLogoFile,
            currentPath: $school->print_logo_right_path,
            fieldName: 'print_logo_right_file',
            label: 'Logo kanan',
        );

        DB::transaction(function () use ($period, $school, $data, $leftResult, $rightResult): void {
            $period->update([
                'report_place' => (string) $data['report_place'],
                'report_date' => $data['report_date'] ?? null,
                'top_rank_limit' => (int) $data['top_rank_limit'],
                'watermark_text' => $data['watermark_text'] ?? null,
                'show_watermark' => (bool) ($data['show_watermark'] ?? false),
            ]);

            $defaults = SchoolProfile::defaultPrintSettings();
            $resolveNullable = static fn (string $key): ?string => array_key_exists($key, $data)
                ? self::nullableTrim($data[$key])
                : ($school->getAttribute($key) ?? ($defaults[$key] ?? null));

            $resolveText = static fn (string $key): string => array_key_exists($key, $data)
                ? self::nonEmptyOrDefault($data[$key], $defaults[$key])
                : self::nonEmptyOrDefault($school->getAttribute($key), $defaults[$key]);

            $attributes = [
                'print_logo_left_mode' => $leftResult['mode'],
                'print_logo_left_path' => $leftResult['path'],
                'print_logo_right_mode' => $rightResult['mode'],
                'print_logo_right_path' => $rightResult['path'],
                'print_kop_mode' => (string) ($data['print_kop_mode'] ?? ($school->print_kop_mode ?? 'sync')),
                'print_kop_line1' => $resolveNullable('print_kop_line1'),
                'print_kop_line2' => $resolveNullable('print_kop_line2'),
                'print_kop_line3' => $resolveNullable('print_kop_line3'),
                'print_kop_line4' => $resolveNullable('print_kop_line4'),
                'print_cover_title' => $resolveText('print_cover_title'),
                'print_cover_subtitle' => $resolveText('print_cover_subtitle'),
                'print_cover_regency' => $resolveNullable('print_cover_regency'),
                'print_cover_province' => $resolveNullable('print_cover_province'),
                'print_biodata_title' => $resolveText('print_biodata_title'),
                'print_grades_title' => $resolveText('print_grades_title'),
                'print_recap_title' => $resolveText('print_recap_title'),
                'print_phase' => $resolveText('print_phase'),
                'print_sign_intro' => $resolveText('print_sign_intro'),
                'print_headmaster_label' => $resolveText('print_headmaster_label'),
                'print_homeroom_label' => $resolveText('print_homeroom_label'),
                'print_parent_label' => $resolveText('print_parent_label'),
                'print_id_prefix' => $resolveText('print_id_prefix'),
                'print_paper_size' => in_array($data['print_paper_size'] ?? ($school->print_paper_size ?? 'f4'), ['f4', 'a4'], true)
                    ? (string) ($data['print_paper_size'] ?? ($school->print_paper_size ?? 'f4'))
                    : 'f4',
                'print_show_attachment_watermark' => array_key_exists('print_show_attachment_watermark', $data)
                    ? (bool) $data['print_show_attachment_watermark']
                    : (bool) ($school->print_show_attachment_watermark ?? true),
            ];

            if (! $school->exists) {
                $school->fill($attributes);
                $school->save();
            } else {
                $school->update($attributes);
            }
        });
    }

    private function resetSchoolTemplate(SchoolProfile $school): void
    {
        PublicUploadHelper::delete($school->print_logo_left_path);
        PublicUploadHelper::delete($school->print_logo_right_path);

        $defaults = SchoolProfile::defaultPrintSettings();
        if (! $school->exists) {
            $school->fill($defaults);
            $school->save();

            return;
        }

        $school->update($defaults);
    }

    /**
     * @return array{mode: string, path: ?string}
     */
    private function resolveLogoUpload(
        string $mode,
        ?UploadedFile $file,
        ?string $currentPath,
        string $fieldName,
        string $label,
    ): array {
        if ($mode !== 'custom') {
            PublicUploadHelper::delete($currentPath);

            return ['mode' => $mode, 'path' => null];
        }

        if ($file !== null) {
            $newPath = PublicUploadHelper::store('print-logos', $file);
            if ($newPath === null) {
                throw ValidationException::withMessages([
                    $fieldName => "Gagal menyimpan file gambar {$label}. Silakan coba unggah ulang gambar yang valid.",
                ]);
            }
            if ($currentPath !== null && $currentPath !== $newPath) {
                PublicUploadHelper::delete($currentPath);
            }

            return ['mode' => 'custom', 'path' => $newPath];
        }

        if (is_string($currentPath) && $currentPath !== '' && Storage::disk('public')->exists($currentPath)) {
            return ['mode' => 'custom', 'path' => $currentPath];
        }

        throw ValidationException::withMessages([
            $fieldName => "Mohon unggah file gambar saat memilih opsi {$label} kustom.",
        ]);
    }

    private static function nullableTrim(mixed $value): ?string
    {
        if (! is_string($value)) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }

    private static function nonEmptyOrDefault(mixed $value, mixed $default): string
    {
        $trimmed = self::nullableTrim($value);

        return $trimmed ?? (is_string($default) ? $default : '');
    }
}
