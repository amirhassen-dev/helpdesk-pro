<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;

class ReopenTicketRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['note'];

    public function authorize(): bool
    {
        $ticket = Ticket::find($this->route('id'));
        if (! $ticket) {
            return true;
        }

        return $this->user()?->can('view', $ticket) ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'note' => ['required', 'string', 'min:5', 'max:1000'],
        ];
    }
}
