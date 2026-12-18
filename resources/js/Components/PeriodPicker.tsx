import { router, usePage } from '@inertiajs/react';
import { PeriodOption } from '../types/smart';

export default function PeriodPicker({ current }: { current: PeriodOption }) {
    const { periods } = usePage<{ periods: PeriodOption[] }>().props;
    return (
        <label className="flex items-center gap-2 text-sm font-medium">
            Periode
            <select
                aria-label="Pilih periode"
                value={current.id}
                onChange={event => router.get(window.location.pathname, { period: event.target.value })}
                className="min-h-11 rounded-lg border border-border-sky bg-white px-3"
            >
                {periods.map(period => (
                    <option key={period.id} value={period.id}>{period.name}{period.is_active ? ' (aktif)' : ''}</option>
                ))}
            </select>
        </label>
    );
}
