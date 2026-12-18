<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreApplicationRequest;
use App\Models\Applicant;
use App\Models\Application;
use App\Models\Period;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PublicApplicationController extends Controller
{
    /** Landing page: only says whether registration is open. */
    public function create(): Response
    {
        return Inertia::render('Public/Apply', ['period' => Period::active()?->only(['id', 'name'])]);
    }

    /** The form page: the open period and its criteria. */
    public function form(): Response
    {
        $period = Period::active();

        return Inertia::render('Public/Daftar', [
            'period' => $period?->only(['id', 'name']),
            'criteria' => $period?->criteria ?? [],
        ]);
    }

    /** Returning applicant: fill the name and hint the old phone (masked). Answers only while registration is open. */
    public function lookup(Request $request): JsonResponse
    {
        $applicant = Period::active()
            ? Applicant::query()->where('email', Applicant::normalizeEmail((string) $request->query('email')))->first()
            : null;

        return response()->json($applicant ? ['found' => true, 'name' => $applicant->name, 'phone_hint' => $applicant->maskedPhone()] : ['found' => false]);
    }

    public function store(StoreApplicationRequest $request): RedirectResponse
    {
        $application = Application::submit($request->identity(), $request->period(), $request->criteriaValues());

        return redirect('/')->with('submission_success', ['code' => $application->applicant->code, 'name' => $application->applicant->name]);
    }
}
