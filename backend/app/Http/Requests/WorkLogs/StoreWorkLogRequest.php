<?php

namespace App\Http\Requests\WorkLogs;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;
use Illuminate\Validation\Rule;

class StoreWorkLogRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['work_description'];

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
            'work_description' => ['required', 'string', 'min:5', 'max:1000'],
            'work_type' => ['required', Rule::in(['remote', 'physical', 'investigation'])],
            'time_spent_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ];
    }
}
