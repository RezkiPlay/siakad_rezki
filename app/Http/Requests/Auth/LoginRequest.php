<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'min:3', 'max:255'],
            'password'   => ['required', 'string', 'min:6'],
            'remember'   => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'NIM / NIDN / Email wajib diisi.',
            'identifier.min'      => 'Identifier minimal 3 karakter.',
            'password.required'   => 'Password wajib diisi.',
            'password.min'        => 'Password minimal 6 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['identifier' => trim($this->identifier ?? '')]);
    }
}
