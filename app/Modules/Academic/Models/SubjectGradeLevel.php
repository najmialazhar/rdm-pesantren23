<?php

namespace App\Modules\Academic\Models;

use App\Modules\Academic\Support\EducationLevel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['subject_id', 'grade_level', 'kkm'])]
class SubjectGradeLevel extends Model
{
    /**
     * Urutan tingkat bawaan MTs untuk kompatibilitas referensi lama.
     *
     * @var list<string>
     */
    public const GRADE_ORDER = ['VII', 'VIII', 'IX'];

    /**
     * Daftar urutan tingkat kelas sesuai jenjang lembaga aktif.
     *
     * @return list<string>
     */
    public static function currentOrder(): array
    {
        return EducationLevel::currentGrades();
    }

    /**
     * @return BelongsTo<Subject, $this>
     */
    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
