import { FormEvent, useState } from 'react';
import { Head, useForm, usePage } from '@inertiajs/react';
import SubmissionSuccessModal from '../../Components/SubmissionSuccessModal';

type Props = { educationOptions: string[] };
type Flash = { submission_success?: { code: string; name: string } };

export default function Apply({ educationOptions }: Props) {
    const { flash } = usePage<{ flash: Flash }>().props;
    const [success, setSuccess] = useState(flash?.submission_success);
    const { data, setData, post, processing, errors } = useForm({ name: '', email: '', phone: '', teaching_experience_years: '', education_level: educationOptions[0] ?? '', age: '', certificate_count: '', schedule_days_per_week: '' });
    const submit = (event: FormEvent) => { event.preventDefault(); post('/applicants', { onSuccess: (page) => setSuccess((page.props.flash as Flash).submission_success) }); };
    const field = (key: keyof typeof data, label: string, type = 'text') => <label className="grid gap-1 text-sm font-medium text-ink">{label}<input type={type} value={data[key]} onChange={(e) => setData(key, e.target.value)} className="rounded-lg border border-border-sky px-3 py-3 text-base focus:outline-2 focus:outline-primary" />{errors[key] && <span className="text-sm text-red-600">{errors[key]}</span>}</label>;
    return <><Head title="Pendaftaran Pengajar" /><main className="min-h-screen bg-bg-canvas px-4 py-10"><section className="mx-auto max-w-3xl"><p className="font-mono text-sm font-semibold text-primary">SEMPOA FONEM</p><h1 className="mt-3 text-4xl font-bold text-ink">Pendaftaran Tenaga Pengajar</h1><p className="mt-3 text-slate-600">Isi data dengan benar. Tim penyeleksi akan meninjau lamaran Anda.</p><form onSubmit={submit} className="mt-8 grid gap-5 rounded-2xl bg-white p-6 shadow-md md:grid-cols-2">{field('name', 'Nama lengkap')}{field('email', 'Email', 'email')}{field('phone', 'No. WhatsApp')}{field('teaching_experience_years', 'Pengalaman mengajar (tahun)', 'number')}<label className="grid gap-1 text-sm font-medium text-ink">Jenjang & jurusan<select value={data.education_level} onChange={(e) => setData('education_level', e.target.value)} className="rounded-lg border border-border-sky px-3 py-3 text-base">{educationOptions.map((option) => <option key={option}>{option}</option>)}</select>{errors.education_level && <span className="text-sm text-red-600">{errors.education_level}</span>}</label>{field('age', 'Usia', 'number')}{field('certificate_count', 'Jumlah sertifikat', 'number')}{field('schedule_days_per_week', 'Ketersediaan (hari/minggu)', 'number')}<button disabled={processing} className="min-h-11 cursor-pointer rounded-lg bg-accent px-5 py-3 font-semibold text-white transition hover:opacity-90 disabled:opacity-50 md:col-span-2">{processing ? 'Mengirim...' : 'Kirim Lamaran'}</button></form></section></main>{success && <SubmissionSuccessModal {...success} onClose={() => setSuccess(undefined)} />}</>;
}
