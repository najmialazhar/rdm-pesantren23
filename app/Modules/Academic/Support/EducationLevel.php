<?php

namespace App\Modules\Academic\Support;

use App\Modules\Academic\Models\Classroom;
use App\Modules\Academic\Models\SchoolProfile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog tunggal jenjang lembaga dan pemetaan tingkat kelas beserta aturan transisinya.
 */
class EducationLevel
{
    public const DEFAULT_TYPE = 'mts';

    /**
     * @var list<string>
     */
    private const GLOBAL_GRADE_SEQUENCE = [
        'I', 'II', 'III', 'IV', 'V', 'VI',
        'VII', 'VIII', 'IX',
        'X', 'XI', 'XII',
    ];

    /**
     * @var array<string, array{
     *     label: string,
     *     short_label: string,
     *     category: 'madrasah'|'sekolah',
     *     grades: list<string>,
     *     institution_label: string,
     *     student_label: string,
     *     headmaster_title: string,
     *     kop_line1: string,
     *     cover_subtitle: string,
     *     default_phase: string
     * }>
     */
    private const CATALOG = [
        'mi' => [
            'label' => 'MI (Kelas I–VI)',
            'short_label' => 'MI',
            'category' => 'madrasah',
            'grades' => ['I', 'II', 'III', 'IV', 'V', 'VI'],
            'institution_label' => 'Madrasah',
            'student_label' => 'Santri',
            'headmaster_title' => 'Kepala Madrasah',
            'kop_line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
            'cover_subtitle' => 'MADRASAH IBTIDAIYAH (MI)',
            'default_phase' => 'C',
        ],
        'sd' => [
            'label' => 'SD (Kelas I–VI)',
            'short_label' => 'SD',
            'category' => 'sekolah',
            'grades' => ['I', 'II', 'III', 'IV', 'V', 'VI'],
            'institution_label' => 'Sekolah',
            'student_label' => 'Siswa',
            'headmaster_title' => 'Kepala Sekolah',
            'kop_line1' => 'YAYASAN / DINAS PENDIDIKAN',
            'cover_subtitle' => 'SEKOLAH DASAR (SD)',
            'default_phase' => 'C',
        ],
        'mts' => [
            'label' => 'MTs (Kelas VII–IX)',
            'short_label' => 'MTs',
            'category' => 'madrasah',
            'grades' => ['VII', 'VIII', 'IX'],
            'institution_label' => 'Madrasah',
            'student_label' => 'Santri',
            'headmaster_title' => 'Kepala Madrasah',
            'kop_line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
            'cover_subtitle' => 'MADRASAH TSANAWIYAH (MTs)',
            'default_phase' => 'D',
        ],
        'smp' => [
            'label' => 'SMP (Kelas VII–IX)',
            'short_label' => 'SMP',
            'category' => 'sekolah',
            'grades' => ['VII', 'VIII', 'IX'],
            'institution_label' => 'Sekolah',
            'student_label' => 'Siswa',
            'headmaster_title' => 'Kepala Sekolah',
            'kop_line1' => 'YAYASAN / DINAS PENDIDIKAN',
            'cover_subtitle' => 'SEKOLAH MENENGAH PERTAMA (SMP)',
            'default_phase' => 'D',
        ],
        'ma' => [
            'label' => 'MA (Kelas X–XII)',
            'short_label' => 'MA',
            'category' => 'madrasah',
            'grades' => ['X', 'XI', 'XII'],
            'institution_label' => 'Madrasah',
            'student_label' => 'Santri',
            'headmaster_title' => 'Kepala Madrasah',
            'kop_line1' => 'KEMENTERIAN AGAMA REPUBLIK INDONESIA',
            'cover_subtitle' => 'MADRASAH ALIYAH (MA)',
            'default_phase' => 'F',
        ],
        'sma' => [
            'label' => 'SMA (Kelas X–XII)',
            'short_label' => 'SMA',
            'category' => 'sekolah',
            'grades' => ['X', 'XI', 'XII'],
            'institution_label' => 'Sekolah',
            'student_label' => 'Siswa',
            'headmaster_title' => 'Kepala Sekolah',
            'kop_line1' => 'YAYASAN / DINAS PENDIDIKAN',
            'cover_subtitle' => 'SEKOLAH MENENGAH ATAS (SMA)',
            'default_phase' => 'F',
        ],
        'smk' => [
            'label' => 'SMK (Kelas X–XII)',
            'short_label' => 'SMK',
            'category' => 'sekolah',
            'grades' => ['X', 'XI', 'XII'],
            'institution_label' => 'Sekolah',
            'student_label' => 'Siswa',
            'headmaster_title' => 'Kepala Sekolah',
            'kop_line1' => 'YAYASAN / DINAS PENDIDIKAN',
            'cover_subtitle' => 'SEKOLAH MENENGAH KEJURUAN (SMK)',
            'default_phase' => 'F',
        ],
    ];

    /**
     * @return list<string>
     */
    public static function slugs(): array
    {
        return array_keys(self::CATALOG);
    }

    /**
     * Daftar opsi dropdown jenjang lembaga ringkas (3 kelompok tingkat) untuk UI.
     *
     * @return array<string, string>
     */
    public static function options(?string $currentSchoolType = null): array
    {
        $current = $currentSchoolType !== null ? self::normalizeSlug($currentSchoolType) : null;

        $sdKey = in_array($current, ['mi', 'sd'], true) ? $current : 'sd';
        $smpKey = in_array($current, ['mts', 'smp'], true) ? $current : 'mts';
        $smaKey = in_array($current, ['ma', 'sma', 'smk'], true) ? $current : 'sma';

        return [
            $sdKey => 'SD / MI (Kelas I–VI)',
            $smpKey => 'SMP / MTs (Kelas VII–IX)',
            $smaKey => 'SMA / MA / SMK (Kelas X–XII)',
        ];
    }

