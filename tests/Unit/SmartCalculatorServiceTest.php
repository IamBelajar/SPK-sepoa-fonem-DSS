<?php

namespace Tests\Unit;

use App\Models\Applicant;
use App\Services\Smart\SmartCalculatorService;
use App\Services\Smart\SmartParameters;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SmartCalculatorServiceTest extends TestCase
{
    use RefreshDatabase;

    public function test_golden_dataset_20_applicants_matches_excel_exactly(): void
    {
        $this->seed(DatabaseSeeder::class);
        $result = app(SmartCalculatorService::class)->evaluate(Applicant::query()->get());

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
    }

    public function test_empty_collection_returns_safe_zero_summary(): void
    {
        $result = app(SmartCalculatorService::class)->evaluate(collect());

        $this->assertSame(0, $result['summary']['total_applicants']);
        $this->assertSame('-', $result['summary']['top_applicant']);
        $this->assertSame(0.0, $result['summary']['highest_score']);
        $this->assertSame([], $result['ranked']);
    }

    public function test_single_applicant_avoids_division_by_zero_and_returns_zero_utilities(): void
    {
        $applicant = new Applicant([
            'id' => 1,
            'code' => 'A1',
            'name' => 'Single',
            'teaching_experience_years' => 1.5,
            'education_level' => 'S1 PGSD',
            'age' => 24,
            'certificate_count' => 2,
            'schedule_days_per_week' => 4,
        ]);
        $result = app(SmartCalculatorService::class)->evaluate(collect([$applicant]));

        $this->assertSame([0.0, 0.0, 0.0, 0.0, 0.0], array_values($result['rows'][0]['utilities']));
        $this->assertSame(0.0, $result['rows'][0]['final_score']);
    }

    public function test_tie_ranking_and_four_decimal_rounding_threshold(): void
    {
        $make = fn (int $id) => new Applicant([
            'id' => $id,
            'code' => 'A'.$id,
            'name' => 'Tie '.$id,
            'teaching_experience_years' => 4,
            'education_level' => 'S1 PGSD',
            'age' => 24,
            'certificate_count' => 4,
            'schedule_days_per_week' => 5,
        ]);
        $result = app(SmartCalculatorService::class)->evaluate(collect([$make(1), $make(2)]));

        $this->assertSame(1, $result['rows'][0]['rank']);
        $this->assertSame(1, $result['rows'][1]['rank']);
        $this->assertSame('Sangat Direkomendasikan', SmartParameters::classify(0.79996));
    }
}
