<?php

namespace Tests\Feature;

use App\Models\Applicant;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApplicationTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_apply_page_shares_nineteen_education_options(): void
    {
        $response = $this->get('/');
        $response->assertOk()->assertInertia(fn ($page) => $page->component('Public/Apply')->has('educationOptions', 19));
    }

    public function test_valid_application_is_saved_and_flash_contains_generated_code(): void
    {
        $this->seed(DatabaseSeeder::class);
        $response = $this->post('/applicants', [
            'name' => 'Pelamar Baru', 'email' => 'baru@example.test', 'phone' => '08123456789',
            'teaching_experience_years' => 2.5, 'education_level' => 'S1 PGSD', 'age' => 25,
            'certificate_count' => 2, 'schedule_days_per_week' => 4,
        ]);
        $response->assertRedirect('/')->assertSessionHas('submission_success', ['code' => 'A21', 'name' => 'Pelamar Baru']);
        $this->assertDatabaseHas('applicants', ['code' => 'A21', 'name' => 'Pelamar Baru']);
    }

    public function test_invalid_application_returns_field_errors(): void
    {
        $response = $this->from('/')->post('/applicants', [
            'name' => '', 'email' => 'bad', 'phone' => '', 'teaching_experience_years' => -1,
            'education_level' => 'S1 Fiktif', 'age' => 15, 'certificate_count' => 0, 'schedule_days_per_week' => 8,
        ]);
        $response->assertRedirect('/')->assertSessionHasErrors(['name', 'email', 'phone', 'teaching_experience_years', 'education_level', 'age', 'schedule_days_per_week']);
    }
}
