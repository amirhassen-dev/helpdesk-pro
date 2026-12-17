<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use App\Models\Ticket;
use Illuminate\Validation\Rule;

class UpdateDiagnosisRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['support_method_reason'];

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
            'support_method' => ['required', Rule::in(['remote', 'physical'])],
            'support_method_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ];
    }
}
