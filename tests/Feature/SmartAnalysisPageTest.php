<?php
namespace Tests\Feature;
use Database\Seeders\DatabaseSeeder; use Illuminate\Foundation\Testing\RefreshDatabase; use Tests\TestCase;
class SmartAnalysisPageTest extends TestCase { use RefreshDatabase; public function test_analysis_page_has_calculation_props(): void { $this->seed(DatabaseSeeder::class); $this->actingAs(\App\Models\User::first())->get('/admin/smart-analysis')->assertInertia(fn($p)=>$p->component('Admin/SmartAnalysis')->has('parameters')->has('bounds.cmin')->has('rows')->has('ranked')->has('summary')); } }
