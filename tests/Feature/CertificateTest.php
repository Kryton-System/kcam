<?php

declare(strict_types=1);

use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Section;
use App\Domain\Student\Models\Certificate;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use App\Support\Enums\CertificateType;
use App\Support\Enums\UserRole;
use App\Support\Tenancy\CurrentSchool;
use Spatie\Activitylog\Models\Activity;

function setupCertificateSchool(): array
{
    $school = School::factory()->create(['name' => 'Rosewood Academy']);
    $year = AcademicYear::factory()->for($school)->create(['is_current' => true, 'name' => '2026']);
    $class = SchoolClass::factory()->for($school)->create(['name' => 'Class 5', 'order' => 5]);
    $section = Section::factory()->for($school)->create(['class_id' => $class->id, 'name' => 'A']);

    $student = Student::factory()->for($school)->create([
        'name' => 'Nadia Karim',
        'student_code' => 'STU-2026-101',
    ]);

    Guardian::factory()->for($school)->for($student)->create([
        'name' => 'Kamrul Karim',
        'is_primary' => true,
    ]);

    Enrollment::factory()->for($school)->create([
        'student_id' => $student->id,
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'roll_no' => 4,
        'status' => 'active',
    ]);

    return compact('school', 'year', 'class', 'section', 'student');
}

it('enforces role authorization on certificate routes', function (): void {
    ['school' => $school, 'student' => $student] = setupCertificateSchool();

    $owner = schoolUser(UserRole::Owner, $school);
    $teacher = schoolUser(UserRole::Teacher, $school);
    $accountant = schoolUser(UserRole::Accountant, $school);
    $parent = schoolUser(UserRole::Parent, $school);

    $this->actingAs($owner)->get(route('certificates.index'))->assertOk();
    $this->actingAs($teacher)->get(route('certificates.index'))->assertOk();
    $this->actingAs($accountant)->get(route('certificates.index'))->assertOk();
    $this->actingAs($parent)->get(route('certificates.index'))->assertForbidden();

    $payload = [
        'student_id' => $student->id,
        'type' => CertificateType::Bonafide->value,
        'issued_on' => '2026-06-15',
        'conduct' => 'Good',
    ];

    $this->actingAs($teacher)->post(route('certificates.store'), $payload)->assertForbidden();
    $this->actingAs($accountant)->post(route('certificates.store'), $payload)->assertForbidden();
    $this->actingAs($parent)->post(route('certificates.store'), $payload)->assertForbidden();
});

