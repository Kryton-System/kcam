<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Student\Actions\IssueCertificateAction;
use App\Domain\Student\Models\Certificate;
use App\Domain\Student\Models\Student;
use App\Http\Requests\StoreCertificateRequest;
use App\Support\Enums\CertificateType;
use App\Support\Helpers\Search;
use App\Support\Pdf\PdfExporter;
use App\Support\Pdf\SimplePdfWriter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class CertificateController extends Controller
{
    public function index(Request $request): View
    {
        $query = Certificate::with(['student.currentEnrollment.schoolClass', 'academicYear', 'issuer'])
            ->latest('issued_on')
            ->latest('id');

        $type = $request->query('type');
        if (is_string($type) && CertificateType::tryFrom($type) !== null) {
            $query->where('type', $type);
        }

        $search = trim((string) $request->query('search', ''));
        if ($search !== '') {
            $term = mb_substr($search, 0, 100);
            $query->where(function ($q) use ($term): void {
                Search::contains($q, ['serial_no'], $term);
                $q->orWhereHas('student', fn ($sq) => Search::contains($sq, ['name', 'name_bn', 'student_code'], $term));
            });
        }

        $selectedStudentId = $request->integer('student_id') ?: null;

        return view('certificates.index', [
            'certificates' => $query->paginate(15)->withQueryString(),
            'students' => $request->user()->can('create-students')
                ? Student::with(['currentEnrollment.schoolClass', 'currentEnrollment.section'])->orderBy('name')->limit(3000)->get()
                : collect(),
            'types' => CertificateType::cases(),
            'selectedStudentId' => $selectedStudentId,
            'selectedType' => $type,
            'search' => $search,
        ]);
    }

    /**
     * A student's own certificate page: their certificates plus a form to issue another.
     */
    public function forStudent(Student $student): View
    {
        $student->load(['currentEnrollment.schoolClass', 'currentEnrollment.section']);

        return view('students.certificates', [
            'student' => $student,
            'certificates' => Certificate::with(['academicYear', 'issuer'])
                ->where('student_id', $student->id)
                ->latest('issued_on')
                ->latest('id')
                ->get(),
            'types' => CertificateType::cases(),
        ]);
    }

    public function store(StoreCertificateRequest $request, IssueCertificateAction $action): RedirectResponse
    {
        $validated = $request->validated();
        $student = Student::with(['currentEnrollment', 'school'])->findOrFail((int) $validated['student_id']);

        $certificate = $action->execute($student, [
            'type' => CertificateType::from($validated['type']),
            'issued_on' => $validated['issued_on'],
            'leaving_date' => $validated['leaving_date'] ?? null,
            'conduct' => $validated['conduct'] ?? null,
            'remarks' => $validated['remarks'] ?? null,
        ], $request->user());

        return redirect()->route('certificates.show', $certificate)
            ->with('success', __('certificates.flash.issued', ['serial' => $certificate->serial_no]));
    }

    public function show(Request $request, Certificate $certificate): View
    {
        $certificate->load(['student.primaryGuardian', 'student.currentEnrollment.schoolClass', 'student.currentEnrollment.section', 'academicYear', 'issuer']);

        return view('certificates.show', [
            'certificate' => $certificate,
            'school' => $request->user()->school,
        ]);
    }

    /**
     * The official certificate document on its own, for the preview frame and for printing.
     */
    public function document(Request $request, Certificate $certificate): View
    {
        $certificate->load(['student.primaryGuardian', 'student.currentEnrollment.schoolClass', 'student.currentEnrollment.section', 'academicYear', 'issuer']);

        return view('certificates.pdf', [
            'certificate' => $certificate,
            'school' => $request->user()->school,
            'isPdfExport' => $request->boolean('embed'),
            'autoPrint' => $request->boolean('print'),
        ]);
    }

    public function pdf(Request $request, Certificate $certificate, PdfExporter $pdfExporter): Response
    {
        $certificate->load(['student.primaryGuardian', 'student.currentEnrollment.schoolClass', 'student.currentEnrollment.section', 'academicYear', 'issuer']);
        $school = $request->user()->school;

        return $pdfExporter->downloadFromView(
            'certificates.pdf',
            [
                'certificate' => $certificate,
                'school' => $school,
            ],
            'certificate-'.$certificate->serial_no.'.pdf',
            function (SimplePdfWriter $pdf) use ($certificate, $school): void {
                $student = $certificate->student;
                $enrollment = $student->currentEnrollment;
                $guardian = $student->primaryGuardian;

                $pdf->addHeader(
                    $school?->name ?? 'KCAM School',
                    strtoupper($certificate->type->value).' CERTIFICATE',
                    'Serial No: '.$certificate->serial_no.' | Issued: '.$certificate->issued_on->format('Y-m-d'),
                );

                $pdf->addMetadata([
                    'Student Name' => $student->name,
                    'Student ID' => $student->student_code,
                    'Guardian' => $guardian?->name ?? '-',
                    'Class' => $enrollment?->schoolClass?->name ?? '-',
                    'Roll No' => (string) ($enrollment?->roll_no ?? '-'),
                    'Academic Year' => $certificate->academicYear?->name ?? '-',
                    'Conduct' => $certificate->conduct ?? 'Good',
                ]);

                if ($certificate->remarks) {
                    $pdf->addParagraph('Remarks: '.$certificate->remarks);
                }

                $pdf->addSignatures(['Prepared By', 'Principal / Head Teacher']);
            },
        );
    }
}
