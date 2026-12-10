import { Link, router } from '@inertiajs/react';
import { BarChart3, ClipboardList, FileText, Home, LogOut, Users, ExternalLink } from 'lucide-react';
import { ReactNode } from 'react';

export default function AdminLayout({ children }: { children: ReactNode }) {
    const links = [
        ['/admin/dashboard', 'Dashboard', Home], ['/admin/smart-analysis', 'Analisis SMART', BarChart3],
        ['/admin/applicants', 'Data Pelamar', Users], ['/admin/reports/print', 'Cetak Laporan', FileText],
    ] as const;
    return <div className="min-h-screen bg-bg-canvas text-ink md:flex"><aside className="no-print w-full border-r border-border-sky bg-white p-5 md:min-h-screen md:w-64"><div className="font-mono text-lg font-bold text-primary">SEMPOA FONEM</div><p className="mt-1 text-xs text-slate-500">Panel Penyeleksi</p><nav className="mt-8 grid gap-2">{links.map(([href,label,Icon]) => <Link key={href} href={href} className="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-muted-surface"><Icon size={18} />{label}</Link>)}<a href="/admin/reports/export" className="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-muted-surface"><ClipboardList size={18}/>Export CSV</a><Link href="/" className="flex min-h-11 items-center gap-3 rounded-lg px-3 py-2 text-sm font-medium transition hover:bg-muted-surface"><ExternalLink size={18}/>Portal Publik</Link><button onClick={() => router.post('/logout')} className="flex min-h-11 cursor-pointer items-center gap-3 rounded-lg px-3 py-2 text-left text-sm font-medium text-red-700 transition hover:bg-red-50"><LogOut size={18}/>Logout</button></nav></aside><main className="min-w-0 flex-1 p-4 md:p-8">{children}</main></div>;
}
