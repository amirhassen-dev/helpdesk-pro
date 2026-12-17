<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPhoneNumber implements ValidationRule
{
    /**
     * Normalize spacing/punctuation and convert local Ethiopian 09/07/011 formats to +251...
     */
    public static function normalize(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $cleaned = preg_replace('/[\s\-\(\)\.]+/', '', trim($value)) ?? '';

        if ($cleaned === '') {
            return null;
        }

        if (preg_match('/^0([79]\d{8}|11\d{7}|[2-5]\d{8})$/', $cleaned, $matches)) {
            return '+251'.$matches[1];
        }

        return $cleaned;
    }

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('Please enter a valid Ethiopian (+2519/7..., 09/07...) or international phone number.');

            return;
        }

        $normalized = self::normalize($value);

        if ($normalized === null) {
            $fail('Please enter a valid Ethiopian (+2519/7..., 09/07...) or international phone number.');

            return;
        }

        $isEthiopian = (bool) preg_match('/^\+251(?:[79]\d{8}|11\d{7}|[2-5]\d{8})$/', $normalized);
        $isInternational = (bool) preg_match('/^\+(?!251)[1-9]\d{9,14}$/', $normalized);

        if (! $isEthiopian && ! $isInternational) {
            $fail('Please enter a valid Ethiopian (+2519/7..., 09/07...) or international phone number.');
        }
    }
}
