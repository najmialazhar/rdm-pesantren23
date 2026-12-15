<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

#[Fillable([
    'name',
    'nsm',
    'npsn',
    'mudir',
    'mudir_nip',
    'curriculum_head',
    'address',
    'phone',
    'app_name',
    'app_tagline',
    'app_logo_path',
    'login_help_text',
    'school_type',
    'institution_label',
    'student_label',
    'headmaster_title',
    'default_user_password',
    'print_logo_left_mode',
    'print_logo_left_path',
    'print_logo_right_mode',
    'print_logo_right_path',
    'print_kop_mode',
    'print_kop_line1',
    'print_kop_line2',
    'print_kop_line3',
    'print_kop_line4',
    'print_cover_title',
    'print_cover_subtitle',
    'print_cover_regency',
    'print_cover_province',
    'print_biodata_title',
    'print_grades_title',
    'print_recap_title',
    'print_phase',
    'print_sign_intro',
    'print_headmaster_label',
    'print_homeroom_label',
    'print_parent_label',
    'print_id_prefix',
    'print_paper_size',
    'print_show_attachment_watermark',
    'setup_completed_at',
])]
class SchoolProfile extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'print_show_attachment_watermark' => 'boolean',
            'setup_completed_at' => 'datetime',
        ];
    }

    /**
     * Nilai bawaan pengaturan template cetak rapor global.
     *
     * @return array<string, mixed>
     */
    public static function defaultPrintSettings(?string $schoolType = null): array
    {
        $defaults = EducationLevel::defaultsFor($schoolType);

        return [
            'print_logo_left_mode' => 'none',
            'print_logo_left_path' => null,
            'print_logo_right_mode' => 'default',
            'print_logo_right_path' => null,
            'print_kop_mode' => 'sync',
            'print_kop_line1' => $defaults['kop_line1'],
            'print_kop_line2' => null,
            'print_kop_line3' => null,
            'print_kop_line4' => null,
            'print_cover_title' => 'LAPORAN HASIL BELAJAR',
            'print_cover_subtitle' => $defaults['cover_subtitle'],
            'print_cover_regency' => null,
            'print_cover_province' => null,
            'print_biodata_title' => 'IDENTITAS PESERTA DIDIK',
            'print_grades_title' => 'CAPAIAN HASIL BELAJAR',
            'print_recap_title' => 'REKAP HASIL BELAJAR',
            'print_phase' => $defaults['default_phase'],
            'print_sign_intro' => 'Mengetahui',
            'print_headmaster_label' => $defaults['headmaster_title'],
            'print_homeroom_label' => 'Wali Kelas',
            'print_parent_label' => 'Orang Tua/Wali',
            'print_id_prefix' => 'NIP.',
            'print_paper_size' => 'f4',
            'print_show_attachment_watermark' => true,
        ];
    }

    /**
     * Ambil profil lembaga tunggal atau inisialisasi objek default netral tanpa menyimpannya.
     */
    public static function current(): self
    {
        return self::query()->first() ?? new self(array_merge(
            [
                'name' => 'Lembaga Pendidikan',
                'school_type' => 'mts',
                'institution_label' => 'Madrasah',
                'student_label' => 'Santri',
                'headmaster_title' => 'Kepala Madrasah',
            ],
            self::defaultPrintSettings(),
        ));
    }

    public function resolvedAppName(): string
    {
        return self::nullableText($this->app_name) ?? 'Rapor Digital';
    }

    public function resolvedAppTagline(): string
    {
        return self::nullableText($this->app_tagline) ?? 'Sistem Pengolahan Nilai & Rapor Digital';
    }

    public function resolvedAppLogoUrl(): ?string
    {
        return self::publicMediaUrl($this->app_logo_path);
    }

    public function resolvedLoginHelpText(): string
    {
        return self::nullableText($this->login_help_text)
            ?? "Silakan menghubungi Admin / Operator {$this->name} untuk pengaturan ulang kata sandi.";
    }

    public function resolvedInstitutionLabel(): string
    {
        return self::nullableText($this->institution_label)
            ?? EducationLevel::defaultsFor($this->school_type)['institution_label'];
    }

    public function resolvedStudentLabel(): string
    {
        return self::nullableText($this->student_label)
            ?? EducationLevel::defaultsFor($this->school_type)['student_label'];
    }

    public function resolvedHeadmasterTitle(): string
    {
        return self::nullableText($this->headmaster_title)
            ?? EducationLevel::defaultsFor($this->school_type)['headmaster_title'];
    }

    /**
     * Susun baris teks kop surat sesuai mode sinkron profil atau ketik manual.
     *
     * @return array{line1: ?string, line2: string, line3: ?string, line4: ?string}
     */
    public function resolvedKopLines(): array
    {
        $isCustom = ($this->print_kop_mode ?? 'sync') === 'custom';

        $line1 = self::nullableText($this->print_kop_line1);
        $line2 = $isCustom
            ? (self::nullableText($this->print_kop_line2) ?? $this->name)
            : $this->name;
        $line3 = $isCustom
            ? self::nullableText($this->print_kop_line3)
            : self::nullableText($this->address);

        $syncContactParts = array_values(array_filter([
            $this->phone ? 'Telp. '.$this->phone : null,
            $this->nsm ? 'NSM: '.$this->nsm : null,
            $this->npsn ? 'NPSN: '.$this->npsn : null,
        ]));

        $line4 = $isCustom
            ? self::nullableText($this->print_kop_line4)
            : ($syncContactParts !== [] ? implode(' • ', $syncContactParts) : null);

        return [
            'line1' => $line1,
            'line2' => $line2,
            'line3' => $line3,
            'line4' => $line4,
        ];
    }

    /**
     * Ambil URL logo kiri atau kanan yang siap ditampilkan pada dokumen cetak.
     */
    public function resolvedLogoUrl(string $side): ?string
    {
        $mode = $side === 'left'
            ? ($this->print_logo_left_mode ?? 'none')
            : ($this->print_logo_right_mode ?? 'default');

        $customPath = $side === 'left'
            ? $this->print_logo_left_path
            : $this->print_logo_right_path;

        if ($mode === 'default') {
            return $this->resolvedAppLogoUrl();
        }

        if ($mode === 'custom') {
            return self::publicMediaUrl($customPath);
        }

        return null;
    }

    private static function publicMediaUrl(?string $path): ?string
    {
        if (! is_string($path) || $path === '' || ! Storage::disk('public')->exists($path)) {
            return null;
        }

        return route('public.media', ['path' => $path], absolute: false);
    }

    /**
     * Ambil URL logo untuk watermark pada halaman lampiran rapor.
     */
    public function attachmentWatermarkUrl(): ?string
    {
        if (! ($this->print_show_attachment_watermark ?? true)) {
            return null;
        }

        return $this->resolvedLogoUrl('right') ?? $this->resolvedLogoUrl('left');
    }

    public function printSetting(string $key, string $fallback = ''): string
    {
        $value = $this->getAttribute($key);
        if (is_string($value) && trim($value) !== '') {
            return trim($value);
        }

        $default = self::defaultPrintSettings()[$key] ?? $fallback;

        return is_string($default) ? $default : $fallback;
    }

    public function resolvedPaperSize(): string
    {
        $size = strtolower(trim((string) ($this->print_paper_size ?? 'f4')));

        return in_array($size, ['a4', 'f4'], true) ? $size : 'f4';
    }

    /**
     * Tentukan tempat cetak bawaan (kota/kabupaten) dari profil atau alamat lembaga.
     */
    public function resolvedReportPlace(): string
    {
        $address = self::nullableText($this->address);
        $regency = self::nullableText($this->print_cover_regency);

        if ($regency !== null && (mb_stripos($regency, 'bandung') === false || ($address !== null && mb_stripos($address, 'bandung') !== false))) {
            return $regency === mb_strtoupper($regency)
                ? Str::title(mb_strtolower($regency))
                : $regency;
        }

        if ($address !== null) {
            if (preg_match('/\b(Kabupaten|Kab\.?|Kota)\s+([^,;]+)/i', $address, $matches) === 1) {
                return trim($matches[1].' '.trim($matches[2]));
            }

            $parts = array_values(array_filter(array_map('trim', explode(',', $address)), static fn (string $part): bool => $part !== ''));
            if (count($parts) >= 2) {
                $last = $parts[count($parts) - 1];
                if (count($parts) >= 3 && preg_match('/^(Jawa|Sumatera|Kalimantan|Sulawesi|Papua|Bali|Nusa|Maluku|Banten|DKI|DI|\d{5})/i', $last) === 1) {
                    return $parts[count($parts) - 2];
                }

                return $last;
            }

            return $address;
        }

        if ($regency !== null) {
            return $regency === mb_strtoupper($regency)
                ? Str::title(mb_strtolower($regency))
                : $regency;
        }

        return 'Bandung';
    }

    /**
     * Ambil tempat cetak titimangsa rapor, otomatis menimpa bawaan migrasi bila alamat lembaga sudah diisi.
     */
    public function resolvePrintReportPlace(?AcademicPeriod $period = null): string
    {
        $periodPlace = self::nullableText($period?->report_place);
        $address = self::nullableText($this->address);

        if ($periodPlace !== null) {
            $isMigrationDefault = mb_strtolower($periodPlace) === 'kabupaten bandung'
                && $address !== null
                && mb_stripos($address, 'bandung') === false;

            if (! $isMigrationDefault) {
                return $periodPlace;
            }
        }

        return $this->resolvedReportPlace();
    }

    private static function nullableText(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $trimmed = trim($value);

        return $trimmed === '' ? null : $trimmed;
    }
}
