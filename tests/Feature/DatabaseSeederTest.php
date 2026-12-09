<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_database_seeder_populates_admin_and_twenty_excel_applicants(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertDatabaseHas('users', [
            'email' => 'admin@sempoafonem.test',
        ]);
        $this->assertSame(1, User::query()->count());
        $this->assertSame(20, Applicant::query()->count());

        $this->assertDatabaseHas('applicants', [
            'code' => 'A1',
            'name' => 'Fika Nuraini',
            'teaching_experience_years' => 1.5,
            'education_level' => 'S1 PGSD',
            'age' => 24,
            'certificate_count' => 2,
            'schedule_days_per_week' => 4,
        ]);

        $this->assertDatabaseHas('applicants', [
            'code' => 'A20',
            'name' => 'Rizal Firmansyah',
            'teaching_experience_years' => 3.0,
            'education_level' => 'S1 Sastra Inggris',
            'age' => 29,
            'certificate_count' => 3,
            'schedule_days_per_week' => 4,
        ]);
    }

    public function test_generate_next_code_advances_from_highest_numeric_suffix_even_after_deletions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('A21', Applicant::generateNextCode());

        Applicant::query()->where('code', 'A19')->delete();

        $this->assertSame('A21', Applicant::generateNextCode());
    }
}
