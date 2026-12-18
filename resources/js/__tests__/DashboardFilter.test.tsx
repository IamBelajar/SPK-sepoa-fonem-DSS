import { fireEvent, render, screen } from '@testing-library/react';
import { vi } from 'vitest';
import Dashboard from '../Pages/Admin/Dashboard';

vi.mock('@inertiajs/react', () => ({ Link: ({ children, ...props }: { children: React.ReactNode }) => <a {...props}>{children}</a> }));
vi.mock('../Layouts/AdminLayout', () => ({ default: ({ children }: { children: React.ReactNode }) => <div>{children}</div> }));
vi.mock('../Components/TopFiveContributionChart', () => ({ default: () => <div>chart</div> }));
vi.mock('../Components/PeriodPicker', () => ({ default: () => <div>periode</div> }));

const row = (id: number, code: string, name: string, category: 'Sangat Direkomendasikan' | 'Dipertimbangkan' | 'Belum Memenuhi') => ({ applicant: { id, application_id: id, code, name, email: '', phone: '', criteria_values: { C1: 1, C2: 'S1 PGSD', C3: 24, C4: 2, C5: 4 } }, scores: { C1: 3, C2: 5, C3: 5, C4: 3, C5: 4 }, utilities: { C1: 1, C2: 1, C3: 1, C4: 1, C5: 1 }, weighted_utilities: { C1: .3, C2: .15, C3: .1, C4: .2, C5: .25 }, final_score: .9, rank: id, category });
const props = { period: { id: 1, name: 'Rekrutmen Desember 2026', is_active: true, criteria: [], threshold_high: .8, threshold_mid: .6 }, criteria: [], summary: { total_applicants: 2, top_applicant: 'Fika', highest_score: .9, average_score: .7, min_score: .5, stdev_score: .2, counts: { 'Sangat Direkomendasikan': 1, Dipertimbangkan: 1, 'Belum Memenuhi': 0 } }, ranked: [row(1, 'A1', 'Fika Nuraini', 'Sangat Direkomendasikan'), row(2, 'A2', 'Budi Santoso', 'Dipertimbangkan')], topFive: [] };

test('filters ranking by name or code', () => { render(<Dashboard {...props}/>); fireEvent.change(screen.getByLabelText('Cari pelamar'), { target: { value: 'Budi' } }); expect(screen.getByText('Budi Santoso')).toBeInTheDocument(); expect(screen.queryByText('Fika Nuraini')).not.toBeInTheDocument(); });
test('filters ranking by decision category', () => { render(<Dashboard {...props}/>); fireEvent.change(screen.getByLabelText('Filter kategori'), { target: { value: 'Dipertimbangkan' } }); expect(screen.getByText('Budi Santoso')).toBeInTheDocument(); expect(screen.queryByText('Fika Nuraini')).not.toBeInTheDocument(); });
