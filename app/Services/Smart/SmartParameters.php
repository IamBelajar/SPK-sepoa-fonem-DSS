<?php

namespace App\Services\Smart;

/**
 * Aturan awal SMART dari workbook SPK_Rekrutmen_Tenaga_Pengajar_SMART_Sempoa_Fonem.xlsx.
 * Dipakai seeder dan migrasi sebagai aturan periode pertama; aturan periode lain diatur HRD dari admin.
 */
final class SmartParameters
{
    public const THRESHOLD_HIGH = 0.8;
    public const THRESHOLD_MID = 0.6;

    public const EDUCATION_SCORES = [
        'S1 PGSD' => 5, 'S1 PGPAUD' => 5, 'S1 Pendidikan Matematika' => 5, 'S1 Psikologi' => 5, 'D4 PGSD' => 5,
        'S1 Pendidikan Bahasa Indonesia' => 4, 'S1 Sastra Inggris' => 4, 'S1 Ilmu Komunikasi' => 4, 'S1 Manajemen' => 4, 'D4 Akuntansi' => 4,
        'D3 Bahasa Inggris' => 3, 'D3 Administrasi Perkantoran' => 3, 'D3 Manajemen Informatika' => 3,
        'SMK Otomatisasi Tata Kelola Perkantoran' => 2, 'SMK Layanan Sosial' => 2, 'SMK Komunikasi / Perkantoran Lainnya' => 2,
        'SMK Teknik Komputer dan Jaringan' => 1, 'SMA IPS' => 1, 'SMA IPA' => 1,
    ];

    /**
     * Rubrik angka memakai batas bawah inklusif: skor = baris dengan "min" terbesar yang <= nilai.
     * C1 "0 < x < 1 -> 2" menjadi min 0.1 karena nilai angka dibatasi satu desimal.
     */
    public static function excelCriteria(): array
    {
        $number = fn (string $code, string $name, string $unit, int $weight, bool $integer, float $min, float $max, array $scales) => [
            'code' => $code, 'name' => $name, 'unit' => $unit, 'type' => 'benefit', 'weight' => $weight,
            'input' => 'number', 'integer' => $integer, 'min' => $min, 'max' => $max,
            'scales' => array_map(fn ($min, $score) => ['min' => (float) $min, 'score' => $score], array_keys($scales), $scales),
        ];

        return [
            $number('C1', 'Pengalaman Mengajar', 'Tahun', 30, false, 0, 50, ['0' => 1, '0.1' => 2, '1' => 3, '2' => 4, '3.1' => 5]),
            [
                'code' => 'C2', 'name' => 'Jenjang Pendidikan', 'unit' => 'Tingkat & Jurusan', 'type' => 'benefit', 'weight' => 15,
                'input' => 'option', 'integer' => false, 'min' => null, 'max' => null,
                'scales' => array_map(fn ($label, $score) => ['label' => $label, 'score' => $score], array_keys(self::EDUCATION_SCORES), self::EDUCATION_SCORES),
            ],
            $number('C3', 'Usia', 'Tahun', 10, true, 17, 65, ['0' => 1, '19' => 3, '21' => 5, '27' => 4, '31' => 2, '36' => 1]),
            $number('C4', 'Keterampilan Tambahan', 'Jumlah Sertifikat', 20, true, 0, 50, ['0' => 1, '1' => 2, '2' => 3, '3' => 4, '4' => 5]),
            $number('C5', 'Ketersediaan Jadwal Mengajar', 'Hari / Minggu', 25, true, 1, 7, ['0' => 1, '2' => 2, '3' => 3, '4' => 4, '5' => 5]),
        ];
    }

    public static function score(array $criterion, mixed $value): int
    {
        $scales = collect($criterion['scales']);
        if ($criterion['input'] === 'option') {
            return (int) ($scales->firstWhere('label', $value)['score'] ?? $scales->min('score'));
        }
        $sorted = $scales->sortBy(fn (array $scale) => (float) $scale['min'])->values();
        $match = $sorted->last(fn (array $scale) => (float) $value >= (float) $scale['min']) ?? $sorted->first();

        return (int) $match['score'];
    }

    public static function classify(float $finalScore, float $high = self::THRESHOLD_HIGH, float $mid = self::THRESHOLD_MID): string
    {
        $score = round($finalScore, 4);

        return $score >= $high ? 'Sangat Direkomendasikan' : ($score >= $mid ? 'Dipertimbangkan' : 'Belum Memenuhi');
    }
}
