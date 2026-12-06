import { gradeForScore } from '@/lib/score';
import { uz } from '@/locales/uz';

export function GradeBadge({ score, grade }: { score?: number; grade?: string }) {
    const value = grade ?? (score === undefined ? '—' : gradeForScore(score));
    return <span className={`grade-badge grade-${value.toLowerCase()}`} aria-label={uz.dashboard.gradeName(value)}>{value}</span>;
}
