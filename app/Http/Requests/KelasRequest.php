<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Dipakai untuk tambah (store) dan ubah (update) kelas
class KelasRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nama' => trim((string) $this->input('nama'))]);
    }

    public function rules(): array
    {
        // Bernilai null saat menambah kelas baru
        $kelas = $this->route('kelas');

        return [
            'nama' => ['required', 'string', 'max:30', Rule::unique('kelas', 'nama')->ignore($kelas?->id)],
        ];
    }
}