    /**
     * Tentukan slug spesifik (mis. mi vs sd, smp vs mts, ma vs smk) dari pilihan jenjang dan nama lembaga saat setup awal.
     */
    public static function resolveFromSetup(?string $selectedType, ?string $schoolName = null): string
    {
        $base = self::normalizeSlug($selectedType);
        $name = trim((string) $schoolName);
        if ($name === '') {
            return $base;
        }

        if (in_array($base, ['mi', 'sd'], true)) {
            if (preg_match('/\b(MI|Madrasah\s+Ibtidaiyah)\b/i', $name) === 1) {
                return 'mi';
            }
            if (preg_match('/\b(SD|SDN|SDIT|SDS|Sekolah\s+Dasar)\b/i', $name) === 1) {
                return 'sd';
            }

            return $base;
        }

        if (in_array($base, ['mts', 'smp'], true)) {
            if (preg_match('/\b(SMP|SMPN|SMPIT|SMPS|Sekolah\s+Menengah\s+Pertama)\b/i', $name) === 1) {
                return 'smp';
            }
            if (preg_match('/\b(MTs|Madrasah\s+Tsanawiyah|Pesantren|Pondok)\b/i', $name) === 1) {
                return 'mts';
            }

            return $base;
        }

        if (preg_match('/\b(SMK|SMKN|SMKS|Sekolah\s+Menengah\s+Kejuruan)\b/i', $name) === 1) {
            return 'smk';
        }
        if (preg_match('/\b(MA|MAN|MAS|Madrasah\s+Aliyah)\b/i', $name) === 1) {
            return 'ma';
        }
        if (preg_match('/\b(SMA|SMAN|SMAS|SMAIT|Sekolah\s+Menengah\s+Atas)\b/i', $name) === 1) {
            return 'sma';
        }

        return $base;
    }

    public static function normalizeSlug(?string $schoolType): string
    {
        $normalized = is_string($schoolType) ? strtolower(trim($schoolType)) : '';

        return isset(self::CATALOG[$normalized]) ? $normalized : self::DEFAULT_TYPE;
    }

    public static function currentSlug(): string
    {
        try {
            if (! Schema::hasTable('school_profiles')) {
                return self::DEFAULT_TYPE;
            }

            return self::normalizeSlug(SchoolProfile::query()->value('school_type'));
        } catch (\Throwable) {
            return self::DEFAULT_TYPE;
        }
    }

    /**
     * @return array{
     *     label: string,
     *     short_label: string,
     *     category: 'madrasah'|'sekolah',
     *     grades: list<string>,
     *     institution_label: string,
     *     student_label: string,
     *     headmaster_title: string,
     *     kop_line1: string,
     *     cover_subtitle: string,
     *     default_phase: string
     * }
     */
    public static function defaultsFor(?string $schoolType = null): array
    {
        return self::CATALOG[self::normalizeSlug($schoolType)];
    }

    /**
     * @return list<string>
     */
    public static function gradesFor(?string $schoolType = null): array
    {
        return self::defaultsFor($schoolType)['grades'];
    }

    /**
     * @return list<string>
     */
    public static function currentGrades(): array
    {
        return self::gradesFor(self::currentSlug());
    }

    public static function entryGrade(?string $schoolType = null): string
    {
        $grades = self::gradesFor($schoolType ?? self::currentSlug());

        return $grades[0];
    }

    public static function graduationGrade(?string $schoolType = null): string
    {
        $grades = self::gradesFor($schoolType ?? self::currentSlug());

        return $grades[count($grades) - 1];
    }

    public static function nextGrade(string $grade, ?string $schoolType = null): ?string
    {
        $grades = self::gradesFor($schoolType ?? self::currentSlug());
        $index = array_search($grade, $grades, true);

        if ($index === false || ! isset($grades[$index + 1])) {
            return null;
        }

        return $grades[$index + 1];
    }

    public static function previousGrade(string $grade, ?string $schoolType = null): ?string
    {
        $grades = self::gradesFor($schoolType ?? self::currentSlug());
        $index = array_search($grade, $grades, true);

        if ($index === false || $index === 0) {
            return null;
        }

        return $grades[$index - 1];
    }

    public static function gradeRank(string $grade, ?string $schoolType = null): int
    {
        $grades = self::gradesFor($schoolType ?? self::currentSlug());
        $index = array_search($grade, $grades, true);
        if ($index !== false) {
            return (int) $index;
        }

        $globalIndex = array_search($grade, self::GLOBAL_GRADE_SEQUENCE, true);

        return $globalIndex !== false ? 100 + (int) $globalIndex : 999;
    }

    /**
     * Urutkan koleksi rombel menurut urutan tingkat asli (bukan alfabet) lalu nama rombel.
     *
     * @template TKey of array-key
     *
     * @param  Collection<TKey, Classroom>  $classrooms
     * @return Collection<int, Classroom>
     */
    public static function sortClassrooms(Collection $classrooms, ?string $schoolType = null): Collection
    {
        $resolvedType = $schoolType ?? self::currentSlug();

        return $classrooms
            ->sort(static function (Classroom $left, Classroom $right) use ($resolvedType): int {
                $rankCompare = self::gradeRank((string) $left->grade_level, $resolvedType)
                    <=> self::gradeRank((string) $right->grade_level, $resolvedType);

                if ($rankCompare !== 0) {
                    return $rankCompare;
                }

                return strnatcasecmp((string) $left->name, (string) $right->name);
            })
            ->values();
    }

    public static function gradesLabel(?string $schoolType = null, string $separator = ', '): string
    {
        return implode($separator, self::gradesFor($schoolType ?? self::currentSlug()));
    }
}
