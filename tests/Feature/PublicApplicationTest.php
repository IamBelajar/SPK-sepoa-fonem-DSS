<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Period;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PublicApplicationTest extends TestCase
{
    use RefreshDatabase;

    private function validPayload(array $values = []): array
    {
        return [
            'name' => 'Pelamar Baru', 'email' => 'baru@example.test', 'phone' => '08123456789',
            'criteria_values' => $values + ['C1' => 2.5, 'C2' => 'S1 PGSD', 'C3' => 25, 'C4' => 2, 'C5' => 4],
        ];
    }

    public function test_landing_page_only_shows_the_open_period(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/')->assertOk()->assertInertia(fn ($page) => $page->component('Public/Apply')
            ->where('period.name', 'Rekrutmen Desember 2026')
            ->missing('criteria'));
    }

    public function test_form_page_shares_active_period_criteria(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->get('/daftar')->assertOk()->assertInertia(fn ($page) => $page->component('Public/Daftar')
            ->where('period.name', 'Rekrutmen Desember 2026')
            ->has('criteria', 5)
            ->has('criteria.1.scales', 19));
    }

    public function test_valid_application_is_saved_into_active_period_and_flash_contains_generated_code(): void
    {
        $this->seed(DatabaseSeeder::class);
        $response = $this->post('/applicants', $this->validPayload());
        $response->assertRedirect('/')->assertSessionHas('submission_success', ['code' => 'A21', 'name' => 'Pelamar Baru']);

        $application = Applicant::query()->where('code', 'A21')->firstOrFail()->applications()->sole();
        $this->assertSame(Period::active()->id, $application->period_id);
        $this->assertEquals(['C1' => 2.5, 'C2' => 'S1 PGSD', 'C3' => 25.0, 'C4' => 2.0, 'C5' => 4.0], $application->criteria_values);
    }

    public function test_returning_applicant_keeps_identity_and_code_in_the_next_period(): void
    {
        $this->seed(DatabaseSeeder::class);
        $januari = Period::create(['name' => 'Januari', 'is_active' => true, 'criteria' => Period::active()->criteria, 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
        Period::query()->whereKeyNot($januari->id)->update(['is_active' => false]);

        $this->post('/applicants', ['name' => 'Fika Nuraini', 'email' => ' FIKA.nuraini@example.test', 'phone' => '0899'] + $this->validPayload())
            ->assertSessionHas('submission_success', ['code' => 'A1', 'name' => 'Fika Nuraini']);

        $fika = Applicant::query()->where('code', 'A1')->firstOrFail();
        $this->assertSame(['0899', 2], [$fika->phone, $fika->applications()->count()]);
        $this->assertSame(20, Applicant::count());
        $this->assertEquals(2.5, $fika->applications()->where('period_id', $januari->id)->sole()->criteria_values['C1']);
    }

    public function test_same_email_cannot_apply_twice_in_one_period(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->from('/')->post('/applicants', ['email' => 'fika.nuraini@example.test'] + $this->validPayload())
            ->assertSessionHasErrors(['email' => 'Email ini sudah melamar di periode ini.']);
        $this->assertSame('081210000001', Applicant::query()->where('code', 'A1')->value('phone'));
    }

    public function test_lookup_returns_identity_for_known_email_only_while_registration_is_open(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->getJson('/applicants/lookup?email='.urlencode(' Fika.Nuraini@example.test'))
            ->assertExactJson(['found' => true, 'name' => 'Fika Nuraini', 'phone_hint' => '0812****0001']);
        $this->getJson('/applicants/lookup?email=tidak@ada.test')->assertExactJson(['found' => false]);

        Period::query()->update(['is_active' => false]);
        $this->getJson('/applicants/lookup?email=fika.nuraini@example.test')->assertExactJson(['found' => false]);
    }

    public function test_validation_messages_are_in_indonesian(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->from('/')->post('/applicants', [])->assertSessionHasErrors(['name' => 'Nama wajib diisi.']);
    }

    public function test_invalid_application_returns_field_errors(): void
    {
        $this->seed(DatabaseSeeder::class);
        $response = $this->from('/')->post('/applicants', [
            'name' => '', 'email' => 'bad', 'phone' => '',
            'criteria_values' => ['C1' => -1, 'C2' => 'S1 Fiktif', 'C3' => 15, 'C4' => 1.5, 'C5' => 8],
        ]);
        $response->assertRedirect('/')->assertSessionHasErrors([
            'name', 'email', 'phone', 'criteria_values.C1', 'criteria_values.C2', 'criteria_values.C3', 'criteria_values.C4', 'criteria_values.C5',
        ]);
    }

    public function test_experience_with_two_decimals_is_rejected(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->from('/')->post('/applicants', $this->validPayload(['C1' => 0.95]))->assertSessionHasErrors('criteria_values.C1');
    }

    public function test_public_submissions_are_rate_limited(): void
    {
        $this->seed(DatabaseSeeder::class);
        foreach (range(1, 10) as $attempt) {
            $this->post('/applicants', $this->validPayload())->assertRedirect();
        }
        $this->post('/applicants', $this->validPayload())->assertTooManyRequests();
    }

    public function test_registration_is_closed_without_active_period(): void
    {
        $this->seed(DatabaseSeeder::class);
        Period::query()->update(['is_active' => false]);

        $this->get('/daftar')->assertInertia(fn ($page) => $page->where('period', null)->has('criteria', 0));
        $this->post('/applicants', $this->validPayload())->assertForbidden();
        $this->assertDatabaseMissing('applicants', ['code' => 'A21']);
    }
}
