<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Dipakai untuk tambah (store) dan ubah (update) siswa
class SiswaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['nis' => trim((string) $this->input('nis'))]);
    }

    public function rules(): array
    {
        // Bernilai null saat menambah siswa baru
        $siswa = $this->route('siswa');

        $aturan = [
            'nama' => ['required', 'string', 'max:255'],
            'nis' => [
                'required', 'string', 'max:30',
                Rule::unique('siswa', 'nis')->ignore($siswa?->id),
                Rule::unique('users', 'username')->ignore($siswa?->user_id),
            ],
            'jenis_kelamin' => ['required', Rule::in(['L', 'P'])],
            'kelas_id' => ['required', 'exists:kelas,id'],
            'tempat_lahir' => ['nullable', 'string', 'max:100'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'nama_wali' => ['nullable', 'string', 'max:255'],
            'hp_wali' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]+$/'],
            'alamat' => ['nullable', 'string', 'max:1000'],
            'foto' => ['nullable', 'image', 'mimes:jpg,jpeg,png', 'max:2048'],
            'hapus_foto' => ['sometimes', 'boolean'],
            'password' => ['nullable', 'string', 'min:8'],
            'aktif' => ['sometimes', 'boolean'],
        ];

        // Email hanya diisi saat menambah siswa
        if (! $siswa) {
            $aturan['email'] = ['nullable', 'email', 'max:255', 'unique:users,email'];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return ['email.unique' => 'Email sudah dipakai.'];
    }
}