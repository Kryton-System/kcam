<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\School\Models\SchoolClass;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * The exam routine of one class: a date, start and end time and room per subject.
 * A subject left without a date is removed from the routine.
 */
class SaveExamScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('manage-exams') ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $schoolId = $this->user()?->school_id;

        return [
            'class_id' => ['required', 'integer', Rule::exists('classes', 'id')->where('school_id', $schoolId)],
            'papers' => ['array'],
            'papers.*.exam_date' => ['nullable', 'date_format:Y-m-d'],
            'papers.*.starts_at' => ['nullable', 'required_with:papers.*.exam_date', 'date_format:H:i'],
            'papers.*.ends_at' => ['nullable', 'required_with:papers.*.exam_date', 'date_format:H:i', 'after:papers.*.starts_at'],
            'papers.*.room' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $classId = (int) $this->input('class_id');
            $subjectIds = SchoolClass::find($classId)?->subjects()->pluck('id')->all() ?? [];

            foreach (array_keys((array) $this->input('papers', [])) as $subjectId) {
                if (! in_array((int) $subjectId, $subjectIds, true)) {
                    $validator->errors()->add('papers', __('routines.exam.wrong_subject'));

                    return;
                }
            }
        });
    }

    /**
     * Rows to keep, keyed by subject id.
     *
     * @return array<int, array{exam_date: string, starts_at: string, ends_at: string, room: ?string}>
     */
    public function papers(): array
    {
        $papers = [];

        foreach ((array) $this->validated('papers', []) as $subjectId => $paper) {
            if (! empty($paper['exam_date'])) {
                $papers[(int) $subjectId] = [
                    'exam_date' => $paper['exam_date'],
                    'starts_at' => $paper['starts_at'],
                    'ends_at' => $paper['ends_at'],
                    'room' => filled($paper['room'] ?? null) ? $paper['room'] : null,
                ];
            }
        }

        return $papers;
    }
}
