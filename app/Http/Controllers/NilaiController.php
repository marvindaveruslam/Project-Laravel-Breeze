<?php

namespace App\Http\Controllers;

use App\Models\KelasCaturwulan;
use App\Models\KelasMapel;
use App\Models\KelasSantri;
use App\Models\Nilai;
use App\Models\TahunAjaran;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;

/**
 * Input nilai per cawu oleh guru pengampu, dan pengiriman nilai ke wali kelas.
 *
 * Alur: guru mengisi nilai (status draft) -> halaman "Kirim Nilai" -> status terkirim
 * -> otomatis tampil di halaman wali kelas.
 */
class NilaiController extends Controller
{
    // ------------------------------------------------------------------
    // INPUT NILAI
    // ------------------------------------------------------------------

    public function index(Request $request)
    {
        $user = $request->user();
        [$tahunAjarans, $tahunId] = $this->tahunAjaran($request);

        $kelasId = (int) $request->query('kelas_id');
        $kelasMapelId = (int) $request->query('kelas_mapel_id');
        $cawu    = (int) $request->query('cawu', 1);
        $cawu    = in_array($cawu, Nilai::CAWU, true) ? $cawu : 1;
        $penugasan = $this->penugasan($user, false, $tahunId, $cawu);

        $pilih = collect($penugasan)->firstWhere('kelas_id', $kelasId) ?? ($penugasan[0] ?? null);
        $kelasId = $pilih['kelas_id'] ?? null;
        $kelasMapel = $pilih
            ? collect($pilih['mapels'])->firstWhere('id', $kelasMapelId) ?? ($pilih['mapels'][0] ?? null)
            : null;
        $kelasMapelId = $kelasMapel['id'] ?? null;

        $santris = [];
        if ($pilih && $kelasMapel && $user->bolehMenilaiKelasMapel(
            KelasMapel::with('kelasCaturwulan')->findOrFail($kelasMapelId),
            (string) $request->session()->get('active_role')
        )) {
            $nilai = Nilai::where('kelas_mapel_id', $kelasMapelId)
                ->get()
                ->keyBy('santri_id');

            $santris = KelasSantri::with('santri:id,nis,nama')
                ->where('kelas_caturwulan_id', $pilih['kelas_caturwulan_id'])
                ->get()
                ->sortBy(fn ($row) => $row->santri?->nama)
                ->map(fn ($row) => [
                    'id'             => $row->santri_id,
                    'kelas_santri_id' => $row->id,
                    'nis'            => $row->santri?->nis,
                    'nama'           => $row->santri?->nama,
                    'nilai_harian'   => $nilai[$row->santri_id]->nilai_harian ?? null,
                    'nilai_ujian'    => $nilai[$row->santri_id]->nilai_ujian ?? null,
                    'status'         => $nilai[$row->santri_id]->status ?? null,
                ])->values();
        }

        return Inertia::render('Dashboard/Nilai/Input', [
            'penugasan'     => $penugasan,
            'tahunAjarans'  => $tahunAjarans,
            'pilihan'       => [
                'kelas_id'        => $kelasId,
                'kelas_caturwulan_id' => $pilih['kelas_caturwulan_id'] ?? null,
                'kelas_mapel_id'  => $kelasMapelId,
                'cawu'            => $cawu,
                'tahun_ajaran_id' => $tahunId,
            ],
            'santris'       => $santris,
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'kelas_mapel_id'            => 'required|exists:kelas_mapel,id',
            'nilai'                     => 'required|array|min:1',
            'nilai.*.santri_id'         => 'required|integer',
            'nilai.*.nilai_harian'      => 'nullable|integer|min:0|max:100',
            'nilai.*.nilai_ujian'       => 'nullable|integer|min:0|max:100',
        ]);

        $user = $request->user();
        $activeRole = $request->session()->get('active_role');
        $kelasMapel = KelasMapel::with(['mapel', 'kelasCaturwulan.caturwulan'])->findOrFail($data['kelas_mapel_id']);
        abort_unless($user->bolehMenilaiKelasMapel($kelasMapel, (string) $activeRole), 403, 'Anda tidak mengampu mata pelajaran ini pada periode tersebut.');

        $term = $kelasMapel->kelasCaturwulan;
        $caturwulan = $term->caturwulan;
        $guruId    = $user->guru()->value('id');
        $waliKelasIni = $activeRole === User::ROLE_WALIKELAS && (int) $term->walikelas_id === (int) $guruId;
        $mengelola = in_array($activeRole, [User::ROLE_ADMIN, User::ROLE_OPERATOR], true) || $waliKelasIni;
        $namaMapel = trim($kelasMapel->mapel->nama);
        $rosterIds = KelasSantri::where('kelas_caturwulan_id', $term->id)->pluck('id', 'santri_id')->all();

        DB::transaction(function () use ($data, $mengelola, $guruId, $namaMapel, $term, $caturwulan, $kelasMapel, $rosterIds) {
            foreach ($data['nilai'] as $baris) {
                $santriId = (int) $baris['santri_id'];
                $kelasSantriId = $rosterIds[$santriId] ?? null;
                if (! $kelasSantriId) {
                    continue;
                }

                $harian = $this->angka($baris['nilai_harian'] ?? null);
                $ujian  = $this->angka($baris['nilai_ujian'] ?? null);

                $kunci = ['kelas_santri_id' => $kelasSantriId, 'kelas_mapel_id' => $kelasMapel->id];
                $ada = Nilai::where($kunci)->first();

                if ($harian === null && $ujian === null) {
                    $ada?->delete();
                    continue;
                }

                if ($ada && $this->angka($ada->nilai_harian) === $harian && $this->angka($ada->nilai_ujian) === $ujian) {
                    continue; // tidak ada perubahan
                }

                Nilai::updateOrCreate($kunci, [
                    'santri_id'    => $santriId,
                    'kelas_id'     => $term->kelas_id,
                    'tahun_ajaran_id' => $caturwulan->tahun_ajaran_id,
                    'cawu'         => $caturwulan->nomor,
                    'mapel'        => $namaMapel,
                    'guru_id'      => $guruId ?: ($ada?->guru_id),
                    'nilai_harian' => $harian,
                    'nilai_ujian'  => $ujian,
                    'nilai_akhir'  => Nilai::hitungAkhir($harian, $ujian),
                    // Guru pengampu: perubahan perlu dikirim ulang. Wali kelas/admin: langsung berlaku.
                    'status'       => $mengelola ? Nilai::TERKIRIM : Nilai::DRAFT,
                    'dikirim_at'   => $mengelola ? now() : ($ada?->dikirim_at),
                ]);
            }
        });

        return back()->with('success', 'Nilai berhasil disimpan.');
    }

