<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Http\Requests\Concerns\NormalizesInput;
use App\Models\User;
use App\Support\Enums\UserRole;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * Create or edit a school login (teacher, accountant or parent). Owners are created by the installer only.
 */
class SaveUserRequest extends FormRequest
{
    use NormalizesInput;

    /**
     * Roles an owner may hand out.
     *
     * @return list<string>
     */
    public static function assignableRoles(): array
    {
        return [UserRole::Teacher->value, UserRole::Accountant->value, UserRole::Parent->value];
    }

    public function authorize(): bool
    {
        return $this->user()?->can('manage-users') ?? false;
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
        $target = $this->route('account');
        $ignoreId = $target instanceof User ? $target->id : null;
        $isCreate = $ignoreId === null;

        return [
            'name' => ['required', 'string', 'max:255'],
            'role' => ['required', Rule::in(self::assignableRoles())],
            'email' => ['nullable', 'required_without:mobile', 'email:rfc', 'max:255', Rule::unique('users', 'email')->ignore($ignoreId)],
            'mobile' => [
                'nullable',
                Rule::requiredIf(fn (): bool => $this->input('role') === UserRole::Parent->value || blank($this->input('email'))),
                'string',
                'regex:/^01[3-9]\d{8}$/',
                Rule::unique('users', 'mobile')->ignore($ignoreId),
            ],
            'password' => [$isCreate ? 'required' : 'nullable', 'string', 'confirmed', 'max:255', Password::defaults()],
        ];
    }

    /**
     * @return array{name: string, email: ?string, mobile: ?string}
     */
    public function accountData(): array
    {
        $data = $this->validated();

        return [
            'name' => $data['name'],
            'email' => filled($data['email'] ?? null) ? $data['email'] : null,
            'mobile' => filled($data['mobile'] ?? null) ? $data['mobile'] : null,
        ];
    }

    public function role(): UserRole
    {
        return UserRole::from((string) $this->validated('role'));
    }

    public function newPassword(): ?string
    {
        $password = $this->validated('password');

        return filled($password) ? (string) $password : null;
    }
}
