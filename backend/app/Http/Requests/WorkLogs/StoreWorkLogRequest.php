<?php

namespace App\Http\Requests\WorkLogs;

use App\Models\Ticket;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWorkLogRequest extends FormRequest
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
            'work_description' => ['required', 'string', 'max:5000'],
            'work_type' => ['required', Rule::in(['remote', 'physical', 'investigation'])],
            'time_spent_minutes' => ['required', 'integer', 'min:1', 'max:1440'],
        ];
    }
}
