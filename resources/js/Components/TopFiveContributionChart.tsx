import { Bar, BarChart, CartesianGrid, Legend, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { Criterion, SmartRow } from '../types/smart';

const colors = ['#0369A1', '#0EA5E9', '#16A34A', '#F59E0B', '#7C3AED', '#DB2777', '#0D9488', '#EA580C'];

export default function TopFiveContributionChart({ rows, criteria }: { rows: SmartRow[]; criteria: Criterion[] }) {
    const data = rows.slice(0, 5).map(row => ({ name: row.applicant.code, ...row.weighted_utilities }));
    return <div className="h-80 rounded-xl bg-white p-5 shadow-sm">
        <h2 className="mb-4 text-lg font-semibold">Kontribusi Top 5</h2>
        <ResponsiveContainer width="100%" height="90%">
            <BarChart data={data}>
                <CartesianGrid strokeDasharray="3 3"/>
                <XAxis dataKey="name"/>
                <YAxis tickFormatter={value => Number(value).toFixed(2)}/>
                <Tooltip formatter={value => Number(value).toFixed(4)}/>
                <Legend/>
                {criteria.map((criterion, index) => <Bar key={criterion.code} dataKey={criterion.code} stackId="a" fill={colors[index % colors.length]}/>)}
            </BarChart>
        </ResponsiveContainer>
    </div>;
}
