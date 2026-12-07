<?php

declare(strict_types=1);

use App\Domain\Exams\Actions\CalculateExamResultsAction;
use App\Domain\Exams\Models\Exam;
use App\Domain\Exams\Models\Mark;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Section;
use App\Domain\School\Models\Subject;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use App\Models\User;
use App\Support\Enums\UserRole;
use App\Support\Tenancy\CurrentSchool;

function setupExamEnvironment(): array
{
    $school = School::factory()->create(['name' => 'Beacon Model School']);
    $year = AcademicYear::factory()->for($school)->create(['is_current' => true, 'name' => '2026']);
    $class = SchoolClass::factory()->for($school)->create(['name' => 'Class 4', 'order' => 4]);
    $section = Section::factory()->for($school)->create(['class_id' => $class->id, 'name' => 'Rose']);

    $bangla = Subject::factory()->for($school)->create([
        'class_id' => $class->id,
        'name' => 'Bangla',
        'full_marks' => 100,
        'pass_marks' => 33,
        'is_optional' => false,
    ]);
    $math = Subject::factory()->for($school)->create([
        'class_id' => $class->id,
        'name' => 'Mathematics',
        'full_marks' => 100,
        'pass_marks' => 40,
        'is_optional' => false,
    ]);

    $s1 = Student::factory()->for($school)->create(['name' => 'Tariq Hasan', 'student_code' => 'STU-101']);
    $s2 = Student::factory()->for($school)->create(['name' => 'Farhana Yasmin', 'student_code' => 'STU-102']);
    $s3 = Student::factory()->for($school)->create(['name' => 'Rafiq Mia', 'student_code' => 'STU-103']);

    Guardian::factory()->for($school)->for($s1)->create([
        'name' => 'Hasan Mahmud',
        'mobile' => '01711111111',
        'is_primary' => true,
    ]);

    $e1 = Enrollment::factory()->for($school)->create([
        'student_id' => $s1->id,
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'roll_no' => 1,
        'status' => 'active',
    ]);
    $e2 = Enrollment::factory()->for($school)->create([
        'student_id' => $s2->id,
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'roll_no' => 2,
        'status' => 'active',
    ]);
    $e3 = Enrollment::factory()->for($school)->create([
        'student_id' => $s3->id,
        'academic_year_id' => $year->id,
        'class_id' => $class->id,
        'section_id' => $section->id,
        'roll_no' => 3,
        'status' => 'active',
    ]);

    return compact('school', 'year', 'class', 'section', 'bangla', 'math', 's1', 's2', 's3', 'e1', 'e2', 'e3');
}

it('manages exam creation, updating, role restrictions, and marks locking on publish', function (): void {
    $env = setupExamEnvironment();
    $school = $env['school'];

    $owner = schoolUser(UserRole::Owner, $school);
    $teacher = schoolUser(UserRole::Teacher, $school);
    $accountant = schoolUser(UserRole::Accountant, $school);
    $parent = schoolUser(UserRole::Parent, $school);

    // Accountant and Parent cannot access exams or transcripts
    $this->actingAs($accountant)->get(route('exams.index'))->assertForbidden();
    $this->actingAs($parent)->get(route('exams.index'))->assertForbidden();
    $this->actingAs($accountant)->get(route('students.transcript.show', $env['s1']))->assertForbidden();
    $this->actingAs($parent)->get(route('students.transcript.show', $env['s1']))->assertForbidden();

    // Teacher cannot create exams
    $this->actingAs($teacher)->post(route('exams.store'), [
        'name' => 'Mid Term',
        'starts_on' => '2026-05-01',
        'ends_on' => '2026-05-10',
    ])->assertForbidden();

    // Owner creates and updates exam
    $this->actingAs($owner)->post(route('exams.store'), [
        'name' => 'First Term Exam',
        'name_bn' => 'প্রথম সাময়িক পরীক্ষা',
        'starts_on' => '2026-05-01',
        'ends_on' => '2026-05-10',
    ])->assertRedirect();

    $exam = Exam::firstOrFail();

    $this->actingAs($teacher)->put(route('exams.update', $exam), [
        'name' => 'Changed',
        'starts_on' => '2026-05-01',
        'ends_on' => '2026-05-12',
    ])->assertForbidden();

    $this->actingAs($owner)->put(route('exams.update', $exam), [
        'name' => 'First Term Exam 2026',
        'starts_on' => '2026-05-01',
        'ends_on' => '2026-05-12',
    ])->assertRedirect(route('exams.show', $exam));

    expect($exam->fresh()->name)->toBe('First Term Exam 2026');

    // Teacher enters marks while unpublished
    $this->actingAs($teacher)->put(route('exams.marks.update', $exam), [
        'subject_id' => $env['bangla']->id,
        'marks' => [$env['e1']->id => 85, $env['e2']->id => 92, $env['e3']->id => 70],
    ])->assertRedirect();

    // Teacher cannot publish
    $this->actingAs($teacher)->post(route('exams.publish', $exam))->assertForbidden();

    // Owner publishes -> marks update is locked (403)
    $this->actingAs($owner)->post(route('exams.publish', $exam))
        ->assertRedirect(route('exams.show', $exam));
    expect($exam->fresh()->published_at)->not->toBeNull();

    $this->actingAs($teacher)->put(route('exams.marks.update', $exam), [
        'subject_id' => $env['bangla']->id,
        'marks' => [$env['e1']->id => 50],
    ])->assertForbidden();

    // Owner unpublishes -> marks update unlocked
    $this->actingAs($owner)->post(route('exams.unpublish', $exam))
        ->assertRedirect(route('exams.show', $exam));
    expect($exam->fresh()->published_at)->toBeNull();

    $this->actingAs($teacher)->put(route('exams.marks.update', $exam), [
        'subject_id' => $env['math']->id,
        'marks' => [$env['e1']->id => 82, $env['e2']->id => 95, $env['e3']->id => 35],
    ])->assertRedirect();
});

