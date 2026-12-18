<?php

namespace App\Http\Controllers\Admin;

use App\Models\Period;
use App\Services\Smart\SmartCalculatorService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class DashboardController
{
    public function __invoke(Request $request, SmartCalculatorService $calculator)
    {
        $period = Period::selected($request);
        $result = $calculator->evaluate($period, $period->applications()->with('applicant')->get());

        return Inertia::render('Admin/Dashboard', [
            'period' => $period,
            'criteria' => $result['parameters']['criteria'],
            'summary' => $result['summary'],
            'ranked' => $result['ranked'],
            'topFive' => array_slice($result['ranked'], 0, 5),
        ]);
    }
}
