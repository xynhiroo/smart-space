<?php

namespace App\Http\Requests\Admin;

use App\Models\Schedule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class ScheduleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Terima jam berformat JJ:MM:DD dan jadikan JJ:MM.
     */
    protected function prepareForValidation(): void
    {
        $potong = fn ($nilai) => is_string($nilai) && preg_match('/^\d{2}:\d{2}:\d{2}$/', $nilai)
            ? substr($nilai, 0, 5)
            : $nilai;

        $this->merge([
            'jam_mulai' => $potong($this->input('jam_mulai')),
            'jam_selesai' => $potong($this->input('jam_selesai')),
        ]);
    }

    public function rules(): array
    {
        return [
            'room_id' => ['required', 'integer', Rule::exists('rooms', 'id')],
            'hari' => ['required', Rule::in(Schedule::HARI)],
            'jam_mulai' => ['required', 'date_format:H:i'],
            'jam_selesai' => ['required', 'date_format:H:i', 'after:jam_mulai'],
            'mata_kuliah' => ['required', 'string', 'max:255'],
            'kelas' => ['nullable', 'string', 'max:50'],
            'dosen' => ['nullable', 'string', 'max:100'],
            'shift' => ['nullable', 'string', 'max:20'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($validator->errors()->hasAny(['room_id', 'hari', 'jam_mulai', 'jam_selesai'])) {
                return;
            }

            $jamMulai = (string) $this->input('jam_mulai');
            $jamSelesai = (string) $this->input('jam_selesai');

            if ($jamMulai < '07:00' || $jamSelesai > '23:00') {
                $validator->errors()->add(
                    'jam_mulai',
                    'Jam jadwal harus berada dalam rentang operasional 07:00–23:00 WIB.'
                );

                return;
            }

            if ((int) substr($jamMulai, 3, 2) % 10 !== 0 || (int) substr($jamSelesai, 3, 2) % 10 !== 0) {
                $validator->errors()->add(
                    'jam_mulai',
                    'Jam mulai dan jam selesai harus kelipatan 10 menit.'
                );

                return;
            }

            if ($jamMulai < '17:10' && $jamSelesai > '17:00') {
                $validator->errors()->add(
                    'jam_mulai',
                    'Jadwal tidak boleh melewati waktu jeda kampus pukul 17.00–17.10 WIB.'
                );

                return;
            }

            $bentrok = Schedule::cariBentrok(
                (int) $this->input('room_id'),
                (string) $this->input('hari'),
                (string) $this->input('jam_mulai'),
                (string) $this->input('jam_selesai'),
                $this->route('schedule')?->id,
            );

            if ($bentrok !== null) {
                $validator->errors()->add(
                    'jam_mulai',
                    'Jadwal bertumpuk dengan '.$bentrok->mata_kuliah.' ('
                    .substr($bentrok->jam_mulai, 0, 5).' - '.substr($bentrok->jam_selesai, 0, 5)
                    .') pada ruangan dan hari yang sama'
                );
            }
        });
    }

    public function messages(): array
    {
        return [
            'room_id.required' => 'Ruangan wajib dipilih',
            'room_id.integer' => 'Ruangan tidak valid',
            'room_id.exists' => 'Ruangan tidak ditemukan',
            'hari.required' => 'Hari wajib dipilih',
            'hari.in' => 'Hari tidak valid',
            'jam_mulai.required' => 'Jam mulai wajib diisi',
            'jam_mulai.date_format' => 'Format jam mulai tidak valid (JJ:MM)',
            'jam_selesai.required' => 'Jam selesai wajib diisi',
            'jam_selesai.date_format' => 'Format jam selesai tidak valid (JJ:MM)',
            'jam_selesai.after' => 'Jam selesai harus setelah jam mulai',
            'mata_kuliah.required' => 'Mata kuliah wajib diisi',
        ];
    }
}
