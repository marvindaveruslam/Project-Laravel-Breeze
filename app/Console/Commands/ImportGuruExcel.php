<?php

namespace App\Console\Commands;

use App\Imports\GuruMapelImport;
use Illuminate\Console\Command;
use Maatwebsite\Excel\Facades\Excel;

class ImportGuruExcel extends Command
{
    protected $signature = 'import:guru {file* : Path satu atau lebih file Excel}';

    protected $description = 'Import guru, wali kelas, dan pelajaran per kelas dari file Excel';

    public function handle(): int
    {
        foreach ($this->argument('file') as $file) {
            if (! is_file($file)) {
                $this->error("File tidak ditemukan: {$file}");
                return self::FAILURE;
            }

            $import = new GuruMapelImport();
            Excel::import($import, $file);

            $l = $import->laporan;
            $this->info(basename($file) . ": {$l['guru_baru']} guru baru, {$l['guru_ada']} sudah ada, "
                . "{$l['kelas_baru']} kelas baru, {$l['wali_kelas']} wali kelas, {$l['pelajaran']} penugasan pelajaran");

            foreach ($l['peringatan'] as $p) {
                $this->warn('  ! ' . $p);
            }
        }

        return self::SUCCESS;
    }
}
