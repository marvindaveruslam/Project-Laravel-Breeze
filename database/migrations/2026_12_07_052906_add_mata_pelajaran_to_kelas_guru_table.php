<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('kelas_guru', function (Blueprint $table) {
            // Menambahkan kolom mata_pelajaran bertipe string (teks)
            // nullable() agar data lama yang belum punya mapel tidak error
            $table->string('mata_pelajaran')->nullable()->after('guru_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('kelas_guru', function (Blueprint $table) {
            // Menghapus kolom jika migrasi di-rollback
            $table->dropColumn('mata_pelajaran');
        });
    }
};