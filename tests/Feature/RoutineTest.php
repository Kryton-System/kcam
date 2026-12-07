<?php

declare(strict_types=1);

use App\Domain\Exams\Models\Exam;
use App\Domain\Exams\Models\ExamSchedule;
use App\Domain\Routine\Models\ClassRoutine;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Section;
use App\Domain\School\Models\Subject;
use App\Domain\Staff\Models\Staff;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Guardian;
use App\Domain\Student\Models\Student;
use App\Support\Enums\UserRole;
use App\Support\Tenancy\CurrentSchool;

/**
 * @return array<string, mixed>
 */
function routineSchool(): array
{
    $school = School::factory()->create(['name' => 'Lotus Academy']);
    $year = AcademicYear::factory()->for($school)->create(['is_current' => true, 'name' => '2026']);
    $class = SchoolClass::factory()->for($school)->create(['name' => 'Class 3', 'order' => 3]);
    $sectionA = Section::factory()->for($school)->create(['class_id' => $class->id, 'name' => 'A']);
    $sectionB = Section::factory()->for($school)->create(['class_id' => $class->id, 'name' => 'B']);
    $bangla = Subject::factory()->for($school)->create(['class_id' => $class->id, 'name' => 'Bangla']);
    $math = Subject::factory()->for($school)->create(['class_id' => $class->id, 'name' => 'Mathematics']);
    $teacher = Staff::factory()->for($school)->create(['name' => 'Selina Akter']);
    $exam = Exam::factory()->for($school)->create(['academic_year_id' => $year->id, 'name' => 'Half Yearly']);

    $student = Student::factory()->for($school)->create(['name' => 'Arif Hossain', 'student_code' => 'STU-301']);
    Guardian::factory()->for($school)->for($student)->create(['name' => 'Jamal Hossain', 'is_primary' => true]);
    Enrollment::factory()->for($school)->create([
        'student_id' => $student->id, 'academic_year_id' => $year->id, 'class_id' => $class->id,
        'section_id' => $sectionA->id, 'roll_no' => 7, 'status' => 'active',
    ]);

    return compact('school', 'year', 'class', 'sectionA', 'sectionB', 'bangla', 'math', 'teacher', 'exam', 'student');
}

