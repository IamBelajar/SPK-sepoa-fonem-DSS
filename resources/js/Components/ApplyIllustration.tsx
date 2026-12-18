/** Ilustrasi pelamar yang menyerahkan CV, memakai #87CBD0, #232323, dan aksen #A5CC4C. */
export default function ApplyIllustration({ className = '' }: { className?: string }) {
    const ink = '#232323';
    const mint = '#87CBD0';
    const lime = '#A5CC4C';
    return (
        <svg viewBox="0 0 480 420" role="img" aria-label="Ilustrasi pelamar kerja menyerahkan lamaran di meja" className={className}>
            <circle cx="240" cy="210" r="196" fill={ink} fillOpacity="0.1" />
            <circle cx="240" cy="210" r="140" fill={ink} fillOpacity="0.08" />

            {/* meja */}
            <rect x="48" y="318" width="384" height="14" rx="7" fill={ink} />
            <rect x="92" y="332" width="12" height="62" rx="6" fill={ink} />
            <rect x="376" y="332" width="12" height="62" rx="6" fill={ink} />

            {/* laptop */}
            <rect x="262" y="236" width="140" height="82" rx="8" fill={ink} />
            <rect x="272" y="246" width="120" height="62" rx="4" fill={mint} />
            <rect x="284" y="258" width="64" height="6" rx="3" fill={lime} stroke={ink} strokeWidth="1" />
            <rect x="284" y="272" width="96" height="6" rx="3" fill={ink} fillOpacity="0.5" />
            <rect x="284" y="286" width="80" height="6" rx="3" fill={ink} fillOpacity="0.5" />
            <path d="M250 318h164l-10 -8h-144z" fill={ink} />

            {/* orang */}
            <path d="M118 318c0-58 28-96 70-96s70 38 70 96z" fill={ink} />
            <path d="M166 222l22 30 22-30z" fill={mint} />
            <rect x="176" y="196" width="24" height="30" rx="10" fill={mint} />
            <circle cx="188" cy="168" r="38" fill={mint} stroke={ink} strokeWidth="6" />
            <path d="M152 164c0-24 16-40 38-40 24 0 36 16 34 38-10-12-24-18-38-18-12 0-24 6-34 20z" fill={ink} />
            <circle cx="176" cy="172" r="3.5" fill={ink} />
            <circle cx="200" cy="172" r="3.5" fill={ink} />
            <path d="M178 186c6 6 14 6 20 0" fill="none" stroke={ink} strokeWidth="4" strokeLinecap="round" />

            {/* lengan memegang dokumen */}
            <path d="M232 262c22 2 36 -6 46 -22" fill="none" stroke={ink} strokeWidth="18" strokeLinecap="round" />

            {/* dokumen lamaran */}
            <g transform="rotate(-8 300 160)">
                <rect x="262" y="96" width="92" height="120" rx="8" fill={mint} stroke={ink} strokeWidth="6" />
                <circle cx="290" cy="128" r="12" fill={ink} />
                <rect x="310" y="120" width="30" height="6" rx="3" fill={ink} />
                <rect x="310" y="132" width="22" height="6" rx="3" fill={ink} fillOpacity="0.5" />
                <rect x="274" y="156" width="68" height="6" rx="3" fill={ink} />
                <rect x="274" y="170" width="68" height="6" rx="3" fill={ink} fillOpacity="0.5" />
                <rect x="274" y="184" width="46" height="6" rx="3" fill={ink} fillOpacity="0.5" />
            </g>

            {/* centang diterima */}
            <circle cx="372" cy="92" r="30" fill={lime} stroke={ink} strokeWidth="6" />
            <path d="M358 92l10 10 20 -22" fill="none" stroke={ink} strokeWidth="8" strokeLinecap="round" strokeLinejoin="round" />

            {/* tanaman */}
            <path d="M82 318c-6-26-4-48 6-64 8 18 10 40 4 64z" fill={lime} stroke={ink} strokeWidth="4" />
            <path d="M96 318c2-20 10-36 24-46 0 18-6 34-16 46z" fill={lime} stroke={ink} strokeWidth="4" />
        </svg>
    );
}