    // ------------------------------------------------------------------
    // KIRIM NILAI KE WALI KELAS
    // ------------------------------------------------------------------

    public function kirimIndex(Request $request)
    {
        $user = $request->user();
        [$tahunAjarans, $tahunId] = $this->tahunAjaran($request);

        $daftar = [];
        foreach ($this->penugasan($user, true, $tahunId) as $p) {
            $jumlahSantri = KelasSantri::where('kelas_caturwulan_id', $p['kelas_caturwulan_id'])->count();

            foreach ($p['mapels'] as $mapel) {
                $rows = Nilai::where('kelas_mapel_id', $mapel['id'])
                    ->get(['nilai_harian', 'nilai_ujian', 'status', 'dikirim_at']);

                $daftar[] = [
                    'kelas_id'        => $p['kelas_id'],
                    'kelas_mapel_id'  => $mapel['id'],
                    'kelas'           => $p['nama_kelas'],
                    'walikelas'       => $p['walikelas'],
                    'mapel'           => $mapel['nama'],
                    'cawu'            => $p['cawu'],
                    'total_santri'    => $jumlahSantri,
                    'harian_terisi'   => $rows->whereNotNull('nilai_harian')->count(),
                    'ujian_terisi'    => $rows->whereNotNull('nilai_ujian')->count(),
                    'draft'           => $rows->where('status', Nilai::DRAFT)->count(),
                    'terkirim'        => $rows->where('status', Nilai::TERKIRIM)->count(),
                    'dikirim_at'      => $rows->whereNotNull('dikirim_at')->max('dikirim_at')?->toIso8601String(),
                ];
            }
        }

        return Inertia::render('Dashboard/Nilai/Kirim', [
            'daftar'        => $daftar,
            'tahunAjarans'  => $tahunAjarans,
            'tahunAjaranId' => $tahunId,
        ]);
    }

    public function kirim(Request $request)
    {
        $data = $request->validate([
            'kelas_mapel_id' => 'required|exists:kelas_mapel,id',
        ]);

        $user = $request->user();
        $kelasMapel = KelasMapel::with(['mapel', 'kelasCaturwulan.caturwulan'])->findOrFail($data['kelas_mapel_id']);
        abort_unless($user->bolehMenilaiKelasMapel($kelasMapel, (string) $request->session()->get('active_role')), 403, 'Anda tidak mengampu mata pelajaran ini pada periode tersebut.');

        $baris = Nilai::where('kelas_mapel_id', $kelasMapel->id);

        if (! (clone $baris)->exists()) {
            return back()->with('error', 'Belum ada nilai yang diinput untuk dikirim.');
        }

        $guruId = $user->guru()->value('id');

        $jumlah = (clone $baris)->where('status', Nilai::DRAFT)->update([
            'status'     => Nilai::TERKIRIM,
            'dikirim_at' => now(),
            'guru_id'    => $guruId ?: DB::raw('guru_id'),
        ]);

        return back()->with(
            'success',
            $jumlah > 0
                ? "Nilai {$kelasMapel->mapel->nama} Cawu {$kelasMapel->kelasCaturwulan->caturwulan->nomor} ({$jumlah} santri) berhasil dikirim ke wali kelas."
                : 'Semua nilai sudah terkirim; tidak ada perubahan baru.'
        );
    }

