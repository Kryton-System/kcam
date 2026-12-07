<?php

declare(strict_types=1);

namespace App\Domain\Exams\Actions;

use App\Domain\Exams\Models\Exam;
use App\Domain\Exams\Models\Mark;
use App\Domain\School\Models\SchoolClass;
use App\Domain\School\Models\Subject;
use App\Domain\Student\Models\Enrollment;
use Illuminate\Support\Collection;

/**
 * Computes class-wide tabulation results (marks, GPA, overall grade, pass/fail, and rank)
 * for a given Exam and SchoolClass.
 */
class CalculateExamResultsAction
{
    public function __construct(private readonly GradeMarks $grader) {}

    /**
     * @return array{
     *     subjects: Collection<int, Subject>,
     *     rows: list<array{
     *         enrollment: Enrollment,
     *         subject_marks: array<int, array{marks: ?float, grade: ?string, gp: ?float, passed: ?bool}>,
     *         total_obtained: float,
     *         total_full: int,
     *         percentage: float,
     *         gpa: ?float,
     *         grade: ?string,
     *         passed: ?bool,
     *         rank: ?int,
     *         graded_subjects: int
     *     }>,
     *     summary: array{students: int, graded: int, passed: int, failed: int, highest_total: float}
     * }
     */
    public function execute(Exam $exam, SchoolClass $schoolClass): array
    {
        $subjects = Subject::where('class_id', $schoolClass->id)
            ->orderBy('id')
            ->get();

        $enrollments = Enrollment::with(['student', 'section'])
            ->where('academic_year_id', $exam->academic_year_id)
            ->where('class_id', $schoolClass->id)
            ->where('status', 'active')
            ->orderBy('roll_no')
            ->orderBy('id')
            ->get();

        $marksByEnrollment = Mark::where('exam_id', $exam->id)
            ->whereIn('enrollment_id', $enrollments->pluck('id'))
            ->whereIn('subject_id', $subjects->pluck('id'))
            ->get()
            ->groupBy('enrollment_id');

        $rows = [];

        foreach ($enrollments as $enrollment) {
            $studentMarks = ($marksByEnrollment->get($enrollment->id) ?? collect())->keyBy('subject_id');
            $subjectMarks = [];
            $totalObtained = 0.0;
            $totalFull = 0;
            $gpSum = 0.0;
            $mandatoryGradedCount = 0;
            $gradedCount = 0;
            $hasFailure = false;
            $missingRequired = 0;

            foreach ($subjects as $subject) {
                $mark = $studentMarks->get($subject->id);

                if ($mark === null || $mark->marks === null) {
                    if (! $subject->is_optional) {
                        $missingRequired++;
                    }

                    $subjectMarks[$subject->id] = [
                        'marks' => null,
                        'grade' => null,
                        'gp' => null,
                        'passed' => null,
                    ];

                    continue;
                }

                $score = (float) $mark->marks;
                [$letter, $gp] = $this->grader->for($score, (int) $subject->full_marks, (int) $subject->pass_marks);
                $passedSubject = $letter !== 'F';

                $subjectMarks[$subject->id] = [
                    'marks' => $score,
                    'grade' => $letter,
                    'gp' => $gp,
                    'passed' => $passedSubject,
                ];

                $totalObtained += $score;
                $totalFull += (int) $subject->full_marks;
                $gradedCount++;

                if (! $subject->is_optional) {
                    $gpSum += $gp;
                    $mandatoryGradedCount++;

                    if (! $passedSubject) {
                        $hasFailure = true;
                    }
                }
            }

            $gpa = null;
            $overallGrade = null;
            $passed = null;

            if ($gradedCount > 0 && $missingRequired > 0 && ! $hasFailure) {
                // A required subject has no mark yet: the result is incomplete, not a pass.
                $overallGrade = null;
            } elseif ($gradedCount > 0) {
                if ($hasFailure) {
                    $gpa = 0.0;
                    $overallGrade = 'F';
                    $passed = false;
                } else {
                    $gpa = $mandatoryGradedCount > 0 ? round($gpSum / $mandatoryGradedCount, 2) : 0.0;
                    $overallGrade = $this->grader->letterForGpa($gpa);
                    $passed = true;
                }
            }

            $rows[] = [
                'enrollment' => $enrollment,
                'subject_marks' => $subjectMarks,
                'total_obtained' => round($totalObtained, 2),
                'total_full' => $totalFull,
                'percentage' => $totalFull > 0 ? round(($totalObtained / $totalFull) * 100, 1) : 0.0,
                'gpa' => $gpa,
                'grade' => $overallGrade,
                'passed' => $passed,
                'rank' => null,
                'graded_subjects' => $gradedCount,
                'incomplete' => $missingRequired > 0 && ! $hasFailure,
            ];
        }

        // Assign merit rank among passed/graded students (pass ranks ahead of fail).
        $rankedIndices = collect($rows)
            ->keys()
            ->filter(fn (int $i): bool => $rows[$i]['graded_subjects'] > 0)
            ->sort(function (int $a, int $b) use ($rows): int {
                $passCompare = ($rows[$b]['passed'] ? 1 : 0) <=> ($rows[$a]['passed'] ? 1 : 0);
                if ($passCompare !== 0) {
                    return $passCompare;
                }

                $gpaCompare = ($rows[$b]['gpa'] ?? 0.0) <=> ($rows[$a]['gpa'] ?? 0.0);
                if ($gpaCompare !== 0) {
                    return $gpaCompare;
                }

                return $rows[$b]['total_obtained'] <=> $rows[$a]['total_obtained'];
            })
            ->values();

        // Standard competition ranking: equal GPA and total share a rank (1, 1, 3).
        $position = 0;
        $previous = null;
        $previousRank = null;
        foreach ($rankedIndices as $idx) {
            if ($rows[$idx]['passed'] !== true) {
                continue;
            }

            $position++;
            $key = [$rows[$idx]['gpa'], $rows[$idx]['total_obtained']];
            $rows[$idx]['rank'] = $key === $previous ? $previousRank : $position;
            $previous = $key;
            $previousRank = $rows[$idx]['rank'];
        }

        $gradedRows = collect($rows)->filter(fn (array $row): bool => $row['graded_subjects'] > 0);

        return [
            'subjects' => $subjects,
            'rows' => $rows,
            'summary' => [
                'students' => $enrollments->count(),
                'graded' => $gradedRows->count(),
                'passed' => $gradedRows->where('passed', true)->count(),
                'failed' => $gradedRows->where('passed', false)->count(),
                'highest_total' => (float) ($gradedRows->max('total_obtained') ?? 0.0),
            ],
        ];
    }
}
