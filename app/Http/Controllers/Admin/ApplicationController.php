<?php

namespace App\Http\Controllers\Admin;

use App\Http\Requests\StoreApplicationRequest;
use App\Models\Application;
use Illuminate\Http\RedirectResponse;

/** Applications (criteria per period), managed from Analisis SMART > Data Pelamar. */
class ApplicationController
{
    public function update(StoreApplicationRequest $request, Application $application): RedirectResponse
    {
        $application->update(['criteria_values' => $request->criteriaValues()]);

        return $this->back($application);
    }

    public function destroy(Application $application): RedirectResponse
    {
        $application->delete();

        return $this->back($application);
    }

    private function back(Application $application): RedirectResponse
    {
        return redirect('/admin/smart-analysis?period='.$application->period_id);
    }
}
