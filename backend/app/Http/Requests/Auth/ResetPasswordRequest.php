<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseApiFormRequest;

class ResetPasswordRequest extends BaseApiFormRequest
{
    protected array $emailFields = ['email'];

    protected array $singleLineTextFields = ['token'];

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
            'token' => ['required', 'string'],
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:190'],
            'password' => ['required', 'string', 'min:8', 'max:64', 'confirmed', $this->strongPasswordRule()],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return $this->passwordValidationMessages();
    }
}
