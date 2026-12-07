<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Routine\Models\ClassRoutine;
use App\Domain\School\Models\Section;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The weekly routine of one section: period times, and a subject, teacher and room per day and period.
 */
class SaveClassRoutineRequest extends FormRequest
{
    public const MAX_PERIODS = 8;

    public function authorize(): bool
    {
        return $this->user()?->can('manage-classes') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id;

        return [
            'section_id' => ['required', 'integer', Rule::exists('sections', 'id')->where('school_id', $schoolId)],
            'periods' => ['required', 'array', 'max:'.self::MAX_PERIODS],
            'periods.*.starts_at' => ['nullable', 'date_format:H:i'],
            'periods.*.ends_at' => ['nullable', 'required_with:periods.*.starts_at', 'date_format:H:i', 'after:periods.*.starts_at'],
            'cells' => ['array'],
            'cells.*' => ['array'],
            'cells.*.*.subject_id' => ['nullable', 'integer'],
            'cells.*.*.staff_id' => ['nullable', 'integer', Rule::exists('staff', 'id')->where('school_id', $schoolId)],
            'cells.*.*.room' => ['nullable', 'string', 'max:30'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if ($validator->errors()->isNotEmpty()) {
                return;
            }

            $section = Section::findOrFail((int) $this->input('section_id'));
            $subjectIds = $section->schoolClass?->subjects()->pluck('id')->all() ?? [];
            $rows = $this->rows($section->class_id, $section->id, 0);

            foreach ($rows as $row) {
                if (! in_array($row['subject_id'], $subjectIds, true)) {
                    $validator->errors()->add('cells', __('routines.class.wrong_subject'));

                    return;
                }

                if ($row['starts_at'] === null || $row['ends_at'] === null) {
                    $validator->errors()->add('periods', __('routines.class.period_time'));

                    return;
                }
            }

            $this->checkTeacherClashes($validator, $section, $rows);
        });
    }

    /**
     * A teacher cannot teach two sections in the same day and period of the same year.
     *
     * @param  list<array<string, mixed>>  $rows
     */
    private function checkTeacherClashes(Validator $validator, Section $section, array $rows): void
    {
        $yearId = $this->user()->school?->currentAcademicYear()?->id;

        foreach ($rows as $row) {
            if ($row['staff_id'] === null) {
                continue;
            }

            $busy = ClassRoutine::where('academic_year_id', $yearId)
                ->where('section_id', '!=', $section->id)
                ->where('day', $row['day'])->where('period', $row['period'])
                ->where('staff_id', $row['staff_id'])
                ->exists();

            if ($busy) {
                $validator->errors()->add('cells', __('routines.class.teacher_busy'));

                return;
            }
        }
    }

    /**
     * Filled cells as rows ready to store. Cells without a subject are free periods and are skipped.
     *
     * @return list<array{school_id: int, academic_year_id: int, class_id: int, section_id: int, day: int, period: int, starts_at: ?string, ends_at: ?string, subject_id: int, staff_id: ?int, room: ?string}>
     */
    public function rows(int $classId, int $sectionId, int $yearId): array
    {
        $periods = (array) $this->input('periods', []);
        $rows = [];

        foreach ((array) $this->input('cells', []) as $day => $dayCells) {
            if (! in_array((int) $day, ClassRoutine::DAYS, true)) {
                continue;
            }

            foreach ((array) $dayCells as $period => $cell) {
                $period = (int) $period;
                if (empty($cell['subject_id']) || $period < 1 || $period > self::MAX_PERIODS) {
                    continue;
                }

                $rows[] = [
                    'school_id' => (int) $this->user()->school_id,
                    'academic_year_id' => $yearId,
                    'class_id' => $classId,
                    'section_id' => $sectionId,
                    'day' => (int) $day,
                    'period' => $period,
                    'starts_at' => $periods[$period]['starts_at'] ?? null,
                    'ends_at' => $periods[$period]['ends_at'] ?? null,
                    'subject_id' => (int) $cell['subject_id'],
                    'staff_id' => empty($cell['staff_id']) ? null : (int) $cell['staff_id'],
                    'room' => filled($cell['room'] ?? null) ? (string) $cell['room'] : null,
                ];
            }
        }

        return $rows;
    }
}
