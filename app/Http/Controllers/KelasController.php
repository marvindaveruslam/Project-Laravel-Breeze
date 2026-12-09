<?php
// app/Http/Controllers/KelasController.php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Support\KelasNormalizer;
use Illuminate\Http\Request;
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
    public function show(Kelas $kelas)
    {
        $kelas->load(['walikelas', 'gurus', 'santris']);
        
        $daftarGuru = Guru::orderBy('nama')->get();
        
        // PERBAIKAN: Gunakan MataPelajaran dan kolom nama_mapel
        $daftarMapel = MataPelajaran::orderBy('nama_mapel')->get(['id', 'nama_mapel']);

        return Inertia::render('Dashboard/Classes/DetailClass', [
            'kelas'       => $kelas,
            'daftarGuru'  => $daftarGuru,
            'daftarMapel' => $daftarMapel,
        ]);
    }

    // Menyimpan Guru/Jadwal ke Kelas
    public function storeGuru(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'guru_id' => 'required|exists:gurus,id',
            'mata_pelajaran' => 'required|string|max:255',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        // Cari ID Mapel berdasarkan nama yang dikirim dari Vue
        $mapelId = $this->mapelPaten($validated['mata_pelajaran'], (int) $validated['guru_id']);

        // Cek bentrok jadwal
        $dobel = $kelas->gurus()
            ->where('gurus.id', $validated['guru_id'])
            ->wherePivot('mata_pelajaran_id', $mapelId) // Gunakan ID
            ->wherePivot('hari', $validated['hari'])
            ->wherePivot('jam_mulai', $validated['jam_mulai'])
            ->exists();

        if ($dobel) {
            throw ValidationException::withMessages([
                'mata_pelajaran' => 'Guru ini sudah dijadwalkan untuk mata pelajaran, hari, dan jam yang sama di kelas ini.',
            ]);
        }

        // Simpan ke tabel pivot kelas_guru pakai ID
        $kelas->gurus()->attach($validated['guru_id'], [
            'mata_pelajaran_id' => $mapelId, 
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
        ]);

        return back()->with('success', 'Guru dan jadwal berhasil ditambahkan ke kelas.');
    }

    // Mengupdate Jadwal Guru
    public function updateGuru(Request $request, Kelas $kelas, $guruId)
    {
        $validated = $request->validate([
            'guru_id' => 'required|exists:gurus,id',
            'mata_pelajaran' => 'required|string|max:255',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        // Cari ID Mapel
        $mapelId = $this->mapelPaten($validated['mata_pelajaran'], (int) $validated['guru_id']);

        $existing = $kelas->gurus()->where('guru_id', $guruId)->first();
        
        if (!$existing) {
            return back()->withErrors(['guru_id' => 'Data jadwal tidak ditemukan.']);
        }

        // Update atau ganti guru
        if ($guruId != $validated['guru_id']) {
            $kelas->gurus()->detach($guruId);
            $kelas->gurus()->attach($validated['guru_id'], [
                'mata_pelajaran_id' => $mapelId, // Gunakan ID
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
            ]);
        } else {
            $kelas->gurus()->updateExistingPivot($guruId, [
                'mata_pelajaran_id' => $mapelId, // Gunakan ID
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
            ]);
        }

        return back()->with('success', 'Jadwal guru berhasil diperbarui.');
    }

    // Menghapus Guru/Jadwal dari Kelas
    public function destroyGuru(Kelas $kelas, $guruId)
    {
        $kelas->gurus()->detach($guruId);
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

        $this->syncWalikelasRole($validated['walikelas_id'] ?? null);
        if ($oldGuruId && (int) $oldGuruId !== (int) ($validated['walikelas_id'] ?? 0)) {
            $this->syncWalikelasRole($oldGuruId);
        }

        return back()->with('success', 'Walikelas berhasil diperbarui.');
    }

    /**
     * Cari ID mapel dari nama yang dikirim Vue, dan pastikan guru tidak melebihi batas.
     */
    private function mapelPaten(string $input, int $guruId): int
    {
        $dicari = KelasNormalizer::mapel($input);

        // PERBAIKAN: Gunakan MataPelajaran dan kolom nama_mapel
        $mapel = MataPelajaran::whereRaw('LOWER(nama_mapel) = ?', [mb_strtolower($dicari)])->first()
            ?? MataPelajaran::whereRaw('LOWER(nama_mapel) = ?', [mb_strtolower(KelasNormalizer::bersihkan($input))])->first();

        if (! $mapel) {
            throw ValidationException::withMessages([
                'mata_pelajaran' => 'Mata pelajaran "' . $input . '" tidak ada di daftar. Pilih dari saran yang tersedia.',
            ]);
        }

        $guru = Guru::findOrFail($guruId);
        // Jika Anda masih pakai fitur maks 3 mapel di tabel guru_mapel (opsional)
        if (method_exists($guru, 'tambahMapel')) {
            if (! $guru->tambahMapel($mapel->id)) {
                throw ValidationException::withMessages([
                    'mata_pelajaran' => $guru->nama . ' sudah mengampu ' . Guru::MAKS_MAPEL . ' mata pelajaran (batas maksimal).',
                ]);
            }
        }

        return $mapel->id; // Kembalikan ID, bukan nama
    }

    private function syncWalikelasRole($guruId): void
    {
        if (! $guruId) return;

        $guru = \App\Models\Guru::with('user')->find($guruId);
        if (! $guru || ! $guru->user || ! in_array($guru->user->role, ['guru', 'walikelas'], true)) {
            return;
        }

        $masihWalikelas = Kelas::where('walikelas_id', $guru->id)->exists();
        $guru->user->update(['role' => $masihWalikelas ? 'walikelas' : 'guru']);
    }

    // ... (method edit, update, destroy biarkan sama) ...
    public function edit(Kelas $kelas)
    {
        return Inertia::render('Dashboard/Classes/SingleClass', ['kelas' => $kelas]);
    }

    public function update(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'nama_kelas' => 'required|string|max:255',
            'tingkat' => 'required|string|max:50',
        ]);
        $kelas->update($validated);
        return redirect()->route('dashboard.classes')->with('success', 'Data kelas berhasil diperbarui.');
    }

    public function destroy(Kelas $kelas)
    {
        $kelas->delete();
        return redirect()->route('dashboard.classes')->with('success', 'Data kelas berhasil dihapus.');
    }

    // ==========================================
    // METHOD UNTUK IMPORT EXCEL
    // ==========================================
    public function import(Request $request)
    {
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120',
        ]);

        try {
            Excel::import(new GuruKelasImport, $request->file('file_excel'));
            return back()->with('success', 'Data Kelas, Guru, dan Jadwal berhasil diimport!');
        } catch (\Exception $e) {
            return back()->withErrors(['file_excel' => 'Terjadi kesalahan saat import: ' . $e->getMessage()]);
        }
    }
}