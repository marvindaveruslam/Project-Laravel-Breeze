<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KelasMapelGuru extends Model
{
    protected $table = 'kelas_mapel_guru';

    protected $fillable = ['kelas_mapel_id', 'guru_id', 'hari', 'jam_mulai', 'jam_selesai'];

    public function kelasMapel()
    {
        return $this->belongsTo(KelasMapel::class);
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }
}