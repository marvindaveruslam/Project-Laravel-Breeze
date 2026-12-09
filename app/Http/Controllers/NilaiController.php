<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Nilai;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Models\User;
use App\Models\MataPelajaran;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

class NilaiController extends Controller
{
    // ------------------------------------------------------------------
    // INPUT NILAI
    // ------------------------------------------------------------------

    public function index(Request $request)
    {
        $user = $request->user();
        $penugasan = $this->penugasan($user);

        [$tahunAjarans, $tahunId] = $this->tahunAjaran($request);

        $kelasId = (int) $request->query('kelas_id');
        $mapelId = (int) $request->query('mata_pelajaran_id'); // Gunakan ID
        $cawu    = (int) $request->query('cawu', 1);
        $cawu    = in_array($cawu, Nilai::CAWU, true) ? $cawu : 1;

        // Pilihan awal
        $pilih = collect($penugasan)->firstWhere('kelas_id', $kelasId) ?? ($penugasan[0] ?? null);
        $kelasId = $pilih['kelas_id'] ?? null;
        
        if ($pilih) {
            // Pastikan mapelId ada di dalam array mapels milik penugasan ini
            $mapelTersedia = collect($pilih['mapels'])->pluck('id')->toArray();
            if (!in_array($mapelId, $mapelTersedia)) {
                $mapelId = $pilih['mapels'][0]['id'] ?? null;
            }
        }

        $santris = [];
        if ($kelasId && $mapelId && $user->bolehMenilai($kelasId, $mapelId)) {
            $nilai = Nilai::where('kelas_id', $kelasId)
                ->where('tahun_ajaran_id', $tahunId)
                ->where('cawu', $cawu)
                ->where('mata_pelajaran_id', $mapelId) // Gunakan ID
                ->get()
                ->keyBy('santri_id');

            $santris = Santri::where('kelas_id', $kelasId)
                ->orderBy('nama')
                ->get(['id', 'nis', 'nama'])
                ->map(fn ($s) => [
                    'id'           => $s->id,
                    'nis'          => $s->nis,
                    'nama'         => $s->nama,
                    'nilai_harian' => $nilai[$s->id]->nilai_harian ?? null,
                    'nilai_ujian'  => $nilai[$s->id]->nilai_ujian ?? null,
                    'status'       => $nilai[$s->id]->status ?? null,
                ])->values();
        }

        return Inertia::render('Dashboard/Nilai/Input', [
            'penugasan'     => $penugasan,
            'tahunAjarans'  => $tahunAjarans,
            'pilihan'       => [
                'kelas_id'          => $kelasId,
                'mata_pelajaran_id' => $mapelId,
                'cawu'              => $cawu,
                'tahun_ajaran_id'   => $tahunId,
            ],
            'santris'       => $santris,
        ]);
    }

