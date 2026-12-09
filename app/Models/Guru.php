<?php
// app/Models/Guru.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Guru extends Model
{
    use HasFactory;

    protected $table = 'gurus';

    // INI YANG HILANG SEBELUMNYA (Penyebab Error Undefined Constant)
    public const MAKS_MAPEL = 3; 

    protected $fillable = [
        'nama',
        'nip',
        'role',
        'no_hp',
        'alamat',
        'mata_pelajaran', // Kolom ringkasan teks (opsional)
        'user_id',
    ];

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Relasi ke Kelas (Many-to-Many) via pivot kelas_guru
     */
    public function kelas()
    {
        return $this->belongsToMany(Kelas::class, 'kelas_guru', 'guru_id', 'kelas_id')
                    ->withPivot('mata_pelajaran_id', 'hari', 'jam_mulai', 'jam_selesai')
                    ->withTimestamps();
    }

    public function waliKelas()
    {
        return $this->hasOne(Kelas::class, 'walikelas_id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ---------------------------------------------------------
    // SISA KODE RELASI MAPEL & TAHFIDZ TETAP DIPERTAHANKAN
    // ---------------------------------------------------------

    public function tetapkanWaliKelas(?int $kelasId): void
    {
        DB::transaction(function () use ($kelasId) {
            Kelas::where('walikelas_id', $this->id)
                ->when($kelasId, fn ($q) => $q->where('id', '!=', $kelasId))
                ->update(['walikelas_id' => null]);

            if ($kelasId) {
                $kelas = Kelas::findOrFail($kelasId);
                $kelas->update(['walikelas_id' => $this->id]);
            }
        });
    }

    public function ringkasanTahfidz(): array
    {
        $kelas = $this->relationLoaded('kelas') ? $this->kelas : $this->kelas()->get();
        $kelas = $kelas->unique('id');

        $tahfidz = $kelas->where('is_tahfidz', true)->pluck('nama_kelas')->values()->all();
        $lain    = $kelas->where('is_tahfidz', false)->pluck('nama_kelas')->values()->all();

        return [
            'mengajar_tahfidz'     => count($tahfidz) > 0,
            'mengajar_kelas_lain'  => count($lain) > 0,
            'tahfidz_dan_lain'     => count($tahfidz) > 0 && count($lain) > 0,
            'kelas_tahfidz'        => $tahfidz,
            'kelas_lain'           => $lain,
        ];
    }

    public function scopeMengajarTahfidz($query)
    {
        return $query->whereHas('kelas', fn ($q) => $q->where('kelas.is_tahfidz', true));
    }

    public function scopeTahfidzDanKelasLain($query)
    {
        return $query->whereHas('kelas', fn ($q) => $q->where('kelas.is_tahfidz', true))
                     ->whereHas('kelas', fn ($q) => $q->where('kelas.is_tahfidz', false));
    }
}