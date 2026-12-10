<?php

namespace App\Support;

use App\Models\Caturwulan;
use App\Models\Kelas;
use App\Models\KelasCaturwulan;
use App\Models\KelasMapel;
use App\Models\KelasMapelGuru;
use App\Models\TahunAjaran;
use Illuminate\Support\Facades\DB;

class AcademicOfferingSync
{
    public static function syncCurrentYear(Kelas $kelas): void
    {
        $tahunAjaranId = TahunAjaran::aktif()?->id;
        if (! $tahunAjaranId) {
            return;
        }

        self::syncYear($kelas, (int) $tahunAjaranId);
    }

    public static function syncYear(Kelas $kelas, int $tahunAjaranId): void
    {
        DB::transaction(function () use ($kelas, $tahunAjaranId) {
            $schedules = DB::table('kelas_guru')
                ->where('kelas_id', $kelas->id)
                ->whereNotNull('mata_pelajaran_id')
                ->get(['guru_id', 'mata_pelajaran_id', 'hari', 'jam_mulai', 'jam_selesai']);

            foreach ([1, 2, 3] as $nomor) {
                $caturwulan = Caturwulan::firstOrCreate([
                    'tahun_ajaran_id' => $tahunAjaranId,
                    'nomor' => $nomor,
                ]);
                $term = KelasCaturwulan::firstOrCreate(
                    ['kelas_id' => $kelas->id, 'caturwulan_id' => $caturwulan->id],
                    ['walikelas_id' => $kelas->walikelas_id]
                );
                if ((int) $term->walikelas_id !== (int) $kelas->walikelas_id) {
                    $term->update(['walikelas_id' => $kelas->walikelas_id]);
                }

                $kelasMapels = $term->mapels()->get();
                foreach ($kelasMapels as $kelasMapel) {
                    $kelasMapel->guruAssignments()->delete();
                }

                foreach ($schedules as $schedule) {
                    $kelasMapel = KelasMapel::firstOrCreate([
                        'kelas_caturwulan_id' => $term->id,
                        'mapel_id' => $schedule->mata_pelajaran_id,
                    ]);

                    KelasMapelGuru::firstOrCreate([
                        'kelas_mapel_id' => $kelasMapel->id,
                        'guru_id' => $schedule->guru_id,
                        'hari' => $schedule->hari,
                        'jam_mulai' => $schedule->jam_mulai,
                        'jam_selesai' => $schedule->jam_selesai,
                    ]);
                }
            }
        });
    }
}
