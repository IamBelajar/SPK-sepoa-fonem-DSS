<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Period;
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

        $this->assertSame(1, Period::query()->where('is_active', true)->count());
        $period = Period::query()->firstOrFail();
        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5'], array_column($period->criteria, 'code'));
        $this->assertSame(20, $period->applications()->count());

        $a1 = Applicant::query()->where('code', 'A1')->firstOrFail();
        $this->assertSame('Fika Nuraini', $a1->name);
        $this->assertEquals(['C1' => 1.5, 'C2' => 'S1 PGSD', 'C3' => 24, 'C4' => 2, 'C5' => 4], $a1->applications()->sole()->criteria_values);

        $a20 = Applicant::query()->where('code', 'A20')->firstOrFail();
        $this->assertSame('Rizal Firmansyah', $a20->name);
        $this->assertEquals(['C1' => 3.0, 'C2' => 'S1 Sastra Inggris', 'C3' => 29, 'C4' => 3, 'C5' => 4], $a20->applications()->sole()->criteria_values);

        // Re-seeding must not duplicate people or applications.
        $this->seed(DatabaseSeeder::class);
        $this->assertSame([20, 20], [Applicant::count(), $period->applications()->count()]);
    }

    public function test_reseeding_keeps_the_period_hrd_activated(): void
    {
        $this->seed(DatabaseSeeder::class);
        Period::query()->update(['is_active' => false]);
        $januari = Period::create(['name' => 'Rekrutmen Januari 2027', 'is_active' => true, 'criteria' => [], 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);

        $this->seed(DatabaseSeeder::class);

        $this->assertSame([$januari->id], Period::query()->where('is_active', true)->pluck('id')->all());
    }

    public function test_generate_next_code_advances_from_highest_numeric_suffix_even_after_deletions(): void
    {
        $this->seed(DatabaseSeeder::class);

        $this->assertSame('A21', Applicant::generateNextCode());

        Applicant::query()->where('code', 'A19')->delete();

        $this->assertSame('A21', Applicant::generateNextCode());
    }

    public function test_admin_seeder_uses_configured_password(): void
    {
        config(['app.admin_seed_password' => 'SempoaFonem#2026']);

        $this->seed(\Database\Seeders\AdminUserSeeder::class);

        $admin = User::query()->where('email', 'admin@sempoafonem.test')->firstOrFail();
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('SempoaFonem#2026', $admin->password));
    }
}
