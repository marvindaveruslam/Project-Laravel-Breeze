<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 1 dari 2: memindahkan fitur "Data Siswa" ke "Data Santri".
 *
 *  - santris   : tambah biodata wali, asrama, dan status (dulu ada di students); kelas_id boleh kosong.
 *  - nilais    : nilai per santri / mapel / cawu (1-3) / tahun ajaran (harian + ujian).
 *  - kehadiran_santris : catatan kehadiran harian (dulu student_attendances).
 *  - Menyalin data lama (students -> santris, grades -> nilais, student_attendances -> kehadiran_santris).
 *
 * Tabel lama BELUM dihapus di sini; penghapusan ada di migrasi berikutnya supaya
 * hasil penyalinan bisa dicek dulu.
 */
return new class extends Migration
{
    public function up(): void
    {
        // ------------------------------------------------------------------
        // 1. SANTRI: kolom yang sebelumnya hanya ada di students
        // ------------------------------------------------------------------
        Schema::table('santris', function (Blueprint $table) {
            if (! Schema::hasColumn('santris', 'nama_wali')) {
                $table->string('nama_wali')->nullable()->after('no_hp');
            }
            if (! Schema::hasColumn('santris', 'no_hp_wali')) {
                $table->string('no_hp_wali', 30)->nullable()->after('nama_wali');
            }
            if (! Schema::hasColumn('santris', 'asrama')) {
                $table->string('asrama', 100)->nullable()->after('no_hp_wali');
            }
            if (! Schema::hasColumn('santris', 'status')) {
                $table->string('status', 20)->default('Aktif')->after('asrama'); // Aktif | Lulus | Keluar
            }
        });

        // Siswa lama yang belum punya kelas tetap bisa dipindahkan, jadi kelas_id boleh kosong.
        Schema::table('santris', function (Blueprint $table) {
            $table->dropForeign(['kelas_id']);
        });
        Schema::table('santris', function (Blueprint $table) {
            $table->unsignedBigInteger('kelas_id')->nullable()->change();
        });
        Schema::table('santris', function (Blueprint $table) {
            $table->foreign('kelas_id')->references('id')->on('kelas')->cascadeOnDelete();
        });

        // ------------------------------------------------------------------
        // 2. NILAI per cawu
        // ------------------------------------------------------------------
        Schema::create('nilais', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->foreignId('tahun_ajaran_id')->constrained('tahun_ajarans')->cascadeOnDelete();
            $table->foreignId('guru_id')->nullable()->constrained('gurus')->nullOnDelete();

            $table->string('mapel');
            $table->unsignedTinyInteger('cawu');                    // 1, 2, 3
            $table->unsignedTinyInteger('nilai_harian')->nullable();
            $table->unsignedTinyInteger('nilai_ujian')->nullable();
            $table->unsignedTinyInteger('nilai_akhir')->nullable(); // rata-rata harian & ujian

            $table->string('status', 20)->default('draft');         // draft | terkirim
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamps();

            $table->unique(['santri_id', 'tahun_ajaran_id', 'cawu', 'mapel'], 'nilais_unik');
            $table->index(['kelas_id', 'tahun_ajaran_id', 'cawu']);
        });

        // ------------------------------------------------------------------
        // 3. KEHADIRAN santri
        // ------------------------------------------------------------------
        Schema::create('kehadiran_santris', function (Blueprint $table) {
            $table->id();
            $table->foreignId('santri_id')->constrained('santris')->cascadeOnDelete();
            $table->date('tanggal');
            $table->enum('status', ['hadir', 'izin', 'sakit', 'alpa']);
            $table->string('keterangan')->nullable();
            $table->timestamps();

            $table->unique(['santri_id', 'tanggal']);
        });

        // ------------------------------------------------------------------
        // 4. SALIN DATA LAMA
        // ------------------------------------------------------------------
        if (! Schema::hasTable('students')) {
            return;
        }

        $aktifId = DB::table('tahun_ajarans')->where('is_aktif', true)->value('id')
            ?? DB::table('tahun_ajarans')->orderByDesc('nama')->value('id');

        if (! $aktifId) {
            $aktifId = DB::table('tahun_ajarans')->insertGetId([
                'nama' => '2026/2027', 'is_aktif' => true,
                'created_at' => now(), 'updated_at' => now(),
            ]);
        }

        $peta = []; // id students => id santris

        DB::table('students')->orderBy('id')->each(function ($s) use (&$peta, $aktifId) {
            $bio = [
                'tempat_lahir' => $s->birth_place,
                'tanggal_lahir' => $s->birth_date,
                'alamat'       => $s->address,
                'nama_wali'    => $s->parent_name,
                'no_hp_wali'   => $s->parent_phone,
                'asrama'       => $s->dormitory,
            ];

            $ada = DB::table('santris')->where('nis', $s->nis)->first();

            if ($ada) {
                // NIS sudah ada di santris: hanya isi kolom yang masih kosong, data santri tidak ditimpa.
                $isi = [];
                foreach ($bio as $kolom => $nilai) {
                    if (($ada->{$kolom} === null || $ada->{$kolom} === '') && $nilai !== null && $nilai !== '') {
                        $isi[$kolom] = $nilai;
                    }
                }
                if ($ada->kelas_id === null && $s->kelas_id) {
                    $isi['kelas_id'] = $s->kelas_id;
                }
                if ($s->status && $s->status !== 'Aktif') {
                    $isi['status'] = $s->status;
                }
                if ($isi) {
                    DB::table('santris')->where('id', $ada->id)->update($isi + ['updated_at' => now()]);
                }
                $peta[$s->id] = $ada->id;

                return;
            }

            $peta[$s->id] = DB::table('santris')->insertGetId($bio + [
                'nis'             => $s->nis,
                'nama'            => $s->name,
                'jenis_kelamin'   => $s->gender === 'P' ? 2 : 1,
                'kelas_id'        => $s->kelas_id,
                'tahun_ajaran_id' => $aktifId,
                'status'          => $s->status ?: 'Aktif',
                'created_at'      => now(),
                'updated_at'      => now(),
            ]);
        });

        // Nilai lama tidak punya cawu -> dimasukkan ke Cawu 1 tahun ajaran aktif, status sudah terkirim
        // supaya langsung terlihat di halaman wali kelas. Silakan dipindah/diperbaiki bila perlu.
        if (Schema::hasTable('grades')) {
            DB::table('grades')->orderBy('id')->each(function ($g) use ($peta, $aktifId) {
                $santriId = $peta[$g->student_id] ?? null;
                if (! $santriId) {
                    return;
                }

                DB::table('nilais')->updateOrInsert(
                    [
                        'santri_id'       => $santriId,
                        'tahun_ajaran_id' => $aktifId,
                        'cawu'            => 1,
                        'mapel'           => $g->subject,
                    ],
                    [
                        'kelas_id'     => DB::table('santris')->where('id', $santriId)->value('kelas_id'),
                        'nilai_harian' => $g->daily_score,
                        'nilai_ujian'  => $g->exam_score,
                        'nilai_akhir'  => $g->final_score,
                        'status'       => 'terkirim',
                        'dikirim_at'   => now(),
                        'created_at'   => $g->created_at ?? now(),
                        'updated_at'   => now(),
                    ]
                );
            });
        }

        if (Schema::hasTable('student_attendances')) {
            DB::table('student_attendances')->orderBy('id')->each(function ($a) use ($peta) {
                $santriId = $peta[$a->student_id] ?? null;
                if (! $santriId) {
                    return;
                }

                DB::table('kehadiran_santris')->updateOrInsert(
                    ['santri_id' => $santriId, 'tanggal' => $a->date],
                    [
                        'status'     => $a->status,
                        'keterangan' => $a->note,
                        'created_at' => $a->created_at ?? now(),
                        'updated_at' => now(),
                    ]
                );
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('kehadiran_santris');
        Schema::dropIfExists('nilais');

        Schema::table('santris', function (Blueprint $table) {
            $table->dropColumn(['nama_wali', 'no_hp_wali', 'asrama', 'status']);
        });
        // kelas_id sengaja dibiarkan nullable (mengembalikannya gagal jika sudah ada santri tanpa kelas).
    }
};
