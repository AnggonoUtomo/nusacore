<?php

namespace App\Modules\System\Identity\Http\Requests;

use Laravel\Fortify\Http\Requests\LoginRequest;

class SessionLoginRequest extends LoginRequest
{
    protected function prepareForValidation(): void
    {
        $email = $this->input('email');
        $this->merge(['email' => is_string($email) ? mb_strtolower(trim($email)) : '']);
    }

    public function rules(): array
    {
        return ['email' => 'required|string|email|max:255', 'password' => 'required|string|max:1024', 'remember' => 'sometimes|boolean'];
    }

    public function messages(): array
    {
        return ['email.*' => 'Masukkan email yang sah.', 'password.*' => 'Masukkan kata sandi.', 'remember.*' => 'Pilihan ingat saya tidak sah.'];
    }
}
