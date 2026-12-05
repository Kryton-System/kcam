<?php

declare(strict_types=1);

namespace App\Domain\School\Models;

use App\Domain\Student\Models\Student;
use App\Models\User;
use App\Support\Tenancy\CurrentSchool;
use Database\Factories\SchoolFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Storage;

class School extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'name',
        'name_bn',
        'logo',
        'eiin',
        'phone',
        'email',
        'address',
        'address_bn',
        'plan_id',
        'status',
        'settings',
    ];

    protected function casts(): array
    {
        return [
            'settings' => 'array',
        ];
    }

    protected static function booted(): void
    {
        $flush = static fn () => CurrentSchool::flush();

        static::saved($flush);
        static::deleted($flush);
    }

    protected static function newFactory(): SchoolFactory
    {
        return SchoolFactory::new();
    }

    // ---- Relationships ----

    /**
     * The logo as a data URI, so printed documents and headless PDF rendering need no signed-in request.
     */
    public function logoDataUri(): ?string
    {
        if ($this->logo === null || ! Storage::disk('local')->exists($this->logo)) {
            return null;
        }

        $disk = Storage::disk('local');

        return 'data:'.$disk->mimeType($this->logo).';base64,'.base64_encode((string) $disk->get($this->logo));
    }

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function academicYears(): HasMany
    {
        return $this->hasMany(AcademicYear::class);
    }

    public function currentAcademicYear(): ?AcademicYear
    {
        return $this->academicYears()->where('is_current', true)->first();
    }

    public function classes(): HasMany
    {
        return $this->hasMany(SchoolClass::class);
    }

    public function sections(): HasMany
    {
        return $this->hasMany(Section::class);
    }

    public function subjects(): HasMany
    {
        return $this->hasMany(Subject::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
