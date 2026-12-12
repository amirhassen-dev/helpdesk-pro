<?php

namespace App\Http\Requests\Tickets;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;

class ResolveTicketRequest extends FormRequest
{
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
            'root_cause' => ['required', 'string', 'min:5', 'max:2000'],
            'resolution_notes' => ['required', 'string', 'min:5', 'max:5000'],
        ];
    }
}
