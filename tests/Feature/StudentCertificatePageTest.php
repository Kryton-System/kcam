<?php

declare(strict_types=1);

use App\Domain\School\Models\School;
use App\Domain\Student\Models\Certificate;
use App\Domain\Student\Models\Student;
use App\Support\Enums\UserRole;

test('a student certificate page lists only that student\'s certificates', function (): void {
    $school = School::factory()->create();
    $owner = schoolUser(UserRole::Owner, $school);
    $nadia = Student::factory()->for($school)->create(['name' => 'Nadia Karim']);
    $rafi = Student::factory()->for($school)->create(['name' => 'Rafi Hasan']);
    Certificate::factory()->for($school)->for($nadia)->create(['serial_no' => 'CERT-2026-NADIA1']);
    Certificate::factory()->for($school)->for($rafi)->create(['serial_no' => 'CERT-2026-RAFI01']);

    $this->actingAs($owner)->withSession(['locale' => 'en'])
        ->get(route('students.certificates', $nadia))
        ->assertOk()
        ->assertSee('Nadia Karim')
        ->assertSee('CERT-2026-NADIA1')
        ->assertDontSee('CERT-2026-RAFI01');
});

test('owners issue a certificate for the student from that student\'s page', function (): void {
    $school = School::factory()->create();
    $owner = schoolUser(UserRole::Owner, $school);
    $student = Student::factory()->for($school)->create();

    $this->actingAs($owner)->withSession(['locale' => 'en'])
        ->get(route('students.certificates', $student))
        ->assertOk()
        ->assertSee('name="student_id" value="'.$student->id.'"', false);

    $this->actingAs($owner)->post(route('certificates.store'), [
        'student_id' => $student->id,
        'type' => 'bonafide',
        'issued_on' => now()->toDateString(),
        'conduct' => 'Good',
    ])->assertRedirect();

    expect(Certificate::where('student_id', $student->id)->count())->toBe(1);
});

test('a student from another school has no certificate page here', function (): void {
    $owner = schoolUser(UserRole::Owner);
    $stranger = Student::factory()->for(School::factory()->create())->create();

    $this->actingAs($owner)->get(route('students.certificates', $stranger))
        ->assertNotFound();
});

test('teachers can read a student\'s certificates but cannot issue one from the page', function (): void {
    $school = School::factory()->create();
    $teacher = schoolUser(UserRole::Teacher, $school);
    $student = Student::factory()->for($school)->create();
    Certificate::factory()->for($school)->for($student)->create(['serial_no' => 'CERT-2026-TEACH1']);

    $this->actingAs($teacher)->withSession(['locale' => 'en'])
        ->get(route('students.certificates', $student))
        ->assertOk()
        ->assertSee('CERT-2026-TEACH1')
        ->assertDontSee('action="'.route('certificates.store').'"', false);
});

test('the student profile links to the student certificate page', function (): void {
    $school = School::factory()->create();
    $owner = schoolUser(UserRole::Owner, $school);
    $student = Student::factory()->for($school)->create();

    $this->actingAs($owner)->withSession(['locale' => 'en'])
        ->get(route('students.show', $student))
        ->assertOk()
        ->assertSee(route('students.certificates', $student), false);
});
