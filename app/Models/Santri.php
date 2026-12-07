<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Santri extends Model
{
    protected $fillable = [
        'nis',
        'nama',
        'jenis_kelamin',
        'tempat_lahir',
        'tanggal_lahir',
        'alamat',
        'no_hp',
        'kelas_id',
        'tahun_ajaran_id',
        'dormitory',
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

    /**
     * Relasi ke Data Keluarga (StudentFamily)
     * Satu santri bisa memiliki banyak data keluarga (Ayah, Ibu, Wali, dll)
     */
    public function families()
    {
        return $this->hasMany(StudentFamily::class, 'santri_id');
    }
}