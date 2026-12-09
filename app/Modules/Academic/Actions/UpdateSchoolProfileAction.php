<?php

namespace App\Modules\Academic\Actions;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Models\SubjectGradeLevel;
use App\Modules\Academic\Support\EducationLevel;
use App\Shared\Support\PublicUploadHelper;
use Illuminate\Http\UploadedFile;
use Illuminate\Validation\ValidationException;

class UpdateSchoolProfileAction
{
    /**
     * Simpan atau perbarui profil dan branding white-label lembaga.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?UploadedFile $appLogoFile = null): SchoolProfile
    {
        $profile = SchoolProfile::query()->first();
        $currentSchoolType = EducationLevel::normalizeSlug($profile?->school_type);
        $targetSchoolType = EducationLevel::normalizeSlug($data['school_type'] ?? $currentSchoolType);
        $targetDefaults = EducationLevel::defaultsFor($targetSchoolType);

        if ($profile !== null && $targetSchoolType !== $currentSchoolType) {
            $this->ensureGradeLevelsCompatible($targetSchoolType);
        }

        $levelChanged = $profile !== null && $targetSchoolType !== $currentSchoolType;

        $attributes = [
            'name' => $data['name'],
            'nsm' => self::nullableTrim($data['nsm'] ?? null),
            'npsn' => self::nullableTrim($data['npsn'] ?? null),
            'mudir' => self::nullableTrim($data['mudir'] ?? null),
            'mudir_nip' => self::nullableTrim($data['mudir_nip'] ?? null),
            'curriculum_head' => self::nullableTrim($data['curriculum_head'] ?? null),
            'address' => self::nullableTrim($data['address'] ?? null),
            'phone' => self::nullableTrim($data['phone'] ?? null),
            'app_name' => self::nullableTrim($data['app_name'] ?? null),
            'app_tagline' => self::nullableTrim($data['app_tagline'] ?? null),
            'login_help_text' => self::nullableTrim($data['login_help_text'] ?? null),
            'school_type' => $targetSchoolType,
            'institution_label' => self::nullableTrim($data['institution_label'] ?? null)
                ?? ($levelChanged ? $targetDefaults['institution_label'] : ($profile?->institution_label ?? $targetDefaults['institution_label'])),
            'student_label' => self::nullableTrim($data['student_label'] ?? null)
                ?? ($levelChanged ? $targetDefaults['student_label'] : ($profile?->student_label ?? $targetDefaults['student_label'])),
            'headmaster_title' => self::nullableTrim($data['headmaster_title'] ?? null)
                ?? ($levelChanged ? $targetDefaults['headmaster_title'] : ($profile?->headmaster_title ?? $targetDefaults['headmaster_title'])),
            'default_user_password' => self::nullableTrim($data['default_user_password'] ?? null),
        ];

        $currentLogoPath = $profile?->app_logo_path;
        if ((bool) ($data['remove_app_logo'] ?? false)) {
            PublicUploadHelper::delete($currentLogoPath);
            $attributes['app_logo_path'] = null;
        } elseif ($appLogoFile !== null) {
            $newLogoPath = PublicUploadHelper::store('app-logos', $appLogoFile);
            if ($newLogoPath === null) {
                throw ValidationException::withMessages([
                    'app_logo_file' => 'Gagal menyimpan file logo lembaga. Silakan coba unggah ulang gambar yang valid.',
                ]);
            }
            if ($currentLogoPath !== null && $currentLogoPath !== $newLogoPath) {
                PublicUploadHelper::delete($currentLogoPath);
            }
            $attributes['app_logo_path'] = $newLogoPath;
        }

        if ($profile === null) {
            $attributes['setup_completed_at'] = now();

            return SchoolProfile::query()->create(array_merge(
                SchoolProfile::defaultPrintSettings($attributes['school_type']),
                $attributes,
            ));
        }

        if ($profile->setup_completed_at === null) {
            $attributes['setup_completed_at'] = now();
        }

        $profile->update($attributes);

        return $profile;
    }

    private function ensureGradeLevelsCompatible(string $targetSchoolType): void
    {
        $allowedGrades = EducationLevel::gradesFor($targetSchoolType);

        $existingClassroomGrades = Classroom::query()->distinct()->pluck('grade_level')->all();
        $existingSubjectGrades = SubjectGradeLevel::query()->distinct()->pluck('grade_level')->all();
        $existingGrades = array_values(array_unique(array_merge($existingClassroomGrades, $existingSubjectGrades)));

        $incompatible = array_values(array_diff($existingGrades, $allowedGrades));
        if ($incompatible !== []) {
            $gradesList = implode(', ', $incompatible);
            $targetLabel = EducationLevel::defaultsFor($targetSchoolType)['short_label'];
            $targetGrades = EducationLevel::gradesLabel($targetSchoolType);

            throw ValidationException::withMessages([
                'school_type' => "Jenjang tidak dapat diubah ke {$targetLabel} ({$targetGrades}) karena sudah terdapat data rombel atau mata pelajaran tingkat {$gradesList}.",
            ]);
        }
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
