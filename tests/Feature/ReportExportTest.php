<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_export_csv_and_print(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first())->get('/admin/reports/print')->assertInertia(fn ($p) => $p->component('Admin/Reports/Print'));
        $this->get('/admin/reports/export')->assertDownload('laporan-ranking.csv')->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_csv_has_raw_values_and_neutralizes_formula_cells(): void
    {
        $this->seed(DatabaseSeeder::class);
        Applicant::query()->where('code', 'A13')->update(['name' => '=HYPERLINK("http://jahat.test","Klik")', 'phone' => '+628123', 'email' => "\t=1+1"]);

        $csv = $this->actingAs(User::first())->get('/admin/reports/export')->streamedContent();
        $lines = array_map('str_getcsv', explode("\n", trim(substr($csv, 3))));

        $this->assertSame(['Rank', 'Kode', 'Nama Pelamar', 'Email', 'No. WhatsApp', 'C1 Pengalaman Mengajar', 'C2 Jenjang Pendidikan', 'C3 Usia', 'C4 Keterampilan Tambahan', 'C5 Ketersediaan Jadwal Mengajar', 'Nilai Akhir', 'Kategori Keputusan'], $lines[0]);
        $this->assertSame(['1', 'A13', '\'=HYPERLINK("http://jahat.test","Klik")', "'\t=1+1", '\'+628123', '4', 'S1 Pendidikan Matematika', '26', '3', '5', '0.95', 'Sangat Direkomendasikan'], $lines[1]);
    }
}
