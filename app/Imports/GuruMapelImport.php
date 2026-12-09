<?php

namespace App\Imports;

use App\Models\Guru;
use App\Models\Kelas;
use App\Models\MataPelajaran;
use App\Support\KelasNormalizer;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;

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
            
            // CATATAN: Bagian sync ke tabel `guru_mapel` sudah dihapus
            // Karena kita sudah menggunakan tabel `kelas_guru` untuk jadwal.
            // Jika Anda tetap ingin mengupdate ringkasan teks mapel di tabel guru:
            // (Opsional, tidak akan error jika kolomnya tidak ada)
            // foreach ($this->mapelGuru as $guruId => $mapelIds) {
            //     $guru = Guru::find($guruId);
            //     if ($guru && method_exists($guru, 'perbaruiRingkasanMapel')) {
            //         $guru->perbaruiRingkasanMapel();
            //     }
            // }
        });

        $this->laporan['peringatan'] = array_values(array_unique($this->laporan['peringatan']));
    }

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

        // Cari atau buat Mapel di tabel master (mata_pelajarans)
        $masterMapel = MataPelajaran::firstOrCreate(
            ['nama_mapel' => $mapel],
            [
                'kode_mapel' => strtoupper(substr($mapel, 0, 3)),
                'deskripsi'  => 'Dibuat otomatis dari import Excel'
            ]
        );

        // Cek pakai mata_pelajaran_id
        $sudahAda = DB::table('kelas_guru')
            ->where('kelas_id', $kelas->id)
            ->where('guru_id', $guru->id)
            ->where('mata_pelajaran_id', $masterMapel->id)
            ->exists();

        if (! $sudahAda) {
            DB::table('kelas_guru')->insert([
                'kelas_id'          => $kelas->id,
                'guru_id'           => $guru->id,
                'mata_pelajaran_id' => $masterMapel->id,
                'hari'              => null,
                'jam_mulai'         => null,
                'jam_selesai'       => null,
                'created_at'        => now(),
                'updated_at'        => now(),
            ]);
            $this->laporan['pelajaran']++;
        }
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

        return $this->cacheKelas[$kunci] = $kelas;
    }
}