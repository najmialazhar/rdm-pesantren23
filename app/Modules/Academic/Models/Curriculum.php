<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['code', 'name', 'is_default'])]
class Curriculum extends Model
{
    protected $table = 'curriculums';

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_default' => 'boolean',
        ];
    }

    public static function defaultCurriculum(): ?self
    {
        return self::query()->where('is_default', true)->first()
            ?? self::query()->orderBy('id')->first();
    }

    public static function ensureDefaultExists(): self
    {
        return self::defaultCurriculum() ?? self::query()->create([
            'code' => 'KURMED',
            'name' => 'Kurikulum Merdeka',
            'is_default' => true,
        ]);
    }

    /**
     * Tentukan kurikulum bawaan untuk rombel pada tahun ajaran baru mengikuti angkatan sebelumnya.
     *
     * @param  Collection<int, Classroom>  $sourceClassrooms
     */
    public static function resolveCohortDefaultId(Classroom $classroom, Collection $sourceClassrooms, int $defaultCurriculumId): int
    {
        if ($classroom->grade_level === EducationLevel::entryGrade()) {
            return $defaultCurriculumId;
        }

        $previousGrade = EducationLevel::previousGrade((string) $classroom->grade_level);

        if ($previousGrade === null) {
            return (int) ($classroom->curriculum_id ?: $defaultCurriculumId);
        }

        $prefix = $classroom->grade_level.' ';
        $suffix = str_starts_with($classroom->name, $prefix)
            ? trim(substr($classroom->name, strlen($prefix)))
            : trim($classroom->name);

        $feederClassroom = $sourceClassrooms->first(
            static fn (Classroom $candidate): bool => $candidate->grade_level === $previousGrade
                && trim($candidate->name) === "{$previousGrade} {$suffix}",
        ) ?? $sourceClassrooms->first(
            static fn (Classroom $candidate): bool => $candidate->grade_level === $previousGrade,
        );

        if ($feederClassroom !== null && $feederClassroom->curriculum_id !== null) {
            return (int) $feederClassroom->curriculum_id;
        }

        return (int) ($classroom->curriculum_id ?: $defaultCurriculumId);
    }

    /**
     * @return HasMany<SubjectGroup, $this>
     */
    public function groups(): HasMany
    {
        return $this->hasMany(SubjectGroup::class);
    }

    /**
     * @return HasMany<Subject, $this>
     */
    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    /**
     * @return HasMany<Classroom, $this>
     */
    public function classrooms(): HasMany
    {
        return $this->hasMany(Classroom::class);
    }
}
