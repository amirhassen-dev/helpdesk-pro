<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseApiFormRequest;
use App\Rules\ValidPhoneNumber;
use Illuminate\Validation\Rule;

class UpdateOrganizationRequest extends BaseApiFormRequest
{
    protected array $emailFields = ['contact_email'];

    protected array $phoneFields = ['contact_phone'];

    protected array $singleLineTextFields = ['organization_name'];

    protected array $multiLineTextFields = ['address'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $organizationId = (int) $this->route('id');

        return [
            'organization_name' => [
                'required',
                'string',
                'min:2',
                'max:180',
                Rule::unique('customer_organizations', 'organization_name')->ignore($organizationId),
            ],
            'contact_email' => ['nullable', 'string', 'lowercase', 'email:rfc', 'max:190'],
            'contact_phone' => ['nullable', 'string', new ValidPhoneNumber()],
            'address' => ['nullable', 'string', 'max:500'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
