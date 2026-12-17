<?php

namespace App\Http\Requests\ServiceLocations;

use App\Http\Requests\BaseApiFormRequest;

class UpdateServiceLocationRequest extends BaseApiFormRequest
{
    protected array $singleLineTextFields = ['city', 'sub_city', 'woreda', 'house_number'];

    protected array $multiLineTextFields = ['address', 'additional_information'];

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
            'city' => ['required', 'string', 'min:2', 'max:255'],
            'sub_city' => ['required', 'string', 'min:2', 'max:255'],
            'woreda' => ['nullable', 'string', 'max:255'],
            'house_number' => ['nullable', 'string', 'max:255'],
            'address' => ['required', 'string', 'min:2', 'max:255'],
            'additional_information' => ['nullable', 'string', 'max:255'],
        ];
    }
}
