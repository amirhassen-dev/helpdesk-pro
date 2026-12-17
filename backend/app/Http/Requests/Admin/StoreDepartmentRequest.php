<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseApiFormRequest;

class StoreDepartmentRequest extends BaseApiFormRequest
{
    protected array $singleLineTextFields = ['name'];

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
            'name' => ['required', 'string', 'min:2', 'max:100', 'unique:departments,name'],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
