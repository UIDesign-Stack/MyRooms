<?php

use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\KelasController;
use App\Http\Controllers\Admin\SiswaController;
use App\Http\Controllers\Admin\SemesterController;
use App\Http\Controllers\Admin\MapelController;
use App\Http\Controllers\Admin\AbsensiController;
use App\Http\Controllers\Admin\MateriController;
use App\Http\Controllers\Admin\SoalController;
use App\Http\Controllers\Admin\UjianController;
use App\Http\Controllers\Admin\TugasController;
use App\Http\Controllers\Admin\PengaturanController;
use App\Http\Controllers\ProfileController;
use Illuminate\Foundation\Application;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

Route::get('/', function () {
    return Inertia::render('Welcome', [
        'canLogin' => Route::has('login'),
        'canRegister' => Route::has('register'),
        'laravelVersion' => Application::VERSION,
        'phpVersion' => PHP_VERSION,
    ]);
});

// Satu dashboard untuk semua role
Route::get('/dashboard', function () {
    // Data statistik hanya diambil dan dikirim untuk admin/guru
    if (auth()->user()->hasRole('admin')) {
        return app()->call([app(DashboardController::class), 'index']);
    }

    return app()->call([app(DashboardController::class), 'siswa']);
})->middleware(['auth'])->name('dashboard');


Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::middleware(['auth', 'role:admin'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function () {

        // Dashboard
        // Alamat lama diarahkan ke dashboard tunggal
        Route::get('/dashboard', fn () => redirect()->route('dashboard'))
            ->name('dashboard');

       // Semester
        Route::middleware('permission:semester.kelola')->group(function () {
            Route::get('/semester', [SemesterController::class, 'index'])->name('semester.index');
            Route::get('/semester/tambah', [SemesterController::class, 'create'])->name('semester.create');
            Route::post('/semester', [SemesterController::class, 'store'])->name('semester.store');
            Route::get('/semester/{semester}/ubah', [SemesterController::class, 'edit'])->name('semester.edit');
            Route::put('/semester/{semester}', [SemesterController::class, 'update'])->name('semester.update');
            Route::patch('/semester/{semester}/aktif', [SemesterController::class, 'aktifkan'])->name('semester.aktifkan');
            Route::delete('/semester/{semester}', [SemesterController::class, 'destroy'])->name('semester.destroy');
        });

        // Siswa (sudah terhubung ke database)
        Route::middleware('permission:siswa.kelola')->group(function () {
            Route::get('/siswa', [SiswaController::class, 'index'])->name('siswa.index');
            Route::get('/siswa/tambah', [SiswaController::class, 'create'])->name('siswa.create');
            Route::get('/siswa/templat', [\App\Http\Controllers\Admin\ImporSiswaController::class, 'templat'])->name('siswa.templat');
            Route::post('/siswa/impor', [\App\Http\Controllers\Admin\ImporSiswaController::class, 'impor'])->name('siswa.impor');
            Route::post('/siswa', [SiswaController::class, 'store'])->name('siswa.store');
            Route::get('/siswa/{siswa}/ubah', [SiswaController::class, 'edit'])->name('siswa.edit');
            Route::put('/siswa/{siswa}', [SiswaController::class, 'update'])->name('siswa.update');
            Route::patch('/siswa/{siswa}/status', [SiswaController::class, 'status'])->name('siswa.status');
            Route::delete('/siswa/{siswa}', [SiswaController::class, 'destroy'])->name('siswa.destroy');
            Route::post('/siswa/{siswa}/undang', [\App\Http\Controllers\UndanganController::class, 'untukSiswa'])->name('siswa.undang');
        });

        // Mapel
        Route::middleware('permission:mapel.kelola')->group(function () {
            Route::get('/mapel', [MapelController::class, 'index'])->name('mapel.index');
            Route::get('/mapel/tambah', [MapelController::class, 'create'])->name('mapel.create');
            Route::post('/mapel', [MapelController::class, 'store'])->name('mapel.store');
            Route::get('/mapel/{mapel}/ubah', [MapelController::class, 'edit'])->name('mapel.edit');
            Route::put('/mapel/{mapel}', [MapelController::class, 'update'])->name('mapel.update');
            Route::patch('/mapel/{mapel}/status', [MapelController::class, 'status'])->name('mapel.status');
            Route::delete('/mapel/{mapel}', [MapelController::class, 'destroy'])->name('mapel.destroy');
        });

        // Absensi: daftar boleh dibuka oleh yang punya salah satu izin
        Route::get('/absensi', [AbsensiController::class, 'index'])
            ->middleware('permission:absensi.lihat-semua|absensi.input')
            ->name('absensi.index');

        Route::middleware('permission:absensi.input')->group(function () {
            Route::get('/absensi/{mapel}/{kelas}', [AbsensiController::class, 'input'])->name('absensi.input');
            Route::post('/absensi/{mapel}/{kelas}', [AbsensiController::class, 'simpan'])->name('absensi.simpan');
        });

        // Materi
        Route::middleware('permission:materi.kelola')->group(function () {
            Route::get('/materi', [MateriController::class, 'index'])->name('materi.index');
            Route::get('/materi/tambah', [MateriController::class, 'create'])->name('materi.create');
            Route::post('/materi', [MateriController::class, 'store'])->name('materi.store');
            Route::get('/materi/{materi}/ubah', [MateriController::class, 'edit'])->name('materi.edit');
            Route::put('/materi/{materi}', [MateriController::class, 'update'])->name('materi.update');
            Route::patch('/materi/{materi}/terbit', [MateriController::class, 'terbit'])->name('materi.terbit');
            Route::delete('/materi/{materi}', [MateriController::class, 'destroy'])->name('materi.destroy');
        });

        // Tugas
        Route::middleware('permission:tugas.kelola')->group(function () {
            Route::get('/tugas', [TugasController::class, 'index'])->name('tugas.index');
            Route::get('/tugas/tambah', [TugasController::class, 'create'])->name('tugas.create');
            Route::post('/tugas', [TugasController::class, 'store'])->name('tugas.store');
            Route::get('/tugas/{tugas}/ubah', [TugasController::class, 'edit'])->name('tugas.edit');
            Route::put('/tugas/{tugas}', [TugasController::class, 'update'])->name('tugas.update');
            Route::delete('/tugas/{tugas}', [TugasController::class, 'destroy'])->name('tugas.destroy');
        });

        Route::middleware('permission:tugas.nilai')->group(function () {
            Route::get('/tugas/{tugas}/nilai', [TugasController::class, 'nilai'])->name('tugas.nilai');
            Route::post('/tugas/{tugas}/nilai', [TugasController::class, 'simpanNilai'])->name('tugas.nilai.simpan');
        });

       // Ujian
        Route::middleware('permission:ujian.kelola')->group(function () {
            Route::get('/ujian', [UjianController::class, 'index'])->name('ujian.index');
            Route::get('/ujian/tambah', [UjianController::class, 'create'])->name('ujian.create');
            Route::post('/ujian', [UjianController::class, 'store'])->name('ujian.store');
            Route::get('/ujian/{ujian}/ubah', [UjianController::class, 'edit'])->name('ujian.edit');
            Route::put('/ujian/{ujian}', [UjianController::class, 'update'])->name('ujian.update');
            Route::delete('/ujian/{ujian}', [UjianController::class, 'destroy'])->name('ujian.destroy');
            Route::post('/ujian/{ujian}/susulan', [UjianController::class, 'simpanSusulan'])->name('ujian.susulan');
        });

        // Bank soal
        Route::middleware('permission:soal.kelola')->group(function () {
            Route::get('/ujian/bank-soal', [SoalController::class, 'index'])->name('ujian.bank');
            Route::get('/ujian/bank-soal/tambah', [SoalController::class, 'create'])->name('ujian.soal.create');
            Route::post('/ujian/bank-soal', [SoalController::class, 'store'])->name('ujian.soal.store');
            Route::get('/ujian/bank-soal/{soal}/ubah', [SoalController::class, 'edit'])->name('ujian.soal.edit');
            Route::put('/ujian/bank-soal/{soal}', [SoalController::class, 'update'])->name('ujian.soal.update');
            Route::delete('/ujian/bank-soal/{soal}', [SoalController::class, 'destroy'])->name('ujian.soal.destroy');

            Route::get('/ujian/bank-soal/templat', [SoalController::class, 'templat'])->name('ujian.soal.templat');
            Route::post('/ujian/bank-soal/impor', [SoalController::class, 'impor'])->name('ujian.soal.impor');
        });

        // Hasil dan koreksi essay
        Route::get('/ujian/{ujian}/hasil', [UjianController::class, 'hasil'])
            ->middleware('permission:ujian.lihat-hasil')->name('ujian.hasil');

        Route::middleware('permission:ujian.nilai-essay')->group(function () {
            Route::get('/ujian/{ujian}/koreksi', [UjianController::class, 'koreksi'])->name('ujian.koreksi');
            Route::post('/ujian/{ujian}/koreksi', [UjianController::class, 'simpanKoreksi'])->name('ujian.koreksi.simpan');
        });

        // Kelas
        Route::middleware('permission:kelas.kelola')->group(function () {
            Route::get('/kelas', [KelasController::class, 'index'])->name('kelas.index');
            Route::get('/kelas/tambah', [KelasController::class, 'create'])->name('kelas.create');
            Route::post('/kelas', [KelasController::class, 'store'])->name('kelas.store');
            Route::get('/kelas/{kelas}/ubah', [KelasController::class, 'edit'])->name('kelas.edit');
            Route::put('/kelas/{kelas}', [KelasController::class, 'update'])->name('kelas.update');
            Route::delete('/kelas/{kelas}', [KelasController::class, 'destroy'])->name('kelas.destroy');
        });

        // Pengaturan
        Route::get('/pengaturan', [PengaturanController::class, 'edit'])->name('pengaturan.edit');
        Route::put('/pengaturan', [PengaturanController::class, 'update'])->name('pengaturan.update');
    });

// Halaman siswa
Route::middleware(['auth', 'role:siswa', 'permission:materi.lihat'])
    ->get('/siswa/materi', [\App\Http\Controllers\Siswa\MateriController::class, 'index'])
    ->name('siswa.materi.index');

Route::middleware(['auth', 'role:siswa', 'permission:tugas.lihat'])
    ->get('/siswa/tugas', [\App\Http\Controllers\Siswa\TugasController::class, 'index'])
    ->name('siswa.tugas.index');

Route::middleware(['auth', 'role:siswa', 'permission:tugas.kumpul'])
    ->post('/siswa/tugas/{tugas}', [\App\Http\Controllers\Siswa\TugasController::class, 'kumpul'])
    ->name('siswa.tugas.kumpul');

// Ujian siswa
Route::middleware(['auth', 'role:siswa', 'permission:ujian.kerjakan'])
    ->prefix('siswa/ujian')
    ->name('siswa.ujian.')
    ->controller(\App\Http\Controllers\Siswa\UjianController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/{ujian}/mulai', 'mulai')->name('mulai');
        Route::get('/{ujian}', 'kerjakan')->name('kerjakan');
        Route::get('/{ujian}/review', 'review')->name('review');
        Route::put('/{ujian}/jawab', 'jawab')->name('jawab');
        Route::post('/{ujian}/pindah', 'pindah')->name('pindah');
        Route::post('/{ujian}/selesai', 'selesai')->name('selesai');
    });

