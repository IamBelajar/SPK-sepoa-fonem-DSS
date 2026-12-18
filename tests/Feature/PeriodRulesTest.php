<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PeriodRulesTest extends TestCase
{
    use RefreshDatabase;

    private function rules(): array
    {
        return [
            'threshold_high' => 0.75,
            'threshold_mid' => 0.5,
            'criteria' => [
                ['code' => 'C1', 'name' => 'Pengalaman', 'unit' => 'Tahun', 'type' => 'benefit', 'weight' => 60, 'input' => 'number', 'integer' => false, 'min' => 0, 'max' => 40, 'scales' => [['min' => 5, 'score' => 5], ['min' => 0, 'score' => 1]]],
                ['code' => 'C6', 'name' => 'Microteaching', 'unit' => '', 'type' => 'benefit', 'weight' => 40, 'input' => 'option', 'scales' => [['label' => 'Baik', 'score' => 5], ['label' => 'Kurang', 'score' => 2]]],
            ],
        ];
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->actingAs(User::query()->firstOrFail());
    }

    public function test_rules_are_locked_once_period_has_applicants(): void
    {
        $period = Period::query()->firstOrFail();

        $this->from('/admin/smart-analysis')->put("/admin/periods/{$period->id}/rules", $this->rules())->assertSessionHasErrors('criteria');
        $this->assertSame(['C1', 'C2', 'C3', 'C4', 'C5'], array_column($period->fresh()->criteria, 'code'));
    }

    public function test_new_period_copies_rules_and_accepts_rule_changes(): void
    {
        $source = Period::query()->firstOrFail();
        $this->post('/admin/periods', ['name' => 'Rekrutmen Januari 2027', 'source_period_id' => $source->id])->assertRedirect();
        $period = Period::query()->where('name', 'Rekrutmen Januari 2027')->firstOrFail();
        $this->assertFalse($period->is_active);
        $this->assertSame($source->criteria, $period->criteria);

        $this->put("/admin/periods/{$period->id}/rules", $this->rules())->assertSessionHasNoErrors();
        $period->refresh();
        $this->assertSame(['C1', 'C6'], array_column($period->criteria, 'code'));
        $this->assertEquals([['min' => 0, 'score' => 1], ['min' => 5, 'score' => 5]], $period->criteria[0]['scales'], 'number scales are sorted by lower bound');
        $this->assertSame(0.75, $period->threshold_high);

        $this->get("/admin/smart-analysis?period={$period->id}")->assertInertia(fn ($page) => $page
            ->where('locked', false)
            ->where('parameters.criteria.0.normalized_weight', 0.6));
    }

    public function test_invalid_rules_are_rejected(): void
    {
        $period = Period::create(['name' => 'Kosong', 'criteria' => [], 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
        $rules = $this->rules();
        $rules['threshold_mid'] = 0.9;
        $rules['criteria'][1]['code'] = 'C1';
        $rules['criteria'][0]['weight'] = 0;
        $rules['criteria'][1]['scales'][0]['score'] = 6;

        $this->put("/admin/periods/{$period->id}/rules", $rules)->assertSessionHasErrors([
            'threshold_high', 'criteria.1.code', 'criteria.0.weight', 'criteria.1.scales.0.score',
        ]);
    }

    public function test_number_rubric_must_cover_the_minimum_input(): void
    {
        $period = Period::create(['name' => 'Kosong', 'criteria' => [], 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
        $rules = $this->rules();
        $rules['criteria'][0]['scales'] = [['min' => 3, 'score' => 3], ['min' => 5, 'score' => 5]];

        $this->put("/admin/periods/{$period->id}/rules", $rules)->assertSessionHasErrors('criteria.0.scales');
    }

    public function test_option_labels_must_be_unique_within_a_criterion(): void
    {
        $period = Period::create(['name' => 'Kosong', 'criteria' => [], 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
        $rules = $this->rules();
        $rules['criteria'][1]['scales'][] = ['label' => 'Baik', 'score' => 1];

        $this->put("/admin/periods/{$period->id}/rules", $rules)->assertSessionHasErrors('criteria.1.scales');
    }

    public function test_activating_a_period_switches_the_public_form(): void
    {
        $period = Period::create(['name' => 'Rekrutmen Januari 2027'] + $this->rules());

        $this->post("/admin/periods/{$period->id}/activate")->assertRedirect();

        $this->assertSame($period->id, Period::active()->id);
        $this->assertSame(1, Period::query()->where('is_active', true)->count());
        $this->get('/daftar')->assertInertia(fn ($page) => $page->where('period.name', 'Rekrutmen Januari 2027')->has('criteria', 2));
    }
}
