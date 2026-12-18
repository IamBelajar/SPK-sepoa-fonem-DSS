import { FormEvent, useState } from 'react';
import { Head, Link, useForm, usePage } from '@inertiajs/react';
import ApplyIllustration from '../../Components/ApplyIllustration';
import CriterionInput from '../../Components/CriterionInput';
import SubmissionSuccessModal from '../../Components/SubmissionSuccessModal';
import { Criterion } from '../../types/smart';

type Props = { period: { id: number; name: string } | null; criteria: Criterion[] };
type Flash = { submission_success?: { code: string; name: string } };
type FormData = { name: string; email: string; phone: string; criteria_values: Record<string, string> };

// Palet halaman publik: #87CBD0 (mint), #232323 (ink), #A5CC4C (lime, aksen). Lime hanya dipakai di atas ink atau sebagai latar dengan teks ink.
const fieldClass = 'min-h-12 w-full rounded-xl border-2 border-[#87CBD0] bg-white px-4 py-3 text-base text-[#232323] placeholder:text-[#232323]/50 focus:border-[#232323] focus:outline-2 focus:outline-offset-2 focus:outline-[#A5CC4C]';
const labelClass = 'text-[#232323]';
const errorClass = 'font-bold text-[#232323] underline decoration-[#A5CC4C] decoration-2 underline-offset-2';

export default function Apply({ period, criteria }: Props) {
    const { flash } = usePage<{ flash: Flash }>().props;
    const [success, setSuccess] = useState(flash?.submission_success);
    const { data, setData, post, processing, errors } = useForm<FormData>({
        name: '', email: '', phone: '',
        criteria_values: Object.fromEntries(criteria.map(criterion => [criterion.code, ''])),
    });
    const fieldErrors = errors as Record<string, string>;
    const [returning, setReturning] = useState(false);
    // Returning applicant: fill the name; the old phone is only a masked hint, so the applicant types the current one. Criteria are never filled.
    const [phoneHint, setPhoneHint] = useState('');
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
        post('/applicants', { onSuccess: page => setSuccess((page.props.flash as Flash).submission_success) });
    };
    const field = (key: 'name' | 'email' | 'phone', label: string, type = 'text', placeholder?: string) => (
        <label className={`grid gap-1 text-sm font-medium ${labelClass}`}>
            {label}
            <input type={type} value={data[key]} onChange={event => setData(key, event.target.value)} onBlur={key === 'email' ? lookup : undefined} placeholder={placeholder} className={fieldClass}/>
            {errors[key] && <span className={`text-sm ${errorClass}`}>{errors[key]}</span>}
        </label>
    );

    return <>
        <Head title="Pendaftaran Pengajar"/>
        <main className="min-h-screen bg-[#87CBD0] font-body text-[#232323]">
            <header className="mx-auto flex max-w-6xl items-center justify-between px-5 py-6">
                <p className="font-heading text-2xl font-bold tracking-wide">SEMPOA FONEM</p>
                <Link href="/login" className="min-h-11 rounded-full border-2 border-[#232323] px-5 py-2.5 text-sm font-semibold transition hover:bg-[#232323] hover:text-[#87CBD0] focus:outline-2 focus:outline-offset-2 focus:outline-[#232323]">Login Penyeleksi</Link>
            </header>

            <section className="mx-auto grid max-w-6xl items-center gap-8 px-5 pb-16 pt-6 lg:grid-cols-2 lg:pb-24">
                <div>
                    <p className="inline-flex items-center gap-2 rounded-full bg-[#232323] px-4 py-1.5 text-xs font-bold tracking-widest text-[#87CBD0]">
                        <span aria-hidden className="size-2 rounded-full bg-[#A5CC4C]"/>
                        {period ? `LOWONGAN DIBUKA · ${period.name.toUpperCase()}` : 'PENDAFTARAN DITUTUP'}
                    </p>
                    <h1 className="mt-6 font-heading text-5xl font-bold leading-[1.1] sm:text-6xl">Jadi bagian dari tim pengajar Sempoa Fonem</h1>
                    <p className="mt-5 max-w-xl text-lg leading-relaxed">
                        {period
                            ? 'Isi formulir singkat di bawah. Penilaian dilakukan secara transparan dan hasilnya diproses oleh tim penyeleksi kami.'
                            : 'Pendaftaran sedang ditutup. Silakan kembali saat periode rekrutmen berikutnya dibuka.'}
                    </p>
                    {period && <a href="#daftar" className="mt-8 inline-flex min-h-12 items-center rounded-full bg-[#A5CC4C] px-8 py-3 text-base font-bold text-[#232323] ring-2 ring-[#232323] transition hover:bg-[#232323] hover:text-[#A5CC4C] focus:outline-2 focus:outline-offset-2 focus:outline-[#232323]">Daftar sekarang</a>}
                </div>
                <ApplyIllustration className="mx-auto w-full max-w-md lg:max-w-none"/>
            </section>

            {period && <section id="daftar" className="bg-white px-5 py-16 text-[#232323]">
                <div className="mx-auto max-w-4xl">
                    <h2 className="font-heading text-4xl font-bold text-[#232323]">Formulir pendaftaran</h2>
                    <p className="mt-2 text-[#232323]/80">Semua isian wajib diisi. Pernah mendaftar sebelumnya? Isi email yang sama, nama Anda terisi otomatis.</p>
                    <form onSubmit={submit} className="mt-8 grid gap-5 md:grid-cols-2">
                        {field('email', 'Email', 'email')}
                        {field('name', 'Nama lengkap')}
                        {field('phone', 'No. WhatsApp', 'text', phoneHint ? `Nomor lama: ${phoneHint}. Isi nomor terbaru.` : undefined)}
                        <p role="status" className="self-end text-sm">
                            {returning && <span className="rounded-lg bg-[#A5CC4C] px-3 py-2 font-semibold">Selamat datang kembali. Periksa nama Anda, isi nomor WhatsApp terbaru, lalu isi kriteria untuk periode ini.</span>}
                        </p>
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
                </div>
            </section>}

            <footer className="px-5 py-6 text-center text-sm text-[#232323]">© Lembaga Kursus Sempoa Fonem</footer>
        </main>
        {success && <SubmissionSuccessModal {...success} onClose={() => setSuccess(undefined)}/>}
    </>;
}
