<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RegisterRequest extends FormRequest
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
            'password' => ['required', 'string', 'min:8', 'confirmed'],
            'phone' => ['required', 'string', 'max:30'],
            'customer_type' => ['required', Rule::in(['individual', 'company'])],
            'customer_organization_id' => [
                'nullable',
                'integer',
                Rule::exists('customer_organizations', 'id')->where('is_active', true),
            ],
            'organization_name' => [
                'required_if:customer_type,company',
                'nullable',
                'string',
                'max:255',
            ],
            'organization_email' => ['nullable', 'string', 'email', 'max:255'],
            'organization_phone' => ['nullable', 'string', 'max:30'],
            'organization_address' => ['nullable', 'string', 'max:500'],
            'device_name' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'Phone number is required for registration.',
            'customer_type.required' => 'Please select whether you are registering as an Individual or a Company.',
            'organization_name.required_if' => 'Company name is required when registering as a Company.',
        ];
    }
}
