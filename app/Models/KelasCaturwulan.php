<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KelasCaturwulan extends Model
{
    protected $table = 'kelas_caturwulan';

    protected $fillable = ['kelas_id', 'caturwulan_id', 'walikelas_id'];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function caturwulan()
    {
        return $this->belongsTo(Caturwulan::class);
    }

    public function walikelas()
    {
        return $this->belongsTo(Guru::class, 'walikelas_id');
    }

    public function santriTerdaftar()
    {
        return $this->hasMany(KelasSantri::class);
    }

    public function mapels()
    {
        return $this->hasMany(KelasMapel::class);
    }
}