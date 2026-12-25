<?php

namespace App\ValidationRules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class AvailablePostgresNameRule implements ValidationRule
{
    private const RESERVED = '/\A(?:postgres|template[01]|vito_(?:replica|upgrade)_.*)\z/';

    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (preg_match(self::RESERVED, (string) $value) === 1) {
            $fail('This name is reserved by PostgreSQL or by the panel.');
        }
    }
}
