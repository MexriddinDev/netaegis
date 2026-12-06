import { useEffect, useRef, useState } from 'react';
import { Link, router } from '@inertiajs/react';
import { ArrowLeft, Ban, Radar, RefreshCw } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

type Log = { id: number; level: string; message: string; created_at: string };
type ScanRecord = { id: number; name: string; type: keyof typeof uz.scan.types; driver: keyof typeof uz.scan.drivers; status: keyof typeof uz.scan.statuses; progress: number; done_targets: number; total_targets: number; started_at: string | null; summary: { hosts_up?: number; open_ports?: number; findings_new?: number; findings_resolved?: number } | null; targets: Array<{ id: number; status: string; skip_reason: string | null; asset: { name: string; ip_address: string | null } }>; logs: Log[] };
type Progress = { status: ScanRecord['status']; progress: number; done_targets: number; total_targets: number; counters: NonNullable<ScanRecord['summary']>; logs: Log[]; current_target: string | null };

export default function Show({ scan: initial, canManage }: { scan: ScanRecord; canManage: boolean }) {
    const [scan, setScan] = useState(initial);
    const [logs, setLogs] = useState(initial.logs);
    const [current, setCurrent] = useState<string | null>(null);
    const lastLogId = useRef(initial.logs.at(-1)?.id ?? 0);
    useEffect(() => {
        let stopped = false;
        let timer: ReturnType<typeof setTimeout>;
        const poll = async () => {
            try {
                const response = await fetch(`/scans/${initial.id}/progress?after=${lastLogId.current}`, { credentials: 'same-origin', headers: { Accept: 'application/json' } });
                if (!response.ok) throw new Error('progress');
                const data = await response.json() as Progress;
                if (stopped) return;
                setScan((prev) => ({ ...prev, status: data.status, progress: data.progress, done_targets: data.done_targets, total_targets: data.total_targets, summary: data.counters }));
                setCurrent(data.current_target);
                if (data.logs.length) {
                    lastLogId.current = data.logs[data.logs.length - 1].id;
                    setLogs((prev) => [...prev, ...data.logs]);
                }
                if (!['completed','failed','cancelled'].includes(data.status)) timer = setTimeout(poll,1000);
            } catch { if (!stopped) timer = setTimeout(poll,2500); }
        };
        if (['queued','running'].includes(initial.status)) timer = setTimeout(poll,500);
        return () => { stopped = true; clearTimeout(timer); };
    }, [initial.id, initial.status]);
    const canCancel = scan.status === 'queued' || scan.status === 'running';
    return <AppShell title={uz.navigation.scans}><div className="page-shell">
        <Link href="/scans" className="back-link"><ArrowLeft size={16} />{uz.scan.title}</Link>
        <div className="dashboard-heading"><div><h1 className="page-title">{scan.name}</h1><p className="body-muted">{uz.scan.types[scan.type]} · {uz.scan.drivers[scan.driver]} · {uz.scan.statuses[scan.status]}</p></div><div className="button-row">{canCancel && <Button variant="danger" onClick={() => router.post(`/scans/${scan.id}/cancel`)}><Ban size={16} />{uz.scan.cancel}</Button>}{canManage && ['completed','failed','cancelled'].includes(scan.status) && <Button onClick={() => router.post(`/scans/${scan.id}/rerun`)}><RefreshCw size={16} />{uz.scan.rerun}</Button>}</div></div>
        <div className="scan-overview"><Card title={uz.scan.progress}><div className="scan-progress-number">{scan.progress}%</div><div className="progress-track progress-track-large"><i style={{ width: `${scan.progress}%` }} /></div><p className="body-muted">{scan.done_targets} / {scan.total_targets} · {current ?? uz.scan.statuses[scan.status]}</p></Card><Card title={uz.scan.openPorts}><div className="scan-progress-number">{scan.summary?.open_ports ?? 0}</div><p className="body-muted">{scan.summary?.hosts_up ?? 0} {uz.scan.targets.toLocaleLowerCase('uz')}</p></Card></div>
        <div className="scan-columns"><Card title={uz.scan.targets}><div className="scan-target-list">{scan.targets.map((target) => <div key={target.id} className="scan-target-row"><span className={`scan-state scan-state-${target.status}`}><Radar size={15} /></span><div><b>{target.asset.name}</b><small>{target.asset.ip_address ?? '—'}</small></div><span>{target.skip_reason ?? uz.scan.targetStatuses[target.status as keyof typeof uz.scan.targetStatuses] ?? target.status}</span></div>)}</div></Card><Card title={uz.scan.logs}><div className="scan-console" role="log" aria-live="polite">{logs.map((log) => <div className={`scan-log scan-log-${log.level}`} key={log.id}><time>{new Intl.DateTimeFormat('uz-UZ',{hour:'2-digit',minute:'2-digit',second:'2-digit'}).format(new Date(log.created_at))}</time><span>{log.message}</span></div>)}</div></Card></div>
    </div></AppShell>;
}
