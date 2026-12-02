<?php

namespace App\Http\Controllers;

use App\Exports\SantriTemplateExport;
use App\Imports\SantriImport;
use App\Models\Kelas;
use App\Models\Santri;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;

class SantriController extends Controller
{
    /**
     * Props halaman Data Santri (dipakai juga oleh DashboardController::santri).
     */
    public static function dataHalaman(): array
    {
        return [
            'santris' => Santri::with(['kelas', 'tahunAjaran'])->latest()->get(),
            'kelas' => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(),
            'tahunAjarans' => TahunAjaran::orderByDesc('nama')->get(),
        ];
    }

    public function index()
    {
        return Inertia::render('Dashboard/Santri/Index', self::dataHalaman());
    }

    public function create()
    {
        return Inertia::render('Dashboard/Santri/Index', self::dataHalaman() + [
            'showModal' => true,
            'isEditing' => false,
        ]);
    }

    /**
     * Menyimpan santri baru.
     * Hanya NIS, nama, dan jenis kelamin yang wajib (sama dengan form di halaman).
     */
    public function store(Request $request)
    {
        $validated = $request->validate($this->aturan());

        $validated['tahun_ajaran_id'] ??= TahunAjaran::aktif()?->id;

        Santri::create($validated);

        return redirect()
            ->route('dashboard.santri')
            ->with('success', 'Data santri berhasil ditambahkan.');
    }

    public function show(Santri $santri)
    {
        $santri->load(['kelas', 'tahunAjaran']);

        return Inertia::render('Dashboard/Santri/Show', [
            'santri' => $santri,
        ]);
    }

    public function edit(Santri $santri)
    {
        return Inertia::render('Dashboard/Santri/Index', self::dataHalaman() + [
            'santri' => $santri,
            'showModal' => true,
            'isEditing' => true,
        ]);
    }

    public function update(Request $request, Santri $santri)
    {
        $validated = $request->validate($this->aturan($santri->id));

        $santri->update($validated);

        return redirect()
            ->route('dashboard.santri')
            ->with('success', 'Data santri berhasil diperbarui.');
    }

    public function destroy(Santri $santri)
    {
        $santri->delete();

        return redirect()
            ->route('dashboard.santri')
            ->with('success', 'Data santri berhasil dihapus.');
    }

    /**
     * Import Excel data santri (kelas & tahun ajaran ikut diproses).
     */
    public function import(Request $request)
    {
        $request->validate([
            'file_excel'      => 'required|file|mimes:xlsx,xls,csv|max:10240',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
        ]);

        $import = new SantriImport($request->filled('tahun_ajaran_id') ? (int) $request->tahun_ajaran_id : null);

        try {
            Excel::import($import, $request->file('file_excel'));
        } catch (\Throwable $e) {
            return back()->withErrors(['file_excel' => 'Import gagal: ' . $e->getMessage()]);
        }

        $l = $import->laporan;

        $pesan = "Import santri selesai: {$l['baru']} santri baru, {$l['diperbarui']} diperbarui, {$l['kelas_baru']} kelas baru"
            . (count($l['gagal']) ? ', ' . count($l['gagal']) . ' baris dilewati.' : '.');

        return back()
            ->with('success', $pesan)
            ->with('warning', $l['gagal']);
    }

    /**
     * Unduh template Excel import santri.
     */
    public function template()
    {
        return Excel::download(new SantriTemplateExport(), 'template-import-santri.xlsx');
    }

    /**
     * Tambah tahun ajaran baru dari halaman Data Santri.
     */
    public function storeTahunAjaran(Request $request)
    {
        $validated = $request->validate([
            'nama'     => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/', 'unique:tahun_ajarans,nama'],
            'is_aktif' => 'nullable|boolean',
        ], [
            'nama.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        if (! empty($validated['is_aktif'])) {
            TahunAjaran::query()->update(['is_aktif' => false]);
        }

        TahunAjaran::create([
            'nama'     => $validated['nama'],
            'is_aktif' => (bool) ($validated['is_aktif'] ?? false),
        ]);

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    private function aturan(?int $ignoreId = null): array
    {
        return [
            'nis'             => 'required|string|max:50|unique:santris,nis' . ($ignoreId ? ',' . $ignoreId : ''),
            'nama'            => 'required|string|max:255',
            'jenis_kelamin'   => 'required|in:1,2',
            'tempat_lahir'    => 'nullable|string|max:255',
            'tanggal_lahir'   => 'nullable|date',
            'alamat'          => 'nullable|string',
            'no_hp'           => 'nullable|string|max:20',
            'kelas_id'        => 'required|exists:kelas,id',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
        ];
    }
}
