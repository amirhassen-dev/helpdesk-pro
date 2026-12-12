<?php

namespace App\Http\Requests\Quotations;

use App\Models\ServiceQuotation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CustomerRespondQuotationRequest extends FormRequest
{
    public function authorize(): bool
    {
        $quotation = ServiceQuotation::with('ticket')->find($this->route('id'));
        if (! $quotation || ! $quotation->ticket) {
            return true;
        }

        $user = $this->user();

        return $user !== null
            && $user->role === 'requester'
            && (int) $quotation->ticket->requester_id === (int) $user->id;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'action' => ['required', Rule::in(['approve', 'reject'])],
            'note' => ['nullable', 'string', 'max:2000'],
        ];
    }
}
