<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Facades\DB;

class Kelas extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama_kelas',
        'tingkat',
        'is_tahfidz',
        'walikelas_id',
    ];

    protected $casts = [
        'is_tahfidz' => 'boolean',
    ];

    /**
     * Kelas yang namanya mengandung "tahfidz" otomatis ditandai sebagai kelas Tahfidz.
     */
    protected static function booted(): void
    {
        static::saving(function (Kelas $kelas) {
            if (str_contains(mb_strtolower((string) $kelas->nama_kelas), 'tahfidz')) {
                $kelas->is_tahfidz = true;
            }
        });
    }

    /**
     * Relasi ke Santri.
     */
    public function santris()
    {
        return $this->hasMany(Santri::class, 'kelas_id');
    }

    /**
     * Relasi ke Guru Pengajar (Many-to-Many)
     * Menggunakan pivot `kelas_guru` dengan foreign key `mata_pelajaran_id`.
     */
    public function gurus()
    {
        return $this->belongsToMany(Guru::class, 'kelas_guru', 'kelas_id', 'guru_id')
                    ->withPivot('mata_pelajaran_id', 'hari', 'jam_mulai', 'jam_selesai')
                    ->withTimestamps();
    }

    public function kelasCaturwulans()
    {
        return $this->hasMany(KelasCaturwulan::class);
    }

    /**
     * Relasi ke Walikelas (1 Kelas punya 1 Wali Kelas)
     */
    public function walikelas()
    {
        return $this->belongsTo(Guru::class, 'walikelas_id');
    }

    /**
     * Relasi ke Absensi
     */
    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Daftar mata pelajaran yang diajarkan di kelas ini.
     * Mengambil nama mapel dari tabel master `mapels` melalui `mata_pelajaran_id`.
     *
     * @return list<string>
     */
    public function daftarMapel(): array
    {
        $mapelIds = DB::table('kelas_guru')
            ->where('kelas_id', $this->id)
            ->whereNotNull('mata_pelajaran_id')
            ->pluck('mata_pelajaran_id')
            ->unique()
            ->values();

        if ($mapelIds->isEmpty()) {
            return [];
        }

        $hasil = Mapel::whereIn('id', $mapelIds)
            ->pluck('nama')
            ->map(fn ($m) => trim((string) $m))
            ->filter(fn ($m) => $m !== '')
            ->unique()
            ->values()
            ->all();

        sort($hasil, SORT_NATURAL | SORT_FLAG_CASE);

        return $hasil;
    }

    public function scopeTahfidz($query)
    {
        return $query->where('is_tahfidz', true);
    }
}