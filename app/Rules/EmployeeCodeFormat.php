<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class EmployeeCodeFormat implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/\AEMP-[A-Z0-9]{10}\z/', $value) !== 1) {
            $fail('The employee code must start with EMP- and contain exactly 10 uppercase letters or digits after the prefix.');
        }
    }
}
