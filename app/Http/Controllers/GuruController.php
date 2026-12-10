<?php

namespace App\Http\Controllers;

use App\Imports\GuruMapelImport;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class GuruController extends Controller
{
    /**
     * Semua data yang dibutuhkan halaman Data Guru
     * (dipakai juga oleh DashboardController::guru).
     */
    public static function dataHalaman(): array
    {
        return ['gurus' => self::daftarGuru()] + self::opsiForm();
    }

    /**
     * Pilihan untuk form tambah/edit guru (dipakai juga oleh Dashboard utama).
     */
    public static function opsiForm(): array
    {
        return [
            'daftarMapel' => Mapel::orderBy('nama')->get(['id', 'nama']),
            'daftarKelas' => Kelas::with('walikelas:id,nama')
                ->orderBy('tingkat')->orderBy('nama_kelas')
                ->get()
                ->map(fn (Kelas $k) => [
                    'id'           => $k->id,
                    'nama_kelas'   => $k->nama_kelas,
                    'walikelas_id' => $k->walikelas_id,
                    'wali_nama'    => $k->walikelas?->nama,
                ])->values(),
            'maksMapel'  => Guru::MAKS_MAPEL,
        ];
    }

    /**
     * Data guru. Penugasan WALI KELAS dan PENGAMPU dikirim terpisah:
     *   wali_kelas_id / wali_kelas -> kelas yang diwalikan
     *   pengampu                   -> daftar {kelas, mapel} yang diajar (kelas_guru)
     */
    public static function daftarGuru()
    {
        return Guru::with([
                'kelas:id,nama_kelas,is_tahfidz',
                'waliKelas:id,nama_kelas,walikelas_id',
                'mapels:id,nama',
                'user:id,email',
            ])
            ->orderBy('nama')
            ->get()
            ->map(function (Guru $g) {
                $ringkas = $g->ringkasanTahfidz();

                $pengampu = $g->kelas
                    ->map(fn ($k) => [
                        'kelas_id'   => $k->id,
                        'kelas'      => $k->nama_kelas,
                        // PERBAIKAN: Ambil nama mapel dari relasi mata_pelajaran_id
                        'mapel'      => $k->pivot->mata_pelajaran_id 
                            ? \App\Models\Mapel::find($k->pivot->mata_pelajaran_id)?->nama 
                            : '-',
                        'wali_juga'  => $g->waliKelas && (int) $g->waliKelas->id === (int) $k->id,
                    ])->values();

                $mapelNama = $g->mapels->pluck('nama')->sort()->values();

                return [
                    'id'             => $g->id,
                    'nama'           => $g->nama,
                    'nip'            => $g->nip,
                    'role'           => $g->role,
                    'no_hp'          => $g->no_hp,
                    'email'          => $g->user?->email,
                    'alamat'         => $g->alamat,
                    // ringkasan teks (tampilan lama) berasal dari relasi mapels
                    'mata_pelajaran' => $mapelNama->isNotEmpty() ? $mapelNama->implode(', ') : null,
                    'mapel_ids'      => $g->mapels->pluck('id')->values(),
                    'mapel'          => $g->mapels->map(fn ($m) => ['id' => $m->id, 'nama' => $m->nama])->values(),
                    'created_at'     => $g->created_at,
                    'wali_kelas_id'  => $g->waliKelas?->id,
                    'wali_kelas'     => $g->waliKelas?->nama_kelas,
                    'pengampu'       => $pengampu,
                ] + $ringkas;
            })
            ->values();
    }

    /**
     * Menampilkan daftar guru
     */
    public function index()
    {
        return Inertia::render('Dashboard/Guru/Index', self::dataHalaman());
    }

    public function create()
    {
        return $this->index();
    }

    /**
     * Menyimpan data guru
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->aturan());

        $akunBaru = null;

        DB::transaction(function () use ($validated, &$akunBaru) {
            $guru = Guru::create(collect($validated)->only(['nama', 'nip', 'no_hp', 'alamat'])->all() + ['role' => 'guru_mapel']);

            $guru->setMapel($validated['mapel_ids'] ?? []);
            $this->aturWali($guru, $validated['wali_kelas_id'] ?? null);
            $akunBaru = $this->simpanAkun($guru, $validated['email'] ?? null);
        });

        return $this->balasan('Data guru berhasil ditambahkan.', $akunBaru);
    }

    public function show(Guru $guru)
    {
        return $this->index();
    }

    public function edit(Guru $guru)
    {
        return $this->index();
    }

    /**
     * Mengupdate data guru
     */
    public function update(Request $request, Guru $guru)
    {
        $validated = $request->validate($this->aturan($guru->id, $guru->user_id));
        $akunBaru = null;

        DB::transaction(function () use ($validated, $guru, &$akunBaru) {
            $guru->update(collect($validated)->only(['nama', 'nip', 'no_hp', 'alamat'])->all());

            $guru->setMapel($validated['mapel_ids'] ?? []);
            $this->aturWali($guru, $validated['wali_kelas_id'] ?? null);
            $akunBaru = $this->simpanAkun($guru, $validated['email'] ?? null);
        });

        return $this->balasan('Data guru berhasil diperbarui.', $akunBaru);
    }

    /**
     * Menghapus data guru
     */
    public function destroy(Guru $guru)
    {
        DB::transaction(function () use ($guru) {
            $user = $guru->user;
            $guru->delete();

            // Akun login guru ikut dihapus agar tidak tersisa akun yatim (admin/operator tidak disentuh)
            if ($user && $user->isTeacher()) {
                $user->delete();
            }
        });

        return redirect()
            ->route('dashboard.guru')
            ->with('success', 'Data guru berhasil dihapus.');
    }

    /**
     * Import Excel daftar guru, wali kelas, dan pelajaran per kelas.
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|file|mimes:xlsx,xls,csv|max:5120',
        ]);

        $import = new GuruMapelImport();

        try {
            Excel::import($import, $request->file('file_excel'));
        } catch (\Throwable $e) {
            return back()->withErrors(['file_excel' => 'Import gagal: ' . $e->getMessage()]);
        }

        $l = $import->laporan;

        $pesan = "Import selesai: {$l['guru_baru']} guru baru, {$l['guru_ada']} guru sudah ada, "
            . "{$l['kelas_baru']} kelas baru, {$l['wali_kelas']} wali kelas, {$l['pelajaran']} penugasan pelajaran.";

        return back()
            ->with('success', $pesan)
            ->with('warning', $l['peringatan']);
    }

    /**
     * Kirim ulang tautan atur password ke email akun guru (tautan berlaku 60 menit).
     */
    public function kirimAkun(Guru $guru)
    {
        $user = $guru->user;

        if (! $user) {
            return back()->withErrors(['email' => 'Guru ini belum punya email/akun. Isi email lewat tombol Edit terlebih dahulu.']);
        }

        $gagal = $this->kirimTautan($user);

        return $gagal
            ? back()->with('warning', [$gagal])
            : back()->with('success', "Tautan atur password dikirim ke {$user->email}.");
    }

    /**
     * Buat / perbarui akun login guru dari email di form.
     * Mengembalikan User bila tautan atur password perlu dikirim (akun baru / email berubah).
     */
    private function simpanAkun(Guru $guru, ?string $email): ?User
    {
        $email = $email ? mb_strtolower(trim($email)) : null;
        if (! $email) {
            return null; // email dikosongkan: akun yang sudah ada dibiarkan
        }

        $user = $guru->user_id ? User::find($guru->user_id) : null;

        if ($user) {
            if (! $user->isTeacher()) {
                return null; // jangan ubah akun admin/operator dari form guru
            }

            $user->name = $guru->nama;
            $emailBerubah = $user->email !== $email;
            if ($emailBerubah) {
                $user->email = $email;
                $user->email_verified_at = null;
            }
            $user->save();

            return $emailBerubah ? $user : null;
        }

        $user = User::create([
            'name'     => $guru->nama,
            'email'    => $email,
            'role'     => Kelas::where('walikelas_id', $guru->id)->exists() ? User::ROLE_WALIKELAS : User::ROLE_GURU,
            'password' => Str::random(40), // acak; guru membuat password sendiri lewat tautan di email
        ]);
        $guru->update(['user_id' => $user->id]);

        return $user;
    }

    /**
     * Kirim tautan atur password. Mengembalikan pesan peringatan bila gagal, null bila berhasil.
     * Kegagalan email tidak boleh membatalkan penyimpanan data guru.
     */
    private function kirimTautan(User $user): ?string
    {
        try {
            $status = Password::sendResetLink(['email' => $user->email]);
        } catch (\Throwable $e) {
            report($e);

            return "Akun {$user->email} sudah dibuat, tetapi email gagal terkirim. Periksa pengaturan MAIL di .env, lalu klik \"Kirim ulang tautan\" di Edit guru.";
        }

        return $status === Password::RESET_LINK_SENT
            ? null
            : "Tautan atur password untuk {$user->email} belum terkirim (" . __($status) . ').';
    }

    private function balasan(string $pesan, ?User $akun)
    {
        $peringatan = $akun ? $this->kirimTautan($akun) : null;

        if ($akun && ! $peringatan) {
            $pesan .= " Tautan atur password dikirim ke {$akun->email}.";
        }

        $respon = redirect()->route(request()->boolean('dari_dashboard') ? 'dashboard.index' : 'dashboard.guru')->with('success', $pesan);

        return $peringatan ? $respon->with('warning', [$peringatan]) : $respon;
    }

    /**
     * Wali kelas diubah lewat dropdown. Hanya mengubah kelas.walikelas_id;
     * penugasan mengajar (kelas_guru) tidak ikut berubah.
     */
    private function aturWali(Guru $guru, $kelasId): void
    {
        $guru->tetapkanWaliKelas($kelasId ? (int) $kelasId : null);
    }

    /**
     * Aturan validasi.
     * - Mapel dipilih dari master (`mapels`), tidak bisa diketik bebas, maksimal 3 per guru.
     * - Wali kelas dipilih dari daftar kelas.
     */
    private function aturan(?int $ignoreId = null, ?int $userId = null): array
    {
        return [
            'email'           => ['nullable', 'email', 'max:255', Rule::unique('users', 'email')->ignore($userId)],
            'nama'            => 'required|string|max:255',
            'nip'             => 'nullable|string|max:30|unique:gurus,nip' . ($ignoreId ? ',' . $ignoreId : ''),
            'no_hp'           => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]*$/'],
            'alamat'          => 'nullable|string',
            'mapel_ids'       => 'nullable|array|max:' . Guru::MAKS_MAPEL,
            'mapel_ids.*'     => 'integer|distinct|exists:mapels,id',
            'wali_kelas_id'   => 'nullable|integer|exists:kelas,id',
        ];
    }
}