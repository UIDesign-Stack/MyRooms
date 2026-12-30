<?php

namespace App\Services;

use App\Models\Materi;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\Process\Process;

// Urusan file materi: simpan, konversi ke PDF, dan hapus
class FileMateri
{
    public function simpan(UploadedFile $file): array
    {
        $ukuran = $file->getSize();
        $nama = $file->getClientOriginalName();
        $path = $file->store('materi', 'public');

        return [
            'file_path' => $path,
            'file_nama' => $nama,
            'file_ukuran' => $ukuran,
            'pdf_path' => $this->adalahPdf($file) ? null : $this->konversiKePdf($path),
        ];
    }

    public function adalahPdf(UploadedFile $file): bool
    {
        return strtolower($file->getClientOriginalExtension()) === 'pdf';
    }

    public function hapus(Materi $materi): void
    {
        $berkas = array_filter([$materi->file_path, $materi->pdf_path]);
        if ($berkas) {
            Storage::disk('public')->delete($berkas);
        }
    }

    // Konversi Word ke PDF memakai LibreOffice. Gagal bukan masalah, file asli tetap tersimpan.
    private function konversiKePdf(string $path): ?string
    {
        try {
            $disk = Storage::disk('public');
            $disk->makeDirectory('materi-pdf');

            $profil = storage_path('app/libreoffice-profile');
            if (! is_dir($profil)) {
                @mkdir($profil, 0775, true);
            }

            $proses = new Process([
                env('LIBREOFFICE_PATH', 'soffice'),
                '--headless',
                '-env:UserInstallation=file:///' . ltrim(str_replace('\\', '/', $profil), '/'),
                '--convert-to', 'pdf',
                '--outdir', $disk->path('materi-pdf'),
                $disk->path($path),
            ]);
            $proses->setTimeout(90);
            $proses->run();

            $hasil = 'materi-pdf/' . pathinfo($path, PATHINFO_FILENAME) . '.pdf';

            return $proses->isSuccessful() && $disk->exists($hasil) ? $hasil : null;
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}