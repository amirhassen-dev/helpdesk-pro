<?php

namespace App\Http\Requests\Tickets;

use App\Http\Requests\BaseApiFormRequest;
use App\Rules\ValidPhoneNumber;
use Illuminate\Validation\Rule;

class UpdateTicketRequest extends BaseApiFormRequest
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
            'title' => ['sometimes', 'required', 'string', 'min:5', 'max:200'],
            'description' => ['sometimes', 'required', 'string', 'min:15', 'max:5000'],
            'category_id' => [
                'sometimes',
                'required',
                'integer',
                Rule::exists('categories', 'id')->where('is_active', true),
            ],
            'priority' => ['sometimes', 'required', Rule::in(['low', 'medium', 'high', 'critical'])],
            'contact_phone' => ['sometimes', 'required', 'string', new ValidPhoneNumber()],
            'preferred_support_method' => ['sometimes', 'nullable', Rule::in(['remote', 'physical', 'no_preference'])],
        ];
    }
}
