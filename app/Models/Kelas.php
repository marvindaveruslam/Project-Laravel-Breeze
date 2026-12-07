<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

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
     * Relasi ke Santri. Santri menyimpan kelas_id langsung di tabel santris,
     * sehingga relasinya hasMany (sebelumnya salah memakai pivot + model Student).
     */
    public function santris()
    {
        return $this->hasMany(Santri::class, 'kelas_id');
    }

    /**
     * Relasi ke Guru Pengajar (Many-to-Many)
     */
    public function gurus()
    {
        return $this->belongsToMany(Guru::class, 'kelas_guru', 'kelas_id', 'guru_id')
                    ->withPivot('mata_pelajaran', 'hari', 'jam_mulai', 'jam_selesai')
                    ->withTimestamps();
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
     * Daftar mata pelajaran yang diajarkan di kelas ini (dari jadwal kelas_guru), tanpa duplikat.
     *
     * @return list<string>
     */
    public function daftarMapel(): array
    {
        $hasil = [];
        foreach (\Illuminate\Support\Facades\DB::table('kelas_guru')
            ->where('kelas_id', $this->id)
            ->whereNotNull('mata_pelajaran')
            ->pluck('mata_pelajaran') as $m) {
            $m = trim((string) $m);
            if ($m !== '') {
                $hasil[mb_strtolower($m)] ??= $m;
            }
        }
        $hasil = array_values($hasil);
        sort($hasil, SORT_NATURAL | SORT_FLAG_CASE);

        return $hasil;
    }

    public function scopeTahfidz($query)
    {
        return $query->where('is_tahfidz', true);
    }
}
