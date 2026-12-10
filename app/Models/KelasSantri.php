<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KelasSantri extends Model
{
    protected $table = 'kelas_santri';

    protected $fillable = [
        'kelas_id',
        'santri_id',
        'kelas_caturwulan_id',
    ];

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    public function kelasCaturwulan()
    {
        return $this->belongsTo(KelasCaturwulan::class);
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class);
    }
}
