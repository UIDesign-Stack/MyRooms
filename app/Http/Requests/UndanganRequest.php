<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UndanganRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $siswa = $this->input('peran') === 'siswa';

        return [
            'peran' => ['required', Rule::in(['admin', 'siswa'])],
            'nama' => ['required', 'string', 'max:255'],
            'username' => ['required', 'alpha_dash', 'max:30', 'unique:users,username', 'unique:siswa,nis', 'unique:invitations,username'],
            'kelas_id' => [Rule::requiredIf($siswa), 'nullable', 'exists:kelas,id'],
            'jenis_kelamin' => [Rule::requiredIf($siswa), 'nullable', Rule::in(['L', 'P'])],
            'email' => ['nullable', 'email', 'unique:users,email'],
        ];
    }

    public function messages(): array
    {
        return [
            'username.unique' => 'NIS atau username sudah terdaftar atau sudah diundang.',
            'email.unique' => 'Email sudah dipakai.',
        ];
    }
}