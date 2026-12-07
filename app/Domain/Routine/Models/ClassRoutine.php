<?php

declare(strict_types=1);

namespace App\Domain\Routine\Models;

use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Section;
use App\Domain\School\Models\Subject;
use App\Domain\Staff\Models\Staff;
use App\Support\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One period of the weekly class routine. Day 0 is Saturday, the first school day in Bangladesh.
 */
class ClassRoutine extends Model
{
    use BelongsToSchool;

    /** School days in order, Saturday to Thursday (Friday is the weekend). */
    public const DAYS = [0, 1, 2, 3, 4, 5];

    protected $fillable = ['school_id', 'academic_year_id', 'class_id', 'section_id', 'day', 'period', 'starts_at', 'ends_at', 'subject_id', 'staff_id', 'room'];

    protected function casts(): array
    {
        return ['day' => 'integer', 'period' => 'integer'];
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class);
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }

    public function teacher(): BelongsTo
    {
        return $this->belongsTo(Staff::class, 'staff_id');
    }
}
