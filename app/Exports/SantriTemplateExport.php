<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;

/**
 * Template Excel untuk import data santri.
 */
class SantriTemplateExport implements FromArray, WithHeadings, ShouldAutoSize
{
    public function headings(): array
    {
        return ['nis', 'nama', 'jenis_kelamin', 'tempat_lahir', 'tanggal_lahir', 'alamat', 'no_hp', 'kelas', 'tahun_ajaran'];
    }

    public function array(): array
    {
        return [
            ['236250001', 'Contoh Santri', 'L', 'Makassar', '15/03/2010', 'Jl. Contoh No. 1', '081234567890', '1A Tsanawiyah', '2026/2027'],
            ['236250002', 'Contoh Santriwati Tahfidz', 'P', 'Gowa', '02/08/2009', 'Jl. Contoh No. 2', '', '1 Aliyah Tahfidz', '2026/2027'],
        ];
    }
}
