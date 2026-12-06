import { router } from '@inertiajs/react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

type Activity = { id: number; action: string; subject_type: string | null; subject_id: number | null; ip: string | null; created_at: string; properties: Record<string, unknown> | null; user: { name: string } | null };
type Filters = { user_id?: string; action?: string; from?: string; to?: string };

export default function Index({ activities, filters, users, actions }: { activities: { data: Activity[]; links: Array<{ url: string | null; label: string; active: boolean }> }; filters: Filters; users: Array<{ id: number; name: string }>; actions: string[] }) {
    const filter = (key: keyof Filters, value: string) => router.get('/activity', { ...filters, [key]: value || undefined }, { preserveState: true, replace: true });
    const exportCsv = () => { const params = new URLSearchParams(Object.entries(filters).filter((entry): entry is [string, string] => Boolean(entry[1]))); window.location.assign(`/activity/export?${params.toString()}`); };
    const actionName = (action: string) => (uz.activity.actionNames as Record<string, string>)[action] ?? uz.activity.action;
    const subjectName = (type: string | null) => type ? (uz.activity.subjectTypes as Record<string, string>)[type.split('\\').pop() ?? ''] ?? uz.activity.subject : '—';

    return <AppShell title={uz.navigation.activity}><div className="page-shell">
        <div className="dashboard-heading"><div><h1 className="page-title">{uz.activity.title}</h1><p className="body-muted">{uz.activity.description}</p></div><Button variant="secondary" onClick={exportCsv}>{uz.activity.export}</Button></div>
        <Card className="activity-card"><div className="filter-row activity-filters">
            <label>{uz.activity.filterUser}<select value={filters.user_id ?? ''} onChange={(event) => filter('user_id', event.target.value)}><option value="">{uz.assets.all}</option>{users.map((user) => <option key={user.id} value={user.id}>{user.name}</option>)}</select></label>
            <label>{uz.activity.filterAction}<select value={filters.action ?? ''} onChange={(event) => filter('action', event.target.value)}><option value="">{uz.assets.all}</option>{actions.map((action) => <option key={action} value={action}>{actionName(action)}</option>)}</select></label>
            <label>{uz.activity.from}<input type="date" value={filters.from ?? ''} onChange={(event) => filter('from', event.target.value)} /></label>
            <label>{uz.activity.to}<input type="date" value={filters.to ?? ''} onChange={(event) => filter('to', event.target.value)} /></label>
        </div><div className="activity-card-table">{activities.data.length ? <div className="table-scroll"><table className="data-table"><thead><tr><th>{uz.activity.user}</th><th>{uz.activity.action}</th><th>{uz.activity.subject}</th><th>{uz.activity.ip}</th><th>{uz.activity.date}</th><th>{uz.activity.details}</th></tr></thead><tbody>{activities.data.map((item) => <tr key={item.id}><td>{item.user?.name ?? uz.appName}</td><td><span>{actionName(item.action)}</span></td><td>{subjectName(item.subject_type)} #{item.subject_id ?? '—'}</td><td className="font-mono">{item.ip ?? '—'}</td><td>{new Intl.DateTimeFormat('uz-UZ',{dateStyle:'medium',timeStyle:'short'}).format(new Date(item.created_at))}</td><td><details><summary>{uz.activity.viewDetails}</summary><pre>{JSON.stringify(item.properties ?? {}, null, 2)}</pre></details></td></tr>)}</tbody></table></div> : <EmptyState title={uz.activity.empty} description={uz.activity.description} />}</div>
        <div className="pagination">{activities.links.map((link) => <button key={link.label} disabled={!link.url} aria-current={link.active ? 'page' : undefined} onClick={() => link.url && router.visit(link.url)}>{link.label.replaceAll('&laquo;', '«').replaceAll('&raquo;', '»')}</button>)}</div></Card>
    </div></AppShell>;
}
