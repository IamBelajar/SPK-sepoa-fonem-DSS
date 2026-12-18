import { FormEvent } from 'react';
import { useForm } from '@inertiajs/react';
import { Criterion, Period, Scale } from '../types/smart';

type RulesForm = { threshold_high: number | string; threshold_mid: number | string; criteria: Criterion[] };

const input = 'w-full rounded border border-border-sky px-2 py-1.5';
const blankScale = (kind: Criterion['input']): Scale => (kind === 'option' ? { label: '', score: 1 } : { min: 0, score: 1 });

/** Form HRD untuk mengubah kriteria, bobot, rubrik skor, dan ambang keputusan satu periode. */
export default function RulesEditor({ period }: { period: Period }) {
    const form = useForm<RulesForm>({ threshold_high: period.threshold_high, threshold_mid: period.threshold_mid, criteria: period.criteria });
    const errors = form.errors as Record<string, string>;
    const criteria = form.data.criteria;
    const totalWeight = criteria.reduce((sum, c) => sum + (Number(c.weight) || 0), 0);

    const setCriteria = (next: Criterion[]) => form.setData('criteria', next);
    const update = (index: number, patch: Partial<Criterion>) => setCriteria(criteria.map((c, i) => (i === index ? { ...c, ...patch } : c)));
    const updateScale = (index: number, scaleIndex: number, patch: Partial<Scale>) =>
        update(index, { scales: criteria[index].scales.map((s, i) => (i === scaleIndex ? { ...s, ...patch } : s)) });
    const changeInput = (index: number, kind: Criterion['input']) =>
        update(index, { input: kind, integer: kind === 'number', min: kind === 'number' ? 0 : null, max: kind === 'number' ? 10 : null, scales: [blankScale(kind)] });
    const addCriterion = () => {
        const next = Math.max(0, ...criteria.map(c => Number(c.code.replace(/\D/g, '')) || 0)) + 1;
        setCriteria([...criteria, { code: `C${next}`, name: '', unit: '', type: 'benefit', weight: 10, input: 'number', integer: true, min: 0, max: 10, scales: [blankScale('number')] }]);
    };
    const submit = (event: FormEvent) => {
        event.preventDefault();
        if (window.confirm('Simpan aturan perhitungan untuk periode ini?')) form.put(`/admin/periods/${period.id}/rules`, { preserveScroll: true });
    };
    const error = (key: string) => errors[key] && <span className="text-xs text-red-600">{errors[key]}</span>;

    return (
        <form onSubmit={submit} className="grid gap-5">
            {errors.criteria && <p className="rounded-lg bg-red-50 p-3 text-sm text-red-700">{errors.criteria}</p>}
            {criteria.map((c, index) => (
                <fieldset key={index} className="grid gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-border-sky">
                    <div className="flex items-center justify-between">
                        <legend className="font-mono font-bold text-primary">{c.code}</legend>
                        <button type="button" disabled={criteria.length === 1} onClick={() => window.confirm(`Hapus kriteria ${c.code}?`) && setCriteria(criteria.filter((_, i) => i !== index))} className="text-sm font-semibold text-red-700 disabled:opacity-40">Hapus kriteria</button>
                    </div>
                    <div className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                        <label className="grid gap-1 text-sm">Nama kriteria<input className={input} value={c.name} onChange={e => update(index, { name: e.target.value })}/>{error(`criteria.${index}.name`)}</label>
                        <label className="grid gap-1 text-sm">Satuan<input className={input} value={c.unit} onChange={e => update(index, { unit: e.target.value })}/></label>
                        <label className="grid gap-1 text-sm">Bobot<input className={input} type="number" min={0} step="any" value={c.weight} onChange={e => update(index, { weight: e.target.value as never })}/>
                            <span className="text-xs text-slate-500">Normalisasi: {totalWeight > 0 ? ((Number(c.weight) || 0) / totalWeight).toFixed(4) : '0.0000'}</span>{error(`criteria.${index}.weight`)}</label>
                        <label className="grid gap-1 text-sm">Tipe<select className={input} value={c.type} onChange={e => update(index, { type: e.target.value as Criterion['type'] })}><option value="benefit">Benefit (makin tinggi makin baik)</option><option value="cost">Cost (makin rendah makin baik)</option></select></label>
                        <label className="grid gap-1 text-sm">Jenis isian pelamar<select className={input} value={c.input} onChange={e => changeInput(index, e.target.value as Criterion['input'])}><option value="number">Angka</option><option value="option">Pilihan (dropdown)</option></select></label>
                        {c.input === 'number' && <>
                            <label className="grid gap-1 text-sm">Nilai minimum<input className={input} type="number" step="any" value={c.min ?? ''} onChange={e => update(index, { min: e.target.value as never })}/>{error(`criteria.${index}.min`)}</label>
                            <label className="grid gap-1 text-sm">Nilai maksimum<input className={input} type="number" step="any" value={c.max ?? ''} onChange={e => update(index, { max: e.target.value as never })}/>{error(`criteria.${index}.max`)}</label>
                            <label className="flex items-center gap-2 self-end text-sm"><input type="checkbox" checked={c.integer} onChange={e => update(index, { integer: e.target.checked })}/>Hanya bilangan bulat</label>
                        </>}
                    </div>
                    <div>
                        <p className="text-sm font-semibold">Rubrik skor (1–5)</p>
                        <p className="text-xs text-slate-500">{c.input === 'number' ? 'Nilai pelamar ≥ batas bawah mendapat skor baris itu (batas bawah terbesar yang cocok dipakai).' : 'Setiap pilihan yang tampil di form pelamar beserta skornya.'}</p>
                        {error(`criteria.${index}.scales`)}
                        <div className="mt-2 grid gap-2">
                            {c.scales.map((s, scaleIndex) => (
                                <div key={scaleIndex} className="flex flex-wrap items-start gap-2">
                                    {c.input === 'number'
                                        ? <label className="grid gap-1 text-sm">Batas bawah (≥)<input className={input} type="number" step="any" value={s.min ?? ''} onChange={e => updateScale(index, scaleIndex, { min: e.target.value as never })}/>{error(`criteria.${index}.scales.${scaleIndex}.min`)}</label>
                                        : <label className="grid flex-1 gap-1 text-sm">Pilihan<input className={input} value={s.label ?? ''} onChange={e => updateScale(index, scaleIndex, { label: e.target.value })}/>{error(`criteria.${index}.scales.${scaleIndex}.label`)}</label>}
                                    <label className="grid gap-1 text-sm">Skor<select className={input} value={s.score} onChange={e => updateScale(index, scaleIndex, { score: Number(e.target.value) })}>{[1, 2, 3, 4, 5].map(n => <option key={n} value={n}>{n}</option>)}</select></label>
                                    <button type="button" disabled={c.scales.length === 1} onClick={() => update(index, { scales: c.scales.filter((_, i) => i !== scaleIndex) })} className="mt-6 text-sm text-red-700 disabled:opacity-40">Hapus</button>
                                </div>
                            ))}
                        </div>
                        <button type="button" onClick={() => update(index, { scales: [...c.scales, blankScale(c.input)] })} className="mt-2 text-sm font-semibold text-primary">+ Tambah baris rubrik</button>
                    </div>
                </fieldset>
            ))}
            <button type="button" onClick={addCriterion} className="min-h-11 rounded-lg border border-dashed border-primary font-semibold text-primary">+ Tambah kriteria</button>
            <div className="grid gap-3 rounded-xl bg-white p-4 shadow-sm ring-1 ring-border-sky sm:grid-cols-3">
                <p className="text-sm sm:col-span-3">Total bobot: <b>{totalWeight}</b> (dinormalisasi otomatis menjadi 1.00)</p>
                <label className="grid gap-1 text-sm">Ambang "Sangat Direkomendasikan" (≥)<input className={input} type="number" step="0.01" min={0} max={1} value={form.data.threshold_high} onChange={e => form.setData('threshold_high', e.target.value)}/>{error('threshold_high')}</label>
                <label className="grid gap-1 text-sm">Ambang "Dipertimbangkan" (≥)<input className={input} type="number" step="0.01" min={0} max={1} value={form.data.threshold_mid} onChange={e => form.setData('threshold_mid', e.target.value)}/>{error('threshold_mid')}</label>
            </div>
            <button disabled={form.processing} className="min-h-11 rounded-lg bg-accent px-5 font-semibold text-white disabled:opacity-50">{form.processing ? 'Menyimpan...' : 'Simpan aturan'}</button>
        </form>
    );
}
