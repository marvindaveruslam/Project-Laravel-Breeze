<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Santri extends Model
{
    public const STATUSES = ['Aktif', 'Lulus', 'Keluar'];

    protected $fillable = [
        'nis',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_hp',
        'nama_wali',
        'no_hp_wali',
        'asrama',
        'status',
        'kelas_id',
        'tahun_ajaran_id',
    ];

    protected $casts = [
        'tanggal_lahir' => 'date:Y-m-d',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class, 'tahun_ajaran_id');
    }

    public function kelasSantris()
    {
        return $this->hasMany(KelasSantri::class);
    }

    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class);
    }

    public function kehadirans()
    {
        return $this->hasMany(KehadiranSantri::class);
    }

    /** Jenis kelamin disimpan 1 = laki-laki, 2 = perempuan. */
    public function isPerempuan(): bool
    {
        return (int) $this->jenis_kelamin === 2;
    }
}
