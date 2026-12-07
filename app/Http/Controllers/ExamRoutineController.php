<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Exams\Models\Exam;
use App\Domain\Exams\Models\ExamSchedule;
use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Section;
use App\Domain\Student\Models\Enrollment;
use App\Http\Requests\SaveExamScheduleRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Exam routine per class, the printable routine, and admit cards for the students sitting the exam.
 */
class ExamRoutineController extends Controller
{
    public function show(Request $request, Exam $exam): View
    {
        $classes = SchoolClass::orderBy('order')->get();
        $class = $classes->firstWhere('id', $request->integer('class_id')) ?? $classes->first();

        return view('exams.routine', [
            'exam' => $exam->load('academicYear'),
            'classes' => $classes,
            'selectedClass' => $class,
            'subjects' => $class?->subjects()->orderBy('id')->get() ?? collect(),
            'papers' => $class ? $exam->schedules()->where('class_id', $class->id)->get()->keyBy('subject_id') : collect(),
            'sections' => $class ? Section::where('class_id', $class->id)->orderBy('name')->get() : collect(),
        ]);
    }

    public function update(SaveExamScheduleRequest $request, Exam $exam): RedirectResponse
    {
        $classId = (int) $request->validated('class_id');
        $papers = $request->papers();

        DB::transaction(function () use ($exam, $classId, $papers, $request): void {
            $exam->schedules()->where('class_id', $classId)->whereNotIn('subject_id', array_keys($papers))->delete();

            foreach ($papers as $subjectId => $paper) {
                ExamSchedule::updateOrCreate(
                    ['exam_id' => $exam->id, 'class_id' => $classId, 'subject_id' => $subjectId],
                    $paper + ['school_id' => $request->user()->school_id],
                );
            }
        });

        return redirect()->route('exams.routine', [$exam, 'class_id' => $classId])->with('success', __('routines.exam.saved'));
    }

    /**
     * Printable exam routine: one table per class that has papers, or only the chosen class.
     */
    public function print(Request $request, Exam $exam): View
    {
        $schedules = $exam->schedules()
            ->with(['schoolClass', 'subject'])
            ->when($request->integer('class_id') > 0, fn ($q) => $q->where('class_id', $request->integer('class_id')))
            ->orderBy('exam_date')->orderBy('starts_at')
            ->get()
            ->groupBy('class_id')
            ->sortBy(fn (Collection $rows) => $rows->first()->schoolClass?->order);

        return view('exams.routine-print', [
            'exam' => $exam->load('academicYear'),
            'school' => $request->user()->school,
            'schedulesByClass' => $schedules,
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    /**
     * Admit cards for every active student of a class (optionally one section), two per A4 page.
     */
    public function admitCards(Request $request, Exam $exam): View
    {
        $class = SchoolClass::findOrFail($request->integer('class_id'));
        $sectionId = $request->integer('section_id');

        $enrollments = Enrollment::with(['student.primaryGuardian', 'section'])
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('class_id', $class->id)
            ->where('status', 'active')
            ->when($sectionId > 0, fn ($q) => $q->where('section_id', $sectionId))
            ->orderBy('section_id')->orderBy('roll_no')
            ->get();

        return view('exams.admit-cards', [
            'exam' => $exam->load('academicYear'),
            'school' => $request->user()->school,
            'schoolClass' => $class,
            'enrollments' => $enrollments,
            'papers' => $exam->schedules()->with('subject')->where('class_id', $class->id)->orderBy('exam_date')->orderBy('starts_at')->get(),
            'autoPrint' => $request->boolean('print'),
        ]);
    }
}
