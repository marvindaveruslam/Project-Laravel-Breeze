<?php
// app/Http/Controllers/KelasController.php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\KehadiranSantri;
use App\Models\Mapel;
use App\Support\AcademicOfferingSync;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Maatwebsite\Excel\Facades\Excel;
use App\Imports\GuruKelasImport;

class KelasController extends Controller
{
    // Menampilkan daftar kelas
    public function index()
    {
        $kelas = Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get();
        
        return Inertia::render('Dashboard/Classes/SingleClass', [
            'kelas' => $kelas
        ]);
    }

    // Menampilkan form tambah kelas
    public function create()
    {
        return Inertia::render('Dashboard/Classes/SingleClass');
    }

    // Menyimpan data kelas
    public function store(Request $request)
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'tingkat' => 'required|string|max:50',
        ]);

        Kelas::create($validated);

        return redirect()
            ->route('dashboard.classes')
            ->with('success', 'Data kelas berhasil ditambahkan.');
    }

    // Menampilkan detail kelas
    public function show(Request $request, Kelas $kelas)
    {
        $this->authorizePresensi($request, $kelas);
        $kelas->load(['walikelas', 'gurus', 'santris']);

        $filters = $request->validate([
            'tanggal' => 'nullable|date',
            'mapel_id' => 'nullable|integer',
        ]);
        $tanggal = $filters['tanggal'] ?? now()->toDateString();
        $presensiData = $this->presensiDataForDate($kelas, $tanggal, $filters['mapel_id'] ?? null);

        $daftarGuru = Guru::orderBy('nama')->get();

        return Inertia::render('Dashboard/Classes/DetailClass', [
            'kelas' => $kelas,
            'daftarGuru' => $daftarGuru,
            'daftarMapel' => Mapel::orderBy('nama')->get(['id', 'nama']),
            'mapelPresensi' => $presensiData['mapelPresensi'],
            'presensiMapelId' => $presensiData['presensiMapelId'],
            'presensiTanggal' => $tanggal,
            'presensi' => $presensiData['presensi'],
        ]);
    }

    public function presensiData(Request $request, Kelas $kelas)
    {
        $this->authorizePresensi($request, $kelas);

        $filters = $request->validate([
            'tanggal' => 'required|date',
            'mapel_id' => 'nullable|integer',
        ]);

        return response()->json($this->presensiDataForDate(
            $kelas,
            $filters['tanggal'],
            $filters['mapel_id'] ?? null
        ));
    }

    public function storePresensi(Request $request, Kelas $kelas)
    {
        $this->authorizePresensi($request, $kelas);

        $santriIds = $kelas->santris()->pluck('santris.id')->map(fn ($id) => (int) $id)->all();
        $data = $request->validate(['tanggal' => 'required|date']);
        $mapelIds = $this->mapelIdsForDate($kelas, $data['tanggal']);
        $data += $request->validate([
            'mapel_id' => ['required', 'integer', Rule::in($mapelIds)],
            'presensi' => 'required|array|min:1',
            'presensi.*.santri_id' => ['required', 'integer', Rule::in($santriIds)],
            'presensi.*.status' => ['required', Rule::in(KehadiranSantri::STATUSES)],
            'presensi.*.keterangan' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($data) {
            foreach ($data['presensi'] as $baris) {
                KehadiranSantri::updateOrCreate(
                    [
                        'santri_id' => $baris['santri_id'],
                        'tanggal' => $data['tanggal'],
                        'mapel_id' => $data['mapel_id'],
                    ],
                    ['status' => $baris['status'], 'keterangan' => $baris['keterangan'] ?? null]
                );
            }
        });

        return redirect()
            ->route('dashboard.detail', [
                'kelas' => $kelas->id,
                'tanggal' => $data['tanggal'],
                'mapel_id' => $data['mapel_id'],
            ])
            ->with('success', 'Presensi kelas berhasil disimpan.');
    }

    private function mapelIdsForDate(Kelas $kelas, string $tanggal): array
    {
        $hari = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
            7 => 'Minggu',
        ][Carbon::parse($tanggal)->dayOfWeekIso];

        return DB::table('kelas_guru')
            ->where('kelas_id', $kelas->id)
            ->whereRaw('LOWER(TRIM(hari)) = ?', [mb_strtolower($hari)])
            ->whereNotNull('mata_pelajaran_id')
            ->distinct()
            ->pluck('mata_pelajaran_id')
            ->map(fn ($id) => (int) $id)
            ->all();
    }

    private function presensiDataForDate(Kelas $kelas, string $tanggal, ?int $requestedMapelId): array
    {
        $mapelIds = $this->mapelIdsForDate($kelas, $tanggal);
        $mapelPresensi = Mapel::whereIn('id', $mapelIds)->orderBy('nama')->get(['id', 'nama']);
        $selectedMapelId = in_array((int) $requestedMapelId, $mapelIds, true)
            ? (int) $requestedMapelId
            : $mapelPresensi->first()?->id;
        $presensi = collect();

        if ($selectedMapelId) {
            $santriIds = $kelas->santris()->pluck('santris.id');
            $presensi = KehadiranSantri::whereIn('santri_id', $santriIds)
                ->whereDate('tanggal', $tanggal)
                ->where('mapel_id', $selectedMapelId)
                ->get(['santri_id', 'status', 'keterangan'])
                ->keyBy('santri_id')
                ->map(fn (KehadiranSantri $row) => [
                    'status' => $row->status,
                    'keterangan' => $row->keterangan,
                ]);
        }

        return [
            'mapelPresensi' => $mapelPresensi,
            'presensiMapelId' => $selectedMapelId,
            'presensi' => $presensi,
        ];
    }

    private function authorizePresensi(Request $request, Kelas $kelas): void
    {
        $activeRole = $request->session()->get('active_role', $request->user()->role);
        if (in_array($activeRole, ['admin', 'operator'], true)) {
            return;
        }

        abort_unless(
            $activeRole === 'walikelas'
                && in_array((int) $kelas->id, $request->user()->walikelasKelasIds(), true),
            403
        );
    }

    // Menyimpan Guru/Jadwal ke Kelas
    public function storeGuru(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'guru_id' => 'required|exists:gurus,id',
            'mata_pelajaran_id' => 'required|exists:mapels,id',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);
        $mapel = Mapel::findOrFail($validated['mata_pelajaran_id']);

        // Guru boleh mengajar banyak kelas, tapi jangan dobel di kelas + mapel + hari + jam yang sama
        $dobel = $kelas->gurus()
            ->where('gurus.id', $validated['guru_id'])
            ->wherePivot('mata_pelajaran_id', $validated['mata_pelajaran_id'])
            ->wherePivot('hari', $validated['hari'])
            ->wherePivot('jam_mulai', $validated['jam_mulai'])
            ->exists();

        if ($dobel) {
            throw ValidationException::withMessages([
                'mata_pelajaran_id' => 'Guru ini sudah dijadwalkan untuk mata pelajaran, hari, dan jam yang sama di kelas ini.',
            ]);
        }

        // Simpan ke tabel pivot kelas_guru
        $kelas->gurus()->attach($validated['guru_id'], [
            'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
            'mata_pelajaran' => $mapel->nama,
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
        ]);
        AcademicOfferingSync::syncCurrentYear($kelas->refresh());

        return back()->with('success', 'Guru dan jadwal berhasil ditambahkan ke kelas.');
    }

    // Mengupdate Jadwal Guru
    public function updateGuru(Request $request, Kelas $kelas, $guruId)
    {
        $validated = $request->validate([
            'guru_id' => 'required|exists:gurus,id',
            'mata_pelajaran_id' => 'required|exists:mapels,id',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);
        $mapel = Mapel::findOrFail($validated['mata_pelajaran_id']);

        $existing = $kelas->gurus()->where('guru_id', $guruId)->first();
        
        if (!$existing) {
            return back()->withErrors(['guru_id' => 'Data jadwal tidak ditemukan.']);
        }

        // Jika guru diganti, detach yang lama dan attach yang baru
        if ($guruId != $validated['guru_id']) {
            $kelas->gurus()->detach($guruId);
            $kelas->gurus()->attach($validated['guru_id'], [
                'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
                'mata_pelajaran' => $mapel->nama,
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
            ]);
        } else {
            // Jika guru tetap sama, cukup update pivotnya
            $kelas->gurus()->updateExistingPivot($guruId, [
                'mata_pelajaran_id' => $validated['mata_pelajaran_id'],
                'mata_pelajaran' => $mapel->nama,
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
            ]);
        }
        AcademicOfferingSync::syncCurrentYear($kelas->refresh());

        return back()->with('success', 'Jadwal guru berhasil diperbarui.');
    }

    // Menghapus Guru/Jadwal dari Kelas
    public function destroyGuru(Kelas $kelas, $guruId)
    {
        $kelas->gurus()->detach($guruId);
        AcademicOfferingSync::syncCurrentYear($kelas->refresh());

        return back()->with('success', 'Jadwal guru berhasil dihapus.');
    }

    // Menyimpan / Mengubah Walikelas
    public function updateWalikelas(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'walikelas_id' => 'nullable|exists:gurus,id',
        ]);

        $oldGuruId = $kelas->walikelas_id;

        $kelas->update([
            'walikelas_id' => $validated['walikelas_id']
        ]);
        AcademicOfferingSync::syncCurrentYear($kelas->refresh());

        $this->syncWalikelasRole($validated['walikelas_id'] ?? null);
        if ($oldGuruId && (int) $oldGuruId !== (int) ($validated['walikelas_id'] ?? 0)) {
            $this->syncWalikelasRole($oldGuruId);
        }

        return back()->with('success', 'Walikelas berhasil diperbarui.');
    }

    private function syncWalikelasRole($guruId): void
    {
        if (! $guruId) {
            return;
        }

        $guru = \App\Models\Guru::with('user')->find($guruId);
        if (! $guru || ! $guru->user || ! in_array($guru->user->role, ['guru', 'walikelas'], true)) {
            return;
        }

        $masihWalikelas = Kelas::where('walikelas_id', $guru->id)->exists();
        $guru->user->update(['role' => $masihWalikelas ? 'walikelas' : 'guru']);
    }

    // Menampilkan form edit kelas
    public function edit(Kelas $kelas)
    {
        return Inertia::render('Dashboard/Classes/SingleClass', [
            'kelas' => $kelas
        ]);
    }

    // Mengupdate data kelas
    public function update(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'tingkat' => 'required|string|max:50',
        ]);

        $kelas->update($validated);

        return redirect()
            ->route('dashboard.classes')
            ->with('success', 'Data kelas berhasil diperbarui.');
    }

    // Menghapus data kelas
    public function destroy(Kelas $kelas)
    {
        $kelas->delete();

        return redirect()
            ->route('dashboard.classes')
            ->with('success', 'Data kelas berhasil dihapus.');
    }

    // Method untuk import Excel
    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
        ]);

        try {
            Excel::import(new GuruKelasImport, $request->file('file_excel'));

            $kelasIds = DB::table('kelas_guru')
                ->whereNotNull('mata_pelajaran_id')
                ->distinct()
                ->pluck('kelas_id');
            foreach (Kelas::whereIn('id', $kelasIds)->get() as $kelas) {
                AcademicOfferingSync::syncCurrentYear($kelas);
            }
            
            return back()->with('success', 'Data Kelas, Guru, dan Jadwal berhasil diimport!');
        } catch (\Exception $e) {
            return back()->withErrors(['file_excel' => 'Terjadi kesalahan saat import: ' . $e->getMessage()]);
        }
    }
}