it('saves an exam routine and prints it with admit cards for the class', function (): void {
    $env = routineSchool();
    $owner = schoolUser(UserRole::Owner, $env['school']);

    $this->actingAs($owner)->get(route('exams.routine', $env['exam']))->assertOk()->assertSee('Mathematics');

    $this->actingAs($owner)->put(route('exams.routine.update', $env['exam']), [
        'class_id' => $env['class']->id,
        'papers' => [
            $env['bangla']->id => ['exam_date' => '2026-07-01', 'starts_at' => '10:00', 'ends_at' => '12:00', 'room' => '101'],
            $env['math']->id => ['exam_date' => '', 'starts_at' => '10:00', 'ends_at' => '12:00'],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(ExamSchedule::count())->toBe(1);

    $this->actingAs($owner)->get(route('exams.routine.print', $env['exam']))
        ->assertOk()->assertSee('Bangla')->assertSee('Class 3');

    $this->actingAs($owner)->get(route('exams.admit-cards', [$env['exam'], 'class_id' => $env['class']->id]))
        ->assertOk()->assertSee('Arif Hossain')->assertSee('STU-301')->assertSee('Jamal Hossain')->assertSee(__('routines.admit.title'));
});

it('rejects an exam paper for a subject of another class and limits who can manage', function (): void {
    $env = routineSchool();
    $other = Subject::factory()->for($env['school'])->create(['class_id' => SchoolClass::factory()->for($env['school'])->create()->id]);

    $this->actingAs(schoolUser(UserRole::Owner, $env['school']))->put(route('exams.routine.update', $env['exam']), [
        'class_id' => $env['class']->id,
        'papers' => [$other->id => ['exam_date' => '2026-07-01', 'starts_at' => '10:00', 'ends_at' => '12:00']],
    ])->assertSessionHasErrors('papers');

    $teacher = schoolUser(UserRole::Teacher, $env['school']);
    $this->actingAs($teacher)->get(route('exams.routine', $env['exam']))->assertOk();
    $this->actingAs($teacher)->get(route('exams.admit-cards', [$env['exam'], 'class_id' => $env['class']->id]))->assertForbidden();
    $this->actingAs(schoolUser(UserRole::Parent, $env['school']))->get(route('exams.routine', $env['exam']))->assertForbidden();
});

it('blocks exam routines and admit cards across schools', function (): void {
    $a = routineSchool();
    $b = routineSchool();

    $this->actingAs(schoolUser(UserRole::Owner, $a['school']))
        ->get(route('exams.admit-cards', [$b['exam'], 'class_id' => $b['class']->id]))->assertNotFound();
    $this->actingAs(schoolUser(UserRole::Owner, $a['school']))
        ->get(route('exams.admit-cards', [$a['exam'], 'class_id' => $b['class']->id]))->assertNotFound();
});

it('saves a weekly class routine and shows it to teachers', function (): void {
    $env = routineSchool();
    $owner = schoolUser(UserRole::Owner, $env['school']);

    $this->actingAs($owner)->put(route('routines.update'), [
        'section_id' => $env['sectionA']->id,
        'periods' => [1 => ['starts_at' => '08:00', 'ends_at' => '08:40'], 2 => ['starts_at' => '08:40', 'ends_at' => '09:20']],
        'cells' => [
            0 => [1 => ['subject_id' => $env['bangla']->id, 'staff_id' => $env['teacher']->id], 2 => ['subject_id' => $env['math']->id]],
            1 => [1 => ['subject_id' => '', 'staff_id' => '']],
        ],
    ])->assertRedirect()->assertSessionHasNoErrors();

    expect(ClassRoutine::count())->toBe(2);

    $this->actingAs(schoolUser(UserRole::Teacher, $env['school']))
        ->get(route('routines.index', ['section_id' => $env['sectionA']->id]))
        ->assertOk()->assertSee('Selina Akter')->assertSee('Mathematics');

    $this->actingAs($owner)->get(route('routines.print', $env['sectionA']))->assertOk()->assertSee('Bangla');
});

it('stops a teacher being booked in two sections at once and needs period times', function (): void {
    $env = routineSchool();
    $owner = schoolUser(UserRole::Owner, $env['school']);
    $periods = [1 => ['starts_at' => '08:00', 'ends_at' => '08:40']];
    $cell = [0 => [1 => ['subject_id' => $env['bangla']->id, 'staff_id' => $env['teacher']->id]]];

    $this->actingAs($owner)->put(route('routines.update'), ['section_id' => $env['sectionA']->id, 'periods' => $periods, 'cells' => $cell])
        ->assertSessionHasNoErrors();

    $this->actingAs($owner)->put(route('routines.update'), ['section_id' => $env['sectionB']->id, 'periods' => $periods, 'cells' => $cell])
        ->assertSessionHasErrors('cells');

    $this->actingAs($owner)->put(route('routines.update'), [
        'section_id' => $env['sectionB']->id,
        'periods' => [1 => ['starts_at' => '', 'ends_at' => '']],
        'cells' => [0 => [1 => ['subject_id' => $env['math']->id]]],
    ])->assertSessionHasErrors('periods');
});

it('limits routine editing to the owner and keeps schools apart', function (): void {
    $a = routineSchool();
    $b = routineSchool();
    $payload = ['section_id' => $a['sectionA']->id, 'periods' => [1 => ['starts_at' => '08:00', 'ends_at' => '08:40']], 'cells' => []];

    $this->actingAs(schoolUser(UserRole::Teacher, $a['school']))->put(route('routines.update'), $payload)->assertForbidden();
    $this->actingAs(schoolUser(UserRole::Parent, $a['school']))->get(route('routines.index'))->assertForbidden();

    $ownerB = schoolUser(UserRole::Owner, $b['school']);
    $this->actingAs($ownerB)->put(route('routines.update'), $payload)->assertSessionHasErrors('section_id');
    CurrentSchool::flush();
    $this->actingAs($ownerB)->get(route('routines.print', $a['sectionA']))->assertNotFound();
});
