import { useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import CriterionInput from './CriterionInput';
import { ApplicantRow, Criterion, CriteriaInput, Period, SmartRow } from '../types/smart';

type FormData = { criteria_values: CriteriaInput };

/** Analisis SMART > Data Pelamar: nilai kriteria tiap lamaran di periode ini. Lamaran baru hanya masuk lewat form publik. */
export default function ApplicationsTab({ period, criteria, rows }: { period: Period; criteria: Criterion[]; rows: SmartRow[] }) {
    const [editing, setEditing] = useState<ApplicantRow | null>(null);
    const form = useForm<FormData>({ criteria_values: {} });
    const errors = form.errors as Record<string, string>;
    const open = (row: ApplicantRow) => {
        setEditing(row);
        form.clearErrors();
        form.setData({ criteria_values: { ...row.criteria_values } });
    };
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        if (editing) form.put(`/admin/applications/${editing.application_id}`, { onSuccess: () => setEditing(null) });
    };
    const remove = (row: ApplicantRow) => window.confirm(`Hapus lamaran ${row.name} di ${period.name}? Data diri pelamar tetap tersimpan.`) && form.delete(`/admin/applications/${row.application_id}`);

    return <>
        <p className="mb-4 text-sm text-slate-600">Nilai kriteria pelamar untuk {period.name}. Lamaran baru masuk lewat form publik. Data diri diubah di menu Data Pelamar.</p>
        <div className="overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-border-sky"><table className="w-full text-left text-sm">
            <thead><tr className="border-b"><th className="p-3">Kode</th><th className="p-3">Nama</th>{criteria.map(c => <th className="p-3" key={c.code}>{c.code} {c.name}</th>)}<th className="p-3">Aksi</th></tr></thead>
            <tbody>{rows.map(({ applicant: a }) => <tr className="border-b" key={a.application_id}>
                <td className="p-3 font-mono">{a.code}</td>
                <td className="p-3">{a.name}{(a.applications_count ?? 1) > 1 && <Link href={`/admin/applicants/${a.id}`} title="Lihat riwayat lamaran" className="ml-2 rounded-full bg-[#A5CC4C] px-2 py-0.5 text-xs font-semibold text-[#232323]">Pelamar lama · {a.applications_count} periode</Link>}</td>
                {criteria.map(c => <td className="p-3" key={c.code}>{a.criteria_values[c.code]}</td>)}
                <td className="flex gap-2 p-3"><Link href={`/admin/applicants/${a.id}?period=${period.id}`} className="text-primary">Detail</Link><button onClick={() => open(a)} className="text-amber-700">Edit</button><button onClick={() => remove(a)} className="text-red-700">Hapus</button></td>
            </tr>)}</tbody>
        </table></div>
        {editing && <div className="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4">
            <form onSubmit={submit} className="grid max-h-[90vh] w-full max-w-2xl gap-3 overflow-auto rounded-xl bg-white p-6">
                <h2 className="text-xl font-bold">Edit Lamaran {editing.code} · {editing.name}</h2>
                {criteria.map(c => <CriterionInput key={c.code} criterion={c} value={form.data.criteria_values[c.code] ?? ''} error={errors[`criteria_values.${c.code}`]} onChange={value => form.setData('criteria_values', { ...form.data.criteria_values, [c.code]: value })}/>)}
                <div className="flex gap-2"><button disabled={form.processing} className="rounded bg-accent px-4 py-2 text-white">Simpan</button><button type="button" onClick={() => setEditing(null)} className="rounded border px-4 py-2">Batal</button></div>
            </form>
        </div>}
    </>;
}
