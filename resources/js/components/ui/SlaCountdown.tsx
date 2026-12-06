import { AlarmClock } from 'lucide-react';
import { uz } from '@/locales/uz';

export function SlaCountdown({ dueDate, status, resolvedAt }: { dueDate: string | null; status?: string; resolvedAt?: string | null }) {
    if (!dueDate) return <span className="sla-countdown sla-neutral">{uz.findings.noDueDate}</span>;
    const due = new Date(`${dueDate.slice(0, 10)}T00:00:00`);
    const resolved = resolvedAt ? new Date(resolvedAt) : null;
    const compare = resolved ?? new Date();
    const diff = Math.ceil((due.getTime() - compare.getTime()) / 86400000);
    const closed = ['closed', 'false_positive', 'risk_accepted'].includes(status ?? '') && resolved !== null;
    const late = Math.max(1, Math.abs(diff));
    const text = closed
        ? diff >= 0 ? uz.findings.slaClosedOnTime : uz.findings.slaClosedLate.replace('{days}', String(late))
        : diff < 0 ? uz.findings.slaOverdue.replace('{days}', String(late))
            : diff === 0 ? uz.findings.slaDueToday : uz.findings.slaDaysLeft.replace('{days}', String(diff));
    const tone = closed ? diff >= 0 ? 'sla-success' : 'sla-danger' : diff < 0 ? 'sla-danger' : diff <= 1 ? 'sla-warning' : 'sla-neutral';
    return <span className={`sla-countdown ${tone}`}>{diff < 0 && !closed && <AlarmClock size={14} aria-hidden="true" />}{text}</span>;
}
