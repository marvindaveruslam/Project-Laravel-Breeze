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
        // Master nama mata pelajaran (paten: nama tidak diketik bebas oleh pengguna)
        if (! Schema::hasTable('mapels')) {
            Schema::create('mapels', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();
                $table->timestamps();
            });
        }

        // Mapel yang dikuasai guru (maks. 3 dijaga di aplikasi).
        // TERPISAH dari kelas_guru (penugasan mengajar di kelas) dan kelas.walikelas_id (wali kelas).
        if (! Schema::hasTable('guru_mapel')) {
            Schema::create('guru_mapel', function (Blueprint $table) {
                $table->id();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->foreignId('mapel_id')->constrained('mapels')->cascadeOnDelete();
                $table->timestamps();

                $table->unique(['guru_id', 'mapel_id']);
            });
        }

        // Isi awal master dari data yang sudah ada (kelas_guru), dengan penulisan yang dirapikan
        $nama = [];
        if (Schema::hasTable('kelas_guru')) {
            foreach (DB::table('kelas_guru')->whereNotNull('mata_pelajaran')->distinct()->pluck('mata_pelajaran') as $m) {
                $n = KelasNormalizer::mapel($m);
                if ($n !== '') {
                    $nama[mb_strtolower($n)] = $n;
                }
            }
        }
        foreach ($nama as $n) {
            DB::table('mapels')->updateOrInsert(['nama' => $n], ['created_at' => now(), 'updated_at' => now()]);
        }

        // Hubungkan guru dengan mapel yang sudah ia ampu di kelas
        if (Schema::hasTable('kelas_guru')) {
            $peta = DB::table('mapels')->pluck('id', 'nama');
            $rows = DB::table('kelas_guru')->whereNotNull('mata_pelajaran')
                ->select('guru_id', 'mata_pelajaran')->distinct()->get();

            foreach ($rows as $r) {
                $mapelId = $peta[KelasNormalizer::mapel($r->mata_pelajaran)] ?? null;
                if ($mapelId) {
                    DB::table('guru_mapel')->updateOrInsert(
                        ['guru_id' => $r->guru_id, 'mapel_id' => $mapelId],
                        ['created_at' => now(), 'updated_at' => now()]
                    );
                }
            }
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('guru_mapel');
        Schema::dropIfExists('mapels');
    }
};
