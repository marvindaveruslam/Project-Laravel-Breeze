<?php

namespace Database\Seeders;

use App\Imports\GuruMapelImport;
use Illuminate\Database\Seeder;
use Maatwebsite\Excel\Facades\Excel;

/**
 * Mengisi data guru, wali kelas, kelas (termasuk Tahfidz), dan pelajaran dari file Excel
 * di database/seeders/data/. Aman dijalankan berulang kali.
 *
 *   php artisan db:seed --class=GuruExcelSeeder
 */
class GuruExcelSeeder extends Seeder
{
    public function run(): void
    {
        $files = [
            database_path('seeders/data/daftar-mapel-asatidzah.xlsx'),
            database_path('seeders/data/ustad-wali-kelas-dan-pelajaran.xlsx'),
        ];

        foreach ($files as $file) {
            if (! is_file($file)) {
                $this->command?->warn("File tidak ditemukan: {$file}");
                continue;
            }

            $import = new GuruMapelImport();
            Excel::import($import, $file);

            $l = $import->laporan;
            $this->command?->info(basename($file) . ": {$l['guru_baru']} guru baru, {$l['guru_ada']} sudah ada, "
                . "{$l['kelas_baru']} kelas baru, {$l['wali_kelas']} wali kelas, {$l['pelajaran']} penugasan pelajaran");

            foreach ($l['peringatan'] as $p) {
                $this->command?->warn('  ! ' . $p);
            }
        }
    }
}
