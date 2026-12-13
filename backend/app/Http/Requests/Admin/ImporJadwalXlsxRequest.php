<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImporJadwalXlsxRequest extends FormRequest
{
    protected $redirectRoute = 'admin.schedules.index';

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'berkas_xlsx' => [
                'required',
                'file',
                'mimes:xlsx',
                'max:2048',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'berkas_xlsx.required' => 'Berkas XLSX wajib dipilih.',
            'berkas_xlsx.file' => 'Unggahan harus berupa berkas yang valid.',
            'berkas_xlsx.mimes' => 'Format berkas harus .xlsx.',
            'berkas_xlsx.max' => 'Ukuran berkas maksimal 2 MB.',
        ];
    }
}
