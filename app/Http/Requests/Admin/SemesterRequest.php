<?php

namespace App\Http\Requests\Admin;

use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Dipakai untuk tambah (store) dan ubah (update) semester
class SemesterRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['tahun_ajaran' => trim((string) $this->input('tahun_ajaran'))]);
    }

    public function rules(): array
    {
        // Bernilai null saat menambah semester baru
        $semester = $this->route('semester');

        return [
            'tahun_ajaran' => ['bail', 'required', 'regex:/^\d{4}\/\d{4}$/', $this->tahunBerurutan()],
            'jenis' => [
                'required',
                Rule::in(['ganjil', 'genap']),
                Rule::unique('semester', 'jenis')
                    ->where(fn ($q) => $q->where('tahun_ajaran', $this->input('tahun_ajaran')))
                    ->ignore($semester?->id),
            ],
            'aktif' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'tahun_ajaran.regex' => 'Format harus seperti 2026/2027.',
            'jenis.unique' => 'Semester ini sudah ada.',
        ];
    }

    private function tahunBerurutan(): Closure
    {
        return function (string $attribute, mixed $value, Closure $fail): void {
            [$awal, $akhir] = array_map('intval', explode('/', $value));

            if ($akhir !== $awal + 1) {
                $fail('Tahun kedua harus satu tahun setelah tahun pertama, misalnya 2026/2027.');
            }
        };
    }
}