    public function simpan(Request $request)
    {
        $data = $request->validate([
            'kelas_id'                  => 'required|exists:kelas,id',
            'mata_pelajaran_id'         => 'required|exists:mata_pelajarans,id', // Validasi ID
            'cawu'                      => ['required', Rule::in(Nilai::CAWU)],
            'tahun_ajaran_id'           => 'required|exists:tahun_ajarans,id',
            'nilai'                     => 'required|array|min:1',
            'nilai.*.santri_id'         => 'required|integer',
            'nilai.*.nilai_harian'      => 'nullable|integer|min:0|max:100',
            'nilai.*.nilai_ujian'       => 'nullable|integer|min:0|max:100',
        ]);

        $user = $request->user();
        abort_unless($user->bolehMenilai((int) $data['kelas_id'], (int) $data['mata_pelajaran_id']), 403, 'Anda tidak mengampu mata pelajaran ini.');

        $mengelola = $user->isAdminLike() || in_array((int) $data['kelas_id'], $user->walikelasKelasIds(), true);
        $guruId    = $user->guru()->value('id');
        
        $idSantri = Santri::where('kelas_id', $data['kelas_id'])->pluck('id')->all();

        DB::transaction(function () use ($data, $mengelola, $guruId, $idSantri) {
            foreach ($data['nilai'] as $baris) {
                $santriId = (int) $baris['santri_id'];
                if (! in_array($santriId, $idSantri, true)) continue;

                $harian = $baris['nilai_harian'] !== '' ? $baris['nilai_harian'] : null;
                $ujian  = $baris['nilai_ujian'] !== '' ? $baris['nilai_ujian'] : null;

                $kunci = [
                    'santri_id'         => $santriId,
                    'tahun_ajaran_id'   => $data['tahun_ajaran_id'],
                    'cawu'              => $data['cawu'],
                    'mata_pelajaran_id' => $data['mata_pelajaran_id'], // Gunakan ID
                ];
                $ada = Nilai::where($kunci)->first();

                if ($harian === null && $ujian === null) {
                    $ada?->delete();
                    continue;
                }

                if ($ada && $ada->nilai_harian == $harian && $ada->nilai_ujian == $ujian) {
                    continue;
                }

                Nilai::updateOrCreate($kunci, [
                    'kelas_id'     => $data['kelas_id'],
                    'guru_id'      => $guruId ?: ($ada?->guru_id),
                    'nilai_harian' => $harian,
                    'nilai_ujian'  => $ujian,
                    'nilai_akhir'  => Nilai::hitungAkhir($harian, $ujian),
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
        foreach ($this->penugasan($user, true) as $p) {
            $jumlahSantri = Santri::where('kelas_id', $p['kelas_id'])->count();
            $kelas = Kelas::with('walikelas:id,nama')->find($p['kelas_id']);

            foreach ($p['mapels'] as $mapel) {
                foreach (Nilai::CAWU as $cawu) {
                    $rows = Nilai::where('kelas_id', $p['kelas_id'])
                        ->where('tahun_ajaran_id', $tahunId)
                        ->where('cawu', $cawu)
                        ->where('mata_pelajaran_id', $mapel['id']) // Gunakan ID
                        ->get(['nilai_harian', 'nilai_ujian', 'status', 'dikirim_at']);

                    $daftar[] = [
                        'kelas_id'      => $p['kelas_id'],
                        'kelas'         => $p['nama_kelas'],
                        'walikelas'     => $kelas?->walikelas?->nama,
                        'mata_pelajaran'=> $mapel['nama'],
                        'cawu'          => $cawu,
                        'total_santri'  => $jumlahSantri,
                        'harian_terisi' => $rows->whereNotNull('nilai_harian')->count(),
                        'ujian_terisi'  => $rows->whereNotNull('nilai_ujian')->count(),
                        'draft'         => $rows->where('status', Nilai::DRAFT)->count(),
                        'terkirim'      => $rows->where('status', Nilai::TERKIRIM)->count(),
                        'dikirim_at'    => $rows->whereNotNull('dikirim_at')->max('dikirim_at')?->toIso8601String(),
                    ];
                }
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
            'kelas_id'          => 'required|exists:kelas,id',
            'mata_pelajaran_id' => 'required|exists:mata_pelajarans,id', // Gunakan ID
            'cawu'              => ['required', Rule::in(Nilai::CAWU)],
            'tahun_ajaran_id'   => 'required|exists:tahun_ajarans,id',
        ]);

        $user = $request->user();
        abort_unless($user->bolehMenilai((int) $data['kelas_id'], (int) $data['mata_pelajaran_id']), 403, 'Anda tidak mengampu mata pelajaran ini.');

        $baris = Nilai::where('kelas_id', $data['kelas_id'])
            ->where('tahun_ajaran_id', $data['tahun_ajaran_id'])
            ->where('cawu', $data['cawu'])
            ->where('mata_pelajaran_id', $data['mata_pelajaran_id']); // Gunakan ID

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
                ? "Nilai Cawu {$data['cawu']} ({$jumlah} santri) berhasil dikirim ke wali kelas."
                : 'Semua nilai sudah terkirim; tidak ada perubahan baru.'
        );
    }

    // ------------------------------------------------------------------

    private function penugasan(User $user, bool $hanyaDiajar = false): array
    {
        $isAdmin = $user->isAdminLike() && ! $hanyaDiajar;

        $kelasIds = $isAdmin
            ? Kelas::pluck('id')->map(fn ($v) => (int) $v)->all()
            : array_values(array_unique(array_merge(
                $hanyaDiajar ? [] : $user->walikelasKelasIds(),
                $user->teachingKelasIds()
            )));

        $hasil = [];
        foreach (Kelas::whereIn('id', $kelasIds)->orderBy('tingkat')->orderBy('nama_kelas')->get() as $k) {
            if ($isAdmin) {
                // Admin: Ambil semua mapel dari master data
                $mapels = MataPelajaran::orderBy('nama_mapel')->get(['id', 'nama_mapel'])->map(fn($m) => ['id' => $m->id, 'nama' => $m->nama_mapel])->toArray();
            } else {
                // Guru/Walikelas: Ambil dari pivot (sesuaikan jika method ini ada di Model Kelas/User)
                // Asumsi $k->daftarMapelArray() mengembalikan array of array ['id'=>.., 'nama'=>..]
                $mapels = method_exists($k, 'daftarMapelArray') ? $k->daftarMapelArray() : []; 
            }

            if (count($mapels) > 0) {
                $hasil[] = [
                    'kelas_id'   => $k->id, 
                    'nama_kelas' => $k->nama_kelas, 
                    'mapels'     => array_values($mapels)
                ];
            }
        }

        return $hasil;
    }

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