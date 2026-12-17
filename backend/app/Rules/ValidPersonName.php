<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidPersonName implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value)) {
            $fail('The :attribute may only contain letters, spaces, hyphens, and apostrophes.');

            return;
        }

        $trimmed = trim($value);

        // Require at least one Unicode letter and allow only letters, spaces, hyphens, and apostrophes.
        if (
            ! preg_match('/\p{L}/u', $trimmed) ||
            ! preg_match("/^[\p{L}\s\-']+$/u", $trimmed)
        ) {
            $fail('The :attribute may only contain letters, spaces, hyphens, and apostrophes.');
        }
    }
}
