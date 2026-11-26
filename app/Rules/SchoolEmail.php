<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

/** The address must be on the school's email domain (setting: academy.school_email_domain). */
class SchoolEmail implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $domain = strtolower((string) config('academy.school_email_domain'));

        if (! is_string($value) || ! str_ends_with(strtolower($value), '@'.$domain)) {
            $fail('Use your school email address (it ends with @'.$domain.').');
        }
    }
}
