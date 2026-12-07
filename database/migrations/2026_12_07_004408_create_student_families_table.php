<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('student_families', function (Blueprint $table) {
            $table->id();
            
            // PERBAIKAN: Ubah 'students' menjadi 'santris' dan 'student_id' menjadi 'santri_id'
            $table->foreignId('santri_id')->constrained('santris')->onDelete('cascade');
            
            $table->string('family_name');
            $table->tinyInteger('family_status')->default(3);
            $table->string('family_phone')->nullable();
            $table->timestamps();
        });
    }
    
    public function down(): void {
        Schema::dropIfExists('student_families');
    }
};