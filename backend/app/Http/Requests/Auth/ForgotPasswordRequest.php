<?php

namespace App\Http\Requests\Auth;

use App\Http\Requests\BaseApiFormRequest;

class ForgotPasswordRequest extends BaseApiFormRequest
{
    protected array $emailFields = ['email'];

    public function authorize(): bool
    {
        return true;
    }

    /**
     * Only validate format (never use exists:users to prevent email enumeration).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'lowercase', 'email:rfc', 'max:190'],
        ];
    }
}
