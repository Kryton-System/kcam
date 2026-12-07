<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesInput;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeInput(textFields: ['name', 'email'], mobileFields: ['mobile']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = $this->user()?->id;

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['nullable', 'required_without:mobile', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'mobile' => ['nullable', Rule::requiredIf(fn (): bool => $this->user()?->isParent() || blank($this->input('email'))), 'string', 'regex:/^01[3-9]\d{8}$/', Rule::unique('users', 'mobile')->ignore($userId)],
            'avatar' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    /**
     * The profile columns a user may change on their own account.
     *
     * @return array{name: string, email: ?string, mobile: ?string}
     */
    public function profileData(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'email' => ($data['email'] ?? '') !== '' ? $data['email'] : null,
            'mobile' => ($data['mobile'] ?? '') !== '' ? $data['mobile'] : null,
        ];
    }
}
