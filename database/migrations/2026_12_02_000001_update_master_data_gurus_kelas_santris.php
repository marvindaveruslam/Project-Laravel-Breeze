<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // ---------------------------------------------------------
        // 1. GURU: hapus jenis kelamin, mapel & NIP boleh kosong
        // ---------------------------------------------------------
        if (Schema::hasColumn('gurus', 'jenis_kelamin')) {
            Schema::table('gurus', function (Blueprint $table) {
                $table->dropColumn('jenis_kelamin');
            });
        }

        // Kolom ini ada di sebagian database dan tidak ada di yang lain, jadi
        // dicek dulu (sebelumnya langsung di-modify dan error 1054).
        if (Schema::hasColumn('gurus', 'mata_pelajaran')) {
            Schema::table('gurus', function (Blueprint $table) {
                $table->string('mata_pelajaran')->nullable()->change();
            });
        } else {
            Schema::table('gurus', function (Blueprint $table) {
                $table->string('mata_pelajaran')->nullable()->after('nama');
            });
        }

        // ---------------------------------------------------------
        // 2. KELAS: penanda kelas Tahfidz
        // ---------------------------------------------------------
        if (! Schema::hasColumn('kelas', 'is_tahfidz')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->boolean('is_tahfidz')->default(false)->after('tingkat');
            });
        }

        DB::table('kelas')
            ->whereRaw('LOWER(nama_kelas) LIKE ?', ['%tahfidz%'])
            ->update(['is_tahfidz' => true]);

        // ---------------------------------------------------------
        // 3. TAHUN AJARAN
        // ---------------------------------------------------------
        if (! Schema::hasTable('tahun_ajarans')) {
            Schema::create('tahun_ajarans', function (Blueprint $table) {
                $table->id();
                $table->string('nama')->unique();          // contoh: 2026/2027
                $table->boolean('is_aktif')->default(false);
                $table->timestamps();
            });

            DB::table('tahun_ajarans')->insert([
                'nama'       => '2026/2027',
                'is_aktif'   => true,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        // ---------------------------------------------------------
        // 4. SANTRI: tahun ajaran + kolom biodata boleh kosong
        //    (form hanya mewajibkan NIS, nama, jenis kelamin sehingga
        //     sebelumnya data gagal tersimpan di database)
        // ---------------------------------------------------------
        Schema::table('santris', function (Blueprint $table) {
            $table->string('tempat_lahir')->nullable()->change();
            $table->date('tanggal_lahir')->nullable()->change();
            $table->text('alamat')->nullable()->change();
        });

        if (! Schema::hasColumn('santris', 'tahun_ajaran_id')) {
            Schema::table('santris', function (Blueprint $table) {
                $table->foreignId('tahun_ajaran_id')
                    ->nullable()
                    ->after('kelas_id')
                    ->constrained('tahun_ajarans')
                    ->nullOnDelete();
            });

            // Santri lama otomatis masuk tahun ajaran aktif
            $aktif = DB::table('tahun_ajarans')->where('is_aktif', true)->value('id');
            if ($aktif) {
                DB::table('santris')->whereNull('tahun_ajaran_id')->update(['tahun_ajaran_id' => $aktif]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('santris', 'tahun_ajaran_id')) {
            Schema::table('santris', function (Blueprint $table) {
                $table->dropForeign(['tahun_ajaran_id']);
                $table->dropColumn('tahun_ajaran_id');
            });
        }

        Schema::dropIfExists('tahun_ajarans');

        if (Schema::hasColumn('kelas', 'is_tahfidz')) {
            Schema::table('kelas', function (Blueprint $table) {
                $table->dropColumn('is_tahfidz');
            });
        }

        if (! Schema::hasColumn('gurus', 'jenis_kelamin')) {
            Schema::table('gurus', function (Blueprint $table) {
                $table->tinyInteger('jenis_kelamin')->default(1)->after('nama');
            });
        }
    }
};