    // ------------------------------------------------------------------

    /**
     * Kelas + mata pelajaran yang boleh dinilai user.
     * - admin/operator : semua kelas dan mapelnya
     * - wali kelas     : semua mapel di kelas yang diwalikan (+ mapel yang ia ajar di kelas lain)
     * - guru           : hanya mapel yang ia ajar di tiap kelas
     *
     * $hanyaDiajar = true : hanya penugasan mengajar milik user sendiri (untuk halaman kirim nilai).
     *
     * @return list<array<string, mixed>>
     */
    private function penugasan(User $user, bool $hanyaDiajar = false, ?int $tahunId = null, ?int $cawu = null): array
    {
        $activeRole = request()->session()->get('active_role', $user->role);
        $adminLike = in_array($activeRole, [User::ROLE_ADMIN, User::ROLE_OPERATOR], true);
        $guruId = $user->guru()->value('id');

        $terms = KelasCaturwulan::with([
            'kelas:id,nama_kelas,tingkat',
            'caturwulan:id,tahun_ajaran_id,nomor',
            'walikelas:id,nama',
            'mapels.mapel:id,nama',
            'mapels.guruAssignments.guru:id,user_id,nama',
        ])
            ->when($tahunId, fn ($query) => $query->whereHas(
                'caturwulan', fn ($period) => $period->where('tahun_ajaran_id', $tahunId)
            ))
            ->when($cawu, fn ($query) => $query->whereHas(
                'caturwulan', fn ($period) => $period->where('nomor', $cawu)
            ))
            ->when(! ($adminLike && ! $hanyaDiajar), function ($query) use ($activeRole, $guruId, $user) {
                $query->where(function ($scope) use ($activeRole, $guruId, $user) {
                    if ($activeRole === User::ROLE_WALIKELAS && $guruId) {
                        $scope->where('walikelas_id', $guruId);
                    }

                    $scope->orWhereHas('mapels.guruAssignments.guru', fn ($guru) => $guru->where('user_id', $user->id));
                });
            })
            ->orderBy('kelas_id')
            ->orderBy('caturwulan_id')
            ->get();

        $hasil = [];
        foreach ($terms as $term) {
            $semua = ($adminLike && ! $hanyaDiajar)
                || (! $hanyaDiajar && $activeRole === User::ROLE_WALIKELAS && (int) $term->walikelas_id === (int) $guruId);
            $mapels = $term->mapels
                ->filter(fn (KelasMapel $kelasMapel) => $semua || $kelasMapel->guruAssignments->contains(
                    fn ($assignment) => (int) $assignment->guru?->user_id === (int) $user->id
                ))
                ->map(fn (KelasMapel $kelasMapel) => [
                    'id' => $kelasMapel->id,
                    'mapel_id' => $kelasMapel->mapel_id,
                    'nama' => $kelasMapel->mapel?->nama,
                ])
                ->values()
                ->all();

            if ($mapels) {
                $hasil[] = [
                    'kelas_caturwulan_id' => $term->id,
                    'kelas_id' => $term->kelas_id,
                    'nama_kelas' => $term->kelas?->nama_kelas,
                    'walikelas' => $term->walikelas?->nama,
                    'tahun_ajaran_id' => $term->caturwulan?->tahun_ajaran_id,
                    'cawu' => $term->caturwulan?->nomor,
                    'mapels' => $mapels,
                ];
            }
        }

        return $hasil;
    }

    /** @return array{0: \Illuminate\Support\Collection, 1: ?int} */
    private function tahunAjaran(Request $request): array
    {
        $semua = TahunAjaran::orderByDesc('nama')->get(['id', 'nama', 'is_aktif']);
        $id = (int) $request->query('tahun_ajaran_id')
            ?: ($semua->firstWhere('is_aktif', true)?->id ?? $semua->first()?->id);

        return [$semua, $id];
    }

    private function angka($v): ?int
    {
        return ($v === null || $v === '') ? null : (int) $v;
    }
}
