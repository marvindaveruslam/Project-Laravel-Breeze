<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Santri;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Inertia\Inertia;

/**
 * Halaman pengelolaan nilai untuk wali kelas (admin/operator bisa memilih kelas mana pun).
 *
 * Hanya nilai berstatus "terkirim" yang tampil di sini, yaitu yang sudah dikirim guru pengampu
 * (atau diinput langsung oleh wali kelas/admin).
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

        // Semua nilai kelas pada tahun ajaran ini
        $semua = Nilai::where('kelas_id', $kelas->id)
            ->where('tahun_ajaran_id', $tahunId)
            ->get();

        $terkirim = $semua->where('status', Nilai::TERKIRIM);

        // Daftar mapel = jadwal kelas + mapel yang sudah punya nilai
        $namaMapel = collect($kelasModel->daftarMapel());
        foreach ($semua->pluck('mapel')->unique() as $m) {
            if (! $namaMapel->contains(fn ($x) => mb_strtolower($x) === mb_strtolower($m))) {
                $namaMapel->push($m);
            }
        }

        // Guru pengampu tiap mapel
        $guruPerMapel = \Illuminate\Support\Facades\DB::table('kelas_guru')
            ->join('gurus', 'gurus.id', '=', 'kelas_guru.guru_id')
            ->where('kelas_guru.kelas_id', $kelas->id)
            ->whereNotNull('kelas_guru.mata_pelajaran')
            ->get(['kelas_guru.mata_pelajaran as mapel', 'gurus.nama'])
            ->groupBy(fn ($r) => mb_strtolower(trim($r->mapel)))
            ->map(fn ($g) => $g->pluck('nama')->unique()->values()->all());

        // Kelengkapan per mapel per cawu
        $mapels = $namaMapel->values()->map(function ($m) use ($semua, $terkirim, $jumlahSantri, $guruPerMapel) {
            $perCawu = [];
            foreach (Nilai::CAWU as $c) {
                $k = $terkirim->filter(fn ($n) => $n->cawu === $c && mb_strtolower($n->mapel) === mb_strtolower($m));
                $draft = $semua->filter(fn ($n) => $n->cawu === $c && $n->status === Nilai::DRAFT && mb_strtolower($n->mapel) === mb_strtolower($m))->count();
                $harian = $k->whereNotNull('nilai_harian')->count();
                $ujian  = $k->whereNotNull('nilai_ujian')->count();

                $perCawu[$c] = [
                    'harian'     => $harian,
                    'ujian'      => $ujian,
                    'draft'      => $draft, // masih diedit guru, belum dikirim
                    'lengkap'    => $jumlahSantri > 0 && $harian >= $jumlahSantri && $ujian >= $jumlahSantri,
                    'dikirim_at' => $k->whereNotNull('dikirim_at')->max('dikirim_at')?->toIso8601String(),
                ];
            }

            return [
                'nama'  => $m,
                'guru'  => $guruPerMapel[mb_strtolower($m)] ?? [],
                'cawu'  => $perCawu,
            ];
        })->all();

        // nilai[santri_id][mapel][cawu] = [harian, ujian, akhir]
        $nilai = [];
        foreach ($terkirim as $n) {
            $nilai[$n->santri_id][$n->mapel][$n->cawu] = [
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
