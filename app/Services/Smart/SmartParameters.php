<?php

namespace App\Services\Smart;

final class SmartParameters
{
    public const CRITERIA = [
        'C1' => ['name' => 'Pengalaman Mengajar', 'unit' => 'Tahun', 'type' => 'Benefit', 'weight' => 30, 'normalized_weight' => 0.30],
        'C2' => ['name' => 'Jenjang Pendidikan', 'unit' => 'Tingkat & Jurusan', 'type' => 'Benefit', 'weight' => 15, 'normalized_weight' => 0.15],
        'C3' => ['name' => 'Usia', 'unit' => 'Tahun (Skor Optimal)', 'type' => 'Benefit', 'weight' => 10, 'normalized_weight' => 0.10],
        'C4' => ['name' => 'Keterampilan Tambahan', 'unit' => 'Jumlah Sertifikat', 'type' => 'Benefit', 'weight' => 20, 'normalized_weight' => 0.20],
        'C5' => ['name' => 'Ketersediaan Jadwal Mengajar', 'unit' => 'Hari / Minggu', 'type' => 'Benefit', 'weight' => 25, 'normalized_weight' => 0.25],
    ];

    public const EDUCATION_SCORES = [
        'S1 PGSD' => ['score' => 5, 'label' => 'Sangat Baik'], 'S1 PGPAUD' => ['score' => 5, 'label' => 'Sangat Baik'],
        'S1 Pendidikan Matematika' => ['score' => 5, 'label' => 'Sangat Baik'], 'S1 Psikologi' => ['score' => 5, 'label' => 'Sangat Baik'], 'D4 PGSD' => ['score' => 5, 'label' => 'Sangat Baik'],
        'S1 Pendidikan Bahasa Indonesia' => ['score' => 4, 'label' => 'Baik'], 'S1 Sastra Inggris' => ['score' => 4, 'label' => 'Baik'], 'S1 Ilmu Komunikasi' => ['score' => 4, 'label' => 'Baik'], 'S1 Manajemen' => ['score' => 4, 'label' => 'Baik'], 'D4 Akuntansi' => ['score' => 4, 'label' => 'Baik'],
        'D3 Bahasa Inggris' => ['score' => 3, 'label' => 'Cukup'], 'D3 Administrasi Perkantoran' => ['score' => 3, 'label' => 'Cukup'], 'D3 Manajemen Informatika' => ['score' => 3, 'label' => 'Cukup'],
        'SMK Otomatisasi Tata Kelola Perkantoran' => ['score' => 2, 'label' => 'Kurang'], 'SMK Layanan Sosial' => ['score' => 2, 'label' => 'Kurang'], 'SMK Komunikasi / Perkantoran Lainnya' => ['score' => 2, 'label' => 'Kurang'],
        'SMK Teknik Komputer dan Jaringan' => ['score' => 1, 'label' => 'Sangat Kurang'], 'SMA IPS' => ['score' => 1, 'label' => 'Sangat Kurang'], 'SMA IPA' => ['score' => 1, 'label' => 'Sangat Kurang'],
    ];

    public static function scoreC1(float $years): int { return $years <= 0 ? 1 : ($years < 1 ? 2 : ($years < 2 ? 3 : ($years <= 3 ? 4 : 5))); }
    public static function scoreC2(string $education): int { return self::EDUCATION_SCORES[$education]['score'] ?? 1; }
    public static function scoreC3(int $age): int { return $age >= 21 && $age <= 26 ? 5 : ($age >= 27 && $age <= 30 ? 4 : ($age >= 19 && $age <= 20 ? 3 : ($age >= 31 && $age <= 35 ? 2 : 1))); }
    public static function scoreC4(int $certs): int { return min(5, $certs + 1); }
    public static function scoreC5(int $days): int { return min(5, max(1, $days)); }
    public static function classify(float $finalScore): string { $score = round($finalScore, 4); return $score >= 0.8 ? 'Sangat Direkomendasikan' : ($score >= 0.6 ? 'Dipertimbangkan' : 'Belum Memenuhi'); }
}
