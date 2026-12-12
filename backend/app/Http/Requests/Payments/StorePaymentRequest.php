<?php

namespace App\Http\Requests\Payments;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        $ticket = Ticket::find($this->route('id'));
        if (! $ticket) {
            return true;
        }

        $user = $this->user();

        return $user !== null
            && $user->role === 'requester'
            && (int) $ticket->requester_id === (int) $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'payment_method' => ['required', Rule::in(['cash', 'bank_transfer', 'telebirr', 'online'])],
            'transaction_reference' => ['required_unless:payment_method,cash', 'nullable', 'string', 'max:255'],
            'proof_file' => [
                'required_if:payment_method,bank_transfer,telebirr',
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,pdf',
                'max:5120',
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'transaction_reference.required_unless' => 'Transaction reference is required for this payment method.',
            'proof_file.required_if' => 'Proof of payment file (JPG, PNG, or PDF) is required for Bank Transfer and Telebirr.',
            'proof_file.max' => 'Proof file size must not exceed 5MB.',
        ];
    }
}
