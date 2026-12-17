<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use App\Rules\ValidPhoneNumber;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends BaseApiFormRequest
{
    protected array $phoneFields = ['contact_phone'];

    protected array $singleLineTextFields = ['title'];

    protected array $multiLineTextFields = ['description'];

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
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'description' => ['required', 'string', 'min:15', 'max:5000'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'priority' => ['required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'contact_phone' => ['required', 'string', new ValidPhoneNumber()],
            'preferred_support_method' => ['nullable', Rule::in(['remote', 'physical', 'no_preference'])],
            'service_location_id' => [
                'nullable',
                'integer',
                Rule::exists('service_locations', 'id')->where('user_id', $this->user()?->id),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'category_id.exists' => 'Selected category must exist and be active.',
        ];
    }
}
