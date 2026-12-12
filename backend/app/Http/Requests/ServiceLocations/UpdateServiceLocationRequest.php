<?php

namespace App\Http\Requests\ServiceLocations;

use Illuminate\Foundation\Http\FormRequest;

class UpdateServiceLocationRequest extends FormRequest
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
            'city' => ['required', 'string', 'max:120'],
            'sub_city' => ['required', 'string', 'max:120'],
            'woreda' => ['nullable', 'string', 'max:120'],
            'house_number' => ['nullable', 'string', 'max:120'],
            'address' => ['required', 'string', 'max:500'],
            'additional_information' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
