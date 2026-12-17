<?php

namespace App\Http\Requests;

use App\Rules\ValidPhoneNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\Password;

abstract class BaseApiFormRequest extends FormRequest
{
    /**
     * Fields that should be trimmed and lowercased.
     *
     * @var array<int, string>
     */
    protected array $emailFields = [];

    /**
     * Fields that should be normalized as Ethiopian/international phone numbers.
     *
     * @var array<int, string>
     */
    protected array $phoneFields = [];

    /**
     * Single-line text fields: strip HTML tags, collapse extra spaces, trim.
     *
     * @var array<int, string>
     */
    protected array $singleLineTextFields = [];

    /**
     * Multi-line text fields: strip HTML tags and trim while preserving line breaks.
     *
     * @var array<int, string>
     */
    protected array $multiLineTextFields = [];

    protected function prepareForValidation(): void
    {
        $input = $this->all();
        $updates = [];

        foreach ($this->emailFields as $field) {
            if (array_key_exists($field, $input) && is_string($input[$field])) {
                $cleaned = mb_strtolower(trim($input[$field]), 'UTF-8');
                $updates[$field] = $cleaned === '' ? null : $cleaned;
            }
        }

        foreach ($this->phoneFields as $field) {
            if (array_key_exists($field, $input) && is_string($input[$field])) {
                $updates[$field] = ValidPhoneNumber::normalize($input[$field]);
            }
        }

        foreach ($this->singleLineTextFields as $field) {
            if (array_key_exists($field, $input) && is_string($input[$field])) {
                $updates[$field] = $this->sanitizeSingleLine($input[$field]);
            }
        }

        foreach ($this->multiLineTextFields as $field) {
            if (array_key_exists($field, $input) && is_string($input[$field])) {
                $updates[$field] = $this->sanitizeMultiLine($input[$field]);
            }
        }

        if ($updates !== []) {
            $this->merge($updates);
        }
    }

    protected function sanitizeSingleLine(string $value): ?string
    {
        $stripped = strip_tags($value);
        $collapsed = preg_replace('/\s+/u', ' ', trim($stripped)) ?? trim($stripped);

        return $collapsed === '' ? null : $collapsed;
    }

    protected function sanitizeMultiLine(string $value): ?string
    {
        $stripped = strip_tags($value);
        $trimmed = trim($stripped);

        return $trimmed === '' ? null : $trimmed;
    }

    protected function strongPasswordRule(): Password
    {
        return Password::min(8)
            ->mixedCase()
            ->numbers()
            ->symbols();
    }

    /**
     * Standard readable password validation messages.
     *
     * @return array<string, string>
     */
    protected function passwordValidationMessages(): array
    {
        return [
            'password.min' => 'Password must be at least 8 characters long.',
            'password.max' => 'Password must not exceed 64 characters.',
            'password.confirmed' => 'Password confirmation does not match.',
            'password.mixed' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
            'password.letters' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
            'password.numbers' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
            'password.symbols' => 'Password must contain at least one uppercase letter, one lowercase letter, one number, and one special character.',
        ];
    }
}
