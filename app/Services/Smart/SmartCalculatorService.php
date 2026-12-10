<?php

namespace App\Services\Smart;

use Illuminate\Support\Collection;

final class SmartCalculatorService
{
    public function evaluate(Collection $applicants): array
    {
        $rows = $applicants->values()->map(function ($applicant): array {
            $scores = [
                'C1' => SmartParameters::scoreC1((float) $applicant->teaching_experience_years),
                'C2' => SmartParameters::scoreC2((string) $applicant->education_level),
                'C3' => SmartParameters::scoreC3((int) $applicant->age),
                'C4' => SmartParameters::scoreC4((int) $applicant->certificate_count),
                'C5' => SmartParameters::scoreC5((int) $applicant->schedule_days_per_week),
            ];
            return ['applicant' => $applicant->toArray(), 'scores' => $scores];
        });

        $bounds = ['cmin' => [], 'cmax' => []];
        foreach (array_keys(SmartParameters::CRITERIA) as $criterion) {
            $values = $rows->pluck("scores.$criterion");
            $bounds['cmin'][$criterion] = $values->isEmpty() ? 0 : $values->min();
            $bounds['cmax'][$criterion] = $values->isEmpty() ? 0 : $values->max();
        }

        $rows = $rows->map(function (array $row) use ($bounds): array {
            $utilities = $weighted = [];
            foreach (SmartParameters::CRITERIA as $criterion => $parameter) {
                $range = $bounds['cmax'][$criterion] - $bounds['cmin'][$criterion];
                $utilities[$criterion] = $range === 0 ? 0.0 : ($row['scores'][$criterion] - $bounds['cmin'][$criterion]) / $range;
                $weighted[$criterion] = $utilities[$criterion] * $parameter['normalized_weight'];
            }
            $final = array_sum($weighted);
            $row['utilities'] = $utilities;
            $row['weighted_utilities'] = $weighted;
            $row['final_score'] = round($final, 4);
            $row['rounded_score'] = $row['final_score'];
            $row['category'] = SmartParameters::classify($row['final_score']);
            return $row;
        });

        $scores = $rows->pluck('final_score')->all();
        $ranked = $rows->sort(function (array $a, array $b): int {
            return $b['final_score'] <=> $a['final_score'] ?: (($a['applicant']['id'] ?? 0) <=> ($b['applicant']['id'] ?? 0));
        })->values();
        $ranked = $ranked->map(function (array $row) use ($scores): array {
            $row['rank'] = 1 + count(array_filter($scores, fn (float $score): bool => $score > $row['final_score']));
            return $row;
        });
        $rows = $rows->map(function (array $row) use ($scores): array {
            $row['rank'] = 1 + count(array_filter($scores, fn (float $score): bool => $score > $row['final_score']));
            return $row;
        });

        $counts = array_fill_keys(['Sangat Direkomendasikan', 'Dipertimbangkan', 'Belum Memenuhi'], 0);
        foreach ($rows as $row) { $counts[$row['category']]++; }
        $average = count($scores) ? array_sum($scores) / count($scores) : 0.0;
        $variance = count($scores) ? array_sum(array_map(fn (float $score): float => ($score - $average) ** 2, $scores)) / count($scores) : 0.0;

        return [
            'parameters' => ['criteria' => SmartParameters::CRITERIA, 'education_scores' => SmartParameters::EDUCATION_SCORES, 'thresholds' => [0.8, 0.6]],
            'bounds' => $bounds,
            'rows' => $rows->all(),
            'ranked' => $ranked->all(),
            'summary' => [
                'total_applicants' => count($scores),
                'top_applicant' => $ranked->first()['applicant']['name'] ?? '-',
                'highest_score' => $scores ? max($scores) : 0.0,
                'average_score' => $average,
                'min_score' => $scores ? min($scores) : 0.0,
                'stdev_score' => sqrt($variance),
                'counts' => $counts,
            ],
        ];
    }
}
