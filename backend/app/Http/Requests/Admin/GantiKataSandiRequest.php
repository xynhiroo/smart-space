<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class GantiKataSandiRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string'],
            'password' => [
                'required',
                'string',
                'min:8',
                'regex:/^(?=.*[A-Za-z])(?=.*\d).+$/',
                'different:current_password',
            ],
            'password_confirmation' => ['required', 'string', 'same:password'],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Kata sandi saat ini wajib diisi',
            'password.required' => 'Kata sandi baru wajib diisi',
            'password.min' => 'Kata sandi baru minimal 8 karakter',
            'password.regex' => 'Kata sandi baru harus memuat huruf dan angka',
            'password.different' => 'Kata sandi baru tidak boleh sama dengan kata sandi saat ini',
            'password_confirmation.required' => 'Konfirmasi kata sandi baru wajib diisi',
            'password_confirmation.same' => 'Konfirmasi tidak sama dengan kata sandi baru',
        ];
    }
}
