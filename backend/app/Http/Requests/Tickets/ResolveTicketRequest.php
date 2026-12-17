<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;

class ResolveTicketRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['root_cause', 'resolution_notes'];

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
            'root_cause' => ['required', 'string', 'min:10', 'max:2000'],
            'resolution_notes' => ['required', 'string', 'min:10', 'max:2000'],
        ];
    }
}
