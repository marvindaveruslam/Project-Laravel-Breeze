<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KelasMapel extends Model
{
    protected $table = 'kelas_mapel';

    protected $fillable = ['kelas_caturwulan_id', 'mapel_id'];

    public function kelasCaturwulan()
    {
        return $this->belongsTo(KelasCaturwulan::class);
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }

    public function guruAssignments()
    {
        return $this->hasMany(KelasMapelGuru::class);
    }

    public function nilais()
    {
        return $this->hasMany(Nilai::class);
    }
}