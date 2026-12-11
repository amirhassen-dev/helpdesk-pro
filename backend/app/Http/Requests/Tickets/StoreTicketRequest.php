<?php

namespace App\Http\Requests\Tickets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTicketRequest extends FormRequest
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
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'max:5000'],
            'category_id' => [
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'priority' => ['nullable', Rule::in(['low', 'medium', 'high', 'critical'])],
            'contact_phone' => ['required', 'string', 'max:30'],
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
