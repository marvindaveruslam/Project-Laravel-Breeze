<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'password',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    // ------------------------------------------------------------------
    // Peran & hak akses
    // ------------------------------------------------------------------
    public const ROLE_ADMIN = 'admin';
    public const ROLE_OPERATOR = 'operator';
    public const ROLE_WALIKELAS = 'walikelas';
    public const ROLE_GURU = 'guru';

    /** Admin & operator: akses penuh seperti sebelumnya */
    public function isAdminLike(): bool
    {
        return in_array($this->role, [self::ROLE_ADMIN, self::ROLE_OPERATOR], true);
    }

    /** Walikelas & guru mapel (akses terbatas) */
    public function isTeacher(): bool
    {
        return in_array($this->role, [self::ROLE_WALIKELAS, self::ROLE_GURU], true);
    }

    /**
     * Cek peran, termasuk peran ganda yang dibaca dari DATA (bukan hanya kolom users.role):
     * - role 'guru' yang tercatat sebagai wali kelas (kelas.walikelas_id) dianggap juga 'walikelas'
     * - role 'walikelas' yang juga mengajar mapel (kelas_guru) dianggap juga 'guru'
     */
    public function hasRole(string ...$roles): bool
    {
        if (in_array($this->role, $roles, true)) {
            return true;
        }

        if ($this->role === self::ROLE_GURU && in_array(self::ROLE_WALIKELAS, $roles, true)) {
            return $this->walikelasKelasIds() !== [];
        }

        if ($this->role === self::ROLE_WALIKELAS && in_array(self::ROLE_GURU, $roles, true)) {
            return $this->teachingKelasIds() !== [];
        }

        return false;
    }

    /** Wali kelas menurut role ATAU menurut data penunjukan wali kelas */
    public function isWalikelas(): bool
    {
        return $this->hasRole(self::ROLE_WALIKELAS);
    }

    public function guru()
    {
        return $this->hasOne(Guru::class);
    }

    private ?array $walikelasKelasIdsCache = null;
    private ?array $teachingKelasIdsCache = null;

    /** ID kelas yang diwalikan oleh user ini */
    public function walikelasKelasIds(): array
    {
        if ($this->walikelasKelasIdsCache !== null) {
            return $this->walikelasKelasIdsCache;
        }

        $guruId = $this->guru()->value('id');

        return $this->walikelasKelasIdsCache = $guruId
            ? array_map('intval', Kelas::where('walikelas_id', $guruId)->pluck('id')->all())
            : [];
    }

    /** ID kelas tempat user ini mengajar mapel (tabel kelas_guru) */
    public function teachingKelasIds(): array
    {
        if ($this->teachingKelasIdsCache !== null) {
            return $this->teachingKelasIdsCache;
        }

        $guruId = $this->guru()->value('id');

        return $this->teachingKelasIdsCache = $guruId
            ? \Illuminate\Support\Facades\DB::table('kelas_guru')->where('guru_id', $guruId)->pluck('kelas_id')->map(fn ($v) => (int) $v)->all()
            : [];
    }

    /**
     * Mata pelajaran yang diajar user ini di sebuah kelas (tabel kelas_guru).
     */
    public function mapelDiKelas(int $kelasId): array
    {
        $guruId = $this->guru()->value('id');
        if (! $guruId) {
            return [];
        }

        return \Illuminate\Support\Facades\DB::table('kelas_guru')
            ->join('mapels', 'mapels.id', '=', 'kelas_guru.mata_pelajaran_id')
            ->where('guru_id', $guruId)
            ->where('kelas_id', $kelasId)
            ->whereNotNull('kelas_guru.mata_pelajaran_id')
            ->pluck('mapels.nama')
            ->map(fn ($m) => trim($m))
            ->filter()
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Mapel yang boleh diinput user ini di sebuah kelas.
     * Admin/operator dan wali kelas dari kelas tsb mengelola semua mapel di kelasnya
     * (wali kelas tidak harus mengajar semua mapel); guru pengampu hanya mapel yang ia ajar.
     */
    public function bolehMenilai(int $kelasId, string $mapel, ?string $activeRole = null): bool
    {
        $activeRole ??= $this->role;

        if (in_array($activeRole, [self::ROLE_ADMIN, self::ROLE_OPERATOR], true)) {
            return true;
        }

        if ($activeRole === self::ROLE_WALIKELAS && in_array($kelasId, $this->walikelasKelasIds(), true)) {
            return true;
        }

        return in_array($activeRole, [self::ROLE_WALIKELAS, self::ROLE_GURU], true)
            && in_array(mb_strtolower(trim($mapel)), array_map('mb_strtolower', $this->mapelDiKelas($kelasId)), true);
    }

    public function bolehMenilaiKelasMapel(KelasMapel $kelasMapel, string $activeRole): bool
    {
        if (in_array($activeRole, [self::ROLE_ADMIN, self::ROLE_OPERATOR], true)) {
            return true;
        }

        if ($activeRole === self::ROLE_WALIKELAS) {
            $guruId = $this->guru()->value('id');

            if ($guruId && (int) $kelasMapel->kelasCaturwulan()->value('walikelas_id') === (int) $guruId) {
                return true;
            }
        }

        return in_array($activeRole, [self::ROLE_GURU, self::ROLE_WALIKELAS], true)
            && $kelasMapel->guruAssignments()
                ->whereHas('guru', fn ($query) => $query->where('user_id', $this->id))
                ->exists();
    }
}
