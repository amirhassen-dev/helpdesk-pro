<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use Illuminate\Validation\Rule;

class AssignTicketRequest extends BaseApiFormRequest
{
    protected array $multiLineTextFields = ['note'];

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
            'agent_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')
                    ->where('role', 'agent')
                    ->where('is_active', true)
                    ->whereNull('deleted_at'),
            ],
            'note' => ['nullable', 'string', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'agent_id.exists' => 'Selected user must be an active Agent.',
        ];
    }
}
