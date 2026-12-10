import { DecisionCategory } from '../types/smart';
const styles: Record<DecisionCategory, string> = { 'Sangat Direkomendasikan': 'bg-green-100 text-green-800 ring-green-200', Dipertimbangkan: 'bg-amber-100 text-amber-800 ring-amber-200', 'Belum Memenuhi': 'bg-red-100 text-red-800 ring-red-200' };
export default function DecisionBadge({ category }: { category: DecisionCategory }) { return <span className={`inline-flex rounded-full px-3 py-1 text-xs font-semibold ring-1 ${styles[category]}`}>{category}</span>; }
