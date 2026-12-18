import { useMemo, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import AdminLayout from '../../../Layouts/AdminLayout';
import { Applicant } from '../../../types/smart';

type Props = { applicants: Applicant[] };
type FormData = { name: string; email: string; phone: string };

/** Data Pelamar: identitas saja. Nilai kriteria per periode ada di Analisis SMART. */
export default function Index({ applicants }: Props) {
    const [query, setQuery] = useState('');
    const [editing, setEditing] = useState<Applicant | null>(null);
    const [modal, setModal] = useState(false);
    const form = useForm<FormData>({ name: '', email: '', phone: '' });
    const visible = useMemo(() => applicants.filter(a => `${a.code} ${a.name} ${a.email}`.toLowerCase().includes(query.toLowerCase())), [applicants, query]);
    const open = (applicant?: Applicant) => {
        setEditing(applicant ?? null);
        setModal(true);
        form.clearErrors();
        form.setData(applicant ? { name: applicant.name, email: applicant.email, phone: applicant.phone } : { name: '', email: '', phone: '' });
    };
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        editing ? form.put(`/admin/applicants/${editing.id}`, { onSuccess: () => setModal(false) }) : form.post('/admin/applicants', { onSuccess: () => setModal(false) });
    };
    const remove = (applicant: Applicant) => window.confirm(`Hapus ${applicant.name}? Semua lamarannya di setiap periode ikut terhapus.`) && form.delete(`/admin/applicants/${applicant.id}`);
    const fields: ['name' | 'email' | 'phone', string][] = [['name', 'Nama'], ['email', 'Email'], ['phone', 'No. WhatsApp']];

    return <AdminLayout>
        <div className="flex flex-wrap items-end justify-between gap-4">
            <div><p className="font-mono text-sm text-primary">DATABASE PELAMAR</p><h1 className="mt-2 text-3xl font-bold">Data Pelamar</h1><p className="mt-2 text-slate-600">Data diri pelamar. Nilai kriteria per periode ada di Analisis SMART, tab Data Pelamar.</p></div>
            <button onClick={() => open()} className="min-h-11 rounded-lg bg-accent px-4 font-semibold text-white">Tambah Pelamar</button>
        </div>
        <input aria-label="Cari pelamar" value={query} onChange={e => setQuery(e.target.value)} placeholder="Cari nama, kode, atau email..." className="mt-6 min-h-11 w-full rounded-lg border border-border-sky px-3"/>
        <div className="mt-5 overflow-x-auto rounded-xl bg-white shadow-sm ring-1 ring-border-sky">
            <table className="w-full text-left text-sm">
                <thead><tr className="border-b">{['Kode', 'Nama', 'Email', 'No. WA', 'Aksi'].map(x => <th className="p-3" key={x}>{x}</th>)}</tr></thead>
                <tbody>{visible.map(a => <tr className="border-b" key={a.id}>
                    <td className="p-3 font-mono">{a.code}</td><td className="p-3">{a.name}</td><td className="p-3">{a.email}</td><td className="p-3">{a.phone}</td>
                    <td className="flex gap-2 p-3"><Link href={`/admin/applicants/${a.id}`} className="text-primary">Detail</Link><button onClick={() => open(a)} className="text-amber-700">Edit</button><button onClick={() => remove(a)} className="text-red-700">Hapus</button></td>
                </tr>)}</tbody>
            </table>
        </div>
        {modal && <div className="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4">
            <form onSubmit={submit} className="grid w-full max-w-lg gap-3 rounded-xl bg-white p-6">
                <h2 className="text-xl font-bold">{editing ? 'Edit Data Pelamar' : 'Tambah Pelamar'}</h2>
                {fields.map(([key, label]) => <label key={key} className="grid gap-1 text-sm">{label}<input type={key === 'email' ? 'email' : 'text'} value={form.data[key]} onChange={e => form.setData(key, e.target.value)} className="rounded border p-2"/>{form.errors[key] && <span className="text-xs text-red-600">{form.errors[key]}</span>}</label>)}
                {!editing && <p className="text-xs text-slate-500">Nilai kriteria diisi per periode di Analisis SMART, tab Data Pelamar.</p>}
                <div className="flex gap-2"><button disabled={form.processing} className="rounded bg-accent px-4 py-2 text-white">Simpan</button><button type="button" onClick={() => setModal(false)} className="rounded border px-4 py-2">Batal</button></div>
            </form>
        </div>}
    </AdminLayout>;
}
