<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class StoreAdminUserRequest extends FormRequest
{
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
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'phone' => ['required', 'string', 'max:30'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', Rule::in(['requester', 'agent', 'admin'])],
            'user_type' => ['required', Rule::in(['internal', 'external'])],
            'department_id' => ['nullable', 'integer', 'exists:departments,id'],
            'customer_organization_id' => ['nullable', 'integer', 'exists:customer_organizations,id'],
            'is_active' => ['nullable', 'boolean'],
        ];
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
