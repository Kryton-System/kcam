<?php

declare(strict_types=1);

namespace App\Domain\Exams\Actions;

use App\Domain\Exams\Models\Exam;
use App\Domain\School\Models\AcademicYear;
use App\Domain\School\Models\School;
use App\Domain\Student\Models\Enrollment;
use App\Domain\Student\Models\Student;

/**
 * Builds an official academic transcript for a student (single exam or full academic year).
 */
class BuildTranscriptAction
{
    public function __construct(
        private readonly CalculateExamResultsAction $resultsAction,
        private readonly GradeMarks $grader,
    ) {}

    /**
     * @return array{
     *     school: ?School,
     *     student: Student,
     *     enrollment: ?Enrollment,
     *     academicYear: ?AcademicYear,
     *     selectedExam: ?Exam,
     *     examReports: list<array{
     *         exam: Exam,
     *         subjects: list<array{
     *             name: string,
     *             code: ?string,
     *             full_marks: int,
     *             pass_marks: int,
     *             obtained: ?float,
     *             grade: ?string,
     *             gp: ?float,
     *             passed: ?bool
     *         }>,
     *         total_obtained: float,
     *         total_full: int,
     *         percentage: float,
     *         gpa: ?float,
     *         grade: ?string,
     *         passed: ?bool,
     *         rank: ?int,
     *         class_size: int
     *     }>,
     *     cumulative: array{
     *         exams_count: int,
     *         total_obtained: float,
     *         total_full: int,
     *         percentage: float,
     *         gpa: ?float,
     *         grade: ?string
     *     }
     * }
     */
    public function execute(
        Student $student,
        ?Exam $exam = null,
        ?AcademicYear $academicYear = null,
        bool $publishedOnly = false,
    ): array {
        $student->load(['primaryGuardian', 'school']);
        $school = $student->school;

        $enrollmentQuery = $student->enrollments()
            ->with(['schoolClass', 'section', 'academicYear'])
            ->latest('id');

        if ($exam !== null) {
            $enrollmentQuery->where('academic_year_id', $exam->academic_year_id);
        } elseif ($academicYear !== null) {
            $enrollmentQuery->where('academic_year_id', $academicYear->id);
        } else {
            $enrollmentQuery->where('status', 'active');
        }

        $enrollment = $enrollmentQuery->first();
        $year = $exam?->academicYear ?? $academicYear ?? $enrollment?->academicYear ?? $school?->currentAcademicYear();

        $examsQuery = Exam::query()
            ->when($year !== null, fn ($q) => $q->where('academic_year_id', $year->id))
            ->when($exam !== null, fn ($q) => $q->whereKey($exam->id))
            ->when($publishedOnly, fn ($q) => $q->whereNotNull('published_at'))
            ->orderBy('starts_on')
            ->orderBy('id');

        $exams = $year === null && $exam === null ? collect() : $examsQuery->get();

        $examReports = [];
        $cumObtained = 0.0;
        $cumFull = 0;
        $gpaSum = 0.0;
        $gpaCount = 0;
        $cumHasFailure = false;

        if ($enrollment !== null && $enrollment->schoolClass !== null) {
            foreach ($exams as $itemExam) {
                $calculated = $this->resultsAction->execute($itemExam, $enrollment->schoolClass);
                $studentRow = collect($calculated['rows'])->first(
                    fn (array $row): bool => $row['enrollment']->id === $enrollment->id,
                );

                if ($studentRow === null || $studentRow['graded_subjects'] === 0) {
                    continue;
                }

                $subjectRows = [];
                foreach ($calculated['subjects'] as $subject) {
                    $cell = $studentRow['subject_marks'][$subject->id] ?? ['marks' => null, 'grade' => null, 'gp' => null, 'passed' => null];
                    $subjectRows[] = [
                        'name' => app()->isLocale('bn') ? ($subject->name_bn ?? $subject->name) : $subject->name,
                        'code' => $subject->code,
                        'full_marks' => (int) $subject->full_marks,
                        'pass_marks' => (int) $subject->pass_marks,
                        'obtained' => $cell['marks'],
                        'grade' => $cell['grade'],
                        'gp' => $cell['gp'],
                        'passed' => $cell['passed'],
                    ];
                }

                $examReports[] = [
                    'exam' => $itemExam,
                    'subjects' => $subjectRows,
                    'total_obtained' => $studentRow['total_obtained'],
                    'total_full' => $studentRow['total_full'],
                    'percentage' => $studentRow['percentage'],
                    'gpa' => $studentRow['gpa'],
                    'grade' => $studentRow['grade'],
                    'passed' => $studentRow['passed'],
                    'rank' => $studentRow['rank'],
                    'class_size' => $calculated['summary']['students'],
                ];

                $cumObtained += $studentRow['total_obtained'];
                $cumFull += $studentRow['total_full'];

                if ($studentRow['gpa'] !== null) {
                    $gpaSum += $studentRow['gpa'];
                    $gpaCount++;
                }

                if ($studentRow['passed'] === false) {
                    $cumHasFailure = true;
                }
            }
        }

        $cumGpa = null;
        $cumGrade = null;

        if ($gpaCount > 0) {
            if ($cumHasFailure) {
                $cumGpa = 0.0;
                $cumGrade = 'F';
            } else {
                $cumGpa = round($gpaSum / $gpaCount, 2);
                $cumGrade = $this->grader->letterForGpa($cumGpa);
            }
        }

        return [
            'school' => $school,
            'student' => $student,
            'enrollment' => $enrollment,
            'academicYear' => $year,
            'selectedExam' => $exam,
            'examReports' => $examReports,
            'cumulative' => [
                'exams_count' => count($examReports),
                'total_obtained' => round($cumObtained, 2),
                'total_full' => $cumFull,
                'percentage' => $cumFull > 0 ? round(($cumObtained / $cumFull) * 100, 1) : 0.0,
                'gpa' => $cumGpa,
                'grade' => $cumGrade,
            ],
        ];
    }
}
