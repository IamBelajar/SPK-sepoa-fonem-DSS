import { useState } from 'react';
import { Head, Link, usePage } from '@inertiajs/react';
import ApplyIllustration from '../../Components/ApplyIllustration';
import SubmissionSuccessModal from '../../Components/SubmissionSuccessModal';

type Props = { period: { id: number; name: string } | null };
type Flash = { submission_success?: { code: string; name: string } };

/** Landing: ajakan mendaftar. Formulir ada di /daftar; popup sukses muncul di sini setelah kirim. */
export default function Apply({ period }: Props) {
    const { flash } = usePage<{ flash: Flash }>().props;
    const [success, setSuccess] = useState(flash?.submission_success);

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
                            ? 'Isi formulir singkat. Penilaian dilakukan secara transparan dan hasilnya diproses oleh tim penyeleksi kami.'
                            : 'Pendaftaran sedang ditutup. Silakan kembali saat periode rekrutmen berikutnya dibuka.'}
                    </p>
                    {period && <Link href="/daftar" className="mt-8 inline-flex min-h-12 items-center rounded-full bg-[#A5CC4C] px-8 py-3 text-base font-bold text-[#232323] ring-2 ring-[#232323] transition hover:bg-[#232323] hover:text-[#A5CC4C] focus:outline-2 focus:outline-offset-2 focus:outline-[#232323]">Daftar sekarang</Link>}
                </div>
                <ApplyIllustration className="mx-auto w-full max-w-md lg:max-w-none"/>
            </section>


            <footer className="px-5 py-6 text-center text-sm text-[#232323]">© Lembaga Kursus Sempoa Fonem</footer>
        </main>
        {success && <SubmissionSuccessModal name={success.name} onClose={() => setSuccess(undefined)}/>}
    </>;
}
