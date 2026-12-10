<?php
// app/Models/Guru.php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

class Guru extends Model
{
    use HasFactory;

    protected $table = 'gurus';

    /** Batas mata pelajaran yang boleh diampu satu guru. */
    public const MAKS_MAPEL = 3;

    protected $fillable = [
        'nama',
        'nip',
        'role',
        'no_hp',
        'alamat',
        'mata_pelajaran',
        'user_id',
    ];

    /**
     * Relasi ke Absensi
     */
    public function absensis()
    {
        return $this->hasMany(Absensi::class);
    }

    /**
     * Relasi ke Mata Pelajaran (master)
     */
    public function mataPelajarans()
    {
        return $this->hasMany(MataPelajaran::class);
    }

    /**
     * Mata pelajaran yang diampu guru ini (diambil dari master `mapels`).
     */
    public function mapels()
    {
        return $this->belongsToMany(Mapel::class, 'guru_mapel', 'guru_id', 'mapel_id')->withTimestamps();
    }

    /**
     * Relasi ke Kelas (Many-to-Many)
     * PERBAIKAN: withPivot menggunakan 'mata_pelajaran_id'.
     */
    public function kelas()
    {
        return $this->belongsToMany(Kelas::class, 'kelas_guru', 'guru_id', 'kelas_id')
                    ->withPivot('mata_pelajaran_id', 'hari', 'jam_mulai', 'jam_selesai')
                    ->withTimestamps();
    }

    /**
     * Relasi sebagai Wali Kelas
     */
    public function waliKelas()
    {
        return $this->hasOne(Kelas::class, 'walikelas_id');
    }

    /**
     * Akun login milik guru ini
     */
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // ---------------------------------------------------------
    // MATA PELAJARAN GURU (maks. 3, nama dari master)
    // ---------------------------------------------------------

    public function setMapel(array $mapelIds): void
    {
        $this->mapels()->sync(array_values(array_unique($mapelIds)));
        $this->perbaruiRingkasanMapel();
    }

    public function tambahMapel(int $mapelId): bool
    {
        if ($this->mapels()->where('mapels.id', $mapelId)->exists()) {
            return true;
        }

        if ($this->mapels()->count() >= self::MAKS_MAPEL) {
            return false;
        }

        $this->mapels()->attach($mapelId);
        $this->perbaruiRingkasanMapel();

        return true;
    }

    public function perbaruiRingkasanMapel(): void
    {
        if (! Schema::hasColumn('gurus', 'mata_pelajaran')) {
            return;
        }

        $ringkas = $this->mapels()->orderBy('mapels.nama')->pluck('mapels.nama')->implode(', ');

        DB::table('gurus')->where('id', $this->id)->update(['mata_pelajaran' => $ringkas !== '' ? $ringkas : null]);
        $this->mata_pelajaran = $ringkas !== '' ? $ringkas : null;
    }

    // ---------------------------------------------------------
    // PENUGASAN: WALI KELAS vs GURU PENGAMPU (DIPISAH)
    // ---------------------------------------------------------

    public function tetapkanWaliKelas(?int $kelasId): void
    {
        $waliLama = $kelasId ? Kelas::whereKey($kelasId)->value('walikelas_id') : null;

        DB::transaction(function () use ($kelasId) {
            Kelas::where('walikelas_id', $this->id)
                ->when($kelasId, fn ($q) => $q->where('id', '!=', $kelasId))
                ->update(['walikelas_id' => null]);

            if ($kelasId) {
                $kelas = Kelas::findOrFail($kelasId);
                $kelas->update(['walikelas_id' => $this->id]);
            }
        });

        $this->sinkronkanRoleUser();

        if ($waliLama && (int) $waliLama !== (int) $this->id) {
            self::find($waliLama)?->sinkronkanRoleUser();
        }
    }

    public function sinkronkanRoleUser(): void
    {
        if (! $this->user_id) {
            return;
        }

        $user = User::find($this->user_id);
        if (! $user || ! $user->isTeacher()) {
            return;
        }

        $role = Kelas::where('walikelas_id', $this->id)->exists() ? User::ROLE_WALIKELAS : User::ROLE_GURU;

        if ($user->role !== $role) {
            $user->update(['role' => $role]);
        }
    }

    // ---------------------------------------------------------
    // PENGECEKAN GURU TAHFIDZ
    // ---------------------------------------------------------

    public function ringkasanTahfidz(): array
    {
        $kelas = $this->relationLoaded('kelas') ? $this->kelas : $this->kelas()->get();
        $kelas = $kelas->unique('id');

        $tahfidz = $kelas->where('is_tahfidz', true)->pluck('nama_kelas')->values()->all();
        $lain    = $kelas->where('is_tahfidz', false)->pluck('nama_kelas')->values()->all();

        return [
            'mengajar_tahfidz'     => count($tahfidz) > 0,
            'mengajar_kelas_lain'  => count($lain) > 0,
            'tahfidz_dan_lain'     => count($tahfidz) > 0 && count($lain) > 0,
            'kelas_tahfidz'        => $tahfidz,
            'kelas_lain'           => $lain,
        ];
    }

    public function scopeMengajarTahfidz($query)
    {
        return $query->whereHas('kelas', fn ($q) => $q->where('kelas.is_tahfidz', true));
    }

    public function scopeTahfidzDanKelasLain($query)
    {
        return $query->whereHas('kelas', fn ($q) => $q->where('kelas.is_tahfidz', true))
                     ->whereHas('kelas', fn ($q) => $q->where('kelas.is_tahfidz', false));
    }
}