import { Link } from '@inertiajs/react';
import { FileUp, Plus } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { uz } from '@/locales/uz';

type Scan = { id: number; name: string; type: keyof typeof uz.scan.types; driver: keyof typeof uz.scan.drivers; status: keyof typeof uz.scan.statuses; progress: number; total_targets: number; started_by?: { name: string } | null; created_at: string };
export default function Index({ scans }: { scans: { data: Scan[] } }) {
    return <AppShell title={uz.navigation.scans}><div className="page-shell"><div className="dashboard-heading"><div><h1 className="page-title">{uz.scan.title}</h1><p className="body-muted">{uz.scan.description}</p></div><div className="dashboard-heading-actions"><Link className="button button-secondary button-md" href="/scans/import"><FileUp size={17} />{uz.scan.import}</Link><Link className="button button-primary button-md" href="/scans/create"><Plus size={17} />{uz.scan.create}</Link></div></div><Card>{scans.data.length === 0 ? <EmptyState title={uz.scan.empty} description={uz.scan.description} action={<Link className="button button-primary button-md" href="/scans/create">{uz.scan.create}</Link>} /> : <div className="table-scroll"><table className="data-table"><thead><tr><th>{uz.scan.name}</th><th>{uz.scan.type}</th><th>{uz.scan.status}</th><th>{uz.scan.progress}</th><th>{uz.scan.started}</th></tr></thead><tbody>{scans.data.map((scan) => <tr key={scan.id}><td><Link href={`/scans/${scan.id}`}><b>{scan.name}</b></Link><small className="audit-code">{uz.scan.drivers[scan.driver]}</small></td><td>{uz.scan.types[scan.type]}</td><td>{uz.scan.statuses[scan.status]}</td><td><div className="progress-track"><i style={{ width: `${scan.progress}%` }} /></div><small>{scan.progress}% · {scan.total_targets} {uz.scan.targets.toLocaleLowerCase('uz')}</small></td><td>{scan.started_by?.name ?? '—'}</td></tr>)}</tbody></table></div>}</Card></div></AppShell>;
}
