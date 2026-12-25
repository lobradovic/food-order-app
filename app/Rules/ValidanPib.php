<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class ValidanPib implements ValidationRule
{
    /**
     * PIB ima 9 cifara, a poslednja je kontrolna (ISO 7064, MOD 11,10).
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || ! preg_match('/^\d{9}$/D', $value)) {
            $fail('PIB mora imati tačno 9 cifara.');

            return;
        }

        $ostatak = 10;

        for ($i = 0; $i < 8; $i++) {
            $ostatak = ($ostatak + (int) $value[$i]) % 10 ?: 10;
            $ostatak = ($ostatak * 2) % 11;
        }

        if ((11 - $ostatak) % 10 !== (int) $value[8]) {
            $fail('PIB nije ispravan. Proverite da li ste dobro uneli sve cifre.');
        }
    }
}
