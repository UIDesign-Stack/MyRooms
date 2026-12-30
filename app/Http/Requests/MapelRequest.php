<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Dipakai untuk tambah (store) dan ubah (update) mapel
class MapelRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'kode' => strtoupper(trim((string) $this->input('kode'))),
            'nama' => trim((string) $this->input('nama')),
        ]);
    }

    public function rules(): array
    {
        // Bernilai null saat menambah mapel baru
        $mapel = $this->route('mapel');
        $semesterId = $mapel?->semester_id ?? $this->input('semester_id');

        $aturan = [
            'kode' => [
                'required', 'string', 'max:5',
                Rule::unique('mapel', 'kode')->where('semester_id', $semesterId)->ignore($mapel?->id),
            ],
            'nama' => ['required', 'string', 'max:100'],
            'jam_per_minggu' => ['nullable', 'integer', 'between:1,20'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'aktif' => ['sometimes', 'boolean'],
        ];

        if (! $mapel) {
            $aturan['semester_id'] = ['required', 'exists:semester,id'];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return [
            'kode.unique' => 'Kode ini sudah dipakai di semester tersebut.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'semester_id.required' => 'Pilih semester.',
        ];
    }
}