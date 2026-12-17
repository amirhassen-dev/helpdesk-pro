<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseApiFormRequest;
use App\Rules\ValidPersonName;
use App\Rules\ValidPhoneNumber;
use Illuminate\Validation\Rule;

class StoreAgentRequest extends BaseApiFormRequest
{
    protected array $emailFields = ['email'];

    protected array $phoneFields = ['phone'];

    protected array $singleLineTextFields = ['name', 'specialization_title'];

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
            'name' => ['required', 'string', 'min:2', 'max:100', new ValidPersonName()],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:190', 'unique:users,email'],
            'phone' => ['required', 'string', new ValidPhoneNumber()],
            'password' => ['required', 'string', 'min:8', 'max:64', $this->strongPasswordRule()],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'specialization_title' => ['required', 'string', 'min:3', 'max:100'],
            'skill_level' => ['required', Rule::in(['junior', 'mid', 'senior'])],
            'max_active_tickets' => ['required', 'integer', 'min:1', 'max:50'],
            'is_available' => ['nullable', 'boolean'],
            'category_ids' => ['required', 'array', 'min:1'],
            'category_ids.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            ...$this->passwordValidationMessages(),
            'category_ids.*.exists' => 'All selected categories must exist and be active.',
        ];
    }
}
