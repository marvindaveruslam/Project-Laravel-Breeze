<?php

namespace App\Imports;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\Mapel;
use App\Models\Student;
use App\Support\KelasNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;

/**
 * Import Excel daftar guru / wali kelas / pelajaran.
 *
 * Format yang dibaca (sesuai file DAFTAR_MAPEL_ASATIDZAH.xlsx dan
 * Ustad Wali Kelas Dan Pelajaran.xlsx):
 *
 *   NO | NAMA | WALI KELAS | PELAJARAN            | (opsional) NO HP
 *   1  | Ustadzah A | ALIYAH 2B | FIQH ( ALIYAH 1B )
 *      |            |           | HADIST ( ALIYAH 3B )   <- baris lanjutan, nama dikosongkan
 *
 * Satu guru bisa punya banyak baris pelajaran. Import ini aman dijalankan ulang
 * (tidak membuat data ganda).
 */
class GuruMapelImport implements ToCollection
{
    public array $laporan = [
        'guru_baru'  => 0,
        'guru_ada'   => 0,
        'kelas_baru' => 0,
        'wali_kelas' => 0,
        'pelajaran'  => 0,
        'peringatan' => [],
    ];

    /** @var array<int, Kelas> */
    private array $cacheKelas = [];

    /** @var array<int, array<int, bool>> guru_id => [mapel_id => true] */
    private array $mapelGuru = [];

    public function collection(Collection $rows)
    {
        [$idxNama, $idxWali, $idxPel, $idxHp, $mulai] = $this->cariHeader($rows);

        DB::transaction(function () use ($rows, $idxNama, $idxWali, $idxPel, $idxHp, $mulai) {
            $guru = null;

            foreach ($rows->values() as $i => $row) {
                if ($i < $mulai) {
                    continue;
                }

                $nama = KelasNormalizer::bersihkan((string) ($row[$idxNama] ?? ''));

                // Baris baru guru
                if ($nama !== '' && mb_strtoupper($nama) !== 'NAMA') {
                    $guru = $this->siapkanGuru(
                        $nama,
                        (string) ($idxWali !== null ? ($row[$idxWali] ?? '') : ''),
                        $idxHp !== null ? (string) ($row[$idxHp] ?? '') : ''
                    );
                }

                if (! $guru) {
                    continue;
                }

                $pelajaran = KelasNormalizer::bersihkan((string) ($row[$idxPel] ?? ''));
                if ($pelajaran !== '') {
                    $this->prosesPelajaran($guru, $pelajaran);
                }
            }

            // Hubungkan guru dengan mapel (master `mapels`); kolom ringkasan ikut diperbarui.
            // Batas 3 mapel per guru dijaga di form; data Excel tetap dimasukkan apa adanya,
            // tetapi guru yang melebihi batas dilaporkan supaya dicek.
            foreach ($this->mapelGuru as $guruId => $mapelIds) {
                $guru = Guru::find($guruId);
                if (! $guru) {
                    continue;
                }

                $guru->mapels()->syncWithoutDetaching(array_keys($mapelIds));
                $guru->perbaruiRingkasanMapel();

                $jumlah = $guru->mapels()->count();
                if ($jumlah > Guru::MAKS_MAPEL) {
                    $this->laporan['peringatan'][] = "{$guru->nama} tercatat mengampu {$jumlah} mata pelajaran "
                        . '(batas ' . Guru::MAKS_MAPEL . '). Mohon dicek; saat guru ini diedit, pilih maksimal ' . Guru::MAKS_MAPEL . '.';
                }
            }
        });

        $this->laporan['peringatan'] = array_values(array_unique($this->laporan['peringatan']));
    }

    /**
     * Cari baris judul kolom (NAMA / WALI KELAS / PELAJARAN / NO HP).
     */
    private function cariHeader(Collection $rows): array
    {
        foreach ($rows->values() as $i => $row) {
            $idxNama = $idxWali = $idxPel = $idxHp = null;

            foreach ($row as $col => $nilai) {
                $teks = mb_strtoupper(KelasNormalizer::bersihkan((string) $nilai));
                if ($teks === '') {
                    continue;
                }
                if ($idxNama === null && str_contains($teks, 'NAMA')) {
                    $idxNama = $col;
                } elseif ($idxWali === null && str_contains($teks, 'WALI')) {
                    $idxWali = $col;
                } elseif ($idxPel === null && (str_contains($teks, 'PELAJARAN') || str_contains($teks, 'MAPEL'))) {
                    $idxPel = $col;
                } elseif ($idxHp === null && (str_contains($teks, 'HP') || str_contains($teks, 'TELP') || str_contains($teks, 'WHATSAPP'))) {
                    $idxHp = $col;
                }
            }

            if ($idxNama !== null && $idxPel !== null) {
                return [$idxNama, $idxWali, $idxPel, $idxHp, $i + 1];
            }
        }

        throw new \RuntimeException('Baris judul tidak ditemukan. Pastikan ada kolom NAMA dan PELAJARAN.');
    }

