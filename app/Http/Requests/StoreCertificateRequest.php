<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Support\Enums\CertificateType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCertificateRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()?->can('create-students') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeInput(
            textFields: ['conduct', 'remarks'],
            digitFields: ['student_id', 'issued_on', 'leaving_date'],
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $schoolId = $this->user()->school_id;

        return [
            'student_id' => [
                'required',
                'integer',
                Rule::exists('students', 'id')->where('school_id', $schoolId)->whereNull('deleted_at'),
            ],
            'type' => ['required', Rule::enum(CertificateType::class)],
            'issued_on' => ['required', 'date_format:Y-m-d'],
            'leaving_date' => ['nullable', 'required_if:type,transfer', 'date_format:Y-m-d'],
            'conduct' => ['nullable', 'string', 'max:100'],
            'remarks' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
