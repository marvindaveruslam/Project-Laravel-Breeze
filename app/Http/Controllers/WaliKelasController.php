<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Halaman pengelolaan nilai untuk wali kelas.
 */
class WaliKelasController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        $kelasOptions = $user->isAdminLike()
            ? Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(['id', 'nama_kelas'])
            : Kelas::whereIn('id', $user->walikelasKelasIds())->orderBy('nama_kelas')->get(['id', 'nama_kelas']);

        $kelas = $kelasOptions->firstWhere('id', (int) $request->query('kelas_id')) ?? $kelasOptions->first();

        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'is_aktif']);
        $tahunId = (int) $request->query('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $dasar = [
            'kelasOptions'  => $kelasOptions,
            'tahunAjarans'  => $tahunAjarans,
            'tahunAjaranId' => $tahunId,
        ];

        if (! $kelas) {
            return Inertia::render('Dashboard/WaliKelas/Nilai', $dasar + [
                'kelas' => null, 'mapels' => [], 'santris' => [], 'nilai' => (object) [],
            ]);
        }

        $kelasModel = Kelas::with('walikelas:id,nama')->find($kelas->id);
        $santris = Santri::where('kelas_id', $kelas->id)->orderBy('nama')
            ->get(['id', 'nis', 'nama', 'jenis_kelamin']);
        $jumlahSantri = $santris->count();

        // Ambil semua nilai kelas pada tahun ajaran ini
        $semua = Nilai::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $tahunId)
            ->get();

        $terkirim = $semua->where('status', Nilai::TERKIRIM);

        // Ambil daftar mapel yang diajarkan di kelas ini (dari jadwal) + mapel yang sudah ada nilainya
        $mapelIds = DB::table('kelas_guru')
            ->where('kelas_id', $kelas->id)
            ->whereNotNull('mata_pelajaran_id')
            ->pluck('mata_pelajaran_id')
            ->unique()
            ->toArray();
        
        foreach ($semua->pluck('mata_pelajaran_id')->unique() as $mid) {
            if ($mid && !in_array($mid, $mapelIds)) {
                $mapelIds[] = $mid;
            }
        }

        $daftarMapel = MataPelajaran::whereIn('id', $mapelIds)->orderBy('nama_mapel')->get();

        // Guru pengampu tiap mapel
        $guruPerMapel = DB::table('kelas_guru')
            ->join('gurus', 'gurus.id', '=', 'kelas_guru.guru_id')
            ->where('kelas_guru.kelas_id', $kelas->id)
            ->whereNotNull('kelas_guru.mata_pelajaran_id')
            ->get(['kelas_guru.mata_pelajaran_id as mapel_id', 'gurus.nama'])
            ->groupBy('mapel_id')
            ->map(fn ($g) => $g->pluck('nama')->unique()->values()->all());

        // Kelengkapan per mapel per cawu
        $mapels = $daftarMapel->map(function ($m) use ($semua, $terkirim, $jumlahSantri, $guruPerMapel) {
            $perCawu = [];
            foreach (Nilai::CAWU as $c) {
                // Filter berdasarkan ID mapel dan cawu
                $k = $terkirim->filter(fn ($n) => $n->cawu === $c && $n->mata_pelajaran_id === $m->id);
                $draft = $semua->filter(fn ($n) => $n->cawu === $c && $n->status === Nilai::DRAFT && $n->mata_pelajaran_id === $m->id)->count();
                
                $harian = $k->whereNotNull('nilai_harian')->count();
                $ujian  = $k->whereNotNull('nilai_ujian')->count();

                $perCawu[$c] = [
                    'harian'     => $harian,
                    'ujian'      => $ujian,
                    'draft'      => $draft,
                    'lengkap'    => $jumlahSantri > 0 && $harian >= $jumlahSantri && $ujian >= $jumlahSantri,
                    'dikirim_at' => $k->whereNotNull('dikirim_at')->max('dikirim_at')?->toIso8601String(),
                ];
            }

            return [
                'id'    => $m->id,
                'nama'  => $m->nama_mapel,
                'guru'  => $guruPerMapel[$m->id] ?? [],
                'cawu'  => $perCawu,
            ];
        })->all();

        // Susun nilai untuk dikirim ke Vue
        // Format: nilai[santri_id][mapel_id][cawu]
        $nilai = [];
        foreach ($terkirim as $n) {
            $nilai[$n->santri_id][$n->mata_pelajaran_id][$n->cawu] = [
                'harian' => $n->nilai_harian,
                'ujian'  => $n->nilai_ujian,
                'akhir'  => $n->nilai_akhir,
            ];
        }

        return Inertia::render('Dashboard/WaliKelas/Nilai', $dasar + [
            'kelas'   => [
                'id'        => $kelas->id,
                'nama'      => $kelas->nama_kelas,
                'walikelas' => $kelasModel->walikelas?->nama,
            ],
            'mapels'  => $mapels,
            'santris' => $santris->map(fn ($s) => [
                'id'            => $s->id,
                'nis'           => $s->nis,
                'nama'          => $s->nama,
                'jenis_kelamin' => (int) $s->jenis_kelamin,
            ])->values(),
            'nilai'   => (object) $nilai,
        ]);
    }
}