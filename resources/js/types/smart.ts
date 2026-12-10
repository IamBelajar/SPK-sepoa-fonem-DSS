export type DecisionCategory = 'Sangat Direkomendasikan' | 'Dipertimbangkan' | 'Belum Memenuhi';
export type CriterionCode = 'C1' | 'C2' | 'C3' | 'C4' | 'C5';
export type CriterionValues = Record<CriterionCode, number>;

export interface Applicant {
    id: number; code: string; name: string; email: string; phone: string;
    teaching_experience_years: number; education_level: string; age: number;
    certificate_count: number; schedule_days_per_week: number;
}
export interface SmartCriterion { name: string; unit: string; type: 'Benefit'; weight: number; normalized_weight: number; }
export interface EducationScoreItem { score: number; label: string; }
export interface SmartRow { applicant: Applicant; scores: CriterionValues; utilities: CriterionValues; weighted_utilities: CriterionValues; final_score: number; rounded_score: number; rank: number; category: DecisionCategory; }
export interface SmartSummary { total_applicants: number; top_applicant: string; highest_score: number; average_score: number; min_score: number; stdev_score: number; counts: Record<DecisionCategory, number>; }
export interface SmartEvaluationResult { parameters: { criteria: Record<CriterionCode, SmartCriterion>; education_scores: Record<string, EducationScoreItem>; thresholds: number[] }; bounds: { cmin: CriterionValues; cmax: CriterionValues }; rows: SmartRow[]; ranked: SmartRow[]; summary: SmartSummary; }
