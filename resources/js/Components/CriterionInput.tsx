import { Criterion } from '../types/smart';

type Props = {
    criterion: Criterion;
    value: string | number;
    error?: string;
    onChange: (value: string) => void;
    labelClass?: string;
    inputClass?: string;
    errorClass?: string;
};

const defaultInput = 'rounded-lg border border-border-sky px-3 py-3 text-base focus:outline-2 focus:outline-primary';

/** Satu isian kriteria pelamar: dropdown untuk kriteria pilihan, angka untuk kriteria angka. Warna bisa diganti lewat props. */
export default function CriterionInput({ criterion, value, error, onChange, labelClass = 'text-ink', inputClass = defaultInput, errorClass = 'text-red-600' }: Props) {
    const label = `${criterion.name}${criterion.unit ? ` (${criterion.unit})` : ''}`;
    return (
        <label className={`grid gap-1 text-sm font-medium ${labelClass}`}>
            {label}
            {criterion.input === 'option' ? (
                <select value={value} onChange={event => onChange(event.target.value)} className={inputClass}>
                    <option value="">Pilih...</option>
                    {criterion.scales.map(scale => <option key={scale.label} value={scale.label}>{scale.label}</option>)}
                </select>
            ) : (
                <input
                    type="number"
                    value={value}
                    min={criterion.min ?? undefined}
                    max={criterion.max ?? undefined}
                    step={criterion.integer ? 1 : 0.1}
                    onChange={event => onChange(event.target.value)}
                    className={inputClass}
                />
            )}
            {error && <span className={`text-sm ${errorClass}`}>{error}</span>}
        </label>
    );
}
