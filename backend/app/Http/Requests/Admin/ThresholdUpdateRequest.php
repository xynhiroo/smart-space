<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ThresholdUpdateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user('admin') !== null;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'empty_min_occupied_minutes' => ['required', 'integer', 'min:10', 'max:120', 'multiple_of:10'],
            'outside_schedule_min_minutes' => ['required', 'integer', 'min:10', 'max:180', 'multiple_of:10'],
            'utilization_low_max' => ['required', 'integer', 'min:1', 'max:98'],
            'utilization_medium_max' => ['required', 'integer', 'gt:utilization_low_max', 'max:99'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'empty_min_occupied_minutes.required' => 'Batas minimum terisi untuk sesi terjadwal wajib diisi.',
            'empty_min_occupied_minutes.integer' => 'Batas minimum terisi harus berupa bilangan bulat.',
            'empty_min_occupied_minutes.min' => 'Batas minimum terisi minimal 10 menit.',
            'empty_min_occupied_minutes.max' => 'Batas minimum terisi maksimal 120 menit.',
            'empty_min_occupied_minutes.multiple_of' => 'Batas minimum terisi harus merupakan kelipatan 10 menit.',
            'outside_schedule_min_minutes.required' => 'Durasi minimum pemakaian di luar jadwal wajib diisi.',
            'outside_schedule_min_minutes.integer' => 'Durasi minimum pemakaian di luar jadwal harus berupa bilangan bulat.',
            'outside_schedule_min_minutes.min' => 'Durasi minimum pemakaian di luar jadwal minimal 10 menit.',
            'outside_schedule_min_minutes.max' => 'Durasi minimum pemakaian di luar jadwal maksimal 180 menit.',
            'outside_schedule_min_minutes.multiple_of' => 'Durasi minimum pemakaian di luar jadwal harus merupakan kelipatan 10 menit.',
            'utilization_low_max.required' => 'Batas atas kategori utilisasi Rendah wajib diisi.',
            'utilization_low_max.integer' => 'Batas atas kategori Rendah harus berupa bilangan bulat.',
            'utilization_low_max.min' => 'Batas atas kategori Rendah minimal 1%.',
            'utilization_low_max.max' => 'Batas atas kategori Rendah maksimal 98%.',
            'utilization_medium_max.required' => 'Batas atas kategori utilisasi Sedang wajib diisi.',
            'utilization_medium_max.integer' => 'Batas atas kategori Sedang harus berupa bilangan bulat.',
            'utilization_medium_max.gt' => 'Batas atas kategori Sedang harus lebih besar dari batas atas kategori Rendah.',
            'utilization_medium_max.max' => 'Batas atas kategori Sedang maksimal 99%.',
        ];
    }
}
