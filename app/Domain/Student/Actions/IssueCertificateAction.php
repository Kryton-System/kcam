<?php

declare(strict_types=1);

namespace App\Domain\Student\Actions;

use App\Domain\Student\Models\Certificate;
use App\Domain\Student\Models\Student;
use App\Models\User;
use App\Support\Enums\CertificateType;
use App\Support\Tenancy\CurrentSchool;
use Illuminate\Support\Facades\DB;

class IssueCertificateAction
{
    /**
     * Issue an official, gapless-numbered certificate for a student.
     *
     * @param  array{type: CertificateType, issued_on: string, leaving_date?: ?string, conduct?: ?string, remarks?: ?string}  $data
     */
    public function execute(Student $student, array $data, ?User $issuer = null): Certificate
    {
        return CurrentSchool::runAs(
            (int) $student->school_id,
            fn (): Certificate => $this->issue($student, $data, $issuer),
        );
    }

    /**
     * @param  array{type: CertificateType, issued_on: string, leaving_date?: ?string, conduct?: ?string, remarks?: ?string}  $data
     */
    private function issue(Student $student, array $data, ?User $issuer): Certificate
    {
        return DB::transaction(function () use ($student, $data, $issuer): Certificate {
            $schoolId = (int) $student->school_id;
            $serialNo = $this->nextSerial($schoolId, $data['issued_on']);
            $academicYearId = $student->currentEnrollment?->academic_year_id
                ?? $student->school?->currentAcademicYear()?->id;

            $certificate = Certificate::create([
                'school_id' => $schoolId,
                'student_id' => $student->id,
                'academic_year_id' => $academicYearId,
                'serial_no' => $serialNo,
                'type' => $data['type'],
                'issued_on' => $data['issued_on'],
                'leaving_date' => $data['leaving_date'] ?? null,
                'conduct' => $data['conduct'] ?? null,
                'remarks' => $data['remarks'] ?? null,
                'issued_by' => $issuer?->id ?? auth()->id(),
            ]);

            activity()
                ->performedOn($certificate)
                ->causedBy($issuer ?? auth()->user())
                ->withProperties([
                    'student_id' => $student->id,
                    'type' => $data['type']->value,
                    'serial_no' => $serialNo,
                ])
                ->log('certificate_issued');

            return $certificate->fresh(['student', 'academicYear', 'issuer']);
        });
    }

    private function nextSerial(int $schoolId, string $issuedOn): string
    {
        $year = (int) substr($issuedOn, 0, 4);
        $sequence = fn () => DB::table('certificate_sequences')
            ->where('school_id', $schoolId)
            ->where('year', $year);

        DB::table('certificate_sequences')->insertOrIgnore([
            'school_id' => $schoolId,
            'year' => $year,
            'next_no' => 1,
        ]);

        $number = (int) $sequence()->lockForUpdate()->value('next_no');
        $sequence()->update(['next_no' => $number + 1]);

        return sprintf('CERT-%d-%05d', $year, $number);
    }
}
