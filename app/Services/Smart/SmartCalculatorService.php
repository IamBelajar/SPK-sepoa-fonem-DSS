<?php

namespace App\Services\Smart;

use App\Models\Application;
use App\Models\Period;
use Illuminate\Support\Collection;

final class SmartCalculatorService
{
    /** @param Collection<int, Application> $applications this period's applications, with `applicant` loaded */
    public function evaluate(Period $period, Collection $applications): array
    {
        $totalWeight = array_sum(array_column($period->criteria, 'weight'));
        $criteria = array_map(fn (array $criterion): array => $criterion + [
            'normalized_weight' => $totalWeight > 0 ? $criterion['weight'] / $totalWeight : 0.0,
        ], $period->criteria);

        $rows = $applications->values()->map(function (Application $application) use ($criteria): array {
            $scores = [];
            foreach ($criteria as $criterion) {
                $scores[$criterion['code']] = SmartParameters::score($criterion, $application->criteria_values[$criterion['code']] ?? null);
            }

            // Pages, reports and CSV read identity and this period's values from one place.
            $applicant = $application->applicant->only(['id', 'code', 'name', 'email', 'phone', 'applications_count'])
                + ['application_id' => $application->id, 'criteria_values' => $application->criteria_values];

            return ['applicant' => $applicant, 'scores' => $scores];
        });

        $bounds = ['cmin' => [], 'cmax' => []];
        foreach ($criteria as $criterion) {
            $values = $rows->pluck('scores.'.$criterion['code']);
            $bounds['cmin'][$criterion['code']] = $values->isEmpty() ? 0 : $values->min();
            $bounds['cmax'][$criterion['code']] = $values->isEmpty() ? 0 : $values->max();
        }

        $rows = $rows->map(function (array $row) use ($criteria, $bounds, $period): array {
            $utilities = $weighted = [];
            foreach ($criteria as $criterion) {
                $code = $criterion['code'];
                $range = $bounds['cmax'][$code] - $bounds['cmin'][$code];
                $distance = $criterion['type'] === 'cost' ? $bounds['cmax'][$code] - $row['scores'][$code] : $row['scores'][$code] - $bounds['cmin'][$code];
                $utilities[$code] = $range === 0 ? 0.0 : (float) ($distance / $range);
                $weighted[$code] = $utilities[$code] * $criterion['normalized_weight'];
            }
            $row['utilities'] = $utilities;
            $row['weighted_utilities'] = $weighted;
            $row['final_score'] = round(array_sum($weighted), 4);
            $row['category'] = SmartParameters::classify($row['final_score'], $period->threshold_high, $period->threshold_mid);

            return $row;
        });

        $scores = $rows->pluck('final_score')->all();
        $rows = $rows->map(function (array $row) use ($scores): array {
            $row['rank'] = 1 + count(array_filter($scores, fn (float $score): bool => $score > $row['final_score']));

            return $row;
        });
        $ranked = $rows->sort(fn (array $a, array $b): int => $a['rank'] <=> $b['rank'] ?: (($a['applicant']['id'] ?? 0) <=> ($b['applicant']['id'] ?? 0)))->values();

        $counts = array_fill_keys(['Sangat Direkomendasikan', 'Dipertimbangkan', 'Belum Memenuhi'], 0);
        foreach ($rows as $row) {
            $counts[$row['category']]++;
        }
        $average = count($scores) ? array_sum($scores) / count($scores) : 0.0;
        // Sample variance (n - 1), same as Excel STDEV in the workbook.
        $variance = count($scores) > 1 ? array_sum(array_map(fn (float $score): float => ($score - $average) ** 2, $scores)) / (count($scores) - 1) : 0.0;

        return [
            'parameters' => ['criteria' => $criteria, 'thresholds' => [$period->threshold_high, $period->threshold_mid]],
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
