<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseApiFormRequest;
use App\Rules\ValidPersonName;
use App\Rules\ValidPhoneNumber;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class UpdateAdminUserRequest extends BaseApiFormRequest
{
    protected array $emailFields = ['email'];

    protected array $phoneFields = ['phone'];

    protected array $singleLineTextFields = ['name'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $userId = (int) $this->route('id');

        return [
            'name' => ['required', 'string', 'min:2', 'max:100', new ValidPersonName()],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email:rfc',
                'max:190',
                Rule::unique('users', 'email')->ignore($userId),
            ],
            'phone' => ['required', 'string', new ValidPhoneNumber()],
            'password' => ['nullable', 'string', 'min:8', 'max:64', $this->strongPasswordRule()],
            'role' => ['required', Rule::in(['requester', 'agent', 'admin'])],
            'user_type' => ['required', Rule::in(['internal', 'external'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'customer_organization_id' => ['nullable', 'integer', 'exists:customer_organizations,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->passwordValidationMessages();
    }

    public function after(): array
    {
        return [
            function (Validator $validator): void {
                if (in_array($this->input('role'), ['admin', 'agent'], true) && $this->input('user_type') !== 'internal') {
                    $validator->errors()->add('user_type', 'Admins and Agents must be internal users.');
                }
            },
        ];
    }
}
