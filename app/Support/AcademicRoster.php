<?php

namespace App\Support;

use App\Models\Caturwulan;
use App\Models\Kelas;
use App\Models\KelasCaturwulan;
use App\Models\KelasSantri;
use App\Models\Santri;

class AcademicRoster
{
    public static function sync(Santri $santri): void
    {
        $kelasId = (int) $santri->kelas_id;
        $tahunAjaranId = (int) $santri->tahun_ajaran_id;
        if (! $kelasId || ! $tahunAjaranId) {
            return;
        }

        $walikelasId = Kelas::whereKey($kelasId)->value('walikelas_id');

        foreach ([1, 2, 3] as $nomor) {
            $caturwulan = Caturwulan::firstOrCreate([
                'tahun_ajaran_id' => $tahunAjaranId,
                'nomor' => $nomor,
            ]);
            $kelasCaturwulan = KelasCaturwulan::firstOrCreate(
                ['kelas_id' => $kelasId, 'caturwulan_id' => $caturwulan->id],
                ['walikelas_id' => $walikelasId]
            );

            KelasSantri::firstOrCreate([
                'kelas_caturwulan_id' => $kelasCaturwulan->id,
                'santri_id' => $santri->id,
            ], ['kelas_id' => $kelasId]);
        }
    }
}
