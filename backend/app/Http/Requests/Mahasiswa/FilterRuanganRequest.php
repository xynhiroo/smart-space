<?php

namespace App\Http\Requests\Mahasiswa;

use App\Services\StatusRuangService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FilterRuanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Isian kosong atau spasi saja dianggap tidak ada filter.
     */
    protected function prepareForValidation(): void
    {
        foreach (['cari', 'lokasi', 'status'] as $kunci) {
            $nilai = $this->input($kunci);

            if (is_string($nilai)) {
                $nilai = trim($nilai);
                $this->merge([$kunci => $nilai === '' ? null : $nilai]);
            }
        }
    }

    public function rules(): array
    {
        return [
            'cari' => ['nullable', 'string', 'max:50'],
            'lokasi' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(array_keys(StatusRuangService::LABEL_STATUS))],
        ];
    }

    public function messages(): array
    {
        return [
            'cari.max' => 'Kata pencarian terlalu panjang (maksimal 50 karakter)',
            'cari.string' => 'Kata pencarian tidak valid',
            'lokasi.max' => 'Lokasi tidak valid',
            'lokasi.string' => 'Lokasi tidak valid',
            'status.in' => 'Status tidak valid',
        ];
    }
}
