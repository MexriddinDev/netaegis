import { uz } from '@/locales/uz';

export function Criticality({ value }: { value: number }) {
    const amount = Math.max(1, Math.min(5, Math.round(value)));
    const tone = amount <= 2 ? 'info' : amount === 3 ? 'low' : amount === 4 ? 'high' : 'critical';
    const label = `${uz.assets.criticality}: ${amount} / 5`;
    return <span className={`criticality criticality-${tone}`} role="img" aria-label={label} title={label}>
        {Array.from({ length: 5 }, (_, index) => <i key={index} className={index < amount ? 'criticality-filled' : ''} />)}
    </span>;
}
