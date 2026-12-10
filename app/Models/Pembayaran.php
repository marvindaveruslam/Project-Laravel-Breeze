<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Pembayaran extends Model
{
    protected $table = 'pembayarans';

    protected $fillable = [
        'santri_id',
        'kelas_id',
        'tagihan',
        'terbayar',
        'tanggal',
        'keterangan',
    ];

    protected $casts = [
        'tagihan'  => 'integer',
        'terbayar' => 'integer',
        'tanggal'  => 'date:Y-m-d',
    ];

    protected $appends = ['kekurangan', 'status'];

    public function santri()
    {
        return $this->belongsTo(Santri::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function getKekuranganAttribute(): int
    {
        return max(0, $this->tagihan - $this->terbayar);
    }

    /** Status dihitung dari nominal, jadi selalu konsisten dengan data. */
    public function getStatusAttribute(): string
    {
        if ($this->terbayar >= $this->tagihan) {
            return 'Lunas';
        }

        return $this->terbayar > 0 ? 'Kurang' : 'Belum Bayar';
    }
}
