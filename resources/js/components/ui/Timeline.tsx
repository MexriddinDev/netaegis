import { Link } from '@inertiajs/react';
import type { ReactNode } from 'react';

export type TimelineItem = { id: string | number; title: string; date: string; description?: string; href?: string; icon?: ReactNode };

function relativeTime(value: string): string {
    const delta = (new Date(value).getTime() - Date.now()) / 1000;
    const units: Array<[Intl.RelativeTimeFormatUnit, number]> = [['year', 31536000], ['month', 2592000], ['day', 86400], ['hour', 3600], ['minute', 60]];
    const formatter = new Intl.RelativeTimeFormat('uz', { numeric: 'auto' });
    for (const [unit, seconds] of units) if (Math.abs(delta) >= seconds) return formatter.format(Math.round(delta / seconds), unit);
    return formatter.format(Math.round(delta), 'second');
}

export function Timeline({ items, label }: { items: TimelineItem[]; label: string }) {
    return <ol className="ui-timeline" aria-label={label}>{items.map((item) => {
        const content = <><span className="ui-timeline-icon" aria-hidden="true">{item.icon}</span><span className="ui-timeline-copy"><b>{item.title}</b>{item.description && <span>{item.description}</span>}</span><time dateTime={item.date} title={new Intl.DateTimeFormat('uz-UZ', { dateStyle: 'full', timeStyle: 'short' }).format(new Date(item.date))}>{relativeTime(item.date)}</time></>;
        return <li key={item.id}>{item.href ? <Link href={item.href} className="ui-timeline-item">{content}</Link> : <div className="ui-timeline-item">{content}</div>}</li>;
    })}</ol>;
}
