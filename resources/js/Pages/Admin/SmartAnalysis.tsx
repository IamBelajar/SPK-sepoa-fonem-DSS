import { useState } from 'react';
import { router, usePage } from '@inertiajs/react';
import AdminLayout from '../../Layouts/AdminLayout';
import ApplicationsTab from '../../Components/ApplicationsTab';
import DecisionBadge from '../../Components/DecisionBadge';
import PeriodPicker from '../../Components/PeriodPicker';
import RulesEditor from '../../Components/RulesEditor';
import { Criterion, Period, SmartEvaluationResult, SmartRow } from '../../types/smart';

type Props = SmartEvaluationResult & { period: Period; locked: boolean };
const number = (value: number) => value.toFixed(4);

function Table({ children }: { children: React.ReactNode }) { return <div className="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-border-sky"><table className="w-full text-left text-sm">{children}</table></div>; }
function Header({ title, children }: { title: string; children: React.ReactNode }) { return <><h2 className="mb-4 text-xl font-bold">{title}</h2>{children}</>; }
function Matrix({ rows, criteria, field }: { rows: SmartRow[]; criteria: Criterion[]; field: 'scores' | 'utilities' }) {
    return <Table><thead><tr className="border-b">{['Kode', 'Nama', ...criteria.map(c => c.code)].map(item => <th className="p-3" key={item}>{item}</th>)}</tr></thead><tbody>{rows.map(row => <tr className="border-b" key={row.applicant.application_id}><td className="p-3 font-mono">{row.applicant.code}</td><td className="p-3">{row.applicant.name}</td>{criteria.map(c => <td className="p-3" key={c.code}>{field === 'utilities' ? number(row.utilities[c.code]) : row.scores[c.code]}</td>)}</tr>)}</tbody></Table>;
}
function scaleText(c: Criterion) {
    return c.scales.map(s => (c.input === 'number' ? `≥ ${s.min} → ${s.score}` : `${s.label} → ${s.score}`)).join(' · ');
}

function RulesView({ criteria, thresholds }: { criteria: Criterion[]; thresholds: number[] }) {
    return <>
        <Table><thead><tr className="border-b"><th className="p-3">Kode</th><th className="p-3">Kriteria</th><th className="p-3">Tipe</th><th className="p-3">Bobot</th><th className="p-3">Normalisasi</th><th className="p-3">Rubrik skor</th></tr></thead>
            <tbody>{criteria.map(c => <tr className="border-b align-top" key={c.code}><td className="p-3 font-mono">{c.code}</td><td className="p-3">{c.name}{c.unit ? ` (${c.unit})` : ''}</td><td className="p-3">{c.type === 'cost' ? 'Cost' : 'Benefit'}</td><td className="p-3">{c.weight}</td><td className="p-3">{(c.normalized_weight ?? 0).toFixed(4)}</td><td className="p-3 text-xs">{scaleText(c)}</td></tr>)}</tbody>
        </Table>
        <p className="mt-5 rounded-lg bg-muted-surface p-4 text-sm">Ambang: ≥ {thresholds[0]} Sangat Direkomendasikan · {thresholds[1]}–&lt;{thresholds[0]} Dipertimbangkan · &lt;{thresholds[1]} Belum Memenuhi</p>
    </>;
}

