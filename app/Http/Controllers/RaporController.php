<?php

namespace App\Http\Controllers;

use App\Models\Nilai;
use App\Models\KelasSantri;
use App\Models\Santri;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Inertia\Inertia;

/**
 * Rapor Banat (santri perempuan): satu halaman, tampil langsung di website dan bisa dicetak.
 */
class RaporController extends Controller
{
    public function banat(Request $request, Santri $santri)
    {
        Gate::authorize('viewDetail', $santri);

        if (! $santri->isPerempuan()) {
            return back()->with('error', 'Rapor Banat hanya untuk santri perempuan.');
        }

        $santri->load('kelas.walikelas:id,nama');

        $tahunAjarans = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'is_aktif']);
        $tahunId = (int) $request->query('tahun_ajaran_id')
            ?: ($tahunAjarans->firstWhere('is_aktif', true)?->id ?? $tahunAjarans->first()?->id);

        $rosters = KelasSantri::with([
            'kelasCaturwulan.caturwulan:id,tahun_ajaran_id,nomor',
            'kelasCaturwulan.kelas:id,nama_kelas',
            'kelasCaturwulan.walikelas:id,nama',
            'kelasCaturwulan.mapels.mapel:id,nama',
        ])
            ->where('santri_id', $santri->id)
            ->whereHas('kelasCaturwulan.caturwulan', fn ($query) => $query->where('tahun_ajaran_id', $tahunId))
            ->get();

        $nilai = Nilai::with([
            'kelasMapel.mapel:id,nama',
            'kelasMapel.kelasCaturwulan.caturwulan:id,nomor',
        ])
            ->whereIn('kelas_santri_id', $rosters->pluck('id'))
            ->where('status', Nilai::TERKIRIM)
            ->get();

        $barisByMapel = [];
        foreach ($rosters as $roster) {
            $term = $roster->kelasCaturwulan;
            $cawu = (int) $term->caturwulan->nomor;
            foreach ($term->mapels as $kelasMapel) {
                $mapelId = (int) $kelasMapel->mapel_id;
                $barisByMapel[$mapelId] ??= ['mapel' => $kelasMapel->mapel?->nama, 'cawu' => []];
            }
        }

        foreach ($nilai as $row) {
            $kelasMapel = $row->kelasMapel;
            $mapelId = (int) $kelasMapel->mapel_id;
            $cawu = (int) $kelasMapel->kelasCaturwulan->caturwulan->nomor;
            $barisByMapel[$mapelId] ??= ['mapel' => $kelasMapel->mapel?->nama, 'cawu' => []];
            $barisByMapel[$mapelId]['cawu'][$cawu] = [
                'harian' => $row->nilai_harian,
                'ujian' => $row->nilai_ujian,
                'akhir' => $row->nilai_akhir,
            ];
        }

        $baris = collect($barisByMapel)->map(function ($row) {
            foreach (Nilai::CAWU as $cawu) {
                $row['cawu'][$cawu] ??= null;
            }

            return $row;
        })->sortBy('mapel')->values()->all();
        $termForReport = $rosters->first(fn ($roster) => (int) $roster->kelasCaturwulan->caturwulan->nomor === 1)
            ?->kelasCaturwulan ?? $rosters->first()?->kelasCaturwulan;

        return Inertia::render('Dashboard/Rapor/Banat', [
            'santri' => [
                'id'           => $santri->id,
                'nis'          => $santri->nis,
                'nama'         => $santri->nama,
                'tempat_lahir' => $santri->tempat_lahir,
                'tanggal_lahir' => $santri->tanggal_lahir?->format('Y-m-d'),
                'kelas'        => $termForReport?->kelas?->nama_kelas ?? $santri->kelas?->nama_kelas,
                'walikelas'    => $termForReport?->walikelas?->nama ?? $santri->kelas?->walikelas?->nama,
            ],
            'tahunAjaran'  => $tahunAjarans->firstWhere('id', $tahunId)?->nama,
            'tahunAjarans' => $tahunAjarans,
            'tahunAjaranId' => $tahunId,
            'baris'        => $baris,
            'lembaga'      => config('rapor.lembaga'),
            'alamat'       => config('rapor.alamat'),
        ]);
    }
}
