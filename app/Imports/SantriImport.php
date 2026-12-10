<?php

namespace App\Imports;

use App\Models\Kelas;
use App\Models\Santri;
use App\Models\TahunAjaran;
use App\Support\AcademicRoster;
use App\Support\KelasNormalizer;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use PhpOffice\PhpSpreadsheet\Shared\Date;

/**
 * Import Excel data santri.
 *
 * Kolom (baris pertama = judul): nis, nama, jenis_kelamin, tempat_lahir,
 * tanggal_lahir, alamat, no_hp, kelas, tahun_ajaran
 *
 * - NIS dipakai sebagai kunci: NIS yang sudah ada akan diperbarui (tidak dobel).
 * - Kelas yang belum ada dibuat otomatis (kelas Tahfidz ikut terdeteksi).
 * - Tahun ajaran diambil dari kolom `tahun_ajaran`; jika kosong memakai pilihan di form.
 */
class SantriImport implements ToCollection, WithHeadingRow
{
    public array $laporan = [
        'baru'       => 0,
        'diperbarui' => 0,
        'kelas_baru' => 0,
        'gagal'      => [],
    ];

    public function __construct(private ?int $tahunAjaranDefaultId = null)
    {
    }

    public function collection(Collection $rows)
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $i => $row) {
                $baris = $i + 2; // baris 1 = judul

                $nis  = $this->teks($row['nis'] ?? null);
                $nama = $this->teks($row['nama'] ?? ($row['nama_santri'] ?? null));

                if ($nis === '' && $nama === '') {
                    continue; // baris kosong
                }
                if ($nis === '' || $nama === '') {
                    $this->laporan['gagal'][] = "Baris {$baris}: NIS dan nama wajib diisi.";
                    continue;
                }

                $jk = $this->jenisKelamin($row['jenis_kelamin'] ?? ($row['jk'] ?? null));
                if ($jk === null) {
                    $this->laporan['gagal'][] = "Baris {$baris} ({$nama}): jenis kelamin harus L/P (atau Laki-laki/Perempuan).";
                    continue;
                }

                $kelas = $this->kelas($row['kelas'] ?? ($row['nama_kelas'] ?? null));
                if (! $kelas) {
                    $this->laporan['gagal'][] = "Baris {$baris} ({$nama}): kelas kosong.";
                    continue;
                }

                $tahunAjaranId = TahunAjaran::temukanAtauBuat($this->teks($row['tahun_ajaran'] ?? null))?->id
                    ?? $this->tahunAjaranDefaultId
                    ?? TahunAjaran::aktif()?->id;

                $santri = Santri::where('nis', $nis)->first();

                $data = [
                    'nama'            => $nama,
                    'jenis_kelamin'   => $jk,
                    'tempat_lahir'    => $this->teks($row['tempat_lahir'] ?? null) ?: null,
                    'tanggal_lahir'   => $this->tanggal($row['tanggal_lahir'] ?? null),
                    'alamat'          => $this->teks($row['alamat'] ?? null) ?: null,
                    'no_hp'           => preg_replace('/[^0-9+]/', '', $this->teks($row['no_hp'] ?? null)) ?: null,
                    'kelas_id'        => $kelas->id,
                    'tahun_ajaran_id' => $tahunAjaranId,
                ];

                if ($santri) {
                    $santri->update($data);
                    AcademicRoster::sync($santri->refresh());
                    $this->laporan['diperbarui']++;
                } else {
                    $santri = Santri::create(['nis' => $nis] + $data);
                    AcademicRoster::sync($santri);
                    $this->laporan['baru']++;
                }
            }
        });
    }

    private function kelas($mentah): ?Kelas
    {
        $info = KelasNormalizer::kelas($this->teks($mentah));
        if (! $info) {
            return null;
        }

        $kelas = Kelas::firstOrCreate(
            ['nama_kelas' => $info['nama_kelas']],
            ['tingkat' => $info['tingkat'], 'is_tahfidz' => $info['is_tahfidz']]
        );

        if ($kelas->wasRecentlyCreated) {
            $this->laporan['kelas_baru']++;
        }

        return $kelas;
    }

    private function teks($nilai): string
    {
        if ($nilai === null) {
            return '';
        }
        if (is_float($nilai) && floor($nilai) == $nilai) {
            return sprintf('%.0f', $nilai); // NIS numerik tidak jadi 2.3E+8
        }

        return trim((string) $nilai);
    }

    /** 1 = laki-laki, 2 = perempuan (sama seperti form Data Santri). */
    private function jenisKelamin($nilai): ?int
    {
        $s = mb_strtolower($this->teks($nilai));

        if (in_array($s, ['l', '1', 'laki', 'laki-laki', 'laki laki', 'putra', 'm', 'male'], true)) {
            return 1;
        }
        if (in_array($s, ['p', '2', 'perempuan', 'putri', 'f', 'female'], true)) {
            return 2;
        }

        return null;
    }

    private function tanggal($nilai): ?string
    {
        if ($nilai === null || $nilai === '') {
            return null;
        }

        try {
            if (is_numeric($nilai)) {
                return Date::excelToDateTimeObject((float) $nilai)->format('Y-m-d');
            }

            $s = trim((string) $nilai);

            // Format Indonesia: 25/12/2010 atau 25-12-2010
            if (preg_match('#^(\d{1,2})[/-](\d{1,2})[/-](\d{4})$#', $s, $m)) {
                return Carbon::createFromFormat('d/m/Y', "{$m[1]}/{$m[2]}/{$m[3]}")->format('Y-m-d');
            }

            return Carbon::parse($s)->format('Y-m-d');
        } catch (\Throwable $e) {
            return null;
        }
    }
}
