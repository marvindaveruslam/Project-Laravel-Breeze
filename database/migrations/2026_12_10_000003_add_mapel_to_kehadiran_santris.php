<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! $this->indexExists('kehadiran_santris', 'kehadiran_santris_santri_id_fk_index')) {
            Schema::table('kehadiran_santris', function (Blueprint $table) {
                $table->index('santri_id', 'kehadiran_santris_santri_id_fk_index');
            });
        }

        if (! Schema::hasColumn('kehadiran_santris', 'mapel_id')) {
            Schema::table('kehadiran_santris', function (Blueprint $table) {
                $table->foreignId('mapel_id')
                    ->nullable()
                    ->after('santri_id')
                    ->constrained('mapels')
                    ->nullOnDelete();
            });
        }

        if ($this->indexExists('kehadiran_santris', 'kehadiran_santris_santri_id_tanggal_unique')) {
            Schema::table('kehadiran_santris', function (Blueprint $table) {
                $table->dropUnique('kehadiran_santris_santri_id_tanggal_unique');
            });
        }

        if (! $this->indexExists('kehadiran_santris', 'kehadiran_santri_date_mapel_unique')) {
            Schema::table('kehadiran_santris', function (Blueprint $table) {
                $table->unique(['santri_id', 'tanggal', 'mapel_id'], 'kehadiran_santri_date_mapel_unique');
            });
        }
    }

    public function down(): void
    {
        if ($this->indexExists('kehadiran_santris', 'kehadiran_santri_date_mapel_unique')) {
            Schema::table('kehadiran_santris', function (Blueprint $table) {
                $table->dropUnique('kehadiran_santri_date_mapel_unique');
            });
        }

        if (Schema::hasColumn('kehadiran_santris', 'mapel_id')) {
            Schema::table('kehadiran_santris', function (Blueprint $table) {
                $table->dropForeign(['mapel_id']);
                $table->dropColumn('mapel_id');
                $table->unique(['santri_id', 'tanggal']);
            });
        }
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
