<?php

namespace App\Http\Controllers;

use App\Models\Kelas;
use App\Models\Pembayaran;
use App\Models\Santri;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PembayaranController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('Dashboard/Finance/GeneralFinance', [
            'pembayarans' => Pembayaran::with(['santri:id,nis,nama', 'kelas:id,nama_kelas'])
                ->orderByDesc('tanggal')
                ->orderByDesc('id')
                ->get(),
            // Sumber dropdown di form: langsung dari data Santri & Kelas terdaftar
            'santris' => Santri::orderBy('nama')->get(['id', 'nis', 'nama', 'kelas_id']),
            'kelas'   => Kelas::orderBy('tingkat')->orderBy('nama_kelas')->get(['id', 'nama_kelas', 'tingkat']),
        ]);
    }

    public function store(Request $request)
    {
        Pembayaran::create($this->validasi($request));

        return redirect()
            ->route('dashboard.finance')
            ->with('success', 'Data pembayaran berhasil ditambahkan.');
    }

    public function update(Request $request, Pembayaran $pembayaran)
    {
        $pembayaran->update($this->validasi($request));

        return redirect()
            ->route('dashboard.finance')
            ->with('success', 'Data pembayaran berhasil diperbarui.');
    }

    public function destroy(Pembayaran $pembayaran)
    {
        $pembayaran->delete();

        return redirect()
            ->route('dashboard.finance')
            ->with('success', 'Data pembayaran berhasil dihapus.');
    }

    private function validasi(Request $request): array
    {
        $data = $request->validate([
            'santri_id'  => 'required|exists:santris,id',
            'kelas_id'   => 'required|exists:kelas,id',
            'tagihan'    => 'required|integer|min:1',
            'terbayar'   => 'nullable|integer|min:0',
            'tanggal'    => 'required|date',
            'keterangan' => 'nullable|string|max:255',
        ], [
            'santri_id.required' => 'Santri wajib dipilih.',
            'santri_id.exists'   => 'Santri tidak ditemukan.',
            'kelas_id.required'  => 'Kelas wajib dipilih.',
            'kelas_id.exists'    => 'Kelas tidak ditemukan.',
            'tagihan.required'   => 'Tagihan wajib diisi.',
            'tagihan.min'        => 'Tagihan harus lebih dari 0.',
        ]);

        $data['terbayar'] = (int) ($data['terbayar'] ?? 0);

        return $data;
    }
}
