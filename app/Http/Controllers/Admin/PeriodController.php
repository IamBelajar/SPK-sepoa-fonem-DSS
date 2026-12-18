<?php

namespace App\Http\Controllers\Admin;

use App\Models\Period;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PeriodController
{
    /** Periode baru menyalin aturan periode sumber, jadi HRD tidak mulai dari nol. */
    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120', 'unique:periods,name'],
            'source_period_id' => ['required', 'exists:periods,id'],
        ], [], ['name' => 'nama periode', 'source_period_id' => 'periode sumber']);
        $source = Period::query()->findOrFail($data['source_period_id']);
        $period = Period::create([
            'name' => $data['name'],
            'is_active' => false,
            'criteria' => $source->criteria,
            'threshold_high' => $source->threshold_high,
            'threshold_mid' => $source->threshold_mid,
        ]);

        return redirect('/admin/smart-analysis?period='.$period->id);
    }

    public function updateRules(Request $request, Period $period): RedirectResponse
    {
        if ($period->isLocked()) {
            throw ValidationException::withMessages(['criteria' => 'Aturan terkunci karena periode ini sudah memiliki pelamar. Buat periode baru untuk memakai aturan lain.']);
        }

        $data = $request->validate([
            'threshold_high' => ['required', 'numeric', 'gt:threshold_mid', 'max:1'],
            'threshold_mid' => ['required', 'numeric', 'gt:0'],
            'criteria' => ['required', 'array', 'min:1', 'max:20'],
            'criteria.*.code' => ['required', 'string', 'max:10', 'distinct'],
            'criteria.*.name' => ['required', 'string', 'max:100'],
            'criteria.*.unit' => ['nullable', 'string', 'max:50'],
            'criteria.*.type' => ['required', 'in:benefit,cost'],
            'criteria.*.weight' => ['required', 'numeric', 'gt:0', 'max:1000'],
            'criteria.*.input' => ['required', 'in:number,option'],
            'criteria.*.integer' => ['boolean'],
            'criteria.*.min' => ['nullable', 'required_if:criteria.*.input,number', 'numeric'],
            'criteria.*.max' => ['nullable', 'required_if:criteria.*.input,number', 'numeric', 'gte:criteria.*.min'],
            'criteria.*.scales' => ['required', 'array', 'min:1', 'max:50'],
            'criteria.*.scales.*.score' => ['required', 'integer', 'between:1,5'],
            'criteria.*.scales.*.label' => ['nullable', 'required_if:criteria.*.input,option', 'string', 'max:100'],
            'criteria.*.scales.*.min' => ['nullable', 'required_if:criteria.*.input,number', 'numeric'],
        ], [], [
            'threshold_high' => 'ambang Sangat Direkomendasikan',
            'threshold_mid' => 'ambang Dipertimbangkan',
            'criteria' => 'daftar kriteria',
            'criteria.*.code' => 'kode kriteria',
            'criteria.*.name' => 'nama kriteria',
            'criteria.*.unit' => 'satuan',
            'criteria.*.type' => 'tipe kriteria',
            'criteria.*.weight' => 'bobot',
            'criteria.*.input' => 'jenis input',
            'criteria.*.integer' => 'bilangan bulat',
            'criteria.*.min' => 'nilai minimum',
            'criteria.*.max' => 'nilai maksimum',
            'criteria.*.scales' => 'rubrik skor',
            'criteria.*.scales.*.label' => 'pilihan',
            'criteria.*.scales.*.min' => 'batas bawah',
            'criteria.*.scales.*.score' => 'skor',
        ]);

        foreach ($data['criteria'] as $index => $c) {
            // Without this, a value below the lowest bound silently takes the first row's score.
            if ($c['input'] === 'number' && min(array_column($c['scales'], 'min')) > $c['min']) {
                throw ValidationException::withMessages(["criteria.$index.scales" => "Rubrik {$c['code']} harus punya batas bawah ≤ nilai minimum ({$c['min']}), supaya semua nilai pelamar mendapat skor."]);
            }
            // Per criterion only: Laravel's "distinct" would compare labels across all criteria.
            $labels = array_map('trim', array_column($c['scales'], 'label'));
            if ($c['input'] === 'option' && count(array_unique($labels)) < count($labels)) {
                throw ValidationException::withMessages(["criteria.$index.scales" => "Pilihan pada {$c['code']} tidak boleh dobel."]);
            }
        }

        $criteria = array_map(function (array $c): array {
            $number = $c['input'] === 'number';
            $scales = array_map(fn (array $s) => $number
                ? ['min' => (float) $s['min'], 'score' => (int) $s['score']]
                : ['label' => trim($s['label']), 'score' => (int) $s['score']], $c['scales']);
            if ($number) {
                usort($scales, fn (array $a, array $b) => $a['min'] <=> $b['min']);
            }

            return [
                'code' => $c['code'], 'name' => $c['name'], 'unit' => $c['unit'] ?? '', 'type' => $c['type'],
                'weight' => (float) $c['weight'], 'input' => $c['input'],
                'integer' => $number && ! empty($c['integer']),
                'min' => $number ? (float) $c['min'] : null,
                'max' => $number ? (float) $c['max'] : null,
                'scales' => $scales,
            ];
        }, $data['criteria']);

        $period->update(['criteria' => $criteria, 'threshold_high' => $data['threshold_high'], 'threshold_mid' => $data['threshold_mid']]);

        return redirect('/admin/smart-analysis?period='.$period->id);
    }

    /** Hanya satu periode menerima pendaftar lewat form publik. */
    public function activate(Period $period): RedirectResponse
    {
        DB::transaction(function () use ($period) {
            Period::query()->where('is_active', true)->update(['is_active' => false]);
            $period->update(['is_active' => true]);
        });

        return redirect('/admin/smart-analysis?period='.$period->id);
    }
}