it('calculates tabulation ranks accurately and exports class results PDF and student transcripts', function (): void {
    config()->set('kcam.pdf_driver', 'simple');

    $env = setupExamEnvironment();
    $school = $env['school'];
    $owner = schoolUser(UserRole::Owner, $school);

    $midTerm = Exam::factory()->for($school)->create([
        'academic_year_id' => $env['year']->id,
        'name' => 'Mid Term',
        'starts_on' => '2026-04-01',
        'ends_on' => '2026-04-05',
        'published_at' => now(),
    ]);

    $finalExam = Exam::factory()->for($school)->create([
        'academic_year_id' => $env['year']->id,
        'name' => 'Annual Exam',
        'starts_on' => '2026-11-01',
        'ends_on' => '2026-11-10',
        'published_at' => null,
    ]);

    // Mid Term marks: e2 ranks #1 (187), e1 ranks #2 (167), e3 fails math (< 40 pass_marks) -> grade F, no merit rank
    Mark::create(['school_id' => $school->id, 'exam_id' => $midTerm->id, 'enrollment_id' => $env['e1']->id, 'subject_id' => $env['bangla']->id, 'marks' => 85, 'grade' => 'A+', 'gp' => 5.0]);
    Mark::create(['school_id' => $school->id, 'exam_id' => $midTerm->id, 'enrollment_id' => $env['e1']->id, 'subject_id' => $env['math']->id, 'marks' => 82, 'grade' => 'A+', 'gp' => 5.0]);

    Mark::create(['school_id' => $school->id, 'exam_id' => $midTerm->id, 'enrollment_id' => $env['e2']->id, 'subject_id' => $env['bangla']->id, 'marks' => 92, 'grade' => 'A+', 'gp' => 5.0]);
    Mark::create(['school_id' => $school->id, 'exam_id' => $midTerm->id, 'enrollment_id' => $env['e2']->id, 'subject_id' => $env['math']->id, 'marks' => 95, 'grade' => 'A+', 'gp' => 5.0]);

    Mark::create(['school_id' => $school->id, 'exam_id' => $midTerm->id, 'enrollment_id' => $env['e3']->id, 'subject_id' => $env['bangla']->id, 'marks' => 70, 'grade' => 'A', 'gp' => 4.0]);
    Mark::create(['school_id' => $school->id, 'exam_id' => $midTerm->id, 'enrollment_id' => $env['e3']->id, 'subject_id' => $env['math']->id, 'marks' => 35, 'grade' => 'F', 'gp' => 0.0]);

    // Annual Exam marks for cumulative transcript test
    Mark::create(['school_id' => $school->id, 'exam_id' => $finalExam->id, 'enrollment_id' => $env['e1']->id, 'subject_id' => $env['bangla']->id, 'marks' => 75, 'grade' => 'A', 'gp' => 4.0]);
    Mark::create(['school_id' => $school->id, 'exam_id' => $finalExam->id, 'enrollment_id' => $env['e1']->id, 'subject_id' => $env['math']->id, 'marks' => 78, 'grade' => 'A', 'gp' => 4.0]);

    $show = $this->actingAs($owner)->get(route('exams.show', [$midTerm, 'class_id' => $env['class']->id]));
    $show->assertOk()
        ->assertSee('Farhana Yasmin')
        ->assertSee('187 / 200')
        ->assertSee('167 / 200');

    // Results PDF export
    $resultsPdf = $this->actingAs($owner)->get(route('exams.results.pdf', [$midTerm, 'class_id' => $env['class']->id]));
    $resultsPdf->assertOk();
    expect((string) $resultsPdf->headers->get('content-type'))->toContain('application/pdf');
    expect($resultsPdf->getContent())->toStartWith('%PDF-');

    // Cumulative transcript (includes both Mid Term and Annual Exam)
    $transcriptShow = $this->actingAs($owner)->get(route('students.transcript.show', $env['s1']));
    $transcriptShow->assertOk()
        ->assertSee('Tariq Hasan')
        ->assertSee('Mid Term')
        ->assertSee('Annual Exam')
        ->assertSee('320 / 400');

    // Single exam transcript filter + PDF
    $singleTranscript = $this->actingAs($owner)->get(route('students.transcript.show', [$env['s1'], 'exam_id' => $midTerm->id]));
    $singleTranscript->assertOk()
        ->assertSee('167 / 200')
        ->assertDontSee('320 / 400')
        ->assertDontSee('153 / 200');

    $transcriptPdf = $this->actingAs($owner)->get(route('students.transcript.pdf', [$env['s1'], 'exam_id' => $midTerm->id]));
    $transcriptPdf->assertOk();
    expect((string) $transcriptPdf->headers->get('content-type'))->toContain('application/pdf');
    expect($transcriptPdf->getContent())->toStartWith('%PDF-');

    // Verify failing student rank is null in action
    $tabulation = app(CalculateExamResultsAction::class)->execute($midTerm, $env['class']);
    $rowsByStudent = collect($tabulation['rows'])->keyBy(fn (array $row): int => $row['enrollment']->student_id);
    expect($rowsByStudent[$env['e2']->student_id]['rank'])->toBe(1)
        ->and($rowsByStudent[$env['e1']->student_id]['rank'])->toBe(2)
        ->and($rowsByStudent[$env['e3']->student_id]['passed'])->toBeFalse()
        ->and($rowsByStudent[$env['e3']->student_id]['rank'])->toBeNull();
});

