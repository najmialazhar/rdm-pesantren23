<?php

namespace App\Modules\AccessControl\Actions;

use App\Models\User;
use App\Modules\Academic\Models\Curriculum;
use App\Modules\Academic\Models\SchoolProfile;
use App\Modules\Academic\Support\EducationLevel;
use App\Modules\AccessControl\Models\Role;
use App\Modules\AccessControl\Support\InitialSetupState;
use App\Shared\Support\PublicUploadHelper;
use Database\Seeders\AccessControlSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class CompleteInitialSetupAction
{
    public function __construct(private readonly RecordActivityAction $activity) {}

    /**
     * Aktifkan instalasi baru: lengkapi peran dasar, profil lembaga white-label, dan akun Super Admin utama.
     *
     * @param  array<string, mixed>  $data
     */
    public function execute(array $data, ?UploadedFile $appLogoFile = null): User
    {
        if (! InitialSetupState::needsSetup()) {
            throw ValidationException::withMessages([
                'name' => 'Aplikasi sudah diaktivasi sebelumnya.',
            ]);
        }

        $logoPath = null;
        if ($appLogoFile !== null) {
            $logoPath = PublicUploadHelper::store('app-logos', $appLogoFile);
            if ($logoPath === null) {
                throw ValidationException::withMessages([
                    'app_logo_file' => 'Gagal menyimpan file logo lembaga. Silakan coba unggah ulang gambar yang valid.',
                ]);
            }
        }

        return DB::transaction(function () use ($data, $logoPath): User {
            if (Role::query()->where('slug', 'superadmin')->doesntExist()) {
                (new AccessControlSeeder)->run();
            }

            Curriculum::ensureDefaultExists();

            $schoolType = EducationLevel::resolveFromSetup($data['school_type'] ?? null, $data['name'] ?? null);
            $defaults = EducationLevel::defaultsFor($schoolType);

            SchoolProfile::query()->create(array_merge(
                SchoolProfile::defaultPrintSettings($schoolType),
                [
                    'name' => $data['name'],
                    'npsn' => $data['npsn'] ?? null,
                    'nsm' => $data['nsm'] ?? null,
                    'address' => $data['address'] ?? null,
                    'app_name' => $data['app_name'] ?? null,
                    'app_logo_path' => $logoPath,
                    'school_type' => $schoolType,
                    'institution_label' => $defaults['institution_label'],
                    'student_label' => $defaults['student_label'],
                    'headmaster_title' => $defaults['headmaster_title'],
                    'setup_completed_at' => now(),
                ],
            ));

            $superadmin = User::query()->create([
                'name' => $data['admin_name'],
                'email' => Str::lower((string) $data['admin_email']),
                'nuptk' => $data['admin_nuptk'] ?? ($data['npsn'] ?? ($data['nsm'] ?? null)),
                'nik' => null,
                'password' => Hash::make((string) $data['admin_password']),
                'encrypted_password' => (string) $data['admin_password'],
                'is_active' => true,
                'is_system_superadmin' => true,
            ]);

            $superadminRole = Role::query()->where('slug', 'superadmin')->firstOrFail();
            $superadmin->roles()->sync([$superadminRole->id]);

            Auth::login($superadmin);

            $this->activity->execute(
                $superadmin,
                $superadmin->name,
                'Super Admin',
                'Menyelesaikan aktivasi setup awal lembaga',
            );

            return $superadmin;
        });
    }
}
