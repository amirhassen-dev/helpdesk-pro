<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;
use App\Rules\ValidPhoneNumber;

class StoreCallLogRequest extends BaseApiFormRequest
{
    protected array $phoneFields = ['phone_number'];

    protected array $singleLineTextFields = ['call_purpose'];

    protected array $multiLineTextFields = ['call_summary'];

    public function authorize(): bool
    {
        $ticket = Ticket::find($this->route('id'));
        if (! $ticket) {
            return true;
        }

        return $this->user()?->can('manageTechnicalWork', $ticket) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', new ValidPhoneNumber()],
            'call_purpose' => ['required', 'string', 'min:3', 'max:100'],
            'call_summary' => ['required', 'string', 'min:5', 'max:1000'],
            'called_at' => ['nullable', 'date'],
        ];
    }
}
