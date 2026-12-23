<?php

namespace App\Http\Requests\Admin;

use App\Services\LaporanService;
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
            'room_ids' => ['nullable', 'array'],
            'room_ids.*' => ['integer', 'exists:rooms,id'],
            'isi' => ['nullable', 'array'],
            'isi.*' => [Rule::in(LaporanService::SEMUA_ISI)],
            'isi_submitted' => ['nullable', 'in:0,1'],
            'format' => ['nullable', Rule::in(['xlsx', 'pdf'])],
        ];
    }

    /**
     * Rentang kustom tidak boleh lebih panjang dari satu semester, dan minimal 1 isi laporan harus dipilih
     * bila pengguna mengirimkan pilihan checkbox secara eksplisit.
     */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (
                ($this->boolean('isi_submitted') || $this->has('isi'))
                && count($this->isiInput()) === 0
            ) {
                $validator->errors()->add('isi', 'Pilih minimal satu isi laporan untuk ditampilkan atau diunduh.');
            }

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
            'room_ids.array' => 'Daftar ruangan tidak valid',
            'room_ids.*.integer' => 'Ruangan tidak valid',
            'room_ids.*.exists' => 'Ruangan tidak ditemukan',
            'isi.array' => 'Pilihan isi laporan tidak valid',
            'isi.*.in' => 'Pilihan isi laporan tidak valid',
            'format.in' => 'Format laporan tidak valid',
        ];
    }

    /**
     * Mengembalikan daftar ID ruangan terpilih, atau null bila seluruh ruangan dipilih.
     *
     * @return array<int, int>|null
     */
    public function roomIds(): ?array
    {
        $rawIds = $this->validated('room_ids');
        if (is_array($rawIds) && count($rawIds) > 0) {
            return array_values(array_unique(array_map('intval', $rawIds)));
        }

        $single = $this->validated('room_id');
        if ($single !== null) {
            return [(int) $single];
        }

        return null;
    }

    /**
     * Mengembalikan daftar isi laporan terpilih. Bila tidak dikirim sama sekali (kompatibilitas lama),
     * seluruh bagian diaktifkan.
     *
     * @return array<int, string>
     */
    public function isiLaporan(): array
    {
        if (! $this->boolean('isi_submitted') && ! $this->has('isi')) {
            return LaporanService::SEMUA_ISI;
        }

        return $this->isiInput();
    }

    /**
     * @return array<int, string>
     */
    private function isiInput(): array
    {
        $raw = $this->input('isi', []);
        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(
            $raw,
            fn ($item): bool => is_string($item) && in_array($item, LaporanService::SEMUA_ISI, true)
        )));
    }
}
