<?php

namespace App\Http\Controllers;

use App\Models\Nilai;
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

        // Hanya nilai yang sudah dikirim guru pengampu
        $nilai = Nilai::where('santri_id', $santri->id)
            ->where('tahun_ajaran_id', $tahunId)
            ->where('status', Nilai::TERKIRIM)
            ->get();

        $daftarMapel = collect($santri->kelas?->daftarMapel() ?? []);
        foreach ($nilai->pluck('mapel')->unique() as $m) {
            if (! $daftarMapel->contains(fn ($x) => mb_strtolower($x) === mb_strtolower($m))) {
                $daftarMapel->push($m);
            }
        }

        $baris = $daftarMapel->values()->map(function ($m) use ($nilai) {
            $cawu = [];
            foreach (Nilai::CAWU as $c) {
                $n = $nilai->first(fn ($x) => $x->cawu === $c && mb_strtolower($x->mapel) === mb_strtolower($m));
                $cawu[$c] = $n ? [
                    'harian' => $n->nilai_harian,
                    'ujian'  => $n->nilai_ujian,
                    'akhir'  => $n->nilai_akhir,
                ] : null;
            }

            return ['mapel' => $m, 'cawu' => $cawu];
        })->all();

        return Inertia::render('Dashboard/Rapor/Banat', [
            'santri' => [
                'id'           => $santri->id,
                'nis'          => $santri->nis,
                'nama'         => $santri->nama,
                'tempat_lahir' => $santri->tempat_lahir,
                'tanggal_lahir' => $santri->tanggal_lahir?->format('Y-m-d'),
                'kelas'        => $santri->kelas?->nama_kelas,
                'walikelas'    => $santri->kelas?->walikelas?->nama,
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