    private function siapkanGuru(string $namaMentah, string $waliMentah, string $hpMentah): Guru
    {
        $nama = KelasNormalizer::namaGuru($namaMentah);

        $guru = Guru::whereRaw('LOWER(nama) = ?', [mb_strtolower($nama)])->first();
        if ($guru) {
            $this->laporan['guru_ada']++;
        } else {
            $guru = Guru::create([
                'nama' => $nama,
                'role' => 'guru_mapel',
            ]);
            $this->laporan['guru_baru']++;
        }

        // Nomor HP (kolom opsional)
        $hp = preg_replace('/[^0-9+]/', '', $hpMentah);
        if ($hp !== '' && $hp !== null) {
            $guru->update(['no_hp' => $hp]);
        }

        // Wali kelas
        $info = KelasNormalizer::kelas($waliMentah);
        if ($info) {
            $kelas = $this->ambilKelas($info);

            if ($kelas->walikelas_id && (int) $kelas->walikelas_id !== (int) $guru->id) {
                $lama = Guru::find($kelas->walikelas_id);
                $this->laporan['peringatan'][] = "Kelas {$kelas->nama_kelas} sudah punya wali kelas "
                    . ($lama?->nama ?? '-') . "; {$guru->nama} tidak dijadikan wali kelas (cek data Excel).";
            } else {
                $kelas->update(['walikelas_id' => $guru->id]);
                $guru->update(['role' => 'walikelas']);
                $this->laporan['wali_kelas']++;

                Student::where('kelas_id', $kelas->id)->update(['homeroom_teacher' => $guru->nama]);
            }
        }

        return $guru;
    }

    private function prosesPelajaran(Guru $guru, string $teks): void
    {
        // Format: "FIQH ( ALIYAH 1B )"
        if (! preg_match('/^(.*?)\s*\((.*)\)\s*$/us', $teks, $m)) {
            $this->laporan['peringatan'][] = "Format pelajaran tidak dikenali untuk {$guru->nama}: \"{$teks}\" (harus seperti: FIQH ( ALIYAH 1B )).";
            return;
        }

        $mapel = KelasNormalizer::mapel($m[1]);
        $info  = KelasNormalizer::kelas($m[2]);

        if ($mapel === '' || ! $info) {
            $this->laporan['peringatan'][] = "Pelajaran/kelas kosong untuk {$guru->nama}: \"{$teks}\".";
            return;
        }

        $kelas = $this->ambilKelas($info);

        $sudahAda = DB::table('kelas_guru')
            ->where('kelas_id', $kelas->id)
            ->where('guru_id', $guru->id)
            ->where('mata_pelajaran', $mapel)
            ->exists();

        if (! $sudahAda) {
            DB::table('kelas_guru')->insert([
                'kelas_id'       => $kelas->id,
                'guru_id'        => $guru->id,
                'mata_pelajaran' => $mapel,
                'hari'           => null,
                'jam_mulai'      => null,
                'jam_selesai'    => null,
                'created_at'     => now(),
                'updated_at'     => now(),
            ]);
            $this->laporan['pelajaran']++;
        }

        // Nama mapel paten: dibuat sekali di master, penulisan sudah dirapikan KelasNormalizer
        $master = Mapel::firstOrCreate(['nama' => $mapel]);
        $this->mapelGuru[$guru->id][$master->id] = true;
    }

    private function ambilKelas(array $info): Kelas
    {
        $kunci = $info['nama_kelas'];

        if (isset($this->cacheKelas[$kunci])) {
            return $this->cacheKelas[$kunci];
        }

        $kelas = Kelas::firstOrCreate(
            ['nama_kelas' => $info['nama_kelas']],
            ['tingkat' => $info['tingkat'], 'is_tahfidz' => $info['is_tahfidz']]
        );

        if ($kelas->wasRecentlyCreated) {
            $this->laporan['kelas_baru']++;
        }

        if ($info['ambigu']) {
            $this->laporan['peringatan'][] = "Kelas \"{$info['nama_kelas']}\" ditulis kurang lengkap di Excel (tanpa rombel/jenjang). "
                . 'Dibuat apa adanya; cek apakah perlu digabung dengan kelas lain.';
        }

        return $this->cacheKelas[$kunci] = $kelas;
    }
}
