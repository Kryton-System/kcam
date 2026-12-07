<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Domain\Fees\Models\Invoice;
use App\Domain\Payments\Models\Payment;
use App\Http\Requests\Concerns\NormalizesInput;
use App\Support\Enums\PaymentMethod;
use App\Support\Money;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CollectFeeRequest extends FormRequest
{
    use NormalizesInput;

    public function authorize(): bool
    {
        return $this->user()?->can('collect-fees') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $this->normalizeInput(textFields: ['notes'], digitFields: ['amount']);
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'string', 'regex:/^\d{1,9}(\.\d{1,2})?$/'],
            'client_uuid' => ['nullable', 'uuid'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'notes' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $invoice = $this->route('invoice');

            if (! $invoice instanceof Invoice || $validator->errors()->has('amount')) {
                return;
            }

            // A retried submission (double click, timeout, offline replay) must reach the action,
            // which returns the first receipt instead of rejecting the now-smaller due.
            if ($this->isReplayOf($invoice)) {
                return;
            }

            if ($invoice->status === 'cancelled') {
                $validator->errors()->add('amount', __('fees.validation.cancelled'));

                return;
            }

            $poisha = Money::toPoisha((string) $this->input('amount'));

            if ($poisha < 100) {
                $validator->errors()->add('amount', __('fees.validation.minimum'));

                return;
            }

            if ($poisha > (int) $invoice->due) {
                $validator->errors()->add('amount', __('fees.validation.exceeds_due'));
            }
        });
    }

    private function isReplayOf(Invoice $invoice): bool
    {
        $clientUuid = $this->input('client_uuid');

        return is_string($clientUuid) && $clientUuid !== '' && Payment::query()
            ->where('school_id', $invoice->school_id)
            ->where('invoice_id', $invoice->id)
            ->where('client_uuid', $clientUuid)
            ->exists();
    }
}