Route::middleware(['auth', 'role:siswa', 'permission:nilai.lihat-sendiri'])
    ->get('/siswa/nilai', [\App\Http\Controllers\Siswa\NilaiController::class, 'index'])
    ->name('siswa.nilai.index');

Route::middleware(['auth', 'role:siswa', 'permission:absensi.lihat-sendiri'])
    ->get('/siswa/absensi', [\App\Http\Controllers\Siswa\AbsensiController::class, 'index'])
    ->name('siswa.absensi.index');

// Undangan: satu menu untuk guru/admin dan siswa
Route::middleware(['auth', 'role:admin'])
    ->prefix('admin/undangan')
    ->name('admin.undangan.')
    ->controller(\App\Http\Controllers\UndanganController::class)
    ->group(function () {
        Route::get('/', 'index')->name('index');
        Route::post('/', 'store')->name('store');
        Route::post('/{invitation}/ulang', 'ulang')->name('ulang');
        Route::delete('/{invitation}', 'destroy')->name('destroy');
    });

Route::middleware(['guest', 'throttle:20,1'])
    ->controller(\App\Http\Controllers\UndanganController::class)
    ->group(function () {
        Route::get('/daftar/{token}', 'show')->name('undangan.terima');
        Route::post('/daftar/{token}', 'daftar')->name('undangan.daftar');
    });

// Notifikasi
Route::middleware('auth')->controller(\App\Http\Controllers\NotifikasiController::class)->group(function () {
    Route::get('/notifikasi', 'index')->name('notifikasi.index');
    Route::post('/notifikasi/dibaca', 'dibaca')->name('notifikasi.dibaca');
});

// Chat siswa dan guru
Route::middleware('auth')->prefix('chat')->name('chat.')->controller(\App\Http\Controllers\ChatController::class)->group(function () {
    Route::get('/', 'kontak')->name('kontak');
    Route::get('/{user}', 'riwayat')->name('riwayat');
    Route::post('/{user}', 'kirim')->middleware('throttle:40,1')->name('kirim');
    Route::post('/{user}/dibaca', 'dibaca')->name('dibaca');
    Route::post('/{user}/mengetik', 'mengetik')->middleware('throttle:60,1,mengetik')->name('mengetik');
});

// Laporan
Route::middleware(['auth', 'role:admin'])->prefix('admin/laporan')->name('admin.laporan.')
    ->controller(\App\Http\Controllers\Admin\LaporanController::class)->group(function () {
        Route::get('/', 'index')->name('index');
        Route::get('/excel', 'excel')->name('excel');
    });

require __DIR__.'/auth.php';
