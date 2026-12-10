<?php
namespace App\Http\Controllers\Admin;
use App\Models\Applicant;
use App\Services\Smart\SmartCalculatorService;
use Inertia\Inertia;
class SmartAnalysisController
{
    public function __invoke(SmartCalculatorService $calculator)
    {
        $result = $calculator->evaluate(Applicant::query()->get());
        return Inertia::render('Admin/SmartAnalysis', [
            'parameters' => $result['parameters'],
            'bounds' => $result['bounds'],
            'rows' => $result['rows'],
            'ranked' => $result['ranked'],
            'summary' => $result['summary'],
        ]);
    }
}
