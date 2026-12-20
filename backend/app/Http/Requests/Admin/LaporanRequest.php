<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Config;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class LaporanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'periode' => ['nullable', Rule::in(['hari_ini', '7_hari', 'semester', 'kustom'])],
            'tanggal_mulai' => ['required_if:periode,kustom', 'nullable', 'date_format:Y-m-d'],
            'tanggal_selesai' => ['required_if:periode,kustom', 'nullable', 'date_format:Y-m-d', 'after_or_equal:tanggal_mulai'],
            'room_id' => ['nullable', 'integer', 'exists:rooms,id'],
            'format' => ['nullable', Rule::in(['xlsx', 'pdf'])],
        ];
    }

    /**
     * Rentang kustom tidak boleh lebih panjang dari satu semester (rentang dibaca dari konfigurasi).
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if ($this->input('periode') !== 'kustom' || $validator->errors()->hasAny(['tanggal_mulai', 'tanggal_selesai'])) {
                return;
            }

            $semesterMulai = Carbon::parse((string) Config::get('smartspace.semester.mulai', '2026-09-07'));
            $semesterSelesai = Carbon::parse((string) Config::get('smartspace.semester.selesai', '2027-01-22'));
            $batasHari = (int) round($semesterMulai->diffInDays($semesterSelesai)) + 1;

            $hari = (int) round(Carbon::parse($this->input('tanggal_mulai'))->diffInDays(Carbon::parse($this->input('tanggal_selesai')))) + 1;

            if ($hari > $batasHari) {
                $validator->errors()->add('tanggal_selesai', "Rentang laporan maksimal satu semester ({$batasHari} hari)");
            }
        });
    }

    public function messages(): array
    {
        return [
            'periode.in' => 'Periode tidak valid',
            'tanggal_mulai.required_if' => 'Tanggal mulai wajib diisi untuk rentang kustom',
            'tanggal_mulai.date_format' => 'Format tanggal mulai tidak valid (TTTT-BB-HH)',
            'tanggal_selesai.required_if' => 'Tanggal selesai wajib diisi untuk rentang kustom',
            'tanggal_selesai.date_format' => 'Format tanggal selesai tidak valid (TTTT-BB-HH)',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai',
            'room_id.integer' => 'Ruangan tidak valid',
            'room_id.exists' => 'Ruangan tidak ditemukan',
            'format.in' => 'Format laporan tidak valid',
        ];
    }
}
