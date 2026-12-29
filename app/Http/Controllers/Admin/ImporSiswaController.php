<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Invitation;
use App\Models\Kelas;
use App\Models\Siswa;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Shared\Date;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ImporSiswaController extends Controller
{
    private const KOLOM = [
        'nis', 'nama', 'jenis_kelamin', 'kelas', 'email',
        'tempat_lahir', 'tanggal_lahir', 'nama_wali', 'hp_wali', 'alamat',
    ];

    public function templat()
    {
        $buku = new Spreadsheet();
        $lembar = $buku->getActiveSheet();
        $lembar->fromArray(self::KOLOM, null, 'A1');
        $lembar->getStyle('A1:J1')->getFont()->setBold(true);
        // NIS dan nomor HP sebagai teks agar angka nol di depan tidak hilang
        foreach (['A', 'I'] as $k) {
            $lembar->getStyle("{$k}2:{$k}501")->getNumberFormat()->setFormatCode(NumberFormat::FORMAT_TEXT);
        }
        foreach (range('A', 'J') as $k) {
            $lembar->getColumnDimension($k)->setWidth(18);
        }

        $petunjuk = $buku->createSheet()->setTitle('Petunjuk');
        $petunjuk->fromArray([
            ['Isi data mulai baris 2 pada lembar pertama. Maksimal 500 siswa.'],
            ['Wajib: nis, nama, jenis_kelamin (L atau P), kelas.'],
            ['Format tanggal_lahir: 2009-05-21'],
            ['Kelas yang tersedia: ' . Kelas::orderBy('nama')->pluck('nama')->implode(', ')],
        ], null, 'A1');
        $petunjuk->setCellValueExplicit('A5', 'Email boleh kosong.', DataType::TYPE_STRING);
        $buku->setActiveSheetIndex(0);

        return response()->streamDownload(
            fn () => (new Xlsx($buku))->save('php://output'),
            'templat-siswa.xlsx'
        );
    }

    public function impor(Request $request)
    {
        $request->validate(
            ['file' => ['required', 'file', 'mimes:xlsx,xls', 'max:2048']],
            ['file.mimes' => 'File harus berformat Excel (.xlsx atau .xls).']
        );

        $pembaca = IOFactory::createReaderForFile($request->file('file')->getRealPath());
        $pembaca->setReadDataOnly(true);
        $baris = $pembaca->load($request->file('file')->getRealPath())->getSheet(0)->toArray(null, true, false);

        $judul = array_map(fn ($v) => strtolower(trim((string) $v)), array_shift($baris) ?? []);
        if (array_slice($judul, 0, count(self::KOLOM)) !== self::KOLOM) {
            $this->gagal(['Judul kolom tidak sesuai. Gunakan file templat.']);
        }

        $kelas = Kelas::pluck('id', 'nama')->mapWithKeys(fn ($id, $nama) => [mb_strtolower($nama) => $id]);
        $galat = [];
        $data = [];
        $sudahNis = [];
        $sudahEmail = [];

        foreach ($baris as $i => $isi) {
            $isi = array_slice(array_pad($isi, count(self::KOLOM), null), 0, count(self::KOLOM));
            $b = array_combine(self::KOLOM, array_map(fn ($v) => trim((string) $v), $isi));
            if (implode('', $b) === '') {
                continue;
            }
            $no = $i + 2;
            $b['jenis_kelamin'] = strtoupper($b['jenis_kelamin']);
            $b = array_map(fn ($v) => $v === '' ? null : $v, $b);
            if (is_numeric($b['tanggal_lahir'])) {
                $b['tanggal_lahir'] = Date::excelToDateTimeObject((float) $b['tanggal_lahir'])->format('Y-m-d');
            }

            $v = Validator::make($b, [
                'nis' => ['required', 'alpha_dash', 'max:30', 'unique:users,username', 'unique:siswa,nis'],
                'nama' => ['required', 'max:255'],
                'jenis_kelamin' => ['required', 'in:L,P'],
                'kelas' => ['required'],
                'email' => ['nullable', 'email', 'unique:users,email'],
                'tempat_lahir' => ['nullable', 'max:100'],
                'tanggal_lahir' => ['nullable', 'date_format:Y-m-d', 'before:today'],
                'nama_wali' => ['nullable', 'max:255'],
                'hp_wali' => ['nullable', 'max:20'],
                'alamat' => ['nullable', 'max:1000'],
            ]);
            foreach ($v->errors()->all() as $pesan) {
                $galat[] = "Baris {$no}: {$pesan}";
            }

            $kelasId = $kelas[mb_strtolower((string) $b['kelas'])] ?? null;
            if ($b['kelas'] && ! $kelasId) {
                $galat[] = "Baris {$no}: kelas {$b['kelas']} tidak ditemukan.";
            }
            if ($b['nis'] && isset($sudahNis[$b['nis']])) {
                $galat[] = "Baris {$no}: NIS {$b['nis']} ganda di dalam file.";
            }
            $email = $b['email'] ? mb_strtolower($b['email']) : null;
            if ($email && isset($sudahEmail[$email])) {
                $galat[] = "Baris {$no}: email ganda di dalam file.";
            }
            $sudahNis[$b['nis']] = true;
            if ($email) {
                $sudahEmail[$email] = true;
            }
            $data[] = $b + ['kelas_id' => $kelasId];
        }

        if (! $data) {
            $galat[] = 'File tidak berisi data siswa.';
        }
        if (count($data) > 500) {
            $galat[] = 'Maksimal 500 siswa per file.';
        }
        if ($galat) {
            $this->gagal($galat);
        }

        // Kata sandi acak: siswa membuat sendiri lewat tautan undangan
        $sandi = Hash::make(Str::random(40));

        DB::transaction(function () use ($data, $sandi) {
            foreach ($data as $b) {
                $user = User::create([
                    'name' => $b['nama'],
                    'username' => $b['nis'],
                    'email' => $b['email'],
                    'password' => $sandi,
                    'wajib_ganti_password' => true,
                ]);
                $user->assignRole('siswa');

                Siswa::create(collect($b)->only([
                    'nis', 'kelas_id', 'jenis_kelamin', 'tempat_lahir',
                    'tanggal_lahir', 'nama_wali', 'hp_wali', 'alamat',
                ])->all() + ['user_id' => $user->id, 'aktif' => true]);

                Invitation::where('username', $b['nis'])->delete();
            }
        });

        return back()->with('success', count($data) . ' siswa berhasil diimpor.');
    }

    // Satu saja yang salah, tidak ada data yang disimpan
    private function gagal(array $galat): never
    {
        $tampil = array_slice($galat, 0, 10);
        if (count($galat) > 10) {
            $tampil[] = 'dan ' . (count($galat) - 10) . ' kesalahan lainnya.';
        }

        throw ValidationException::withMessages(['file' => implode("\n", $tampil)]);
    }
}
