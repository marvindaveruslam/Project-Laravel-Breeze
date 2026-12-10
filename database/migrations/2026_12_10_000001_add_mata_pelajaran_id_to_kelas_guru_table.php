<?php

use App\Support\KelasNormalizer;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('kelas_guru', function (Blueprint $table) {
            $table->foreignId('mata_pelajaran_id')
                ->nullable()
                ->after('mata_pelajaran')
                ->constrained('mapels')
                ->nullOnDelete();
        });

        $mapelIds = DB::table('mapels')->get(['id', 'nama'])
            ->mapWithKeys(fn ($mapel) => [mb_strtolower(trim($mapel->nama)) => (int) $mapel->id])
            ->all();

        DB::table('kelas_guru')
            ->whereNotNull('mata_pelajaran')
            ->orderBy('id')
            ->chunkById(500, function ($rows) use (&$mapelIds) {
                foreach ($rows as $row) {
                    $nama = KelasNormalizer::mapel($row->mata_pelajaran);
                    if ($nama === '') {
                        continue;
                    }

                    $kunci = mb_strtolower(trim($nama));
                    $mapelId = $mapelIds[$kunci] ?? null;

                    if (! $mapelId) {
                        $mapelId = DB::table('mapels')->insertGetId([
                            'nama' => $nama,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ]);
                        $mapelIds[$kunci] = $mapelId;
                    }

                    DB::table('kelas_guru')->where('id', $row->id)->update([
                        'mata_pelajaran_id' => $mapelId,
                    ]);
                }
            });
    }

    public function down(): void
    {
        Schema::table('kelas_guru', function (Blueprint $table) {
            $table->dropForeign(['mata_pelajaran_id']);
            $table->dropColumn('mata_pelajaran_id');
        });
    }
};