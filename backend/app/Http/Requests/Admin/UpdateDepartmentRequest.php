<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\BaseApiFormRequest;
use Illuminate\Validation\Rule;

class UpdateDepartmentRequest extends BaseApiFormRequest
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
        $departmentId = (int) $this->route('id');

        return [
            'name' => [
                'required',
                'string',
                'min:2',
                'max:100',
                Rule::unique('departments', 'name')->ignore($departmentId),
            ],
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ];
    }
}
