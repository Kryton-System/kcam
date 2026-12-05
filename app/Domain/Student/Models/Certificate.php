<?php

declare(strict_types=1);

namespace App\Domain\Student\Models;

use App\Domain\School\Models\AcademicYear;
use App\Models\User;
use App\Support\Enums\CertificateType;
use App\Support\Traits\BelongsToSchool;
use Database\Factories\CertificateFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Certificate extends Model
{
    use BelongsToSchool;
    use HasFactory;

    protected $fillable = [
        'school_id',
        'student_id',
        'academic_year_id',
        'serial_no',
        'type',
        'issued_on',
        'leaving_date',
        'conduct',
        'remarks',
        'issued_by',
    ];

    protected function casts(): array
    {
        return [
            'type' => CertificateType::class,
            'issued_on' => 'date',
            'leaving_date' => 'date',
        ];
    }

    protected static function newFactory(): CertificateFactory
    {
        return CertificateFactory::new();
    }

    public function student(): BelongsTo
    {
        return $this->belongsTo(Student::class);
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
    }

    public function issuer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'issued_by');
    }
}
