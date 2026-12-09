<?php

namespace App\Imports;

use App\Models\Kelas;
use App\Models\Guru;
use App\Models\MataPelajaran;
use App\Support\KelasNormalizer;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Illuminate\Support\Facades\Log;

class GuruKelasImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        try {
            // ---------------------------------------------------------
            // 1. PROSES KELAS
            // ---------------------------------------------------------
            // Pastikan kolom 'nama_kelas' ada di Excel
            $namaKelas = $row['nama_kelas'] ?? null;
            if (!$namaKelas) {
                Log::warning('Import Gagal: Kolom nama_kelas kosong. Baris: ' . json_encode($row));
                return null; // Lewati baris ini
            }

            $kelas = Kelas::firstOrCreate(
                ['nama_kelas' => trim($namaKelas)],
                ['tingkat' => 'Belum Diatur']
            );

            // ---------------------------------------------------------
            // 2. PROSES MATA PELAJARAN
            // ---------------------------------------------------------
            // Cek berbagai kemungkinan nama kolom di Excel
            $namaMapel = $row['mata_pelajaran'] ?? $row['mata_pelajar'] ?? $row['mapel'] ?? null;
            
            // Jika kolom mapel kosong, gunakan 'Umum' atau lewati
            if (!$namaMapel) {
                $namaMapel = 'Umum';
            }

            // Jika Anda punya class KelasNormalizer, gunakan. Jika tidak, pastikan tidak error.
            if (class_exists(KelasNormalizer::class)) {
                $namaMapel = KelasNormalizer::mapel($namaMapel);
            }

            $namaMapel = trim($namaMapel);

            // Simpan ke tabel mata_pelajarans
            $masterMapel = MataPelajaran::firstOrCreate(
                ['nama_mapel' => $namaMapel],
                [
                    'kode_mapel' => strtoupper(substr($namaMapel, 0, 3)), 
                    'deskripsi' => 'Dibuat otomatis dari import Excel'
                ]
            );

            // ---------------------------------------------------------
            // 3. PROSES GURU
            // ---------------------------------------------------------
            $namaGuru = $row['nama_guru'] ?? null;
            if (!$namaGuru) {
                Log::warning('Import Gagal: Kolom nama_guru kosong. Baris: ' . json_encode($row));
                return null; // Lewati baris ini
            }

            $guru = Guru::firstOrCreate(
                ['nama' => trim($namaGuru)],
                ['nip' => 'NIP-' . uniqid()]
            );

            // ---------------------------------------------------------
            // 4. PROSES WALI KELAS (Opsional)
            // ---------------------------------------------------------
            if (isset($row['is_walikelas']) && $row['is_walikelas'] == 1) {
                $kelas->update(['walikelas_id' => $guru->id]);
            }

            // ---------------------------------------------------------
            // 5. PROSES JADWAL (Tabel Pivot kelas_guru)
            // ---------------------------------------------------------
            $hari = $row['hari'] ?? '-';
            
            // Cek duplikasi
            $existingPivot = $kelas->gurus()
                ->where('guru_id', $guru->id)
                ->wherePivot('mata_pelajaran_id', $masterMapel->id)
                ->wherePivot('hari', $hari)
                ->first();

            if (!$existingPivot) {
                $kelas->gurus()->attach($guru->id, [
                    'mata_pelajaran_id' => $masterMapel->id,
                    'hari'              => $hari,
                    'jam_mulai'         => $row['jam_mulai'] ?? '00:00',
                    'jam_selesai'       => $row['jam_selesai'] ?? '00:00',
                ]);
                
                // LOG BERHASIL
                Log::info("Import Sukses: Kelas {$namaKelas}, Guru {$namaGuru}, Mapel {$namaMapel}");
            }

        } catch (\Exception $e) {
            // Jika ada error (misal database tidak punya kolom), catat di log dan lanjut ke baris berikutnya
            Log::error('Import Error pada baris: ' . json_encode($row) . ' | Pesan: ' . $e->getMessage());
        }

        return null;
    }
}