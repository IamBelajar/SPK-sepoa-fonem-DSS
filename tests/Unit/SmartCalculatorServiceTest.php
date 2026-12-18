<?php

namespace Tests\Unit;

use App\Models\Applicant;
use App\Models\Application;
use App\Models\Period;
use App\Services\Smart\SmartCalculatorService;
use App\Services\Smart\SmartParameters;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    private function excelPeriod(): Period
    {
        return new Period(['criteria' => SmartParameters::excelCriteria(), 'threshold_high' => 0.8, 'threshold_mid' => 0.6]);
    }

    private function applicant(int $id, array $values): Application
    {
        return (new Application(['criteria_values' => $values]))->setRelation('applicant', new Applicant(['code' => 'A'.$id, 'name' => 'Pelamar '.$id]));
    }

    public function test_golden_dataset_20_applicants_matches_excel_exactly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $period = Period::query()->firstOrFail();
        $result = app(SmartCalculatorService::class)->evaluate($period, $period->applications()->with('applicant')->get());

        // Each row carries the person's identity plus this period's criteria values.
        $a13 = $result['ranked'][0]['applicant'];
        $this->assertSame(['A13', 'Fitria Handayani'], [$a13['code'], $a13['name']]);
        $this->assertEquals(['C1' => 4, 'C2' => 'S1 Pendidikan Matematika', 'C3' => 26, 'C4' => 3, 'C5' => 5], $a13['criteria_values']);
        $this->assertSame(Application::query()->where('applicant_id', $a13['id'])->value('id'), $a13['application_id']);

        $this->assertSame(['C1' => 1, 'C2' => 1, 'C3' => 1, 'C4' => 1, 'C5' => 1], $result['bounds']['cmin']);
        $this->assertSame(['C1' => 5, 'C2' => 5, 'C3' => 5, 'C4' => 5, 'C5' => 5], $result['bounds']['cmax']);
        $this->assertSame('A13', $result['ranked'][0]['applicant']['code']);
        $this->assertSame(0.95, $result['ranked'][0]['final_score']);
        $this->assertSame('A7', $result['ranked'][1]['applicant']['code']);
        $this->assertSame(0.9375, $result['ranked'][1]['final_score']);
        $this->assertSame('A3', $result['ranked'][2]['applicant']['code']);
        $this->assertSame(0.925, $result['ranked'][2]['final_score']);
        $this->assertSame('A6', $result['ranked'][3]['applicant']['code']);
        $this->assertSame(0.8625, $result['ranked'][3]['final_score']);
        $this->assertSame('A16', $result['ranked'][4]['applicant']['code']);
        $this->assertSame(0.8375, $result['ranked'][4]['final_score']);
        $this->assertSame('A17', $result['ranked'][19]['applicant']['code']);
        $this->assertSame(0.1125, $result['ranked'][19]['final_score']);
        $this->assertSame([
            'Sangat Direkomendasikan' => 7,
            'Dipertimbangkan' => 7,
            'Belum Memenuhi' => 6,
        ], $result['summary']['counts']);
        // Excel STDEV(H5:H24) is the sample standard deviation (n - 1).
        $this->assertEqualsWithDelta(0.242061, $result['summary']['stdev_score'], 0.000001);
    }

    public function test_excel_rubric_boundaries(): void
    {
        [$c1, $c2, $c3, $c4, $c5] = SmartParameters::excelCriteria();

        $this->assertSame([1, 2, 2, 3, 4, 4, 5], array_map(fn ($v) => SmartParameters::score($c1, $v), [0, 0.1, 0.9, 1, 2, 3, 3.1]));
        $this->assertSame([5, 3, 1], array_map(fn ($v) => SmartParameters::score($c2, $v), ['S1 PGSD', 'D3 Bahasa Inggris', 'Tidak Ada']));
        $this->assertSame([1, 3, 3, 5, 5, 4, 4, 2, 2, 1], array_map(fn ($v) => SmartParameters::score($c3, $v), [18, 19, 20, 21, 26, 27, 30, 31, 35, 36]));
        $this->assertSame([1, 2, 5, 5], array_map(fn ($v) => SmartParameters::score($c4, $v), [0, 1, 4, 9]));
        $this->assertSame([1, 2, 5, 5], array_map(fn ($v) => SmartParameters::score($c5, $v), [1, 2, 5, 7]));
    }

    public function test_empty_collection_returns_safe_zero_summary(): void
    {
        $result = app(SmartCalculatorService::class)->evaluate($this->excelPeriod(), collect());

        $this->assertSame(0, $result['summary']['total_applicants']);
        $this->assertSame('-', $result['summary']['top_applicant']);
        $this->assertSame(0.0, $result['summary']['highest_score']);
        $this->assertSame([], $result['ranked']);
    }

    public function test_single_applicant_avoids_division_by_zero_and_returns_zero_utilities(): void
    {
        $applicant = $this->applicant(1, ['C1' => 1.5, 'C2' => 'S1 PGSD', 'C3' => 24, 'C4' => 2, 'C5' => 4]);
        $result = app(SmartCalculatorService::class)->evaluate($this->excelPeriod(), collect([$applicant]));

        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0], array_values($result['rows'][0]['utilities']));
        $this->assertSame(0.0, $result['rows'][0]['final_score']);
        $this->assertSame(0.0, $result['summary']['stdev_score']);
    }

    public function test_tie_ranking_and_four_decimal_rounding_threshold(): void
    {
        $values = ['C1' => 4, 'C2' => 'S1 PGSD', 'C3' => 24, 'C4' => 4, 'C5' => 5];
        $result = app(SmartCalculatorService::class)->evaluate($this->excelPeriod(), collect([$this->applicant(1, $values), $this->applicant(2, $values)]));

        $this->assertSame(1, $result['rows'][0]['rank']);
        $this->assertSame(1, $result['rows'][1]['rank']);
        $this->assertSame('Sangat Direkomendasikan', SmartParameters::classify(0.79996));
    }

    public function test_custom_rules_normalize_weights_and_invert_cost_criteria(): void
    {
        $period = new Period([
            'threshold_high' => 0.9,
            'threshold_mid' => 0.5,
            'criteria' => [
                ['code' => 'K1', 'name' => 'Nilai Tes', 'type' => 'benefit', 'weight' => 3, 'input' => 'number', 'scales' => [['min' => 0, 'score' => 1], ['min' => 50, 'score' => 3], ['min' => 80, 'score' => 5]]],
                ['code' => 'K2', 'name' => 'Jarak Rumah', 'type' => 'cost', 'weight' => 1, 'input' => 'number', 'scales' => [['min' => 0, 'score' => 1], ['min' => 10, 'score' => 5]]],
            ],
        ]);
        $near = $this->applicant(1, ['K1' => 85, 'K2' => 2]);
        $far = $this->applicant(2, ['K1' => 55, 'K2' => 20]);

        $result = app(SmartCalculatorService::class)->evaluate($period, collect([$near, $far]));

        $this->assertSame(0.75, $result['parameters']['criteria'][0]['normalized_weight']);
        $this->assertSame(['K1' => 1.0, 'K2' => 1.0], $result['rows'][0]['utilities']);
        $this->assertSame(['K1' => 0.0, 'K2' => 0.0], $result['rows'][1]['utilities']);
        $this->assertSame('Sangat Direkomendasikan', $result['rows'][0]['category']);
        $this->assertSame('Belum Memenuhi', $result['rows'][1]['category']);
    }
}
