import { BadgeCheck, CheckCircle2, Circle, LoaderCircle, ScanSearch, ShieldQuestion, XCircle } from 'lucide-react';
import { uz } from '@/locales/uz';

type FindingStatus = keyof typeof uz.findings.statuses;

const icons = { new: Circle, confirmed: BadgeCheck, in_progress: LoaderCircle, retest: ScanSearch, closed: CheckCircle2, risk_accepted: ShieldQuestion, false_positive: XCircle };

export function StatusBadge({ status }: { status: FindingStatus }) {
    const Icon = icons[status];
    return <span className={`status-badge status-${status}`}><Icon size={14} aria-hidden="true" className={status === 'in_progress' ? 'status-spin' : undefined} />{uz.findings.statuses[status]}</span>;
}