it('issues sequentially numbered certificates, logs activity, and renders printable and PDF views', function (): void {
    config()->set('kcam.pdf_driver', 'simple');

    ['school' => $school, 'student' => $student] = setupCertificateSchool();
    $owner = schoolUser(UserRole::Owner, $school);

    $firstResponse = $this->actingAs($owner)->post(route('certificates.store'), [
        'student_id' => $student->id,
        'type' => CertificateType::Bonafide->value,
        'issued_on' => '২০২৬-০৬-১৫',
        'conduct' => 'Excellent',
        'remarks' => 'Regular attendance',
    ]);

    $first = Certificate::firstOrFail();
    $firstResponse->assertRedirect(route('certificates.show', $first));

    expect($first->serial_no)->toBe('CERT-2026-00001')
        ->and($first->type)->toBe(CertificateType::Bonafide)
        ->and($first->issued_on->format('Y-m-d'))->toBe('2026-06-15');

    $this->actingAs($owner)->post(route('certificates.store'), [
        'student_id' => $student->id,
        'type' => CertificateType::Transfer->value,
        'issued_on' => '2026-06-20',
        'leaving_date' => '2026-06-25',
        'conduct' => 'Good',
    ])->assertRedirect();

    $second = Certificate::orderByDesc('id')->firstOrFail();
    expect($second->serial_no)->toBe('CERT-2026-00002');

    $logged = Activity::where('log_name', 'default')
        ->where('description', 'certificate_issued')
        ->where('subject_id', $first->id)
        ->exists();
    expect($logged)->toBeTrue();

    $this->actingAs($owner)->get(route('certificates.show', $first))
        ->assertOk()
        ->assertSee('CERT-2026-00001')
        ->assertSee(route('certificates.document', [$first, 'embed' => 1]), false);

    $this->actingAs($owner)->get(route('certificates.document', $first))
        ->assertOk()
        ->assertSee('CERT-2026-00001')
        ->assertSee('Nadia Karim')
        ->assertSee(__('documents.seal'));

    $pdfResponse = $this->actingAs($owner)->get(route('certificates.pdf', $first));
    $pdfResponse->assertOk();
    expect((string) $pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});

it('requires leaving_date for transfer certificates and blocks cross-tenant access', function (): void {
    ['school' => $schoolA, 'student' => $studentA] = setupCertificateSchool();
    ['school' => $schoolB, 'student' => $studentB] = setupCertificateSchool();

    $ownerA = schoolUser(UserRole::Owner, $schoolA);
    $ownerB = schoolUser(UserRole::Owner, $schoolB);

    $this->actingAs($ownerA)->post(route('certificates.store'), [
        'student_id' => $studentA->id,
        'type' => CertificateType::Transfer->value,
        'issued_on' => '2026-06-20',
    ])->assertSessionHasErrors('leaving_date');

    // Foreign student_id fails school validation
    $this->actingAs($ownerA)->post(route('certificates.store'), [
        'student_id' => $studentB->id,
        'type' => CertificateType::Merit->value,
        'issued_on' => '2026-06-20',
    ])->assertSessionHasErrors('student_id');

    $this->actingAs($ownerB)->post(route('certificates.store'), [
        'student_id' => $studentB->id,
        'type' => CertificateType::Merit->value,
        'issued_on' => '2026-06-20',
    ])->assertRedirect();

    CurrentSchool::flush();
    $certB = Certificate::withoutGlobalScopes()->where('school_id', $schoolB->id)->firstOrFail();

    $this->actingAs($ownerA)->get(route('certificates.show', $certB))->assertNotFound();
    $this->actingAs($ownerA)->get(route('certificates.pdf', $certB))->assertNotFound();
});

it('exports valid certificate PDF using auto driver when browser is available', function (): void {
    ['school' => $school, 'student' => $student] = setupCertificateSchool();
    $owner = schoolUser(UserRole::Owner, $school);

    $this->actingAs($owner)->post(route('certificates.store'), [
        'student_id' => $student->id,
        'type' => CertificateType::Testimonial->value,
        'issued_on' => '2026-07-01',
    ])->assertRedirect();

    $certificate = Certificate::firstOrFail();
    $pdfResponse = $this->actingAs($owner)->get(route('certificates.pdf', $certificate));
    $pdfResponse->assertOk();
    expect((string) $pdfResponse->headers->get('content-type'))->toContain('application/pdf');
    expect($pdfResponse->getContent())->toStartWith('%PDF-');
});

it('serves a print-ready certificate page when no PDF browser is available', function (): void {
    config()->set('kcam.pdf_driver', 'print');

    ['school' => $school, 'student' => $student] = setupCertificateSchool();
    $owner = schoolUser(UserRole::Owner, $school);

    $this->actingAs($owner)->post(route('certificates.store'), [
        'student_id' => $student->id,
        'type' => CertificateType::Testimonial->value,
        'issued_on' => '2026-06-15',
    ])->assertRedirect();

    $response = $this->actingAs($owner)->get(route('certificates.pdf', Certificate::firstOrFail()));

    $response->assertOk()->assertSee('Rosewood Academy')->assertSee('Nadia Karim')->assertSee('window.print()', false);
    expect((string) $response->headers->get('content-type'))->toContain('text/html');
});