it('enforces tenant isolation and restricts parent portal transcript PDFs to published exams of linked children', function (): void {
    config()->set('kcam.pdf_driver', 'simple');

    $envA = setupExamEnvironment();
    $envB = setupExamEnvironment();

    $ownerA = schoolUser(UserRole::Owner, $envA['school']);

    $publishedExam = Exam::factory()->for($envA['school'])->create([
        'academic_year_id' => $envA['year']->id,
        'name' => 'Published Exam',
        'published_at' => now(),
    ]);
    $unpublishedExam = Exam::factory()->for($envA['school'])->create([
        'academic_year_id' => $envA['year']->id,
        'name' => 'Draft Exam',
        'published_at' => null,
    ]);
    $foreignExam = Exam::factory()->for($envB['school'])->create([
        'academic_year_id' => $envB['year']->id,
        'name' => 'Foreign Exam',
        'published_at' => now(),
    ]);

    CurrentSchool::flush();

    // Cross-tenant 404 checks
    $this->actingAs($ownerA)->get(route('exams.show', $foreignExam))->assertNotFound();
    $this->actingAs($ownerA)->get(route('exams.results.pdf', $foreignExam))->assertNotFound();
    $this->actingAs($ownerA)->get(route('students.transcript.show', $envB['s1']))->assertNotFound();
    $this->actingAs($ownerA)->get(route('students.transcript.pdf', $envB['s1']))->assertNotFound();

    // Parent linked via guardian mobile 01711111111 -> s1 only
    $parentUser = User::factory()->create([
        'school_id' => $envA['school']->id,
        'role' => UserRole::Parent,
        'mobile' => '01711111111',
    ]);

    $this->actingAs($parentUser)
        ->get(route('portal.children.transcript.pdf', [$envA['s1'], 'exam_id' => $publishedExam->id]))
        ->assertOk();

    // Unpublished exam and non-linked sibling return 404
    $this->actingAs($parentUser)
        ->get(route('portal.children.transcript.pdf', [$envA['s1'], 'exam_id' => $unpublishedExam->id]))
        ->assertNotFound();

    $this->actingAs($parentUser)
        ->get(route('portal.children.transcript.pdf', $envA['s2']))
        ->assertNotFound();
});

it('shares a rank on equal results and leaves a student with a missing required mark unranked', function (): void {
    $env = setupExamEnvironment();
    $exam = Exam::factory()->for($env['school'])->create(['academic_year_id' => $env['year']->id]);

    CurrentSchool::runAs($env['school']->id, function () use ($env, $exam): void {
        $mark = fn ($enrollment, $subject, float $marks) => Mark::factory()->for($env['school'])->create([
            'exam_id' => $exam->id, 'enrollment_id' => $enrollment->id, 'subject_id' => $subject->id, 'marks' => $marks,
        ]);
        $mark($env['e1'], $env['bangla'], 85);
        $mark($env['e1'], $env['math'], 75);
        $mark($env['e2'], $env['bangla'], 75);
        $mark($env['e2'], $env['math'], 85);
        $mark($env['e3'], $env['bangla'], 95);

        $rows = collect(app(CalculateExamResultsAction::class)->execute($exam, $env['class'])['rows'])
            ->keyBy(fn (array $row): int => $row['enrollment']->id);

        expect($rows[$env['e1']->id]['rank'])->toBe(1)
            ->and($rows[$env['e2']->id]['rank'])->toBe(1)
            ->and($rows[$env['e3']->id]['rank'])->toBeNull()
            ->and($rows[$env['e3']->id]['grade'])->toBeNull()
            ->and($rows[$env['e3']->id]['incomplete'])->toBeTrue();
    });
});
