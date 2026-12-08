import { Link, usePage } from '@inertiajs/react';
import { AlarmClock, ArrowRight, ClipboardCheck, Flame, Plus, Radar, ScanSearch, Server, ShieldAlert } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { ScoreRing } from '@/components/charts/ScoreRing';
import { Area, AreaChart, CartesianGrid, Cell, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { uz } from '@/locales/uz';
import type { SharedProps } from '@/types';
import { formatUzDate } from '@/lib/format';
import { formatRelativeUz } from '@/lib/format';
import { AssetIcon } from '@/components/ui/AssetIcon';
import { SlaCountdown } from '@/components/ui/SlaCountdown';
import { Timeline } from '@/components/ui/Timeline';
import { Avatar } from '@/components/ui/Avatar';

interface DashboardMetrics {
    score: number;
    grade: string;
    activeAssets: number;
    openFindings: number;
    criticalHigh: number;
    overdue: number;
    newFindings: number;
    criticalHighOpened7d: number;
    criticalHighClosed7d: number;
    oldestOverdueDays: number;
    scannedAssets: number;
    totalAssets: number;
    lastScannedAt: string | null;
}

interface DashboardProps extends SharedProps {
    metrics: DashboardMetrics | null;
    trend: Array<{ day: string; open: number; created: number; closed: number }>;
    severity: Array<{ severity: keyof typeof uz.findings.severities; total: number }>;
    riskyAssets: Array<{ id: number; name: string; type: keyof typeof uz.assets.types; ip_address: string | null; criticality: number; findings_count: number }>;
    audits: Array<{ id: number; title: string; status: string; checked_controls: number; controls_count: number; start_date: string; end_date: string }>;
    dueSoon: Array<{ id: number; code: string; title: string; severity: keyof typeof uz.findings.severities; due_date: string; assignee: { name: string } | null }>;
    recentActivity: Array<{ id: number; action: string; subject_type: string | null; subject_id: number | null; created_at: string; user: { name: string } | null }>;
    recentScans: Array<{ id: number; name: string; status: keyof typeof uz.scan.statuses; targets_count: number; summary: { findings_new?: number } | null; created_at: string }>;
    myFindings: Array<{ id: number; code: string; title: string; severity: keyof typeof uz.findings.severities; status: keyof typeof uz.findings.statuses; due_date: string | null }>;
    dueSoonCount: number;
}

function greeting(hour: number): string {
    if (hour >= 5 && hour < 11) return uz.dashboard.greetingMorning;
    if (hour >= 11 && hour < 17) return uz.dashboard.greetingDay;
    if (hour >= 17 && hour < 22) return uz.dashboard.greetingEvening;
    return uz.dashboard.greetingNight;
}

export default function Dashboard({ metrics, trend, severity, riskyAssets, audits, dueSoon, recentActivity, recentScans, myFindings, dueSoonCount }: DashboardProps) {
    const { props } = usePage<DashboardProps>();
    const name = props.auth.user?.name.split(' ')[0] ?? '';
    const isEngineer = props.auth.user?.role === 'engineer';
    const canViewAssets = Boolean(props.can.assets && typeof props.can.assets === 'object' && props.can.assets.view);
    const canViewAudits = Boolean(props.can.audits && typeof props.can.audits === 'object' && props.can.audits.view);
    const canViewScans = Boolean(props.can.scans && typeof props.can.scans === 'object' && props.can.scans.view);
    const now = new Date();
    const dateText = formatUzDate(now);
    const actionName = (action: string) => (uz.activity.actionNames as Record<string, string>)[action] ?? action.replaceAll('_', ' ');
    const subjectUrl = (subjectType: string | null, id: number | null): string | null => {
        if (!subjectType || id === null) return null;
        return subjectType.endsWith('\\Finding') ? `/findings/${id}` : subjectType.endsWith('\\Asset') ? (canViewAssets ? `/assets/${id}` : null) : subjectType.endsWith('\\Audit') ? (canViewAudits ? `/audits/${id}` : null) : subjectType.endsWith('\\Scan') ? (canViewScans ? `/scans/${id}` : null) : null;
    };

    return (
        <AppShell title={uz.navigation.dashboard}>
            <div className="page-shell dashboard-page">
                <div className="dashboard-heading">
                    <div><h1 className="page-title">{greeting(now.getHours())}{name ? `, ${name}` : ''}</h1><p className="body-muted">{dateText}. {dueSoonCount > 0 ? ` ${uz.dashboard.dueSoonCount.replace('{count}', String(dueSoonCount))}` : ` ${uz.dashboard.noDueSoon}`}</p></div>
                    <div className="dashboard-heading-actions">
                        {props.can.reports && typeof props.can.reports === 'object' && props.can.reports.create && <Link href="/reports/create" className="button button-secondary button-md"><ClipboardCheck size={17} />{uz.actions.createReport}</Link>}
                        {props.can.audits && typeof props.can.audits === 'object' && props.can.audits.create && <Link href="/audits/create" className="button button-primary button-md"><Plus size={17} />{uz.actions.createAudit}</Link>}
                    </div>
                </div>

                {!metrics || metrics.activeAssets === 0 ? (
                    <Card className="dashboard-empty-card">
                        <EmptyState
                            title={uz.empty.start}
                            description={uz.empty.startText}
                            action={canViewAssets && canViewAudits && canViewScans ? <div className="start-steps">
                                <Link href="/assets" className="start-step"><span><Server size={19} /></span><b>{uz.empty.stepAssets}</b><small>{uz.empty.stepAssetsText}</small><ArrowRight size={16} /></Link>
                                <Link href="/audits" className="start-step"><span><ClipboardCheck size={19} /></span><b>{uz.empty.stepAudit}</b><small>{uz.empty.stepAuditText}</small><ArrowRight size={16} /></Link>
                                <Link href="/scans/create" className="start-step"><span><Radar size={19} /></span><b>{uz.empty.stepScan}</b><small>{uz.empty.stepScanText}</small><ArrowRight size={16} /></Link>
                            </div> : undefined}
                        />
                    </Card>
                ) : (
                    <div className="dashboard-grid">
                        <Card title={uz.dashboard.score} className="score-panel"><ScoreRing score={metrics.score} grade={metrics.grade} label={uz.dashboard.score} /><p className="score-caption">{uz.dashboard.scoreBasis.replace('{assets}', String(metrics.activeAssets)).replace('{findings}', String(metrics.openFindings))}</p></Card>
                        <section className="kpi-grid" aria-label={uz.dashboard.metrics}>
                            <Link href="/findings" className="panel kpi-tile"><span className="kpi-topline">{uz.dashboard.openFindings}<i className="kpi-icon kpi-primary"><ShieldAlert size={18} /></i></span><strong>{metrics.openFindings}</strong><div className="kpi-severity" aria-label={uz.dashboard.severity}>{severity.map((item) => <i key={item.severity} className={`severity-${item.severity}`} style={{ width: `${metrics.openFindings ? item.total / metrics.openFindings * 100 : 0}%` }} />)}</div><small>{uz.dashboard.newOfOpen.replace('{count}', String(metrics.newFindings))}</small></Link>
                            <Link href="/findings?severity=critical,high" className="panel kpi-tile"><span className="kpi-topline">{uz.dashboard.criticalHigh}<i className="kpi-icon kpi-danger"><Flame size={18} /></i></span><strong className={metrics.criticalHigh > 0 ? 'kpi-danger-text' : 'kpi-success-text'}>{metrics.criticalHigh}</strong><small>{metrics.criticalHighOpened7d || metrics.criticalHighClosed7d ? uz.dashboard.weeklyTrend(metrics.criticalHighOpened7d, metrics.criticalHighClosed7d) : uz.dashboard.noWeeklyChange}</small></Link>
                            <Link href="/findings?overdue=1" className="panel kpi-tile"><span className="kpi-topline">{uz.dashboard.overdue}<i className="kpi-icon kpi-warning"><AlarmClock size={18} /></i></span><strong className={metrics.overdue > 0 ? 'kpi-danger-text' : 'kpi-success-text'}>{metrics.overdue}</strong><small>{metrics.overdue ? uz.dashboard.oldestOverdue.replace('{days}', String(metrics.oldestOverdueDays)) : uz.dashboard.allOnTime}</small></Link>
                            {canViewScans ? <Link href="/scans" className="panel kpi-tile"><span className="kpi-topline">{uz.dashboard.scannedAssets}<i className="kpi-icon kpi-accent"><ScanSearch size={18} /></i></span><strong>{metrics.scannedAssets} / {metrics.totalAssets}</strong><div className="kpi-progress"><i style={{ width: `${metrics.totalAssets ? metrics.scannedAssets / metrics.totalAssets * 100 : 0}%` }} /></div><small>{metrics.lastScannedAt ? `${uz.dashboard.lastScan} ${formatRelativeUz(new Date(metrics.lastScannedAt))}` : uz.dashboard.noScansYet}</small></Link> : <div className="panel kpi-tile"><span className="kpi-topline">{uz.dashboard.scannedAssets}<i className="kpi-icon kpi-accent"><ScanSearch size={18} /></i></span><strong>{metrics.scannedAssets} / {metrics.totalAssets}</strong><div className="kpi-progress"><i style={{ width: `${metrics.totalAssets ? metrics.scannedAssets / metrics.totalAssets * 100 : 0}%` }} /></div><small>{uz.dashboard.noScansYet}</small></div>}
                        </section>
                        <Card title={uz.dashboard.trend} className="dashboard-panel dashboard-trend chart-panel"><div className="chart-container"><ResponsiveContainer width="100%" height="100%"><AreaChart data={trend}><defs><linearGradient id="trend-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stopColor="var(--primary)" stopOpacity={0.18} /><stop offset="100%" stopColor="var(--primary)" stopOpacity={0} /></linearGradient></defs><CartesianGrid stroke="var(--line)" vertical={false} /><XAxis dataKey="day" tickFormatter={(value: string) => value.slice(5)} stroke="var(--ink-3)" fontSize={11} /><YAxis stroke="var(--ink-3)" fontSize={11} allowDecimals={false} /><Tooltip contentStyle={{ borderRadius: 10, borderColor: 'var(--line)', background: 'var(--surface)', color: 'var(--ink)' }} /><Area type="monotone" dataKey="created" name={uz.dashboard.opened} stroke="var(--primary)" strokeWidth={2} fill="url(#trend-fill)" /><Area type="monotone" dataKey="closed" name={uz.dashboard.closed} stroke="var(--accent)" strokeWidth={2} fill="transparent" /></AreaChart></ResponsiveContainer></div></Card>
                        <Card title={uz.dashboard.severity} className="dashboard-panel dashboard-severity chart-panel"><div className="severity-chart"><ResponsiveContainer width="60%" height={210}><PieChart><Pie data={severity} dataKey="total" nameKey="severity" innerRadius={55} outerRadius={82} paddingAngle={3}>{severity.map((item) => <Cell key={item.severity} fill={`var(--sev-${item.severity})`} />)}</Pie><Tooltip contentStyle={{ borderRadius: 10, borderColor: 'var(--line)', background: 'var(--surface)', color: 'var(--ink)' }} /></PieChart></ResponsiveContainer><div className="severity-legend">{severity.map((item) => <div key={item.severity}><i className={`severity-dot severity-${item.severity}`} /><span>{uz.findings.severities[item.severity]}</span><b>{item.total}</b></div>)}</div></div></Card>
                        {canViewAssets && <Card title={uz.dashboard.riskiestAssets} className="dashboard-panel dashboard-risks"><div className="dashboard-list">{riskyAssets.length ? riskyAssets.map((asset) => <Link key={asset.id} href={`/assets/${asset.id}`} className="dashboard-list-row"><AssetIcon type={asset.type} size={19} /><span><b>{asset.name}</b><small>{asset.ip_address ?? '—'} · {uz.assets.criticality} {asset.criticality}/5</small></span><strong>{asset.findings_count}</strong></Link>) : <p className="body-muted">{uz.empty.addFirstAsset}</p>}</div></Card>}
                        {isEngineer ? <Card title={uz.dashboard.myAssigned} className="dashboard-panel dashboard-audits"><div className="dashboard-list">{myFindings.length ? myFindings.map((finding) => <Link key={finding.id} href={`/findings/${finding.id}`} className="dashboard-list-row"><span><small>{finding.code} · {uz.findings.severities[finding.severity]}</small><b>{finding.title}</b><small>{finding.due_date ? `${uz.findings.due}: ${finding.due_date}` : uz.findings.noDueDate}</small></span></Link>) : <p className="body-muted">{uz.findings.noAssigned}</p>}</div></Card> : canViewAudits && <Card title={uz.dashboard.auditProgress} className="dashboard-panel dashboard-audits"><div className="dashboard-list">{audits.length ? audits.slice(0,3).map((audit) => <Link key={audit.id} href={`/audits/${audit.id}`} className="dashboard-list-row"><span><b>{audit.title}</b><small>{uz.audits.statuses[audit.status as keyof typeof uz.audits.statuses] ?? audit.status} · {audit.checked_controls}/{audit.controls_count}</small><i className="progress-track"><i style={{ width: `${audit.controls_count ? audit.checked_controls / audit.controls_count * 100 : 0}%` }} /></i></span><strong>{audit.controls_count ? Math.round(audit.checked_controls / audit.controls_count * 100) : 0}%</strong></Link>) : <p className="body-muted">{uz.empty.stepAuditText}</p>}</div></Card>}
                        <Card title={uz.dashboard.dueSoon} className="dashboard-panel dashboard-due"><div className="dashboard-list">{dueSoon.length ? dueSoon.map((finding) => <Link key={finding.id} href={`/findings/${finding.id}`} className="dashboard-list-row"><span><small>{finding.code} · {uz.findings.severities[finding.severity]}</small><b>{finding.title}</b><small>{finding.assignee?.name ?? uz.findings.unassigned}</small></span><SlaCountdown dueDate={finding.due_date} /></Link>) : <p className="body-muted">{uz.dashboard.noDueSoon}</p>}</div></Card>
                        <Card title={uz.dashboard.recentActivity} className="dashboard-panel dashboard-activity">{recentActivity.length ? <Timeline label={uz.dashboard.recentActivity} items={recentActivity.map((entry) => ({ id: entry.id, title: entry.user?.name ?? uz.appName, description: actionName(entry.action), date: entry.created_at, href: subjectUrl(entry.subject_type, entry.subject_id) ?? undefined, icon: <Avatar name={entry.user?.name ?? uz.appName} size="sm" /> }))} /> : <p className="body-muted">{uz.activity.empty}</p>}</Card>
                        {canViewScans && <Card title={uz.dashboard.recentScans} className="dashboard-panel dashboard-scans"><div className="dashboard-list">{recentScans.length ? recentScans.map((scan) => <Link key={scan.id} href={`/scans/${scan.id}`} className="dashboard-list-row"><span><b>{scan.name}</b><small>{uz.scan.statuses[scan.status]} · {scan.targets_count} · {scan.summary?.findings_new ?? 0} {uz.findings.title.toLocaleLowerCase('uz')}</small></span><Radar size={15} aria-hidden="true" /></Link>) : <p className="body-muted">{uz.scan.empty}</p>}</div></Card>}
                    </div>
                )}
            </div>
        </AppShell>
    );
}
