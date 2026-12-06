import type { ReactNode } from 'react';
import { CircleHelp } from 'lucide-react';

export function EmptyState({ title, description, action }: { title: string; description: string; action?: ReactNode }) {
    return (
        <div className="empty-state">
            <div className="sonar-empty" aria-hidden="true"><i /><i /><i /><span><CircleHelp size={24} /></span></div>
            <h2>{title}</h2><p>{description}</p>{action}
        </div>
    );
}
