<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tahap 2 dari 2: menghapus Data Siswa lama (students, grades, student_attendances).
 * Jalankan setelah data hasil salinan di tabel santris / nilais / kehadiran_santris sudah dicek.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('student_attendances');
        Schema::dropIfExists('grades');
        Schema::dropIfExists('students');
    }

    /** Hanya mengembalikan struktur (kosong); data lama tidak bisa dipulihkan dari sini. */
    public function down(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('nis')->unique();
            $table->string('name');
            $table->enum('gender', ['L', 'P']);
            $table->string('class')->nullable();
            $table->foreignId('kelas_id')->nullable()->constrained('kelas')->nullOnDelete();
            $table->string('birth_place')->nullable();
            $table->date('birth_date')->nullable();
            $table->string('parent_name')->nullable();
            $table->string('parent_phone')->nullable();
            $table->string('dormitory')->nullable();
            $table->text('address')->nullable();
            $table->string('homeroom_teacher')->nullable();
            $table->enum('status', ['Aktif', 'Lulus', 'Keluar'])->default('Aktif');
            $table->timestamps();
            $table->index('name');
            $table->index('class');
        });

        Schema::create('grades', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('subject');
            $table->integer('daily_score')->nullable();
            $table->integer('exam_score')->nullable();
            $table->integer('final_score')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'subject']);
        });

        Schema::create('student_attendances', function (Blueprint $table) {
            $table->id();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->date('date');
            $table->enum('status', ['hadir', 'izin', 'sakit', 'alpa']);
            $table->string('note')->nullable();
            $table->timestamps();
            $table->unique(['student_id', 'date']);
        });
    }
};
