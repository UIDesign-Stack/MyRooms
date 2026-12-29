<?php

namespace App\Providers;

use App\Models\Materi;
use App\Models\PengumpulanTugas;
use App\Models\PercobaanUjian;
use App\Models\Siswa;
use App\Models\Tugas;
use App\Models\Ujian;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\ServiceProvider;

class NotifikasiServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Daftar pengguna online (hanya id yang dibagikan)
        Broadcast::channel('online', fn (User $user) => ['id' => $user->id]);

        // Materi, tugas, ujian: saat baru diterbitkan
        $this->saatTerbit(Materi::class, 'Materi baru', 'siswa.materi.index');
        $this->saatTerbit(Tugas::class, 'Tugas baru', 'siswa.tugas.index');
        $this->saatTerbit(Ujian::class, 'Ujian baru', 'siswa.ujian.index');

        PengumpulanTugas::saved(function (PengumpulanTugas $p) {
            $baru = $p->wasRecentlyCreated;

            // Siswa mengumpulkan
            if (($baru || $p->wasChanged('dikumpulkan_pada')) && ($p->file_path || $p->jawaban_teks)) {
                $this->nanti(fn () => $this->keGuru(
                    'Tugas dikumpulkan',
                    $this->namaSiswa($p->siswa_id) . ': ' . $p->tugas->judul,
                    route('admin.tugas.nilai', $p->tugas_id)
                ));
            }

            // Nilai tugas keluar
            if ($p->nilai !== null && ($baru || $p->wasChanged('nilai'))) {
                $this->nanti(fn () => $this->keSiswa($p->siswa_id, 'Nilai tugas keluar', $p->tugas->judul, route('siswa.tugas.index')));
            }
        });

        PercobaanUjian::saved(function (PercobaanUjian $p) {
            if ($p->wasChanged('status') && $p->status === 'selesai') {
                $this->nanti(fn () => $this->keGuru(
                    'Ujian selesai',
                    $this->namaSiswa($p->siswa_id) . ': ' . $p->ujian->judul,
                    route('admin.ujian.hasil', $p->ujian_id)
                ));
            }

            if ($p->nilai_akhir !== null && ($p->wasRecentlyCreated || $p->wasChanged('nilai_akhir'))) {
                $this->nanti(function () use ($p) {
                    if ($p->ujian->tampilkan_nilai) {
                        $this->keSiswa($p->siswa_id, 'Nilai ujian keluar', $p->ujian->judul, route('siswa.nilai.index'));
                    }
                });
            }
        });
    }

    private function saatTerbit(string $model, string $judul, string $route): void
    {
        $kirim = fn ($m) => $this->nanti(function () use ($m, $judul, $route) {
            $ids = Siswa::where('aktif', true)->whereIn('kelas_id', $m->kelas()->pluck('kelas.id'))->pluck('user_id');
            Notification::send(User::whereIn('id', $ids)->get(), new Pemberitahuan($judul, $m->judul, route($route)));
        });

        $model::created(fn ($m) => $m->diterbitkan && $kirim($m));
        $model::updated(fn ($m) => $m->diterbitkan && $m->wasChanged('diterbitkan') && $kirim($m));
    }

    // Menunggu transaksi selesai (kelas sudah tersimpan). Gagal kirim tidak menggagalkan penyimpanan.
    private function nanti(callable $aksi): void
    {
        DB::afterCommit(fn () => rescue($aksi));
    }

    private function keSiswa(int $siswaId, string $judul, string $isi, string $url): void
    {
        Siswa::find($siswaId)?->user->notify(new Pemberitahuan($judul, $isi, $url));
    }

    private function keGuru(string $judul, string $isi, string $url): void
    {
        Notification::send(User::role('admin')->get(), new Pemberitahuan($judul, $isi, $url));
    }

    private function namaSiswa(int $siswaId): string
    {
        return Siswa::find($siswaId)?->user->name ?? 'Siswa';
    }
}
