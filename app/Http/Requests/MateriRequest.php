<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\MemeriksaKelasMapel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

// Dipakai untuk tambah (store) dan ubah (update) materi
class MateriRequest extends FormRequest
{
    use MemeriksaKelasMapel;

    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'judul' => trim((string) $this->input('judul')),
            'url' => trim((string) $this->input('url')),
        ]);
    }

    public function rules(): array
    {
        // Bernilai null saat menambah materi baru
        $lama = $this->route('materi');
        $jenis = $this->input('jenis');
        $perluFile = $jenis === 'file' && ! ($lama && $lama->jenis === 'file' && $lama->file_path);

        return [
            'judul' => ['required', 'string', 'max:200'],
            'mapel_id' => ['required', 'exists:mapel,id'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'deskripsi' => ['nullable', 'string', 'max:1000'],
            'jenis' => ['required', Rule::in(['file', 'link', 'teks'])],
            'file' => [Rule::requiredIf($perluFile), 'nullable', 'file', 'mimes:pdf,doc,docx', 'max:10240'],
            'url' => [Rule::requiredIf($jenis === 'link'), 'nullable', 'url:http,https', 'max:2048'],
            'isi' => [Rule::requiredIf($jenis === 'teks'), 'nullable', 'string', 'max:200000'],
            'diterbitkan' => ['sometimes', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'mapel_id.required' => 'Pilih mata pelajaran.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'file.required' => 'Pilih file PDF atau Word.',
            'file.mimes' => 'File harus berformat PDF, DOC, atau DOCX.',
            'file.max' => 'Ukuran file maksimal 10 MB.',
            'file.uploaded' => 'File gagal diunggah. Ukurannya mungkin melebihi batas server (upload_max_filesize di php.ini).',
            'url.required' => 'Link wajib diisi.',
            'url.url' => 'Link harus diawali http:// atau https://.',
            'isi.required' => 'Isi materi wajib diisi.',
        ];
    }

    protected function passedValidation(): void
    {
        $this->pastikanKelasMapel($this->input('mapel_id'), $this->input('kelas_ids'));
    }
}