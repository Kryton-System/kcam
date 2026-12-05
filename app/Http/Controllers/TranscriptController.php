<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Exams\Actions\BuildTranscriptAction;
use App\Domain\Exams\Models\Exam;
use App\Domain\Student\Models\Student;
use App\Support\Pdf\PdfExporter;
use App\Support\Pdf\SimplePdfWriter;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class TranscriptController extends Controller
{
    public function show(Request $request, Student $student, BuildTranscriptAction $builder): View
    {
        $exam = $this->resolveExam($request);
        $transcript = $builder->execute($student, $exam);
        $availableExams = $transcript['academicYear'] !== null
            ? Exam::where('academic_year_id', $transcript['academicYear']->id)->orderBy('starts_on')->get()
            : collect();

        return view('exams.transcript', $transcript + [
            'availableExams' => $availableExams,
            'pdfRoute' => route('students.transcript.pdf', array_filter(['student' => $student, 'exam_id' => $exam?->id])),
            'backRoute' => $exam ? route('exams.show', $exam) : route('students.show', $student),
        ]);
    }

    public function pdf(Request $request, Student $student, BuildTranscriptAction $builder, PdfExporter $pdfExporter): Response
    {
        $exam = $this->resolveExam($request);
        $transcript = $builder->execute($student, $exam);
        $filename = sprintf('transcript-%s%s.pdf', $student->student_code, $exam ? '-exam-'.$exam->id : '');

        return $pdfExporter->downloadFromView(
            'exams.transcript-pdf',
            $transcript,
            $filename,
            fn (SimplePdfWriter $pdf) => $this->writeFallbackPdf($pdf, $transcript),
        );
    }

    private function resolveExam(Request $request): ?Exam
    {
        $examId = $request->integer('exam_id');

        return $examId > 0 ? Exam::findOrFail($examId) : null;
    }

    /**
     * @param  array<string, mixed>  $transcript
     */
    private function writeFallbackPdf(SimplePdfWriter $pdf, array $transcript): void
    {
        $school = $transcript['school'];
        $student = $transcript['student'];
        $enrollment = $transcript['enrollment'];
        $year = $transcript['academicYear'];

        $pdf->addHeader(
            $school?->name ?? 'KCAM School',
            'OFFICIAL ACADEMIC TRANSCRIPT',
            'Academic Year: '.($year?->name ?? '-'),
        );

        $pdf->addMetadata([
            'Student Name' => $student->name,
            'Student ID' => $student->student_code,
            'Class & Section' => ($enrollment?->schoolClass?->name ?? '-').($enrollment?->section ? ' - '.$enrollment->section->name : ''),
            'Roll Number' => (string) ($enrollment?->roll_no ?? '-'),
            'Guardian' => $student->primaryGuardian?->name ?? '-',
        ]);

        foreach ($transcript['examReports'] as $report) {
            $pdf->addParagraph($report['exam']->name.' | GPA: '.($report['gpa'] !== null ? number_format($report['gpa'], 2) : '-').' | Grade: '.($report['grade'] ?? '-'), 11);

            $rows = [];
            foreach ($report['subjects'] as $subject) {
                $rows[] = [
                    $subject['name'],
                    (string) $subject['full_marks'],
                    $subject['obtained'] !== null ? (string) $subject['obtained'] : '-',
                    $subject['grade'] ?? '-',
                    $subject['gp'] !== null ? number_format($subject['gp'], 2) : '-',
                ];
            }

            $pdf->addTable(['Subject', 'Full', 'Obtained', 'Grade', 'GP'], $rows, [215, 65, 80, 65, 74]);
        }

        $cum = $transcript['cumulative'];
        $pdf->addMetadata([
            'Cumulative Marks' => $cum['total_obtained'].' / '.$cum['total_full'].' ('.$cum['percentage'].'%)',
            'Overall GPA' => $cum['gpa'] !== null ? number_format($cum['gpa'], 2) : '-',
            'Overall Grade' => $cum['grade'] ?? '-',
        ]);

        $pdf->addSignatures(['Class Teacher', 'Controller of Examinations', 'Principal / Head Teacher']);
    }
}