export default function SmartAnalysis({ period, locked, parameters, bounds, rows, ranked, summary }: Props) {
    const [active, setActive] = useState(0);
    const { errors } = usePage<{ errors: Record<string, string> }>().props;
    const criteria = parameters.criteria;
    const tabs = ['Parameter & Bobot', 'Data Pelamar', 'Matriks Skor & Cmin/Cmax', 'Nilai Utility', 'Nilai Akhir & Klasifikasi'];
    const newPeriod = () => {
        const name = window.prompt('Nama periode baru (aturan periode ini akan disalin):', '');
        if (name) router.post('/admin/periods', { name, source_period_id: period.id });
    };
    const activate = () => window.confirm(`Jadikan "${period.name}" periode aktif? Form pendaftaran publik akan memakai aturan periode ini.`) && router.post(`/admin/periods/${period.id}/activate`);

    return <AdminLayout>
        <div className="flex flex-wrap items-end justify-between gap-4">
            <div><h1 className="text-3xl font-bold">Analisis SMART</h1><p className="mt-2 text-slate-600">{period.name} · {period.is_active ? 'Periode aktif (menerima pendaftar)' : 'Tidak aktif'}</p></div>
            <div className="flex flex-wrap items-center gap-3">
                <PeriodPicker current={period}/>
                {!period.is_active && <button onClick={activate} className="min-h-11 rounded-lg border border-primary px-4 font-semibold text-primary">Jadikan aktif</button>}
                <button onClick={newPeriod} className="min-h-11 rounded-lg bg-primary px-4 font-semibold text-white">Periode baru</button>
            </div>
        </div>
        {errors.name && <p className="mt-4 rounded-lg bg-red-50 p-3 text-sm text-red-700">{errors.name}</p>}
        <div className="mt-6 flex flex-wrap gap-2">{tabs.map((tab, index) => <button key={tab} onClick={() => setActive(index)} className={`min-h-11 cursor-pointer rounded-lg px-4 py-2 text-sm font-semibold ${active === index ? 'bg-primary text-white' : 'bg-white text-primary ring-1 ring-border-sky'}`}>{index + 1}. {tab}</button>)}</div>
        <div className="mt-6">
            {active === 0 && <Header title="Parameter & Bobot">
                {locked
                    ? <><p className="mb-4 rounded-lg bg-amber-50 p-4 text-sm text-amber-800">Aturan periode ini terkunci karena sudah ada {summary.total_applicants} pelamar, supaya semua pelamar dinilai dengan aturan yang sama. Untuk memakai aturan lain, klik <b>Periode baru</b>.</p><RulesView criteria={criteria} thresholds={parameters.thresholds}/></>
                    : <RulesEditor key={period.id} period={period}/>}
            </Header>}
            {active === 1 && <Header title="Data Pelamar"><ApplicationsTab period={period} criteria={criteria} rows={rows}/></Header>}
            {active === 2 && <Header title="Matriks Skor & Cmin/Cmax"><Matrix rows={rows} criteria={criteria} field="scores"/><div className="mt-4 rounded-xl bg-white p-4 ring-1 ring-border-sky">Cmin: {criteria.map(c => `${c.code}=${bounds.cmin[c.code]}`).join(' · ')}<br/>Cmax: {criteria.map(c => `${c.code}=${bounds.cmax[c.code]}`).join(' · ')}</div></Header>}
            {active === 3 && <Header title="Nilai Utility"><Matrix rows={rows} criteria={criteria} field="utilities"/><p className="mt-4 rounded-xl bg-white p-4 ring-1 ring-border-sky">Rata-rata utility: {criteria.map(c => `${c.code}=${number(rows.length ? rows.reduce((total, row) => total + row.utilities[c.code], 0) / rows.length : 0)}`).join(' · ')}</p></Header>}
            {active === 4 && <Header title="Nilai Akhir & Klasifikasi"><Table><thead><tr className="border-b"><th className="p-3">Rank</th><th className="p-3">Kode</th><th className="p-3">Nama</th>{criteria.map(c => <th className="p-3" key={c.code}>{c.code} kontribusi</th>)}<th className="p-3">Nilai Akhir</th><th className="p-3">Kategori</th></tr></thead><tbody>{ranked.map(row => <tr className="border-b" key={row.applicant.application_id}><td className="p-3">{row.rank}</td><td className="p-3">{row.applicant.code}</td><td className="p-3">{row.applicant.name}</td>{criteria.map(c => <td className="p-3" key={c.code}>{number(row.weighted_utilities[c.code])}</td>)}<td className="p-3 font-semibold">{number(row.final_score)}</td><td className="p-3"><DecisionBadge category={row.category}/></td></tr>)}</tbody></Table><p className="mt-4 rounded-xl bg-white p-4 ring-1 ring-border-sky">Mean {number(summary.average_score)} · Max {number(summary.highest_score)} · Min {number(summary.min_score)} · Stdev {number(summary.stdev_score)}</p></Header>}
        </div>
    </AdminLayout>;
}
