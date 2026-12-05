<?php

declare(strict_types=1);

namespace App\Domain\Exams\Actions;

/**
 * Bangladesh primary GPA scale, applied to the percentage of full marks.
 */
class GradeMarks
{
    /**
     * @return array{0: string, 1: float} letter grade and grade point
     */
    public function for(float $marks, int $fullMarks, ?int $passMarks = null): array
    {
        if ($passMarks !== null && $marks < $passMarks) {
            return ['F', 0.0];
        }

        $percent = $fullMarks > 0 ? ($marks / $fullMarks) * 100 : 0;

        return match (true) {
            $percent >= 80 => ['A+', 5.0],
            $percent >= 70 => ['A', 4.0],
            $percent >= 60 => ['A-', 3.5],
            $percent >= 50 => ['B', 3.0],
            $percent >= 40 => ['C', 2.0],
            $percent >= 33 => ['D', 1.0],
            default => ['F', 0.0],
        };
    }

    public function letterForGpa(float $gpa, bool $hasFailure = false): string
    {
        if ($hasFailure) {
            return 'F';
        }

        return match (true) {
            $gpa >= 5.0 => 'A+',
            $gpa >= 4.0 => 'A',
            $gpa >= 3.5 => 'A-',
            $gpa >= 3.0 => 'B',
            $gpa >= 2.0 => 'C',
            $gpa >= 1.0 => 'D',
            default => 'F',
        };
    }
}
