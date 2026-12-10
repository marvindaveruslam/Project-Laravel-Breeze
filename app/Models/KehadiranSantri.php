<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KehadiranSantri extends Model
{
    protected $table = 'kehadiran_santris';

    public const STATUSES = ['hadir', 'izin', 'sakit', 'alpa'];

    protected $fillable = ['santri_id', 'mapel_id', 'tanggal', 'status', 'keterangan'];

    protected $casts = [
        'tanggal' => 'date:Y-m-d',
    ];

    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    public function mapel()
    {
        return $this->belongsTo(Mapel::class);
    }
}
