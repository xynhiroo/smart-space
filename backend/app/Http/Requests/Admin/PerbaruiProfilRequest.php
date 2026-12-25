<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PerbaruiProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama' => ['required', 'string', 'max:100'],
            'email' => [
                'required',
                'string',
                'email',
                'regex:/^[^@\s]+@[^@\s]+\.[^@\s]+$/',
                'max:100',
                Rule::unique('admin_accounts', 'email')->ignore($this->user('admin')?->getKey()),
            ],
            'current_password' => ['nullable', 'string'],
        ];
    }

    /**
     * Kata sandi saat ini wajib hanya bila email berubah (diperiksa benar atau salahnya di service).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $admin = $this->user('admin');

            if ($admin === null || $validator->errors()->has('email')) {
                return;
            }

            $emailBerubah = Str::lower(trim((string) $this->input('email'))) !== Str::lower($admin->email);

            if ($emailBerubah && (string) $this->input('current_password') === '') {
                $validator->errors()->add('current_password', 'Kata sandi saat ini wajib diisi untuk mengubah email');
            }
        });
    }

    public function messages(): array
    {
        return [
            'nama.required' => 'Nama wajib diisi',
            'nama.max' => 'Nama maksimal 100 karakter',
            'email.required' => 'Email wajib diisi',
            'email.email' => 'Format email tidak valid',
            'email.regex' => 'Format email tidak valid',
            'email.max' => 'Email maksimal 100 karakter',
            'email.unique' => 'Email sudah dipakai akun lain',
        ];
    }
}
