<?php
namespace Tests\Feature;
use Database\Seeders\DatabaseSeeder; use Illuminate\Foundation\Testing\RefreshDatabase; use Tests\TestCase;
class SmartAnalysisPageTest extends TestCase { use RefreshDatabase; public function test_analysis_page_has_calculation_props(): void { $this->seed(DatabaseSeeder::class); $this->actingAs(\App\Models\User::first())->get('/admin/smart-analysis')->assertInertia(fn($p)=>$p->component('Admin/SmartAnalysis')->has('parameters')->has('bounds.cmin')->has('rows')->has('ranked')->has('summary')); }

    public function test_rows_tell_how_many_periods_each_applicant_joined(): void
    {
        $this->seed(DatabaseSeeder::class);
        $old = \App\Models\Period::create(['name' => 'Lama', 'is_active' => false, 'criteria' => \App\Models\Period::active()->criteria, 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
        \App\Models\Applicant::where('code', 'A1')->first()->applications()->create(['period_id' => $old->id, 'criteria_values' => []]);

        $this->actingAs(\App\Models\User::first())->get('/admin/smart-analysis')->assertInertia(fn ($p) => $p
            ->where('rows.0.applicant.code', 'A1')->where('rows.0.applicant.applications_count', 2)
            ->where('rows.1.applicant.applications_count', 1));
    }
}
