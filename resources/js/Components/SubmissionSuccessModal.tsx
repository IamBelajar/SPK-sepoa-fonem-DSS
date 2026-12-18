type Props = { code: string; name: string; onClose: () => void };

export default function SubmissionSuccessModal({ code, name, onClose }: Props) {
    return <div role="dialog" aria-modal="true" className="fixed inset-0 z-50 grid place-items-center bg-[#232323]/70 p-4">
        <div className="w-full max-w-md rounded-3xl bg-[#232323] p-8 text-center font-body text-[#87CBD0] shadow-xl ring-2 ring-[#A5CC4C]">
            <h2 className="font-heading text-3xl font-bold">Lamaran berhasil dikirim</h2>
            <p className="mt-3 opacity-90">Terima kasih, {name}.</p>
            <p className="mt-5 text-sm opacity-80">Kode pelamar</p>
            <p className="mt-1 font-heading text-5xl font-bold tracking-wider text-[#A5CC4C]">{code}</p>
            <button type="button" onClick={onClose} className="mt-7 min-h-12 w-full cursor-pointer rounded-full bg-[#A5CC4C] px-5 py-3 font-bold text-[#232323] transition hover:opacity-90 focus:outline-2 focus:outline-offset-2 focus:outline-[#A5CC4C]">Tutup</button>
        </div>
    </div>;
}
