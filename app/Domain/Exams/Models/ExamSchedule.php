<?php

declare(strict_types=1);

namespace App\Domain\Exams\Models;

use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Subject;
use App\Support\Traits\BelongsToSchool;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * One paper of an exam: the date, time and room a class sits a subject.
 */
class ExamSchedule extends Model
{
    use BelongsToSchool;

    protected $fillable = ['school_id', 'exam_id', 'class_id', 'subject_id', 'exam_date', 'starts_at', 'ends_at', 'room'];

    protected function casts(): array
    {
        return ['exam_date' => 'date'];
    }

    public function exam(): BelongsTo
    {
        return $this->belongsTo(Exam::class);
    }

    public function schoolClass(): BelongsTo
    {
        return $this->belongsTo(SchoolClass::class, 'class_id');
    }

    public function subject(): BelongsTo
    {
        return $this->belongsTo(Subject::class);
    }
}
