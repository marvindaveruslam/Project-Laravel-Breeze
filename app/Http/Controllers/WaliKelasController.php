<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\KelasCaturwulan;
use App\Models\Nilai;
use App\Models\TahunAjaran;
use App\Models\User;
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
        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'is_aktif']);
        $tahunId = (int) $request->query('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);
        $guruId = $user->guru()->value('id');
        $activeRole = (string) $request->session()->get('active_role', $user->role);
        $adminLike = in_array($activeRole, [User::ROLE_ADMIN, User::ROLE_OPERATOR], true);

        $kelasOptions = $adminLike
            ? Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(['id', 'nama_kelas'])
            : ($guruId ? Kelas::whereIn('id', KelasCaturwulan::where('walikelas_id', $guruId)
                ->whereHas('caturwulan', fn ($query) => $query->where('tahun_ajaran_id', $tahunId))
                ->pluck('kelas_id')->unique())
                ->orderBy('nama_kelas')->get(['id', 'nama_kelas'])
                : Kelas::whereRaw('1 = 0')->get(['id', 'nama_kelas']));

        $kelas = $kelasOptions->firstWhere('id', (int) $request->query('kelas_id')) ?? $kelasOptions->first();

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

        $terms = KelasCaturwulan::with([
            'caturwulan:id,tahun_ajaran_id,nomor',
            'walikelas:id,nama',
            'santriTerdaftar.santri:id,nis,nama,jenis_kelamin',
            'mapels.mapel:id,nama',
            'mapels.guruAssignments.guru:id,nama',
            'mapels.nilais',
        ])
            ->where('kelas_id', $kelas->id)
            ->whereHas('caturwulan', fn ($query) => $query->where('tahun_ajaran_id', $tahunId))
            ->get();

        $santriById = [];
        $mapelById = [];
        $nilai = [];

        foreach ($terms as $term) {
            $cawu = (int) $term->caturwulan->nomor;
            $santriIds = $term->santriTerdaftar->pluck('santri_id')->map(fn ($id) => (int) $id)->all();

            foreach ($term->santriTerdaftar as $roster) {
                if ($roster->santri) {
                    $santriById[$roster->santri_id] = [
                        'id' => $roster->santri->id,
                        'nis' => $roster->santri->nis,
                        'nama' => $roster->santri->nama,
                        'jenis_kelamin' => (int) $roster->santri->jenis_kelamin,
                    ];
                }
            }

            foreach ($term->mapels as $kelasMapel) {
                $mapelId = (int) $kelasMapel->mapel_id;
                $mapelById[$mapelId] ??= [
                    'id' => $mapelId,
                    'nama' => $kelasMapel->mapel?->nama,
                    'guru' => [],
                    'kelas_mapel' => [],
                    'cawu' => [],
                ];
                $mapelById[$mapelId]['kelas_mapel'][$cawu] = $kelasMapel->id;
                $mapelById[$mapelId]['guru'] = array_values(array_unique(array_merge(
                    $mapelById[$mapelId]['guru'],
                    $kelasMapel->guruAssignments->pluck('guru.nama')->filter()->all()
                )));

                $rows = $kelasMapel->nilais->whereIn('santri_id', $santriIds);
                $terkirim = $rows->where('status', Nilai::TERKIRIM);
                $harian = $terkirim->whereNotNull('nilai_harian')->count();
                $ujian = $terkirim->whereNotNull('nilai_ujian')->count();
                $mapelById[$mapelId]['cawu'][$cawu] = [
                    'harian' => $harian,
                    'ujian' => $ujian,
                    'draft' => $rows->where('status', Nilai::DRAFT)->count(),
                    'lengkap' => count($santriIds) > 0 && $harian >= count($santriIds) && $ujian >= count($santriIds),
                    'dikirim_at' => $terkirim->whereNotNull('dikirim_at')->max('dikirim_at')?->toIso8601String(),
                ];

                foreach ($terkirim as $row) {
                    $nilai[$row->santri_id][$mapelId][$cawu] = [
                        'harian' => $row->nilai_harian,
                        'ujian' => $row->nilai_ujian,
                        'akhir' => $row->nilai_akhir,
                    ];
                }
            }
        }

        $mapels = collect($mapelById)->map(function ($mapel) {
            foreach (Nilai::CAWU as $cawu) {
                $mapel['cawu'][$cawu] ??= [
                    'harian' => 0,
                    'ujian' => 0,
                    'draft' => 0,
                    'lengkap' => false,
                    'dikirim_at' => null,
                ];
            }

            return $mapel;
        })->values();
        $santris = collect($santriById)->sortBy('nama')->values();
        $kelasWalikelas = $terms->firstWhere('walikelas_id', $guruId)?->walikelas?->nama
            ?? $terms->first()?->walikelas?->nama;

        return Inertia::render('Dashboard/WaliKelas/Nilai', $dasar + [
            'kelas'   => [
                'id'        => $kelas->id,
                'nama'      => $kelas->nama_kelas,
                'walikelas' => $kelasWalikelas,
            ],
            'mapels'  => $mapels->all(),
            'santris' => $santris,
            'nilai'   => (object) $nilai,
        ]);
    }
}
