<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Nilai satu santri untuk satu mata pelajaran pada satu cawu & tahun ajaran.
 * Setiap cawu punya nilai harian dan nilai ujian.
 */
class Nilai extends Model
{
    protected $table = 'nilais';

    public const CAWU = [1, 2, 3];
    public const DRAFT = 'draft';
    public const TERKIRIM = 'terkirim';

    protected $fillable = [
        'santri_id',
        'kelas_santri_id',
        'kelas_mapel_id',
        'kelas_id',
        'tahun_ajaran_id',
        'guru_id',
        'mapel',
        'cawu',
        'nilai_harian',
        'nilai_ujian',
        'nilai_akhir',
        'status',
        'dikirim_at',
    ];

    protected $casts = [
        'cawu'         => 'integer',
        'nilai_harian' => 'integer',
        'nilai_ujian'  => 'integer',
        'nilai_akhir'  => 'integer',
        'dikirim_at'   => 'datetime',
    ];

    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    public function kelasSantri()
    {
        return $this->belongsTo(KelasSantri::class);
    }

    public function kelasMapel()
    {
        return $this->belongsTo(KelasMapel::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    /** Rata-rata nilai harian & ujian (hanya yang terisi), dibulatkan. */
    public static function hitungAkhir($harian, $ujian): ?int
    {
        $ada = array_filter([$harian, $ujian], fn ($v) => $v !== null && $v !== '');

        return count($ada) ? (int) round(array_sum($ada) / count($ada)) : null;
    }
}
