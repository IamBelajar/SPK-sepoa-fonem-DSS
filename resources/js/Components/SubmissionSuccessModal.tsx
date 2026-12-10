type Props = { code: string; name: string; onClose: () => void };

export default function SubmissionSuccessModal({ code, name, onClose }: Props) {
    return <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 grid place-items-center bg-slate-950/50 p-4">
        <div className="w-full max-w-md rounded-2xl bg-white p-8 text-center shadow-xl">
            <h2 className="text-2xl font-bold text-primary">Lamaran berhasil dikirim</h2>
            <p className="mt-3 text-slate-600">Terima kasih, {name}.</p>
            <p className="mt-5 text-sm text-slate-500">Kode pelamar</p>
            <p className="mt-1 text-4xl font-bold tracking-wider text-primary">{code}</p>
            <button type="button" onClick={onClose} className="mt-7 min-h-11 w-full cursor-pointer rounded-lg bg-accent px-5 py-3 font-semibold text-white transition hover:opacity-90 focus:outline-2 focus:outline-offset-2 focus:outline-primary">Tutup</button>
        </div>
    </div>;
}
