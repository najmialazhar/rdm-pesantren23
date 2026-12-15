<?php

namespace App\Modules\Grading\Models;

use App\Models\User;
use App\Modules\Academic\Models\TeachingAssignment;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'teaching_assignment_id',
    'type',
    'file_path',
    'original_filename',
    'uploaded_by',
])]
class RdmTemplate extends Model
{
    public const TYPE_SUMATIF = 'sumatif';

    public const TYPE_SAS = 'sas';

    /**
     * @return BelongsTo<TeachingAssignment, $this>
     */
    public function teachingAssignment(): BelongsTo
    {
        return $this->belongsTo(TeachingAssignment::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
