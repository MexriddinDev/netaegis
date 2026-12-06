import { Link, usePage } from '@inertiajs/react';
import { ArrowRight, ClipboardCheck, Plus, Radar, Server } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { EmptyState } from '@/components/ui/EmptyState';
import { ScoreRing } from '@/components/charts/ScoreRing';
import { Area, AreaChart, CartesianGrid, Cell, Pie, PieChart, ResponsiveContainer, Tooltip, XAxis, YAxis } from 'recharts';
import { uz } from '@/locales/uz';
import type { SharedProps } from '@/types';

interface DashboardMetrics {
    score: number;
    grade: string;
    activeAssets: number;
    openFindings: number;
    criticalHigh: number;
    overdue: number;
    scannedAssets: number;
    totalAssets: number;
}

interface DashboardProps extends SharedProps {
    metrics: DashboardMetrics | null;
    trend: Array<{ day: string; open: number; created: number; closed: number }>;
    severity: Array<{ severity: keyof typeof uz.findings.severities; total: number }>;
    riskyAssets: Array<{ id: number; name: string; ip_address: string | null; criticality: number; findings_count: number }>;
    audits: Array<{ id: number; title: string; status: string; checked_controls: number; controls_count: number; start_date: string; end_date: string }>;
}

function greeting(hour: number): string {
    if (hour >= 5 && hour < 11) return uz.dashboard.greetingMorning;
    if (hour >= 11 && hour < 17) return uz.dashboard.greetingDay;
    if (hour >= 17 && hour < 22) return uz.dashboard.greetingEvening;
    return uz.dashboard.greetingNight;
}

