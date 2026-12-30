<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\Concerns\MemeriksaKelasMapel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\ValidationException;

// Dipakai untuk tambah (store) dan ubah (update) tugas
class TugasRequest extends FormRequest
{
    use MemeriksaKelasMapel;

    private ?bool $terkunci = null;

    public function authorize(): bool
    {
        return true;
    }

    // Sudah ada siswa yang mengumpulkan: mapel dan kelas dikunci
    public function terkunci(): bool
    {
        return $this->terkunci ??= (bool) $this->route('tugas')?->pengumpulan()->exists();
    }

    public function rules(): array
    {
        $aturan = [
            'judul' => ['required', 'string', 'max:200'],
            'mapel_id' => ['required', 'exists:mapel,id'],
            'kelas_ids' => ['required', 'array', 'min:1'],
            'kelas_ids.*' => ['integer', 'exists:kelas,id'],
            'instruksi' => ['nullable', 'string', 'max:10000'],
            'tanggal' => ['required', 'date_format:Y-m-d'],
            'jam' => ['required', 'date_format:H:i'],
            'nilai_maks' => ['required', 'integer', 'between:1,1000'],
            'izinkan_terlambat' => ['sometimes', 'boolean'],
            'kumpul_file' => ['sometimes', 'boolean'],
            'kumpul_teks' => ['sometimes', 'boolean'],
            'diterbitkan' => ['sometimes', 'boolean'],
            'lampiran' => ['nullable', 'file', 'mimes:pdf,doc,docx,jpg,jpeg,png', 'max:10240'],
        ];

        if ($this->terkunci()) {
            unset($aturan['mapel_id'], $aturan['kelas_ids'], $aturan['kelas_ids.*']);
        }
        if ($this->route('tugas')) {
            $aturan['hapus_lampiran'] = ['sometimes', 'boolean'];
        }

        return $aturan;
    }

    public function messages(): array
    {
        return [
            'mapel_id.required' => 'Pilih mata pelajaran.',
            'kelas_ids.required' => 'Pilih minimal satu kelas.',
            'kelas_ids.min' => 'Pilih minimal satu kelas.',
            'tanggal.required' => 'Pilih batas tanggal.',
            'nilai_maks.between' => 'Nilai maksimal harus antara 1 sampai 1000.',
            'lampiran.mimes' => 'Lampiran harus berformat PDF, Word, atau gambar (JPG/PNG).',
            'lampiran.max' => 'Ukuran lampiran maksimal 10 MB.',
            'lampiran.uploaded' => 'Lampiran gagal diunggah. Ukurannya mungkin melebihi batas server (upload_max_filesize di php.ini).',
        ];
    }

    protected function passedValidation(): void
    {
        if (! $this->boolean('kumpul_file') && ! $this->boolean('kumpul_teks')) {
            throw ValidationException::withMessages(['kumpul_file' => 'Pilih minimal satu cara pengumpulan.']);
        }

        $this->periksaNilaiMaks();

        if (! $this->terkunci()) {
            $this->pastikanKelasMapel($this->input('mapel_id'), $this->input('kelas_ids'));
        }
    }

    // Nilai maksimal tidak boleh lebih kecil dari nilai tertinggi yang sudah diberikan
    private function periksaNilaiMaks(): void
    {
        $tertinggi = (float) $this->route('tugas')?->pengumpulan()->max('nilai');

        if ($this->route('tugas') && (float) $this->input('nilai_maks') < $tertinggi) {
            throw ValidationException::withMessages([
                'nilai_maks' => "Nilai maksimal tidak boleh lebih kecil dari nilai tertinggi yang sudah diberikan ({$tertinggi}).",
            ]);
        }
    }
}