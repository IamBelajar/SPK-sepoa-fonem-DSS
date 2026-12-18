<?php

namespace App\Http\Controllers\Admin;

use App\Models\Period;
use App\Services\Smart\SmartCalculatorService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ReportController
{
    public function print(Request $request, SmartCalculatorService $calculator)
    {
        $period = Period::selected($request);
        $result = $calculator->evaluate($period, $period->applications()->with('applicant')->get());

        return Inertia::render('Admin/Reports/Print', [
            'period' => $period,
            'criteria' => $result['parameters']['criteria'],
            'ranked' => $result['ranked'],
            'summary' => $result['summary'],
        ]);
    }

    public function export(Request $request, SmartCalculatorService $calculator)
    {
        $period = Period::selected($request);
        $rows = $calculator->evaluate($period, $period->applications()->with('applicant')->get())['ranked'];
        $headers = ['Rank', 'Kode', 'Nama Pelamar', 'Email', 'No. WhatsApp', ...array_map(fn (array $c) => $c['code'].' '.$c['name'], $period->criteria), 'Nilai Akhir', 'Kategori Keputusan'];

        // Excel runs text starting with = + - @ tab or CR as a formula; a leading quote keeps it plain text.
        $safe = fn (array $cells) => array_map(fn ($cell) => is_string($cell) && preg_match('/^[=+\-@\t\r]/', $cell) ? "'".$cell : $cell, $cells);

        $stream = function () use ($rows, $headers, $period, $safe) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $safe($headers));
            foreach ($rows as $row) {
                $values = array_map(fn (array $c) => $row['applicant']['criteria_values'][$c['code']] ?? '', $period->criteria);
                fputcsv($out, $safe([$row['rank'], $row['applicant']['code'], $row['applicant']['name'], $row['applicant']['email'], $row['applicant']['phone'], ...$values, $row['final_score'], $row['category']]));
            }
            fclose($out);
        };

        return response()->streamDownload($stream, 'laporan-ranking.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
