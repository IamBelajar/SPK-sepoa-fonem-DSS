<?php
namespace App\Http\Controllers\Admin;
use App\Models\Applicant; use App\Services\Smart\SmartCalculatorService; use Inertia\Inertia;
class SmartAnalysisController { public function __invoke(SmartCalculatorService $calculator) { $r=$calculator->evaluate(Applicant::query()->get()); return Inertia::render('Admin/SmartAnalysis',['parameters'=>$r['parameters'],'bounds'=>$r['bounds'],'rows'=>$r['rows'],'statistics'=>$r['summary']]); } }
