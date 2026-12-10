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
        if (! Schema::hasTable('caturwulans')) {
            Schema::create('caturwulans', function (Blueprint $table) {
                $table->id();
                $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
                $table->unsignedTinyInteger('nomor');
                $table->timestamps();
                $table->unique(['tahun_ajaran_id', 'nomor']);
            });
        }

        if (! Schema::hasTable('kelas_caturwulan')) {
            Schema::create('kelas_caturwulan', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_id')->constrained('kelas')->cascadeOnDelete();
                $table->foreignId('caturwulan_id')->constrained('caturwulans')->cascadeOnDelete();
                $table->foreignId('walikelas_id')->nullable()->constrained('gurus')->nullOnDelete();
                $table->timestamps();
                $table->unique(['kelas_id', 'caturwulan_id']);
            });
        }

        if (! Schema::hasTable('kelas_mapel')) {
            Schema::create('kelas_mapel', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_caturwulan_id')->constrained('kelas_caturwulan')->cascadeOnDelete();
                $table->foreignId('mapel_id')->constrained('mapels')->restrictOnDelete();
                $table->timestamps();
                $table->unique(['kelas_caturwulan_id', 'mapel_id']);
            });
        }

        if (! Schema::hasTable('kelas_mapel_guru')) {
            Schema::create('kelas_mapel_guru', function (Blueprint $table) {
                $table->id();
                $table->foreignId('kelas_mapel_id')->constrained('kelas_mapel')->cascadeOnDelete();
                $table->foreignId('guru_id')->constrained('gurus')->cascadeOnDelete();
                $table->string('hari')->nullable();
                $table->time('jam_mulai')->nullable();
                $table->time('jam_selesai')->nullable();
                $table->timestamps();
                $table->unique(
                    ['kelas_mapel_id', 'guru_id', 'hari', 'jam_mulai', 'jam_selesai'],
                    'kelas_mapel_guru_slot_unique'
                );
            });
        }
        if (! $this->indexExists('kelas_mapel_guru', 'kelas_mapel_guru_slot_unique')) {
            Schema::table('kelas_mapel_guru', function (Blueprint $table) {
                $table->unique(
                    ['kelas_mapel_id', 'guru_id', 'hari', 'jam_mulai', 'jam_selesai'],
                    'kelas_mapel_guru_slot_unique'
                );
            });
        }

        if (! Schema::hasColumn('kelas_santri', 'kelas_caturwulan_id')) {
            Schema::table('kelas_santri', function (Blueprint $table) {
                $table->foreignId('kelas_caturwulan_id')
                    ->nullable()
                    ->after('santri_id')
                    ->constrained('kelas_caturwulan')
                    ->nullOnDelete();
            });
        }
        if (! $this->indexExists('kelas_santri', 'kelas_santri_term_student_unique')) {
            Schema::table('kelas_santri', function (Blueprint $table) {
                $table->unique(['kelas_caturwulan_id', 'santri_id'], 'kelas_santri_term_student_unique');
            });
        }

        if (! $this->indexExists('nilais', 'nilais_santri_id_fk_index')) {
            Schema::table('nilais', function (Blueprint $table) {
                $table->index('santri_id', 'nilais_santri_id_fk_index');
            });
        }
        if (! $this->indexExists('nilais', 'nilais_tahun_ajaran_id_fk_index')) {
            Schema::table('nilais', function (Blueprint $table) {
                $table->index('tahun_ajaran_id', 'nilais_tahun_ajaran_id_fk_index');
            });
        }
        if ($this->indexExists('nilais', 'nilais_unik')) {
            Schema::table('nilais', function (Blueprint $table) {
                $table->dropUnique('nilais_unik');
            });
        }
        if (! Schema::hasColumn('nilais', 'kelas_santri_id')) {
            Schema::table('nilais', function (Blueprint $table) {
                $table->foreignId('kelas_santri_id')
                    ->nullable()
                    ->after('santri_id')
                    ->constrained('kelas_santri')
                    ->nullOnDelete();
            });
        }
        if (! Schema::hasColumn('nilais', 'kelas_mapel_id')) {
            Schema::table('nilais', function (Blueprint $table) {
                $table->foreignId('kelas_mapel_id')
                    ->nullable()
                    ->after('kelas_santri_id')
                    ->constrained('kelas_mapel')
                    ->nullOnDelete();
            });
        }
        if (! $this->indexExists('nilais', 'nilais_term_roster_mapel_unique')) {
            Schema::table('nilais', function (Blueprint $table) {
                $table->unique(['kelas_santri_id', 'kelas_mapel_id'], 'nilais_term_roster_mapel_unique');
            });
        }

        $caturwulanIds = [];
        foreach (DB::table('tahun_ajarans')->orderBy('id')->get(['id']) as $tahun) {
            foreach ([1, 2, 3] as $nomor) {
                $id = DB::table('caturwulans')
                    ->where('tahun_ajaran_id', $tahun->id)
                    ->where('nomor', $nomor)
                    ->value('id');
                if (! $id) {
                    $id = DB::table('caturwulans')->insertGetId([
                        'tahun_ajaran_id' => $tahun->id,
                        'nomor' => $nomor,
                        'created_at' => now(),
                        'updated_at' => now(),
                    ]);
                }
                $caturwulanIds[$tahun->id . ':' . $nomor] = $id;
            }
        }

        $mapelIds = [];
        foreach (DB::table('mapels')->get(['id', 'nama']) as $mapel) {
            $mapelIds[mb_strtolower(trim($mapel->nama))] = (int) $mapel->id;
        }

        $ensureMapel = function (?string $teks, ?int $id = null) use (&$mapelIds): ?int {
            if ($id && DB::table('mapels')->where('id', $id)->exists()) {
                return $id;
            }

            $nama = KelasNormalizer::mapel($teks);
            if ($nama === '') {
                return null;
            }

            $key = mb_strtolower(trim($nama));
            if (isset($mapelIds[$key])) {
                return $mapelIds[$key];
            }

            $mapelId = DB::table('mapels')->insertGetId([
                'nama' => $nama,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            $mapelIds[$key] = $mapelId;

            return $mapelId;
        };

        $aktifTahunId = DB::table('tahun_ajarans')->where('is_aktif', true)->value('id')
            ?? DB::table('tahun_ajarans')->orderByDesc('nama')->value('id');
        $kelasCaturwulanIds = [];
        $ensureKelasCaturwulan = function (int $kelasId, int $tahunId, int $nomor) use (&$kelasCaturwulanIds, $caturwulanIds): ?int {
            $caturwulanId = $caturwulanIds[$tahunId . ':' . $nomor] ?? null;
            if (! $caturwulanId) {
                return null;
            }

            $key = $kelasId . ':' . $caturwulanId;
            if (isset($kelasCaturwulanIds[$key])) {
                return $kelasCaturwulanIds[$key];
            }

            $existing = DB::table('kelas_caturwulan')
                ->where('kelas_id', $kelasId)
                ->where('caturwulan_id', $caturwulanId)
                ->value('id');
            if ($existing) {
                return $kelasCaturwulanIds[$key] = (int) $existing;
            }

            $waliId = DB::table('kelas')->where('id', $kelasId)->value('walikelas_id');
            $id = DB::table('kelas_caturwulan')->insertGetId([
                'kelas_id' => $kelasId,
                'caturwulan_id' => $caturwulanId,
                'walikelas_id' => $waliId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return $kelasCaturwulanIds[$key] = $id;
        };

        if ($aktifTahunId) {
            foreach (DB::table('kelas')->pluck('id') as $kelasId) {
                foreach ([1, 2, 3] as $nomor) {
                    $ensureKelasCaturwulan((int) $kelasId, (int) $aktifTahunId, $nomor);
                }
            }
        }

        foreach (DB::table('santris')->whereNotNull('kelas_id')->whereNotNull('tahun_ajaran_id')->get(['kelas_id', 'tahun_ajaran_id']) as $santri) {
            foreach ([1, 2, 3] as $nomor) {
                $ensureKelasCaturwulan((int) $santri->kelas_id, (int) $santri->tahun_ajaran_id, $nomor);
            }
        }

        $legacyNilais = DB::table('nilais')->orderBy('id')->get([
            'id', 'santri_id', 'kelas_id', 'tahun_ajaran_id', 'cawu', 'mapel',
        ]);
        foreach ($legacyNilais as $nilai) {
            $kelasId = $nilai->kelas_id ?: DB::table('santris')->where('id', $nilai->santri_id)->value('kelas_id');
            if ($kelasId && in_array((int) $nilai->cawu, [1, 2, 3], true)) {
                $ensureKelasCaturwulan((int) $kelasId, (int) $nilai->tahun_ajaran_id, (int) $nilai->cawu);
            }
        }

        $kelasMapelIds = [];
        $ensureKelasMapel = function (int $kelasCaturwulanId, int $mapelId) use (&$kelasMapelIds): int {
            $key = $kelasCaturwulanId . ':' . $mapelId;
            if (isset($kelasMapelIds[$key])) {
                return $kelasMapelIds[$key];
            }

            $existing = DB::table('kelas_mapel')
                ->where('kelas_caturwulan_id', $kelasCaturwulanId)
                ->where('mapel_id', $mapelId)
                ->value('id');
            if ($existing) {
                return $kelasMapelIds[$key] = (int) $existing;
            }

            return $kelasMapelIds[$key] = DB::table('kelas_mapel')->insertGetId([
                'kelas_caturwulan_id' => $kelasCaturwulanId,
                'mapel_id' => $mapelId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        };

        foreach (DB::table('kelas_caturwulan')->get(['id', 'kelas_id']) as $term) {
            $schedules = DB::table('kelas_guru')->where('kelas_id', $term->kelas_id)->get([
                'guru_id', 'mata_pelajaran', 'mata_pelajaran_id', 'hari', 'jam_mulai', 'jam_selesai',
            ]);
            foreach ($schedules as $schedule) {
                $mapelId = $ensureMapel($schedule->mata_pelajaran, $schedule->mata_pelajaran_id ? (int) $schedule->mata_pelajaran_id : null);
                if (! $mapelId) {
                    continue;
                }

                $kelasMapelId = $ensureKelasMapel((int) $term->id, $mapelId);
                $assignment = [
                    'kelas_mapel_id' => $kelasMapelId,
                    'guru_id' => $schedule->guru_id,
                    'hari' => $schedule->hari,
                    'jam_mulai' => $schedule->jam_mulai,
                    'jam_selesai' => $schedule->jam_selesai,
                    'created_at' => now(),
                    'updated_at' => now(),
                ];
                $exists = DB::table('kelas_mapel_guru')
                    ->where('kelas_mapel_id', $kelasMapelId)
                    ->where('guru_id', $schedule->guru_id)
                    ->where('hari', $schedule->hari)
                    ->where('jam_mulai', $schedule->jam_mulai)
                    ->where('jam_selesai', $schedule->jam_selesai)
                    ->exists();
                if (! $exists) {
                    DB::table('kelas_mapel_guru')->insert($assignment);
                }
            }
        }

        $ensureRoster = function (int $termId, int $kelasId, int $santriId): int {
            $existing = DB::table('kelas_santri')
                ->where('kelas_caturwulan_id', $termId)
                ->where('santri_id', $santriId)
                ->value('id');
            if ($existing) {
                return (int) $existing;
            }

            return DB::table('kelas_santri')->insertGetId([
                'kelas_id' => $kelasId,
                'santri_id' => $santriId,
                'kelas_caturwulan_id' => $termId,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        };

        foreach (DB::table('santris')->whereNotNull('kelas_id')->whereNotNull('tahun_ajaran_id')->get(['id', 'kelas_id', 'tahun_ajaran_id']) as $santri) {
            foreach ([1, 2, 3] as $nomor) {
                $termId = $ensureKelasCaturwulan((int) $santri->kelas_id, (int) $santri->tahun_ajaran_id, $nomor);
                if ($termId) {
                    $ensureRoster($termId, (int) $santri->kelas_id, (int) $santri->id);
                }
            }
        }

        foreach (DB::table('kelas_santri')->whereNull('kelas_caturwulan_id')->get(['kelas_id', 'santri_id']) as $legacyRoster) {
            $santri = DB::table('santris')->where('id', $legacyRoster->santri_id)->first(['kelas_id', 'tahun_ajaran_id']);
            if (! $santri || (int) $santri->kelas_id !== (int) $legacyRoster->kelas_id) {
                continue;
            }

            $tahunId = $santri->tahun_ajaran_id ?: $aktifTahunId;
            foreach ([1, 2, 3] as $nomor) {
                $termId = $ensureKelasCaturwulan((int) $legacyRoster->kelas_id, (int) $tahunId, $nomor);
                if ($termId) {
                    $ensureRoster($termId, (int) $legacyRoster->kelas_id, (int) $legacyRoster->santri_id);
                }
            }
        }

        foreach ($legacyNilais as $nilai) {
            $santri = DB::table('santris')->where('id', $nilai->santri_id)->first(['kelas_id', 'tahun_ajaran_id']);
            $kelasId = (int) ($nilai->kelas_id ?: $santri?->kelas_id);
            $tahunId = (int) $nilai->tahun_ajaran_id;
            $nomor = (int) $nilai->cawu;
            if (! $kelasId || ! in_array($nomor, [1, 2, 3], true)) {
                continue;
            }

            $termId = $ensureKelasCaturwulan($kelasId, $tahunId, $nomor);
            if (! $termId) {
                continue;
            }

            $rosterId = $ensureRoster($termId, $kelasId, (int) $nilai->santri_id);
            $mapelId = $ensureMapel($nilai->mapel);
            if (! $mapelId) {
                continue;
            }

            $kelasMapelId = $ensureKelasMapel($termId, $mapelId);
            DB::table('nilais')->where('id', $nilai->id)->update([
                'kelas_santri_id' => $rosterId,
                'kelas_mapel_id' => $kelasMapelId,
            ]);
        }
    }

    public function down(): void
    {
        Schema::table('nilais', function (Blueprint $table) {
            $table->dropUnique('nilais_term_roster_mapel_unique');
            $table->dropForeign(['kelas_santri_id']);
            $table->dropForeign(['kelas_mapel_id']);
            $table->dropColumn(['kelas_santri_id', 'kelas_mapel_id']);
            $table->unique(['santri_id', 'tahun_ajaran_id', 'cawu', 'mapel'], 'nilais_unik');
        });

        Schema::table('kelas_santri', function (Blueprint $table) {
            $table->dropUnique('kelas_santri_term_student_unique');
            $table->dropForeign(['kelas_caturwulan_id']);
            $table->dropColumn('kelas_caturwulan_id');
        });

        Schema::dropIfExists('kelas_mapel_guru');
        Schema::dropIfExists('kelas_mapel');
        Schema::dropIfExists('kelas_caturwulan');
        Schema::dropIfExists('caturwulans');
    }

    private function indexExists(string $table, string $index): bool
    {
        return DB::table('information_schema.statistics')
            ->where('table_schema', DB::connection()->getDatabaseName())
            ->where('table_name', $table)
            ->where('index_name', $index)
            ->exists();
    }
};