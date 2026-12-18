import { Link } from '@inertiajs/react';
import AdminLayout from '../../../Layouts/AdminLayout';
import DecisionBadge from '../../../Components/DecisionBadge';
import { Applicant, Application, Criterion, SmartRow } from '../../../types/smart';

type Props = { applicant: Applicant; applications: Application[]; selected: Application | null; analysis: SmartRow | null; criteria: Criterion[] };

export default function Show({ applicant, applications, selected, analysis, criteria }: Props) {
    return <AdminLayout>
        <Link href="/admin/applicants" className="text-sm font-semibold text-primary">← Kembali ke Data Pelamar</Link>
        <div className="mt-4 flex flex-wrap items-start justify-between gap-4">
            <div><p className="font-mono text-sm text-primary">{applicant.code}</p><h1 className="mt-1 text-3xl font-bold">{applicant.name}</h1><p className="mt-2 text-slate-600">{applicant.email} · {applicant.phone}</p></div>
            {analysis && <div className="rounded-xl bg-white p-5 text-right shadow-sm ring-1 ring-border-sky"><p className="text-sm text-slate-500">Nilai akhir / Rank · {selected?.period.name}</p><p className="text-2xl font-bold text-primary">{analysis.final_score.toFixed(4)} · #{analysis.rank}</p><DecisionBadge category={analysis.category}/></div>}
        </div>

        <h2 className="mt-8 text-xl font-bold">Riwayat lamaran</h2>
        {applications.length === 0
            ? <p className="mt-3 rounded-lg bg-muted-surface p-4 text-sm">Belum pernah melamar di periode mana pun.</p>
            : <div className="mt-3 flex flex-wrap gap-2">{applications.map(a => <Link key={a.id} href={`/admin/applicants/${applicant.id}?period=${a.period_id}`} preserveScroll className={`min-h-11 rounded-lg px-4 py-2 text-sm font-semibold ${a.id === selected?.id ? 'bg-primary text-white' : 'bg-white text-primary ring-1 ring-border-sky'}`}>{a.period.name}</Link>)}</div>}

        {analysis && <div className="mt-6 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-border-sky">
            <table className="w-full text-left text-sm">
                <thead><tr className="border-b"><th className="p-3">Kriteria</th><th className="p-3">Nilai Mentah</th><th className="p-3">Skor</th><th className="p-3">Utility</th><th className="p-3">Bobot</th><th className="p-3">Kontribusi</th></tr></thead>
                <tbody>{criteria.map(c => <tr className="border-b" key={c.code}>
                    <td className="p-3"><span className="font-mono">{c.code}</span> {c.name}</td>
                    <td className="p-3">{analysis.applicant.criteria_values[c.code]}</td>
                    <td className="p-3">{analysis.scores[c.code]}</td>
                    <td className="p-3">{analysis.utilities[c.code].toFixed(4)}</td>
                    <td className="p-3">{(c.normalized_weight ?? 0).toFixed(2)}</td>
                    <td className="p-3">{analysis.weighted_utilities[c.code].toFixed(4)}</td>
                </tr>)}</tbody>
            </table>
        </div>}
    </AdminLayout>;
}
