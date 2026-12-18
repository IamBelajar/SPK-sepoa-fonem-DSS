import { FormEvent, useState } from 'react';
import { Head, Link, useForm } from '@inertiajs/react';
import CriterionInput from '../../Components/CriterionInput';
import { Criterion } from '../../types/smart';

type Props = { period: { id: number; name: string } | null; criteria: Criterion[] };
type FormData = { name: string; email: string; phone: string; criteria_values: Record<string, string> };

// Palet: #87CBD0 (mint), #232323 (ink), #A5CC4C (lime, aksen). Lime hanya di atas ink atau sebagai latar dengan teks ink.
const fieldClass = 'min-h-12 w-full rounded-xl border-2 border-[#87CBD0] bg-white px-4 py-3 text-base text-[#232323] placeholder:text-[#232323]/50 focus:border-[#232323] focus:outline-2 focus:outline-offset-2 focus:outline-[#A5CC4C]';
const labelClass = 'text-[#232323]';
const errorClass = 'font-bold text-[#232323] underline decoration-[#A5CC4C] decoration-2 underline-offset-2';

/** Halaman form: satu kartu berisi formulir saja. */
export default function Daftar({ period, criteria }: Props) {
    const { data, setData, post, processing, errors } = useForm<FormData>({
        name: '', email: '', phone: '',
        criteria_values: Object.fromEntries(criteria.map(criterion => [criterion.code, ''])),
    });
    const fieldErrors = errors as Record<string, string>;
    const [returning, setReturning] = useState(false);
    const [phoneHint, setPhoneHint] = useState('');
    // Pelamar lama: nama terisi dari pendaftaran sebelumnya; no. WA lama hanya petunjuk tersamar. Kriteria tidak pernah terisi.
    const lookup = async () => {
        if (!data.email.includes('@')) return;
        const response = await fetch(`/applicants/lookup?email=${encodeURIComponent(data.email)}`, { headers: { Accept: 'application/json' } });
        const result: { found: boolean; name?: string; phone_hint?: string } = response.ok ? await response.json() : { found: false };
        setReturning(result.found);
        setPhoneHint(result.phone_hint ?? '');
        if (result.found) setData('name', result.name ?? data.name);
    };
    const submit = (event: FormEvent) => {
        event.preventDefault();
        post('/applicants');
    };
    const field = (key: 'name' | 'email' | 'phone', label: string, type = 'text', placeholder?: string) => (
        <label className={`grid gap-1 text-sm font-medium ${labelClass}`}>
            {label}
            <input type={type} value={data[key]} onChange={event => setData(key, event.target.value)} onBlur={key === 'email' ? lookup : undefined} placeholder={placeholder} className={fieldClass}/>
            {errors[key] && <span className={`text-sm ${errorClass}`}>{errors[key]}</span>}
        </label>
    );

    return <>
        <Head title="Formulir Pendaftaran"/>
        <main className="grid min-h-screen place-items-center bg-[#87CBD0] px-4 py-10 font-body text-[#232323]">
            <section className="animate-rise w-full max-w-3xl rounded-3xl bg-white p-6 shadow-xl ring-2 ring-[#232323] sm:p-10">
                <Link href="/" className="inline-flex min-h-11 items-center text-sm font-semibold underline decoration-[#A5CC4C] decoration-2 underline-offset-4 focus:outline-2 focus:outline-offset-2 focus:outline-[#232323]">← Kembali</Link>
                <p className="mt-4 font-heading text-lg font-bold tracking-wide">SEMPOA FONEM</p>
                <h1 className="font-heading text-4xl font-bold">Formulir pendaftaran</h1>
                {period ? <>
                    <p className="mt-2 text-[#232323]/80">{period.name}. Semua isian wajib diisi. Pernah mendaftar sebelumnya? Isi email yang sama, nama Anda terisi otomatis.</p>
                    <form onSubmit={submit} className="mt-8 grid gap-5 md:grid-cols-2">
                        {field('email', 'Email', 'email')}
                        {field('name', 'Nama lengkap')}
                        {field('phone', 'No. WhatsApp', 'text', phoneHint ? `Nomor lama: ${phoneHint}. Isi nomor terbaru.` : undefined)}
                        <div role="status" className="empty:hidden md:col-span-2">
                            {returning && <p className="rounded-xl border-2 border-[#232323] bg-[#A5CC4C] px-4 py-3 text-base font-semibold leading-relaxed">Selamat datang kembali. Periksa nama Anda, isi nomor WhatsApp terbaru, lalu isi kriteria untuk periode ini.</p>}
                        </div>
                        {criteria.map(criterion => (
                            <CriterionInput
                                key={criterion.code}
                                criterion={criterion}
                                value={data.criteria_values[criterion.code]}
                                error={fieldErrors[`criteria_values.${criterion.code}`]}
                                onChange={value => setData('criteria_values', { ...data.criteria_values, [criterion.code]: value })}
                                labelClass={labelClass}
                                inputClass={fieldClass}
                                errorClass={errorClass}
                            />
                        ))}
                        <button disabled={processing} className="min-h-12 cursor-pointer rounded-full bg-[#A5CC4C] px-8 py-3 text-base font-bold text-[#232323] ring-2 ring-[#232323] transition hover:bg-[#232323] hover:text-[#A5CC4C] focus:outline-2 focus:outline-offset-2 focus:outline-[#232323] disabled:opacity-50 md:col-span-2">{processing ? 'Mengirim...' : 'Kirim Lamaran'}</button>
                    </form>
                </> : <p className="mt-4 text-lg">Pendaftaran sedang ditutup. Silakan kembali saat periode rekrutmen berikutnya dibuka.</p>}
            </section>
        </main>
    </>;
}
