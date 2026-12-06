export function Progress({ value, label, animated = false }: { value: number; label: string; animated?: boolean }) {
    const amount = Math.max(0, Math.min(100, Math.round(value)));
    return <div className="ui-progress" role="progressbar" aria-label={label} aria-valuemin={0} aria-valuemax={100} aria-valuenow={amount}><span className={animated ? 'ui-progress-active' : ''} style={{ width: `${amount}%` }} /></div>;
}
