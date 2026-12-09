<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

#[Fillable(['curriculum_id', 'subject_group_id', 'code', 'name'])]
class Subject extends Model
{
    /**
     * @return BelongsTo<Curriculum, $this>
     */
    public function curriculum(): BelongsTo
    {
        return $this->belongsTo(Curriculum::class);
    }

    /**
     * @return BelongsTo<SubjectGroup, $this>
     */
    public function group(): BelongsTo
    {
        return $this->belongsTo(SubjectGroup::class, 'subject_group_id');
    }

    /**
     * @return HasMany<SubjectGradeLevel, $this>
     */
    public function gradeLevels(): HasMany
    {
        return $this->hasMany(SubjectGradeLevel::class);
    }

    /**
     * @return HasMany<TeachingAssignment, $this>
     */
    public function teachingAssignments(): HasMany
    {
        return $this->hasMany(TeachingAssignment::class);
    }

    /**
     * Koleksi konfigurasi tingkat yang terurut sesuai jenjang lembaga aktif.
     *
     * @return Collection<int, SubjectGradeLevel>
     */
    public function orderedGradeLevels(): Collection
    {
        $levels = $this->relationLoaded('gradeLevels')
            ? $this->gradeLevels
            : $this->gradeLevels()->get();

        return $levels
            ->sortBy(static fn (SubjectGradeLevel $item): int => EducationLevel::gradeRank((string) $item->grade_level))
            ->values();
    }

    /**
     * Daftar label tingkat aktif milik mata pelajaran ini.
     *
     * @return list<string>
     */
    public function gradeLevelLabels(): array
    {
        return $this->orderedGradeLevels()
            ->pluck('grade_level')
            ->values()
            ->all();
    }

    /**
     * Periksa apakah mata pelajaran berlaku pada tingkat kelas tertentu.
     */
    public function supportsGradeLevel(string $gradeLevel): bool
    {
        return $this->orderedGradeLevels()->contains('grade_level', $gradeLevel);
    }

    /**
     * Ambil nilai KKM untuk tingkat kelas tertentu.
     */
    public function kkmForGrade(?string $gradeLevel, int $fallback = 75): int
    {
        $levels = $this->orderedGradeLevels();
        if ($gradeLevel !== null) {
            $matched = $levels->firstWhere('grade_level', $gradeLevel);
            if ($matched !== null) {
                return (int) $matched->kkm;
            }
        }

        $first = $levels->first();

        return $first !== null ? (int) $first->kkm : $fallback;
    }

    /**
     * Ringkasan KKM untuk tampilan daftar mata pelajaran.
     */
    public function formattedKkm(): string
    {
        $levels = $this->orderedGradeLevels();
        if ($levels->isEmpty()) {
            return '75';
        }

        $uniqueKkm = $levels->pluck('kkm')->unique()->values();
        if ($uniqueKkm->count() === 1) {
            return (string) $uniqueKkm->first();
        }

        return $levels
            ->map(static fn (SubjectGradeLevel $item): string => "{$item->grade_level}: {$item->kkm}")
            ->implode(' · ');
    }
}