export default function Dashboard({ metrics, trend, severity, riskyAssets, audits }: DashboardProps) {
    const { props } = usePage<DashboardProps>();
    const name = props.auth.user?.name.split(' ')[0] ?? '';
    const now = new Date();
    const dateText = new Intl.DateTimeFormat('uz-UZ', { weekday: 'long', day: 'numeric', month: 'long' }).format(now);

    return (
        <AppShell title={uz.navigation.dashboard}>
            <div className="page-shell dashboard-page">
                <div className="dashboard-heading">
                    <div><h1 className="page-title">{greeting(now.getHours())}{name ? `, ${name}` : ''}</h1><p className="body-muted">{dateText}. {uz.dashboard.subtitle}</p></div>
                    <div className="dashboard-heading-actions">
                        <Link href="/reports/create" className="button button-secondary button-md"><ClipboardCheck size={17} />{uz.actions.createReport}</Link>
                        <Link href="/audits/create" className="button button-primary button-md"><Plus size={17} />{uz.actions.createAudit}</Link>
                    </div>
                </div>

                {!metrics || metrics.activeAssets === 0 ? (
                    <Card className="dashboard-empty-card">
                        <EmptyState
                            title={uz.empty.start}
                            description={uz.empty.startText}
                            action={<div className="start-steps">
                                <Link href="/assets" className="start-step"><span><Server size={19} /></span><b>{uz.empty.stepAssets}</b><small>{uz.empty.stepAssetsText}</small><ArrowRight size={16} /></Link>
                                <Link href="/audits" className="start-step"><span><ClipboardCheck size={19} /></span><b>{uz.empty.stepAudit}</b><small>{uz.empty.stepAuditText}</small><ArrowRight size={16} /></Link>
                                <Link href="/scans/create" className="start-step"><span><Radar size={19} /></span><b>{uz.empty.stepScan}</b><small>{uz.empty.stepScanText}</small><ArrowRight size={16} /></Link>
                            </div>}
                        />
                    </Card>
                ) : (
                    <div className="dashboard-grid">
                        <Card title={uz.dashboard.score} className="score-panel"><ScoreRing score={metrics.score} grade={metrics.grade} label={uz.dashboard.score} /><p className="score-caption">{uz.dashboard.scoreBasis.replace('{assets}', String(metrics.activeAssets)).replace('{findings}', String(metrics.openFindings))}</p></Card>
                        <section className="kpi-grid" aria-label={uz.dashboard.metrics}>
                            <Link href="/findings" className="panel kpi-tile"><span>{uz.dashboard.openFindings}</span><strong>{metrics.openFindings}</strong></Link>
                            <Link href="/findings?severity=critical,high" className="panel kpi-tile"><span>{uz.dashboard.criticalHigh}</span><strong>{metrics.criticalHigh}</strong></Link>
                            <Link href="/findings?overdue=1" className="panel kpi-tile"><span>{uz.dashboard.overdue}</span><strong>{metrics.overdue}</strong></Link>
                            <Link href="/scans" className="panel kpi-tile"><span>{uz.dashboard.scannedAssets}</span><strong>{metrics.scannedAssets} / {metrics.totalAssets}</strong></Link>
                        </section>
                        <Card title={uz.dashboard.trend} className="dashboard-panel chart-panel"><div className="chart-container"><ResponsiveContainer width="100%" height="100%"><AreaChart data={trend}><defs><linearGradient id="trend-fill" x1="0" y1="0" x2="0" y2="1"><stop offset="0%" stopColor="var(--primary)" stopOpacity={0.22} /><stop offset="100%" stopColor="var(--primary)" stopOpacity={0} /></linearGradient></defs><CartesianGrid stroke="var(--line)" vertical={false} /><XAxis dataKey="day" tickFormatter={(value: string) => value.slice(5)} stroke="var(--ink-3)" fontSize={11} /><YAxis stroke="var(--ink-3)" fontSize={11} allowDecimals={false} /><Tooltip contentStyle={{ borderRadius: 10, borderColor: 'var(--line)', background: 'var(--surface)', color: 'var(--ink)' }} /><Area type="monotone" dataKey="open" name={uz.dashboard.openFindings} stroke="var(--primary)" strokeWidth={2} fill="url(#trend-fill)" /></AreaChart></ResponsiveContainer></div></Card>
                        <Card title={uz.dashboard.severity} className="dashboard-panel chart-panel"><div className="severity-chart"><ResponsiveContainer width="60%" height={210}><PieChart><Pie data={severity} dataKey="total" nameKey="severity" innerRadius={55} outerRadius={82} paddingAngle={3}>{severity.map((item) => <Cell key={item.severity} fill={`var(--sev-${item.severity})`} />)}</Pie><Tooltip contentStyle={{ borderRadius: 10, borderColor: 'var(--line)', background: 'var(--surface)', color: 'var(--ink)' }} /></PieChart></ResponsiveContainer><div className="severity-legend">{severity.map((item) => <div key={item.severity}><i className={`severity-dot severity-${item.severity}`} /><span>{uz.findings.severities[item.severity]}</span><b>{item.total}</b></div>)}</div></div></Card>
                        <Card title={uz.dashboard.riskiestAssets} className="dashboard-panel"><div className="dashboard-list">{riskyAssets.length ? riskyAssets.map((asset) => <Link key={asset.id} href="/assets" className="dashboard-list-row"><span><b>{asset.name}</b><small>{asset.ip_address ?? '—'} · {uz.assets.criticality} {asset.criticality}/5</small></span><strong>{asset.findings_count}</strong></Link>) : <p className="body-muted">{uz.empty.addFirstAsset}</p>}</div></Card>
                        <Card title={uz.dashboard.auditProgress} className="dashboard-panel"><div className="dashboard-list">{audits.length ? audits.map((audit) => <Link key={audit.id} href={`/audits/${audit.id}`} className="dashboard-list-row"><span><b>{audit.title}</b><small>{uz.audits.statuses[audit.status as keyof typeof uz.audits.statuses] ?? audit.status}</small><i className="progress-track"><i style={{ width: `${audit.controls_count ? audit.checked_controls / audit.controls_count * 100 : 0}%` }} /></i></span><strong>{audit.controls_count ? Math.round(audit.checked_controls / audit.controls_count * 100) : 0}%</strong></Link>) : <p className="body-muted">{uz.empty.stepAuditText}</p>}</div></Card>
                    </div>
                )}
            </div>
        </AppShell>
    );
}
