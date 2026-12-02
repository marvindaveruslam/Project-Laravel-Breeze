<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TahunAjaran extends Model
{
    protected $table = 'tahun_ajarans';

    protected $fillable = ['nama', 'is_aktif'];

    protected $casts = ['is_aktif' => 'boolean'];

    public function santris()
    {
        return $this->hasMany(Santri::class);
    }

    /**
     * Cari / buat tahun ajaran dari teks, misalnya "2026/2027" atau "2026-2027".
     */
    public static function temukanAtauBuat(?string $nama): ?self
    {
        $nama = trim((string) $nama);
        if ($nama === '') {
            return null;
        }

        $nama = preg_replace('/\s*[-\\\\]\s*/', '/', $nama);

        return static::firstOrCreate(['nama' => $nama], ['is_aktif' => false]);
    }

    public static function aktif(): ?self
    {
        return static::where('is_aktif', true)->first();
    }
}
