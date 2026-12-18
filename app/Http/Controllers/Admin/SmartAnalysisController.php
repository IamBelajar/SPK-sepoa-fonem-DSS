<?php

namespace App\Http\Controllers\Admin;

use App\Models\Period;
use App\Services\Smart\SmartCalculatorService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class SmartAnalysisController
{
    public function __invoke(Request $request, SmartCalculatorService $calculator)
    {
        $period = Period::selected($request);
        $result = $calculator->evaluate($period, $period->applications()->with(['applicant' => fn ($query) => $query->withCount('applications')])->get());

        return Inertia::render('Admin/SmartAnalysis', [
            'period' => $period,
            'locked' => $period->isLocked(),
            'parameters' => $result['parameters'],
            'bounds' => $result['bounds'],
            'rows' => $result['rows'],
            'ranked' => $result['ranked'],
            'summary' => $result['summary'],
        ]);
    }
}
