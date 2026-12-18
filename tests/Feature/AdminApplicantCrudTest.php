<?php

namespace Tests\Feature;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Period;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApplicantCrudTest extends TestCase
{
    use RefreshDatabase;

    private const VALUES = ['C1' => 1, 'C2' => 'S1 PGSD', 'C3' => 25, 'C4' => 1, 'C5' => 3];

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::first());
    }

    public function test_data_pelamar_lists_identities_without_criteria(): void
    {
        $this->get('/admin/applicants')->assertInertia(fn ($page) => $page->component('Admin/Applicants/Index')
            ->has('applicants', 20)
            ->missing('applicants.0.criteria_values')
            ->missing('period'));
    }

    public function test_admin_manages_identity_only(): void
    {
        $this->post('/admin/applicants', ['name' => 'Manual', 'email' => ' Manual@Test.test', 'phone' => '08'])->assertRedirect('/admin/applicants');
        $manual = Applicant::query()->where('email', 'manual@test.test')->firstOrFail();
        $this->assertSame(['A21', 0], [$manual->code, $manual->applications()->count()]);

        $this->put("/admin/applicants/{$manual->id}", ['name' => 'Edited', 'email' => 'manual@test.test', 'phone' => '09'])->assertRedirect('/admin/applicants');
        $this->assertSame(['Edited', '09'], [$manual->fresh()->name, $manual->fresh()->phone]);

        $this->put("/admin/applicants/{$manual->id}", ['name' => 'Edited', 'email' => 'FIKA.nuraini@example.test', 'phone' => '09'])->assertSessionHasErrors('email');
    }

    public function test_deleting_identity_deletes_its_applications(): void
    {
        $fika = Applicant::query()->where('code', 'A1')->firstOrFail();
        $this->delete("/admin/applicants/{$fika->id}")->assertRedirect('/admin/applicants');
        $this->assertDatabaseMissing('applications', ['applicant_id' => $fika->id]);
    }

    public function test_admin_edits_and_deletes_applications_but_cannot_add_them(): void
    {
        $period = Period::active();
        $this->post('/admin/applications', ['period_id' => $period->id, 'name' => 'Manual', 'email' => 'manual@test.test', 'phone' => '08', 'criteria_values' => self::VALUES])->assertNotFound();
        $this->assertDatabaseMissing('applicants', ['email' => 'manual@test.test']);

        $application = Application::query()->firstOrFail();
        $this->put("/admin/applications/{$application->id}", ['criteria_values' => ['C3' => 15] + self::VALUES])->assertSessionHasErrors('criteria_values.C3');
        $this->put("/admin/applications/{$application->id}", ['criteria_values' => ['C3' => 30] + self::VALUES])->assertRedirect("/admin/smart-analysis?period={$period->id}");
        $this->assertEquals(30, $application->fresh()->criteria_values['C3']);

        $this->delete("/admin/applications/{$application->id}")->assertRedirect("/admin/smart-analysis?period={$period->id}");
        $this->assertDatabaseMissing('applications', ['id' => $application->id]);
        $this->assertDatabaseHas('applicants', ['id' => $application->applicant_id]);
    }

    public function test_detail_shows_history_and_analysis_of_selected_period(): void
    {
        $fika = Applicant::query()->where('code', 'A1')->firstOrFail();
        $this->get("/admin/applicants/{$fika->id}")->assertInertia(fn ($page) => $page->component('Admin/Applicants/Show')
            ->where('applicant.code', 'A1')
            ->has('applications', 1)
            ->where('applications.0.period.name', 'Rekrutmen Desember 2026')
            ->where('selected.period.name', 'Rekrutmen Desember 2026')
            ->where('analysis.applicant.criteria_values.C1', 1.5)
            ->where('criteria.0.normalized_weight', 0.3));

        $manual = Applicant::createWithNextCode(['name' => 'Baru', 'email' => 'baru@test.test', 'phone' => '08']);
        $this->get("/admin/applicants/{$manual->id}")->assertInertia(fn ($page) => $page->has('applications', 0)->where('selected', null)->where('analysis', null));
    }
}
