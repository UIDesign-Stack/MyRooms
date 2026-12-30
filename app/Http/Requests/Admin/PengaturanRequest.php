<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

class PengaturanRequest extends FormRequest
{
    public const TEKS = [
        'nama_sekolah', 'npsn', 'alamat_sekolah',
        'kepala_sekolah', 'nip_kepala_sekolah',
        'nama_guru', 'nip_guru',
    ];

    public const KKM = ['kkm_x', 'kkm_xi', 'kkm_xii'];

    public const BOBOT = ['bobot_tugas', 'bobot_ujian_harian', 'bobot_uts', 'bobot_uas'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'nama_sekolah' => ['required', 'string', 'max:150'],
            'npsn' => ['nullable', 'string', 'max:20'],
            'alamat_sekolah' => ['nullable', 'string', 'max:255'],
            'kepala_sekolah' => ['nullable', 'string', 'max:150'],
            'nip_kepala_sekolah' => ['nullable', 'string', 'max:30'],
            'nama_guru' => ['nullable', 'string', 'max:150'],
            'nip_guru' => ['nullable', 'string', 'max:30'],
            ...array_fill_keys(self::KKM, ['required', 'integer', 'between:1,100']),
            ...array_fill_keys(self::BOBOT, ['required', 'integer', 'between:0,100']),
        ];
    }

    public function messages(): array
    {
        return [
            'nama_sekolah.required' => 'Nama sekolah wajib diisi.',
            '*.required' => 'Wajib diisi.',
            'kkm_x.between' => 'KKM harus antara 1 sampai 100.',
            'kkm_xi.between' => 'KKM harus antara 1 sampai 100.',
            'kkm_xii.between' => 'KKM harus antara 1 sampai 100.',
            '*.between' => 'Harus antara 0 sampai 100.',
        ];
    }

    // Total bobot baru dicek setelah tiap kolom lolos validasi
    protected function passedValidation(): void
    {
        $jumlah = array_sum(array_map(fn ($k) => (int) $this->input($k), self::BOBOT));

        if ($jumlah !== 100) {
            throw ValidationException::withMessages([
                'bobot' => "Jumlah bobot harus tepat 100%. Sekarang {$jumlah}%.",
            ]);
        }
    }
}