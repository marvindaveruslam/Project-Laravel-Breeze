<?php
// app/Http/Controllers/KelasController.php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\Mapel;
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
        // Memuat relasi: walikelas, gurus (beserta pivot jadwal), dan santris
        $kelas->load(['walikelas', 'gurus', 'santris']);
        
        // Mengambil daftar semua guru dari tabel 'gurus'
        $daftarGuru = Guru::orderBy('nama')->get();

        return Inertia::render('Dashboard/Classes/DetailClass', [
            'kelas' => $kelas,
            'daftarGuru' => $daftarGuru,
            'daftarMapel' => Mapel::orderBy('nama')->get(['id', 'nama']),
        ]);
    }

    // Menyimpan Guru/Jadwal ke Kelas (PENGAMPU; tidak mengubah wali kelas)
    public function storeGuru(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'guru_id' => 'required|exists:gurus,id',
            'mata_pelajaran' => 'required|string|max:255',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        // Nama mapel harus ada di master, dan guru maksimal mengampu 3 mapel
        $mapel = $this->mapelPaten($validated['mata_pelajaran'], (int) $validated['guru_id']);

        // Guru boleh mengajar banyak kelas, tapi jangan dobel di kelas + mapel + hari + jam yang sama
        $dobel = $kelas->gurus()
            ->where('gurus.id', $validated['guru_id'])
            ->wherePivot('mata_pelajaran', $mapel)
            ->wherePivot('hari', $validated['hari'])
            ->wherePivot('jam_mulai', $validated['jam_mulai'])
            ->exists();

        if ($dobel) {
            throw ValidationException::withMessages([
                'mata_pelajaran' => 'Guru ini sudah dijadwalkan untuk mata pelajaran, hari, dan jam yang sama di kelas ini.',
            ]);
        }

        // Simpan ke tabel pivot kelas_guru
        $kelas->gurus()->attach($validated['guru_id'], [
            'mata_pelajaran' => $mapel,
            'hari' => $validated['hari'],
            'jam_mulai' => $validated['jam_mulai'],
            'jam_selesai' => $validated['jam_selesai'],
        ]);

        return back()->with('success', 'Guru dan jadwal berhasil ditambahkan ke kelas.');
    }

    // Mengupdate Jadwal Guru (Dipanggil dari tombol Edit di samping Hapus)
    public function updateGuru(Request $request, Kelas $kelas, $guruId)
    {
        $validated = $request->validate([
            'guru_id' => 'required|exists:gurus,id', // Tambahan: Jika guru diganti
            'mata_pelajaran' => 'required|string|max:255',
            'hari' => 'required|string',
            'jam_mulai' => 'required',
            'jam_selesai' => 'required|after:jam_mulai',
        ]);

        // Nama mapel harus ada di master (paten)
        $validated['mata_pelajaran'] = $this->mapelPaten($validated['mata_pelajaran'], (int) $validated['guru_id']);

        // Cek apakah relasi guru-kelas ini ada
        $existing = $kelas->gurus()->where('guru_id', $guruId)->first();
        
        if (!$existing) {
            return back()->withErrors(['guru_id' => 'Data jadwal tidak ditemukan.']);
        }

        // Jika guru diganti, kita perlu detach yang lama dan attach yang baru
        if ($guruId != $validated['guru_id']) {
            $kelas->gurus()->detach($guruId);
            $kelas->gurus()->attach($validated['guru_id'], [
                'mata_pelajaran' => $validated['mata_pelajaran'],
                'hari' => $validated['hari'],
                'jam_mulai' => $validated['jam_mulai'],
                'jam_selesai' => $validated['jam_selesai'],
            ]);
        } else {
            // Jika guru tetap sama, cukup update pivotnya
            $kelas->gurus()->updateExistingPivot($guruId, [
                'mata_pelajaran' => $validated['mata_pelajaran'],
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
        // Menghapus relasi dari tabel pivot kelas_guru
        $kelas->gurus()->detach($guruId);

        return back()->with('success', 'Jadwal guru berhasil dihapus.');
    }

    // Menyimpan / Mengubah Walikelas
    public function updateWalikelas(Request $request, Kelas $kelas)
    {
        $validated = $request->validate([
            'walikelas_id' => 'nullable|exists:gurus,id', // Boleh kosong atau ID guru
        ]);

        $oldGuruId = $kelas->walikelas_id;

        $kelas->update([
            'walikelas_id' => $validated['walikelas_id']
        ]);

        // Samakan nama walikelas yang tampil di data siswa
        \App\Models\Student::where('kelas_id', $kelas->id)->update([
            'homeroom_teacher' => $kelas->fresh()->walikelas?->nama,
        ]);

        // Sinkronkan role akun: walikelas baru -> 'walikelas', yang lama -> 'guru'
        // (akun admin/operator tidak pernah diubah)
        $this->syncWalikelasRole($validated['walikelas_id'] ?? null);
        if ($oldGuruId && (int) $oldGuruId !== (int) ($validated['walikelas_id'] ?? 0)) {
            $this->syncWalikelasRole($oldGuruId);
        }

        return back()->with('success', 'Walikelas berhasil diperbarui.');
    }

    /**
     * Mapel hanya boleh dari master `mapels` (nama paten) dan guru maksimal 3 mapel.
     * Mengembalikan nama resmi dari master.
     */
    private function mapelPaten(string $input, int $guruId): string
    {
        $dicari = KelasNormalizer::mapel($input);

        $mapel = Mapel::whereRaw('LOWER(nama) = ?', [mb_strtolower($dicari)])->first()
            ?? Mapel::whereRaw('LOWER(nama) = ?', [mb_strtolower(KelasNormalizer::bersihkan($input))])->first();

        if (! $mapel) {
            throw ValidationException::withMessages([
                'mata_pelajaran' => 'Mata pelajaran "' . $input . '" tidak ada di daftar. Pilih dari saran yang tersedia.',
            ]);
        }

        $guru = Guru::findOrFail($guruId);
        if (! $guru->tambahMapel($mapel->id)) {
            throw ValidationException::withMessages([
                'mata_pelajaran' => $guru->nama . ' sudah mengampu ' . Guru::MAKS_MAPEL . ' mata pelajaran (batas maksimal).',
            ]);
        }

        return $mapel->nama;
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

    // ==========================================
    // TAMBAHAN BARU: METHOD UNTUK IMPORT EXCEL
    // ==========================================
    public function import(Request $request)
    {
        // Validasi file yang diupload
        $request->validate([
            'file_excel' => 'required|mimes:xlsx,xls,csv|max:5120', // Maksimal 5MB
        ]);

        try {
            // Menjalankan proses import menggunakan class GuruKelasImport
            Excel::import(new GuruKelasImport, $request->file('file_excel'));
            
            return back()->with('success', 'Data Kelas, Guru, dan Jadwal berhasil diimport!');
        } catch (\Exception $e) {
            // Menangkap error jika format Excel salah atau ada masalah database
            return back()->withErrors(['file_excel' => 'Terjadi kesalahan saat import: ' . $e->getMessage()]);
        }
    }
}