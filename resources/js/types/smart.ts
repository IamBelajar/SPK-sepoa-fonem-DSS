export type DecisionCategory = 'Sangat Direkomendasikan' | 'Dipertimbangkan' | 'Belum Memenuhi';
export type CriterionValues = Record<string, number>;

/** Angka: skor = baris dengan `min` terbesar yang <= nilai. Pilihan: skor dari `label` yang cocok. */
export interface Scale { min?: number; label?: string; score: number; }
export interface Criterion {
    code: string; name: string; unit: string; type: 'benefit' | 'cost'; weight: number;
    input: 'number' | 'option'; integer: boolean; min: number | null; max: number | null; scales: Scale[];
    normalized_weight?: number;
}
export interface PeriodOption { id: number; name: string; is_active: boolean; }
export interface Period extends PeriodOption { criteria: Criterion[]; threshold_high: number; threshold_mid: number; }

export type CriteriaInput = Record<string, number | string>;
/** One person (identity). Criteria per period live in applications. */
export interface Applicant { id: number; code: string; name: string; email: string; phone: string; }
export interface Application { id: number; period_id: number; criteria_values: CriteriaInput; period: { id: number; name: string }; }
/** A row of the SMART result: identity plus this period's application. */
export interface ApplicantRow extends Applicant { applications_count?: number; application_id: number; criteria_values: CriteriaInput; }
export interface SmartRow { applicant: ApplicantRow; scores: CriterionValues; utilities: CriterionValues; weighted_utilities: CriterionValues; final_score: number; rank: number; category: DecisionCategory; }
export interface SmartSummary { total_applicants: number; top_applicant: string; highest_score: number; average_score: number; min_score: number; stdev_score: number; counts: Record<DecisionCategory, number>; }
export interface SmartEvaluationResult { parameters: { criteria: Criterion[]; thresholds: number[] }; bounds: { cmin: CriterionValues; cmax: CriterionValues }; rows: SmartRow[]; ranked: SmartRow[]; summary: SmartSummary; }
