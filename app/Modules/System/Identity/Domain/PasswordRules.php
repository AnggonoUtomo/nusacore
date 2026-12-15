<?php

namespace App\Modules\System\Identity\Domain;

class PasswordRules
{
    public static function rules(): array
    {
        return ['required', 'string', 'min:12', 'max:72', function ($attribute, $value, $fail): void {
            if (is_string($value) && (strlen($value) > 72 || str_contains($value, "\0"))) {
                $fail('Kata sandi maksimal 72 bita dan tidak boleh memuat karakter nol.');
            }
        }, 'regex:/^(?=.*[a-z])(?=.*[A-Z])(?=.*[0-9])(?=.*[^a-zA-Z0-9]).+$/sD'];
    }
}
