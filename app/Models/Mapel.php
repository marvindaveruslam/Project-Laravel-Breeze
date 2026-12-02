<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Master nama mata pelajaran. Nama bersifat paten: dipilih dari daftar ini,
 * tidak diketik bebas di form guru / jadwal kelas.
 */
class Mapel extends Model
{
    protected $table = 'mapels';

    protected $fillable = ['nama'];

    public function gurus()
    {
        return $this->belongsToMany(Guru::class, 'guru_mapel', 'mapel_id', 'guru_id')->withTimestamps();
    }
}
