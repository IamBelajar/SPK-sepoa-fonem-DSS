<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicantRequest;
use App\Models\Applicant;
use App\Services\Smart\SmartParameters;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class PublicApplicationController extends Controller
{
    public function create(): Response { return Inertia::render('Public/Apply', ['educationOptions' => array_keys(SmartParameters::EDUCATION_SCORES)]); }
    public function store(StoreApplicantRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['code'] = Applicant::generateNextCode();
        Applicant::create($data);
        return redirect('/')->with('submission_success', ['code' => $data['code'], 'name' => $data['name']]);
    }
}
