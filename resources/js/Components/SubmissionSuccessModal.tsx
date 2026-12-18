import { useEffect, useRef } from 'react';

type Props = { name: string; onClose: () => void };

/** Popup sukses: kartu muncul dengan gerak singkat, centang tergambar. Gerak mati bila pengguna memilih reduced motion (lihat app.css). */
export default function SubmissionSuccessModal({ name, onClose }: Props) {
    const button = useRef<HTMLButtonElement>(null);
    useEffect(() => {
        button.current?.focus();
        const close = (event: KeyboardEvent) => event.key === 'Escape' && onClose();
        window.addEventListener('keydown', close);
        return () => window.removeEventListener('keydown', close);
    }, [onClose]);

    return <div role="dialog" aria-modal="true" aria-labelledby="success-title" className="animate-fade fixed inset-0 z-50 grid place-items-center bg-[#232323]/70 p-4">
        <div className="animate-pop w-full max-w-md rounded-3xl bg-white p-8 text-center font-body text-[#232323] shadow-xl ring-2 ring-[#232323]">
            <div className="mx-auto grid size-20 place-items-center rounded-full bg-[#A5CC4C] ring-4 ring-[#87CBD0]">
                <svg viewBox="0 0 24 24" className="size-10" fill="none" stroke="#232323" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" aria-hidden="true">
                    <path className="animate-check" d="M5 12.5l4.5 4.5L19 7.5" pathLength="1"/>
                </svg>
            </div>
            <h2 id="success-title" className="mt-5 font-heading text-3xl font-bold">Lamaran berhasil dikirim</h2>
            <p className="mt-3 text-lg">Terima kasih, {name}.</p>
            <p className="mt-2 text-[#232323]/80">Lamaran Anda sudah kami terima dan akan diproses tim penyeleksi.</p>
            <button ref={button} type="button" onClick={onClose} className="mt-7 min-h-12 w-full cursor-pointer rounded-full bg-[#A5CC4C] px-5 py-3 font-bold text-[#232323] ring-2 ring-[#232323] transition hover:bg-[#232323] hover:text-[#A5CC4C] focus:outline-2 focus:outline-offset-2 focus:outline-[#232323]">Tutup</button>
        </div>
    </div>;
}
