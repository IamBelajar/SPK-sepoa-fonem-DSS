<?php

namespace Database\Seeders;

use App\Models\Applicant;
use App\Models\Period;
use App\Services\Smart\SmartParameters;
use Illuminate\Database\Seeder;

class ApplicantSeeder extends Seeder
{
    public function run(): void
    {
        // firstOrCreate: re-seeding must not re-activate this period or overwrite its rules.
        $period = Period::query()->firstOrCreate(
            ['name' => 'Rekrutmen Desember 2026'],
            ['is_active' => true, 'criteria' => SmartParameters::excelCriteria(), 'threshold_high' => SmartParameters::THRESHOLD_HIGH, 'threshold_mid' => SmartParameters::THRESHOLD_MID],
        );

        $rows = [
            ['A1', 'Fika Nuraini', 'fika.nuraini@example.test', '081210000001', 1.5, 'S1 PGSD', 24, 2, 4],
            ['A2', 'Wahyu Hidayat', 'wahyu.hidayat@example.test', '081210000002', 0.5, 'S1 Manajemen', 23, 1, 3],
            ['A3', 'Dwi Lestari', 'dwi.lestari@example.test', '081210000003', 4.0, 'S1 PGPAUD', 28, 3, 5],
            ['A4', 'Novi Anggraini', 'novi.anggraini@example.test', '081210000004', 2.0, 'D3 Administrasi Perkantoran', 25, 2, 3],
            ['A5', 'Riko Prasetyo', 'riko.prasetyo@example.test', '081210000005', 0.0, 'SMA IPS', 19, 0, 3],
            ['A6', 'Hesti Purwanti', 'hesti.purwanti@example.test', '081210000006', 4.5, 'S1 Pendidikan Matematika', 31, 5, 4],
            ['A7', 'Galuh Pramesti', 'galuh.pramesti@example.test', '081210000007', 3.5, 'S1 PGSD', 26, 4, 4],
            ['A8', 'Danang Wibowo', 'danang.wibowo@example.test', '081210000008', 2.5, 'D4 Akuntansi', 27, 2, 3],
            ['A9', 'Lia Oktaviani', 'lia.oktaviani@example.test', '081210000009', 1.0, 'D3 Bahasa Inggris', 22, 2, 5],
            ['A10', 'Sinta Dewi Rahayu', 'sinta.dewi@example.test', '081210000010', 2.0, 'S1 Psikologi', 25, 3, 4],
            ['A11', 'Agus Susanto', 'agus.susanto@example.test', '081210000011', 5.0, 'S1 Pendidikan Matematika', 37, 4, 1],
            ['A12', 'Desi Rahmadani', 'desi.rahmadani@example.test', '081210000012', 0.5, 'SMK Otomatisasi Tata Kelola Perkantoran', 20, 1, 4],
            ['A13', 'Fitria Handayani', 'fitria.handayani@example.test', '081210000013', 4.0, 'S1 Pendidikan Matematika', 26, 3, 5],
            ['A14', 'Bagas Kurniawan', 'bagas.kurniawan@example.test', '081210000014', 1.0, 'S1 Ilmu Komunikasi', 24, 1, 2],
            ['A15', 'Tri Wahyuningsih', 'tri.wahyuningsih@example.test', '081210000015', 3.0, 'S1 PGPAUD', 27, 4, 3],
            ['A16', 'Tika Wulansari', 'tika.wulansari@example.test', '081210000016', 2.0, 'S1 Pendidikan Bahasa Indonesia', 25, 3, 5],
            ['A17', 'Feri Ramadhan', 'feri.ramadhan@example.test', '081210000017', 0.0, 'SMK Teknik Komputer dan Jaringan', 18, 1, 2],
            ['A18', 'Nanda Puspita', 'nanda.puspita@example.test', '081210000018', 1.0, 'SMK Layanan Sosial', 20, 1, 3],
            ['A19', 'Nurul Hidayah', 'nurul.hidayah@example.test', '081210000019', 3.5, 'D3 Manajemen Informatika', 26, 2, 5],
            ['A20', 'Rizal Firmansyah', 'rizal.firmansyah@example.test', '081210000020', 3.0, 'S1 Sastra Inggris', 29, 3, 4],
        ];

        foreach ($rows as [$code, $name, $email, $phone, $exp, $edu, $age, $certs, $days]) {
            $applicant = Applicant::query()->updateOrCreate(['code' => $code], ['name' => $name, 'email' => $email, 'phone' => $phone]);
            $applicant->applications()->updateOrCreate(
                ['period_id' => $period->id],
                ['criteria_values' => ['C1' => $exp, 'C2' => $edu, 'C3' => $age, 'C4' => $certs, 'C5' => $days]],
            );
        }
    }
}
