<?php

namespace App\Http\Controllers;

use App\Exports\SantriTemplateExport;
use App\Imports\SantriImport;
use App\Models\KehadiranSantri;
use App\Models\Kelas;
use App\Models\KelasSantri;
use App\Models\Mapel;
use App\Models\Nilai;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Support\AcademicOfferingSync;
use App\Support\AcademicRoster;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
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

    public function store(Request $request)
    {
        $validated = $request->validate($this->aturan());

        $validated['tahun_ajaran_id'] ??= TahunAjaran::aktif()?->id;
        $validated['status'] = $validated['status'] ?? 'Aktif';

        DB::transaction(function () use ($validated) {
            $santri = Santri::create($validated);
            AcademicRoster::sync($santri);
        });

        return redirect()
            ->route($request->boolean('dari_dashboard') ? 'dashboard.index' : 'dashboard.santri')
            ->with('success', 'Data santri berhasil ditambahkan.');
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

        if (empty($validated['status'])) {
            unset($validated['status']);
        }

        DB::transaction(function () use ($santri, $validated) {
            $santri->update($validated);
            AcademicRoster::sync($santri->refresh());
        });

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

    public function template()
    {
        return Excel::download(new SantriTemplateExport(), 'template-import-santri.xlsx');
    }

    public function storeTahunAjaran(Request $request)
    {
        $validated = $request->validate([
            'nama'     => ['required', 'string', 'max:20', 'regex:/^\d{4}\/\d{4}$/', 'unique:tahun_ajarans,nama'],
            'is_aktif' => 'nullable|boolean',
        ], [
            'nama.regex' => 'Format tahun ajaran harus seperti 2026/2027.',
        ]);

        DB::transaction(function () use ($validated) {
            if (! empty($validated['is_aktif'])) {
                TahunAjaran::query()->update(['is_aktif' => false]);
            }

            $tahunAjaran = TahunAjaran::create([
                'nama' => $validated['nama'],
                'is_aktif' => (bool) ($validated['is_aktif'] ?? false),
            ]);

            foreach (Kelas::orderBy('id')->get() as $kelas) {
                AcademicOfferingSync::syncYear($kelas, (int) $tahunAjaran->id);
            }
        });

        return back()->with('success', 'Tahun ajaran berhasil ditambahkan.');
    }

    private const PER_PAGE = 10;

    public function halaman(Request $request)
    {
        $user = $request->user();

        if ($user->isAdminLike()) {
            return Inertia::render('Dashboard/Santri/Index', self::dataHalaman());
        }

        Gate::authorize('viewAny', Santri::class);

        $own   = $user->walikelasKelasIds();
        $scope = array_values(array_unique(array_merge($own, $user->teachingKelasIds())));
        $cari  = trim((string) $request->query('search', ''));

        $dasar = Santri::query()->whereIn('kelas_id', $scope ?: [0]);

        $santris = (clone $dasar)
            ->with('kelas:id,nama_kelas')
            ->when($cari !== '', function ($q) use ($cari) {
                $q->where(function ($w) use ($cari) {
                    $w->where('nama', 'like', "%{$cari}%")
                      ->orWhere('nis', 'like', "%{$cari}%")
                      ->orWhereHas('kelas', fn ($k) => $k->where('nama_kelas', 'like', "%{$cari}%"));
                });
            })
            ->orderBy('nama')
            ->paginate(self::PER_PAGE)
            ->withQueryString()
            ->through(function (Santri $s) use ($own) {
                $penuh = in_array((int) $s->kelas_id, $own, true);

                return [
                    'id'            => $s->id,
                    'nis'           => $s->nis,
                    'nama'          => $s->nama,
                    'kelas'         => $s->kelas?->nama_kelas,
                    'can_detail'    => $penuh,
                    'jenis_kelamin' => $penuh ? (int) $s->jenis_kelamin : null,
                    'status'        => $penuh ? $s->status : null,
                ];
            });

        return Inertia::render('Dashboard/Santri/Daftar', [
            'santris' => $santris,
            'filters' => ['search' => $cari],
            'stats'   => [
                'total'     => (clone $dasar)->count(),
                'laki_laki' => (clone $dasar)->where('jenis_kelamin', 1)->count(),
                'perempuan' => (clone $dasar)->where('jenis_kelamin', 2)->count(),
            ],
            'access'  => ['mode' => $own ? 'walikelas' : 'guru'],
        ]);
    }

    public function show(Request $request, Santri $santri)
    {
        Gate::authorize('viewDetail', $santri);

        $santri->load(['kelas.walikelas:id,nama', 'tahunAjaran']);
        $user = $request->user();

        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'is_aktif']);
        $tahunId = (int) $request->query('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $rosterIds = KelasSantri::where('santri_id', $santri->id)
            ->whereHas('kelasCaturwulan.caturwulan', fn ($query) => $query->where('tahun_ajaran_id', $tahunId))
            ->pluck('id');
        $nilai = [];
        $dataNilai = Nilai::with([
            'kelasMapel.mapel:id,nama',
            'kelasMapel.kelasCaturwulan.caturwulan:id,nomor',
        ])
            ->whereIn('kelas_santri_id', $rosterIds)
            ->where('status', Nilai::TERKIRIM)
            ->get();

        foreach ($dataNilai as $row) {
            $namaMapel = $row->kelasMapel?->mapel?->nama;
            $cawu = $row->kelasMapel?->kelasCaturwulan?->caturwulan?->nomor;
            if (! $namaMapel || ! $cawu) {
                continue;
            }

            $nilai[$namaMapel][$cawu] = [
                'harian' => $row->nilai_harian,
                'ujian' => $row->nilai_ujian,
                'akhir' => $row->nilai_akhir,
            ];
        }

        $hitung = $santri->kehadirans()
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $ringkasan = [];
        foreach (KehadiranSantri::STATUSES as $st) {
            $ringkasan[$st] = (int) ($hitung[$st] ?? 0);
        }

        return Inertia::render('Dashboard/Santri/Show', [
            'santri' => [
                'id'            => $santri->id,
                'nis'           => $santri->nis,
                'nama'          => $santri->nama,
                'jenis_kelamin' => (int) $santri->jenis_kelamin,
                'tempat_lahir'  => $santri->tempat_lahir,
                'tanggal_lahir' => $santri->tanggal_lahir?->format('Y-m-d'),
                'alamat'        => $santri->alamat,
                'no_hp'         => $santri->no_hp,
                'nama_wali'     => $santri->nama_wali,
                'no_hp_wali'    => $santri->no_hp_wali,
                'asrama'        => $santri->asrama,
                'status'        => $santri->status,
                'kelas_id'      => $santri->kelas_id,
                'kelas'         => $santri->kelas?->nama_kelas,
                'walikelas'     => $santri->kelas?->walikelas?->nama,
                'tahun_ajaran'  => $santri->tahunAjaran?->nama,
            ],
            'nilai'             => (object) $nilai,
            'tahunAjarans'      => $tahunAjarans,
            'tahunAjaranId'     => $tahunId,
            'ringkasanKehadiran' => $ringkasan,
            'riwayatKehadiran'  => $santri->kehadirans()->with('mapel:id,nama')->orderByDesc('tanggal')->limit(15)
                ->get(['id', 'mapel_id', 'tanggal', 'status', 'keterangan']),
            'daftarMapel'       => Mapel::orderBy('nama')->get(['id', 'nama']),
            'kelasOptions'      => $user->isAdminLike()
                ? Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat'])
                : [],
            'access'            => ['can_edit_admin_fields' => $user->isAdminLike()],
        ]);
    }

    public function updateBiodata(Request $request, Santri $santri)
    {
        Gate::authorize('viewDetail', $santri);

        $admin = $request->user()->isAdminLike();

        $aturan = [
            'nama'          => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:1,2',
            'tempat_lahir'  => 'nullable|string|max:255',
            'tanggal_lahir' => 'nullable|date',
            'alamat'        => 'nullable|string',
            'no_hp'         => 'nullable|string|max:20',
            'nama_wali'     => 'nullable|string|max:255',
            'no_hp_wali'    => 'nullable|string|max:30',
            'asrama'        => 'nullable|string|max:100',
        ];

        if ($admin) {
            $aturan += [
                'nis'      => ['required', 'string', 'max:50', Rule::unique('santris', 'nis')->ignore($santri->id)],
                'kelas_id' => 'nullable|exists:kelas,id',
                'status'   => ['required', Rule::in(Santri::STATUSES)],
            ];
        }

        $validated = $request->validate($aturan);
        DB::transaction(function () use ($santri, $validated, $admin) {
            $santri->update($validated);
            if ($admin) {
                AcademicRoster::sync($santri->refresh());
            }
        });

        return back()->with('success', 'Biodata santri berhasil diperbarui.');
    }

    public function storeKehadiran(Request $request, Santri $santri)
    {
        Gate::authorize('viewDetail', $santri);

        $data = $request->validate([
            'tanggal'    => 'required|date',
            'mapel_id'   => 'required|exists:mapels,id',
            'status'     => ['required', Rule::in(KehadiranSantri::STATUSES)],
            'keterangan' => 'nullable|string|max:255',
        ]);

        KehadiranSantri::updateOrCreate(
            ['santri_id' => $santri->id, 'tanggal' => $data['tanggal'], 'mapel_id' => $data['mapel_id']],
            ['status' => $data['status'], 'keterangan' => $data['keterangan'] ?? null]
        );

        return back()->with('success', 'Kehadiran berhasil disimpan.');
    }

    public function destroyKehadiran(Santri $santri, int $kehadiran)
    {
        Gate::authorize('viewDetail', $santri);

        KehadiranSantri::where('id', $kehadiran)->where('santri_id', $santri->id)->delete();

        return back()->with('success', 'Catatan kehadiran dihapus.');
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
            'nama_wali'       => 'nullable|string|max:255',
            'no_hp_wali'      => 'nullable|string|max:30',
            'asrama'          => 'nullable|string|max:100',
            'status'          => ['nullable', Rule::in(Santri::STATUSES)],
            'kelas_id'        => 'required|exists:kelas,id',
            'tahun_ajaran_id' => 'nullable|exists:tahun_ajarans,id',
        ];
    }
}