<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseApiFormRequest;
use App\Rules\ValidPersonName;
use App\Rules\ValidPhoneNumber;
use Illuminate\Validation\Rule;

class RegisterRequest extends BaseApiFormRequest
{
    protected array $emailFields = ['email', 'organization_email'];

    protected array $phoneFields = ['phone', 'organization_phone'];

    protected array $singleLineTextFields = ['name', 'organization_name', 'device_name'];

    protected array $multiLineTextFields = ['organization_address'];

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
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed', $this->strongPasswordRule()],
            'phone' => ['required', 'string', new ValidPhoneNumber()],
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
                'min:2',
                'max:180',
            ],
            'organization_email' => ['nullable', 'string', 'lowercase', 'email:rfc', 'max:190'],
            'organization_phone' => ['nullable', 'string', new ValidPhoneNumber()],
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
            ...$this->passwordValidationMessages(),
            'phone.required' => 'Phone number is required for registration.',
            'customer_type.required' => 'Please select whether you are registering as an Individual or a Company.',
            'organization_name.required_if' => 'Company name is required when registering as a Company.',
        ];
    }
}
