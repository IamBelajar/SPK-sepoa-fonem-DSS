<?php

namespace App\Http\Controllers\Admin;

use App\Models\Applicant;
use App\Services\Smart\SmartCalculatorService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;

/** Data Pelamar: identity only. Criteria per period are managed in Analisis SMART. */
class ApplicantController
{
    public function index()
    {
        return Inertia::render('Admin/Applicants/Index', [
            'applicants' => Applicant::query()->latest('id')->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Applicant::createWithNextCode($this->validated($request));

        return redirect('/admin/applicants');
    }

    public function update(Request $request, Applicant $applicant): RedirectResponse
    {
        $applicant->update($this->validated($request, $applicant));

        return redirect('/admin/applicants');
    }

    public function show(Request $request, Applicant $applicant, SmartCalculatorService $calculator)
    {
        $applications = $applicant->applications()->with('period:id,name')->latest('period_id')->get();
        $selected = $applications->firstWhere('period_id', $request->integer('period')) ?? $applications->first();
        // The list only loads id and name; the calculation needs the period's full rules.
        $period = $selected?->period()->first();
        $result = $period ? $calculator->evaluate($period, $period->applications()->with('applicant')->get()) : null;

        return Inertia::render('Admin/Applicants/Show', [
            'applicant' => $applicant,
            'applications' => $applications,
            'selected' => $selected,
            'analysis' => $result ? collect($result['rows'])->firstWhere('applicant.application_id', $selected->id) : null,
            'criteria' => $result['parameters']['criteria'] ?? [],
        ]);
    }

    public function destroy(Applicant $applicant): RedirectResponse
    {
        $applicant->delete();

        return redirect('/admin/applicants');
    }

    private function validated(Request $request, ?Applicant $applicant = null): array
    {
        $request->merge(['email' => Applicant::normalizeEmail((string) $request->input('email'))]);

        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'email' => ['required', 'email', 'max:120', Rule::unique('applicants', 'email')->ignore($applicant)],
            'phone' => ['required', 'string', 'max:30'],
        ], [], ['name' => 'nama', 'phone' => 'no. WhatsApp']);
    }
}
