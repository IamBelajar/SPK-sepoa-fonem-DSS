<?php
namespace Tests\Feature;
use Database\Seeders\DatabaseSeeder; use Illuminate\Foundation\Testing\RefreshDatabase; use Tests\TestCase;
class ReportExportTest extends TestCase { use RefreshDatabase; public function test_admin_can_export_csv_and_print(): void { $this->seed(DatabaseSeeder::class); $this->actingAs(\App\Models\User::first())->get('/admin/reports/print')->assertInertia(fn($p)=>$p->component('Admin/Reports/Print')); $this->get('/admin/reports/export')->assertDownload('laporan-ranking.csv')->assertHeader('content-type','text/csv; charset=UTF-8'); } }
