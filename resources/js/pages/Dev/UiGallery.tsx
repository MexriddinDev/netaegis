import { useEffect, useState } from 'react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { IconButton } from '@/components/ui/IconButton';
import { EmptyState } from '@/components/ui/EmptyState';
import { uz } from '@/locales/uz';
import { Check, CircleAlert, Info, Plus, Search, ShieldAlert } from 'lucide-react';

export default function UiGallery() {
    const [reduced, setReduced] = useState(false);
    useEffect(() => {
        document.documentElement.classList.toggle('motion-reduced', reduced);
        return () => document.documentElement.classList.remove('motion-reduced');
    }, [reduced]);

    return <AppShell title={uz.uiGallery.title}><div className="page-shell">
        <div className="dashboard-heading"><div><h1 className="page-title">{uz.uiGallery.title}</h1><p className="body-muted">{uz.uiGallery.description}</p></div><label className="filter-control"><input type="checkbox" checked={reduced} onChange={(event) => setReduced(event.target.checked)} />{uz.uiGallery.reducedMotion}</label></div>
        <div className="asset-detail-grid">
            <Card title={uz.uiGallery.buttons}><div className="button-row"><Button variant="primary"><Plus size={16} />{uz.actions.add}</Button><Button variant="secondary">{uz.actions.save}</Button><Button variant="ghost">{uz.actions.cancel}</Button><Button variant="danger"><ShieldAlert size={16} />{uz.assets.remove}</Button><Button disabled>{uz.uiGallery.disabled}</Button><Button loading>{uz.uiGallery.loading}</Button></div></Card>
            <Card title={uz.uiGallery.iconButtons}><div className="button-row"><IconButton label={uz.uiGallery.search}><Search size={17} /></IconButton><IconButton label={uz.uiGallery.confirm}><Check size={17} /></IconButton><IconButton label={uz.uiGallery.information}><Info size={17} /></IconButton></div></Card>
            <Card title={uz.uiGallery.states}><div className="button-row"><span className="severity-label severity-critical"><CircleAlert size={14} />{uz.findings.severities.critical}</span><span className="severity-label severity-high">{uz.findings.severities.high}</span><span className="severity-label severity-medium">{uz.findings.severities.medium}</span><span className="severity-label severity-low">{uz.findings.severities.low}</span></div></Card>
            <Card title={uz.uiGallery.emptyState}><EmptyState title={uz.assets.empty} description={uz.assets.emptyText} action={<Button variant="primary"><Plus size={16} />{uz.assets.add}</Button>} /></Card>
        </div>
    </div></AppShell>;
}
