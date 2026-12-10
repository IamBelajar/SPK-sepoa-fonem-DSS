<?php
namespace Tests\Feature;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class AdminDashboardTest extends TestCase { use RefreshDatabase; public function test_dashboard_contains_ranked_smart_data(): void { $this->seed(DatabaseSeeder::class); $this->actingAs(\App\Models\User::first())->get('/admin/dashboard')->assertInertia(fn($page)=>$page->component('Admin/Dashboard')->where('summary.total_applicants',20)->where('summary.top_applicant','Fitria Handayani')->where('ranked.0.applicant.code','A13')); } }
