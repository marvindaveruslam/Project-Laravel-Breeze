<?php

namespace App\Support;

/**
 * Merapikan teks dari Excel (nama guru, nama kelas, mata pelajaran) supaya
 * penulisan yang berbeda-beda ("TSANAWIYAH 3A", "TSANAWIYYAH 3A", "ALIYAH 1 A",
 * "III Aliyah Tahfidz", "3 Mts Tahfidz") masuk ke database sebagai satu nama yang sama.
 */
class KelasNormalizer
{
    public static function bersihkan(?string $teks): string
    {
        $teks = str_replace("\xC2\xA0", ' ', (string) $teks);

        return trim(preg_replace('/\s+/u', ' ', $teks));
    }

    /**
     * @return array{nama_kelas:string, tingkat:string, is_tahfidz:bool, ambigu:bool}|null
     */
    public static function kelas(?string $mentah): ?array
    {
        $s = self::bersihkan($mentah);
        if ($s === '' || $s === '.' || $s === '-') {
            return null;
        }

        $u = mb_strtoupper($s);
        $tahfidz = str_contains($u, 'TAHFIDZ');

        $jenjang = null;
        if (str_contains($u, 'ALIYAH')) {
            $jenjang = 'Aliyah';
        } elseif (str_contains($u, 'TSANAWI') || preg_match('/\bMTS\b/u', $u)) {
            $jenjang = 'Tsanawiyah';
        }

        $angka = null;
        $rombel = '';
        if (preg_match('/(\d)\s*([A-Z])?(?![A-Z])/u', $u, $m)) {
            $angka = $m[1];
            $rombel = $m[2] ?? '';
        } elseif (preg_match('/^(III|II|I)\b/u', $u, $m)) {
            $angka = ['III' => '3', 'II' => '2', 'I' => '1'][$m[1]];
        }

        if ($tahfidz) {
            if ($jenjang && $angka) {
                return [
                    'nama_kelas' => "{$angka} {$jenjang} Tahfidz",
                    'tingkat'    => $jenjang,
                    'is_tahfidz' => true,
                    'ambigu'     => false,
                ];
            }

            // Contoh: "TAHFIDZ", "TAHFIDZ 3" (jenjang tidak disebut di Excel)
            return [
                'nama_kelas' => 'Tahfidz' . ($angka ? " {$angka}" : ''),
                'tingkat'    => 'Tahfidz',
                'is_tahfidz' => true,
                'ambigu'     => true,
            ];
        }

        if ($jenjang && $angka) {
            return [
                'nama_kelas' => "{$angka}{$rombel} {$jenjang}",
                'tingkat'    => $jenjang,
                'is_tahfidz' => false,
                'ambigu'     => $rombel === '', // contoh: "1 Mts" tanpa rombel A/B/C
            ];
        }

        // Tidak dikenali: pakai teks apa adanya
        return [
            'nama_kelas' => $s,
            'tingkat'    => 'Belum Diatur',
            'is_tahfidz' => false,
            'ambigu'     => true,
        ];
    }

    public static function namaGuru(?string $mentah): string
    {
        $s = self::bersihkan($mentah);
        $s = preg_replace('/\s*-\s*/u', '-', $s);                      // "Al - Habsyi" -> "Al-Habsyi"
        $s = preg_replace('/^(Ms|Sy|Ust|Ustd)\.(?=\S)/iu', '$1. ', $s); // "Ms.Hilal" -> "Ms. Hilal"

        return ucwords(mb_strtolower($s), " -");
    }

    public static function mapel(?string $mentah): string
    {
        $s = self::bersihkan($mentah);
        $kunci = preg_replace('/[\s.\-]+/u', '', mb_strtoupper($s));

        $peta = [
            'BARAB'         => 'Bahasa Arab',
            'BHSARAB'       => 'Bahasa Arab',
            'BAHASAARAB'    => 'Bahasa Arab',
            'HADIST'        => 'Hadits',
            'HADITS'        => 'Hadits',
            'FIQH'          => 'Fiqih',
            'FIQHI'         => 'Fiqih',
            'FIQIH'         => 'Fiqih',
            "HIFDZQUR'AN"   => "Hifdz Qur'an",
            'KALAMAROBI'    => 'Kalam Arobi',
            'ILMUALQURAN'   => "Ilmu Al-Qur'an",
            "ILMUAL-QUR'AN" => "Ilmu Al-Qur'an",
            "TASMI'"        => "Tasmi'",
        ];

        return $peta[$kunci] ?? ucwords(mb_strtolower($s));
    }
}
