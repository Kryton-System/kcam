<?php

declare(strict_types=1);

use App\Domain\Exams\Actions\GradeMarks;
use App\Support\Pdf\SimplePdfWriter;

it('writes a valid PDF 1.4 document with header, metadata, table, signatures, and multiple pages', function (): void {
    $pdf = new SimplePdfWriter;
    $pdf->addHeader('Greenfield High School', 'OFFICIAL TRANSCRIPT', 'Academic Year 2026');
    $pdf->addMetadata([
        'Student Name' => 'Amina Rahman',
        'Student ID' => 'STU-2026-001',
    ]);
    $pdf->addParagraph('Generated transcript summary for official academic verification.');

    $rows = [];
    for ($i = 1; $i <= 45; $i++) {
        $rows[] = ['Subject '.$i, '100', '85', 'A+', '5.00'];
    }

    $pdf->addTable(['Subject', 'Full', 'Obtained', 'Grade', 'GP'], $rows, [180.0, 70.0, 80.0, 80.0, 89.0]);
    $pdf->addSignatures(['Class Teacher', 'Principal']);

    $binary = $pdf->output();

    expect($binary)->toStartWith('%PDF-1.4')
        ->toEndWith("%%EOF\n")
        ->toContain('Greenfield High School')
        ->toContain('OFFICIAL TRANSCRIPT')
        ->toContain('Amina Rahman')
        ->toContain('Subject 45')
        ->toContain('/Count 2');
});

it('grades marks respecting pass_marks and converts gpa to letter grade', function (): void {
    $grader = new GradeMarks;

    expect($grader->for(80, 100, 33))->toBe(['A+', 5.0]);
    expect($grader->for(32, 100, 33))->toBe(['F', 0.0]);
    expect($grader->for(32, 100, 30))->toBe(['F', 0.0]);
    expect($grader->for(35, 100, 40))->toBe(['F', 0.0]);
    expect($grader->for(45, 100, 33))->toBe(['C', 2.0]);

    expect($grader->letterForGpa(5.0))->toBe('A+');
    expect($grader->letterForGpa(4.25))->toBe('A');
    expect($grader->letterForGpa(3.75))->toBe('A-');
    expect($grader->letterForGpa(3.2))->toBe('B');
    expect($grader->letterForGpa(2.5))->toBe('C');
    expect($grader->letterForGpa(1.5))->toBe('D');
    expect($grader->letterForGpa(4.5, true))->toBe('F');
});
