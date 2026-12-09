<?php

namespace App\Http\Controllers;

use App\Imports\GuruMapelImport;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class GuruController extends Controller
{
    /**
     * Semua data yang dibutuhkan halaman Data Guru
     */
    public static function dataHalaman(): array
    {
        return [
            'gurus'       => self::daftarGuru(),
            'daftarMapel' => MataPelajaran::orderBy('nama_mapel')->get(['id', 'nama_mapel']),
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
     * Data guru. Penugasan WALI KELAS dan PENGAMPU dikirim terpisah.
     */
    public static function daftarGuru()
    {
        return Guru::with([
                'kelas:id,nama_kelas,is_tahfidz',
                'waliKelas:id,nama_kelas,walikelas_id',
            ])
            ->orderBy('nama')
            ->get()
            ->map(function (Guru $g) {
                $ringkas = $g->ringkasanTahfidz();

                // Ambil data pengampu dari tabel pivot kelas_guru
                $pengampu = $g->kelas->map(function ($k) {
                    $mapel = MataPelajaran::find($k->pivot->mata_pelajaran_id);
                    return [
                        'kelas_id'   => $k->id,
                        'kelas'      => $k->nama_kelas,
                        'mapel_id'   => $k->pivot->mata_pelajaran_id,
                        'mapel_nama' => $mapel ? $mapel->nama_mapel : '-',
                    ];
                })->values();

                // Karena relasi mapels() sudah dihapus, kita ambil mapel dari jadwal kelasnya
                $mapelNama = $pengampu->pluck('mapel_nama')->unique()->sort()->values();

                return [
                    'id'             => $g->id,
                    'nama'           => $g->nama,
                    'nip'            => $g->nip,
                    'role'           => $g->role,
                    'no_hp'          => $g->no_hp,
                    'alamat'         => $g->alamat,
                    'mata_pelajaran' => $mapelNama->isNotEmpty() ? $mapelNama->implode(', ') : null,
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

        DB::transaction(function () use ($validated) {
            $guru = Guru::create(collect($validated)->only(['nama', 'nip', 'no_hp', 'alamat'])->all() + ['role' => 'guru_mapel']);
            $this->aturWali($guru, $validated['wali_kelas_id'] ?? null);
        });

        return redirect()
            ->route('dashboard.guru')
            ->with('success', 'Data guru berhasil ditambahkan.');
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
        $validated = $request->validate($this->aturan($guru->id));

        DB::transaction(function () use ($validated, $guru) {
            $guru->update(collect($validated)->only(['nama', 'nip', 'no_hp', 'alamat'])->all());
            $this->aturWali($guru, $validated['wali_kelas_id'] ?? null);
        });

        return redirect()
            ->route('dashboard.guru')
            ->with('success', 'Data guru berhasil diperbarui.');
    }

    /**
     * Menghapus data guru
     */
    public function destroy(Guru $guru)
    {
        $guru->delete();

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
     * Wali kelas diubah lewat dropdown. Hanya mengubah kelas.walikelas_id;
     */
    private function aturWali(Guru $guru, $kelasId): void
    {
        $guru->tetapkanWaliKelas($kelasId ? (int) $kelasId : null);
    }

    /**
     * Aturan validasi.
     */
    private function aturan(?int $ignoreId = null): array
    {
        return [
            'nama'            => 'required|string|max:255',
            'nip'             => 'nullable|string|max:30|unique:gurus,nip' . ($ignoreId ? ',' . $ignoreId : ''),
            'no_hp'           => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s]*$/'],
            'alamat'          => 'nullable|string',
            'wali_kelas_id'   => 'nullable|integer|exists:kelas,id',
        ];
    }
}