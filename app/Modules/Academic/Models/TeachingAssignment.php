<?php

namespace App\Modules\Academic\Models;

use App\Models\User;
use App\Modules\Grading\Models\FinalGrade;
use App\Modules\Grading\Models\RdmTemplate;
use App\Modules\Grading\Models\SumatifAssessment;
use App\Modules\Grading\Models\TermExamScore;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'academic_period_id',
    'classroom_id',
    'subject_id',
    'teacher_id',
    'weekly_hours',
    'weight_nh',
    'weight_pts',
    'weight_pas',
    'status',
    'submitted_at',
])]
class TeachingAssignment extends Model
{
    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'submitted_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<AcademicPeriod, $this>
     */
    public function period(): BelongsTo
    {
        return $this->belongsTo(AcademicPeriod::class, 'academic_period_id');
    }

    /**
     * @return BelongsTo<Classroom, $this>
     */
    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function teacher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'teacher_id');
    }

    /**
     * @return HasMany<SumatifAssessment, $this>
     */
    public function sumatifAssessments(): HasMany
    {
        return $this->hasMany(SumatifAssessment::class)->orderBy('sort_order')->orderBy('id');
    }

    /**
     * @return HasMany<TermExamScore, $this>
     */
    public function termExamScores(): HasMany
    {
        return $this->hasMany(TermExamScore::class);
    }

    /**
     * @return HasMany<FinalGrade, $this>
     */
    public function finalGrades(): HasMany
    {
        return $this->hasMany(FinalGrade::class);
    }

    /**
     * @return HasMany<RdmTemplate, $this>
     */
    public function rdmTemplates(): HasMany
    {
        return $this->hasMany(RdmTemplate::class);
    }

    /**
     * @return array{nh: int, pts: int, pas: int}
     */
    public function weightPercentages(): array
    {
        $total = $this->weight_nh + $this->weight_pts + $this->weight_pas;
        if ($total <= 0) {
            return ['nh' => 0, 'pts' => 0, 'pas' => 0];
        }

        return [
            'nh' => (int) round(($this->weight_nh / $total) * 100),
            'pts' => (int) round(($this->weight_pts / $total) * 100),
            'pas' => (int) round(($this->weight_pas / $total) * 100),
        ];
    }
}
