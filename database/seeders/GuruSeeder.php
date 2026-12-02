<?php
// database/seeders/GuruSeeder.php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;

class GuruSeeder extends Seeder
{
    public function run(): void
    {
        // ==========================================
        // 1. BUAT GURU MAPEL (GURU BIASA)
        // ==========================================
        $guruMapel = [
            ['nama' => 'Ustadz Ahmad Fauzi', 'nip' => '198001012001', 'role' => 'guru_mapel', 'mata_pelajaran' => 'Fiqih'],
            ['nama' => 'Ustadzah Siti Aminah', 'nip' => '198502022002', 'role' => 'guru_mapel', 'mata_pelajaran' => 'Bahasa Arab'],
            ['nama' => 'Ustadz Budi Santoso', 'nip' => '199003032003', 'role' => 'guru_mapel', 'mata_pelajaran' => 'Matematika'],
            ['nama' => 'Ustadzah Nur Hidayah', 'nip' => '199204042004', 'role' => 'guru_mapel', 'mata_pelajaran' => 'Bahasa Indonesia'],
        ];

        foreach ($guruMapel as $guru) {
            $model = Guru::updateOrCreate(
                ['nip' => $guru['nip']],
                [
                    'nama' => $guru['nama'],
                    'role' => $guru['role'],
                ]
            );

            $mapel = Mapel::firstOrCreate(['nama' => $guru['mata_pelajaran']]);
            $model->setMapel([$mapel->id]);
        }

        // ==========================================
        // 2. BUAT WALIKELAS UNTUK 18 KELAS
        // ==========================================
        $daftarKelas = [
            '1A Tsanawiyah', '1B Tsanawiyah', '1C Tsanawiyah',
            '2A Tsanawiyah', '2B Tsanawiyah', '2C Tsanawiyah',
            '3A Tsanawiyah', '3B Tsanawiyah', '3C Tsanawiyah',
            '1A Aliyah', '1B Aliyah', '1C Aliyah',
            '2A Aliyah', '2B Aliyah', '2C Aliyah',
            '3A Aliyah', '3B Aliyah', '3C Aliyah',
        ];

        foreach ($daftarKelas as $index => $namaKelas) {
            $namaWalikelas = 'Ustadz Walikelas ' . $namaKelas;
            $nipWalikelas = '2001' . str_pad($index + 1, 4, '0', STR_PAD_LEFT);

            $walikelas = Guru::updateOrCreate(
                ['nip' => $nipWalikelas],
                [
                    'nama' => $namaWalikelas,
                    'role' => 'walikelas',
                ]
            );

            $kelas = Kelas::where('nama_kelas', $namaKelas)->first();
            if ($kelas) {
                $kelas->update(['walikelas_id' => $walikelas->id]);
            }
        }
    }
}