<?php

namespace App\Policies;

use App\Models\Santri;
use App\Models\User;

class SantriPolicy
{
    /** Daftar santri: semua peran (isinya dibatasi per kelas di controller). */
    public function viewAny(User $user): bool
    {
        return $user->isAdminLike() || $user->isTeacher();
    }

    public function create(User $user): bool
    {
        return $user->isAdminLike();
    }

    /** Detail biodata, kehadiran, dan rapor: admin/operator atau wali kelas dari kelas santri tsb. */
    public function viewDetail(User $user, Santri $santri): bool
    {
        return $user->isAdminLike()
            || ($santri->kelas_id && in_array((int) $santri->kelas_id, $user->walikelasKelasIds(), true));
    }
}
