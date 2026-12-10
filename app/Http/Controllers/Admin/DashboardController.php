<?php
namespace App\Http\Controllers\Admin;
use App\Models\Applicant;
use App\Services\Smart\SmartCalculatorService;
use Inertia\Inertia;
class DashboardController { public function __invoke(SmartCalculatorService $calculator) { $result=$calculator->evaluate(Applicant::query()->get()); return Inertia::render('Admin/Dashboard',['summary'=>$result['summary'],'ranked'=>$result['ranked'],'topFive'=>array_slice($result['ranked'],0,5)]); } }
