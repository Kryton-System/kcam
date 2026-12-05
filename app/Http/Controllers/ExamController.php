<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Exams\Actions\CalculateExamResultsAction;
use App\Domain\Exams\Actions\GradeMarks;
use App\Domain\Exams\Models\Exam;
use App\Domain\Exams\Models\Mark;
use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Subject;
use App\Domain\Student\Models\Enrollment;
use App\Http\Requests\StoreExamRequest;
use App\Http\Requests\UpdateMarksRequest;
use App\Support\Pdf\PdfExporter;
use App\Support\Pdf\SimplePdfWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExamController extends Controller
{
    /**
     * Display a listing of exams.
     */
    public function index(Request $request): View
    {
        $school = $request->user()->school;
        $academicYear = $school?->currentAcademicYear();

        $exams = $academicYear
            ? Exam::where('academic_year_id', $academicYear->id)
                ->withCount('marks')
                ->latest('starts_on')
                ->latest('id')
                ->get()
            : collect();

        $classes = SchoolClass::orderBy('order')->get();

        return view('exams.index', [
            'exams' => $exams,
            'classes' => $classes,
            'academicYear' => $academicYear,
        ]);
    }

    /**
     * Create a new exam in the current academic year.
     */
    public function store(StoreExamRequest $request): RedirectResponse
    {
        $school = $request->user()->school;
        $academicYear = $school?->currentAcademicYear();

        if ($academicYear === null) {
            return back()->with('error', __('exams.flash.no_academic_year'));
        }

        $validated = $request->validated();

        $exam = Exam::create([
            'school_id' => $school->id,
            'academic_year_id' => $academicYear->id,
            'name' => $validated['name'],
            'name_bn' => $validated['name_bn'] ?? null,
            'starts_on' => $validated['starts_on'],
            'ends_on' => $validated['ends_on'],
        ]);

        activity()
            ->performedOn($exam)
            ->causedBy($request->user())
            ->withProperties(['name' => $exam->name])
            ->log('exam_created');

        return redirect()->route('exams.show', $exam)->with('success', __('exams.flash.created'));
    }

    /**
     * Display exam results tabulation sheet by class.
     */
    public function show(Request $request, Exam $exam, CalculateExamResultsAction $resultsAction): View
    {
        $classes = SchoolClass::orderBy('order')->get();
        $selectedClass = $classes->firstWhere('id', (int) $request->query('class_id')) ?? $classes->first();
        $tabulation = $selectedClass ? $resultsAction->execute($exam, $selectedClass) : null;

        return view('exams.show', [
            'exam' => $exam->load('academicYear'),
            'classes' => $classes,
            'selectedClass' => $selectedClass,
            'tabulation' => $tabulation,
        ]);
    }

    /**
     * Update an existing exam's name or dates.
     */
    public function update(StoreExamRequest $request, Exam $exam): RedirectResponse
    {
        $exam->update($request->validated());

        activity()
            ->performedOn($exam)
            ->causedBy($request->user())
            ->log('exam_updated');

        return redirect()->route('exams.show', $exam)->with('success', __('exams.flash.updated'));
    }

    /**
     * Publish exam results and lock marks entry.
     */
    public function publish(Request $request, Exam $exam): RedirectResponse
    {
        if ($exam->published_at === null) {
            $exam->update(['published_at' => now()]);

            activity()
                ->performedOn($exam)
                ->causedBy($request->user())
                ->log('exam_published');
        }

        return redirect()->route('exams.show', $exam)->with('success', __('exams.flash.published'));
    }

    /**
     * Unpublish exam results so teachers can revise marks.
     */
    public function unpublish(Request $request, Exam $exam): RedirectResponse
    {
        if ($exam->published_at !== null) {
            $exam->update(['published_at' => null]);

            activity()
                ->performedOn($exam)
                ->causedBy($request->user())
                ->log('exam_unpublished');
        }

        return redirect()->route('exams.show', $exam)->with('success', __('exams.flash.unpublished'));
    }

    /**
     * Export the class result tabulation sheet as a PDF.
     */
    public function exportResultsPdf(
        Request $request,
        Exam $exam,
        CalculateExamResultsAction $resultsAction,
        PdfExporter $pdfExporter,
    ): Response {
        $classes = SchoolClass::orderBy('order')->get();
        $selectedClass = $classes->firstWhere('id', (int) $request->query('class_id')) ?? $classes->firstOrFail();
        $tabulation = $resultsAction->execute($exam, $selectedClass);
        $school = $request->user()->school;

        $filename = sprintf('results-%s-%s.pdf', $exam->id, $selectedClass->id);

        return $pdfExporter->downloadFromView(
            'exams.results-pdf',
            [
                'school' => $school,
                'exam' => $exam->load('academicYear'),
                'selectedClass' => $selectedClass,
                'tabulation' => $tabulation,
            ],
            $filename,
            function (SimplePdfWriter $pdf) use ($school, $exam, $selectedClass, $tabulation): void {
                $pdf->addHeader(
                    $school?->name ?? 'KCAM School',
                    'Exam Results Tabulation: '.$exam->name,
                    'Class: '.$selectedClass->name.' | Academic Year: '.($exam->academicYear?->name ?? '-'),
                );

                $headers = ['Roll', 'Student', 'Total', 'GPA', 'Grade', 'Rank'];
                $rows = [];

                foreach ($tabulation['rows'] as $row) {
                    $enrollment = $row['enrollment'];
                    $rows[] = [
                        (string) ($enrollment->roll_no ?? '-'),
                        $enrollment->student->name,
                        $row['graded_subjects'] > 0 ? $row['total_obtained'].'/'.$row['total_full'] : '-',
                        $row['gpa'] !== null ? number_format($row['gpa'], 2) : '-',
                        $row['grade'] ?? '-',
                        $row['rank'] !== null ? (string) $row['rank'] : '-',
                    ];
                }

                $pdf->addTable($headers, $rows, [45, 195, 80, 60, 60, 59]);
                $pdf->addSignatures(['Class Teacher', 'Principal / Head Teacher']);
            },
            landscape: true,
        );
    }

    public function editMarks(Request $request, Exam $exam): View
    {
        $subjects = Subject::with('schoolClass')->orderBy('class_id')->orderBy('name')->get();
        $subject = $subjects->firstWhere('id', (int) $request->query('subject_id'));
        $rows = collect();

        if ($subject) {
            $existing = Mark::where('exam_id', $exam->id)->where('subject_id', $subject->id)->pluck('marks', 'enrollment_id');
            $rows = Enrollment::with('student')
                ->where('class_id', $subject->class_id)
                ->where('academic_year_id', $exam->academic_year_id)
                ->where('status', 'active')
                ->orderBy('roll_no')->get()
                ->each(fn ($e) => $e->setAttribute('current_marks', $existing[$e->id] ?? null));
        }

        return view('exams.marks', compact('exam', 'subjects', 'subject', 'rows'));
    }

    public function updateMarks(UpdateMarksRequest $request, Exam $exam, GradeMarks $grader): RedirectResponse
    {
        $subject = Subject::findOrFail($request->integer('subject_id'));

        DB::transaction(function () use ($request, $exam, $subject, $grader): void {
            foreach ($request->validated('marks') as $enrollmentId => $value) {
                if ($value === null || $value === '') {
                    Mark::where(['exam_id' => $exam->id, 'subject_id' => $subject->id, 'enrollment_id' => $enrollmentId])->delete();

                    continue;
                }

                [$grade, $gp] = $grader->for((float) $value, (int) $subject->full_marks, (int) $subject->pass_marks);

                Mark::updateOrCreate(
                    ['exam_id' => $exam->id, 'subject_id' => $subject->id, 'enrollment_id' => (int) $enrollmentId],
                    ['school_id' => $exam->school_id, 'marks' => $value, 'grade' => $grade, 'gp' => $gp],
                );
            }
        });

        return redirect()->route('exams.marks.edit', [$exam, 'subject_id' => $subject->id])
            ->with('success', __('exams.flash.marks_saved'));
    }
}
