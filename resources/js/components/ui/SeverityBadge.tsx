import { Circle } from 'lucide-react';
import { uz } from '@/locales/uz';

type Severity = keyof typeof uz.findings.severities;

export function SeverityBadge({ severity, score, size = 'md' }: { severity: Severity; score?: number | null; size?: 'sm' | 'md' }) {
    return <span className={`severity-badge severity-badge-${size} severity-${severity}`} aria-label={`${uz.findings.severities[severity]}${score == null ? '' : ` · ${score.toFixed(1)}`}`}><span className="severity-badge-dot"><Circle size={7} fill="currentColor" aria-hidden="true" /></span><span>{uz.findings.severities[severity]}</span>{score != null && <><i aria-hidden="true" /><code>{score.toFixed(1)}</code></>}</span>;
}
