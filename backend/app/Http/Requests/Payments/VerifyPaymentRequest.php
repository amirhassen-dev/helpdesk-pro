<?php

namespace App\Http\Requests\Payments;

use App\Http\Requests\BaseApiFormRequest;
use Illuminate\Validation\Rule;

class VerifyPaymentRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['rejection_reason'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['verify', 'reject'])],
            'rejection_reason' => ['required_if:action,reject', 'nullable', 'string', 'min:5', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'rejection_reason.required_if' => 'Please provide a rejection reason when rejecting a payment.',
        ];
    }
}
