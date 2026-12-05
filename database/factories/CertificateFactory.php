<?php

declare(strict_types=1);

namespace Database\Factories;

use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\Student\Models\Certificate;
use App\Domain\Student\Models\Student;
use App\Support\Enums\CertificateType;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Certificate>
 */
class CertificateFactory extends Factory
{
    protected $model = Certificate::class;

    public function definition(): array
    {
        return [
            'school_id' => School::factory(),
            'student_id' => Student::factory(),
            'academic_year_id' => AcademicYear::factory(),
            'serial_no' => 'CERT-'.date('Y').'-'.fake()->unique()->numerify('#####'),
            'type' => CertificateType::Bonafide,
            'issued_on' => now()->toDateString(),
            'leaving_date' => null,
            'conduct' => 'Excellent',
            'remarks' => null,
            'issued_by' => null,
        ];
    }
}
