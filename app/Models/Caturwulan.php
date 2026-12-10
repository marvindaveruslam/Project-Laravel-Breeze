<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Caturwulan extends Model
{
    protected $table = 'caturwulans';

    protected $fillable = ['tahun_ajaran_id', 'nomor'];

    protected $casts = ['nomor' => 'integer'];

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }

    public function kelasCaturwulans()
    {
        return $this->hasMany(KelasCaturwulan::class);
    }
}