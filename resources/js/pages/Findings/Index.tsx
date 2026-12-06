import { useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { SeverityBadge } from '@/components/ui/SeverityBadge';
import { StatusBadge } from '@/components/ui/StatusBadge';
import { SlaCountdown } from '@/components/ui/SlaCountdown';
import { uz } from '@/locales/uz';
import { calculateCvss, severityFromCvss } from '@/lib/cvss';

type Finding = { id: number; code: string; title: string; severity: keyof typeof uz.findings.severities; status: keyof typeof uz.findings.statuses; due_date: string | null; assets: Array<{ id: number; name: string }>; assignee: { name: string } | null };
type CvssValues = { AV: 'N' | 'A' | 'L' | 'P'; AC: 'L' | 'H'; PR: 'N' | 'L' | 'H'; UI: 'N' | 'R'; S: 'U' | 'C'; C: 'H' | 'L' | 'N'; I: 'H' | 'L' | 'N'; A: 'H' | 'L' | 'N' };
const cvssDefault: CvssValues = { AV: 'N', AC: 'L', PR: 'N', UI: 'N', S: 'U', C: 'H', I: 'H', A: 'H' };
const cvssOptions: { [K in keyof CvssValues]: readonly CvssValues[K][] } = { AV: ['N', 'A', 'L', 'P'], AC: ['L', 'H'], PR: ['N', 'L', 'H'], UI: ['N', 'R'], S: ['U', 'C'], C: ['H', 'L', 'N'], I: ['H', 'L', 'N'], A: ['H', 'L', 'N'] };
const cvssVector = (values: CvssValues) => `CVSS:3.1/${Object.entries(values).map(([key, value]) => `${key}:${value}`).join('/')}`;
export default function Index({ findings, filters, assets, engineers, canCreate, isEngineer }: { findings: { data: Finding[] }; filters: Record<string, string | boolean | undefined>; assets: Array<{ id: number; name: string }>; engineers: Array<{ id: number; name: string }>; canCreate: boolean; isEngineer: boolean }) {
    const [open, setOpen] = useState(false);
    const [cvss, setCvss] = useState(cvssDefault);
    const form = useForm({ title: '', description: '', impact: '', recommendation: '', remediation_plan: '', severity: 'critical', cvss_vector: cvssVector(cvssDefault), cve_ids: '', cwe: '', due_date: '', assignee_id: '', asset_id: String(assets[0]?.id ?? '') });
    const setMetric = <Key extends keyof CvssValues>(key: Key, value: CvssValues[Key]) => { const next = { ...cvss, [key]: value }; setCvss(next); const vector = cvssVector(next); form.setData((data) => ({ ...data, cvss_vector: vector, severity: severityFromCvss(calculateCvss(vector)) })); };
    const currentScore = form.data.cvss_vector ? calculateCvss(form.data.cvss_vector) : null;
    const cvssLabel = (key: keyof CvssValues, value: string) => (uz.findings.cvssChoices[key] as Record<string, string>)[value];
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.post('/findings', { onSuccess: () => { form.reset(); setCvss(cvssDefault); setOpen(false); } }); };
    const filter = (key: string, value: string) => router.get('/findings', { ...filters, [key]: value || undefined }, { preserveState: true, replace: true });
    return <AppShell title={uz.navigation.findings}><div className="page-shell"><div className="dashboard-heading"><div><h1 className="page-title">{uz.findings.title}</h1><p className="body-muted">{uz.findings.description}</p></div>{canCreate && <Button variant="primary" onClick={() => { form.reset(); setCvss(cvssDefault); setOpen(true); }}><Plus size={17} />{uz.findings.add}</Button>}</div>
        <Card><div className="filter-row">{isEngineer && <label className="checkbox-label"><input type="checkbox" checked={filters.mine === true || filters.mine === '1' || filters.mine === 'true'} onChange={(event) => router.get('/findings', { ...filters, mine: event.target.checked ? '1' : '0' }, { preserveState: true, replace: true })} />{uz.findings.mine}</label>}<label>{uz.findings.severity}<select value={String(filters.severity ?? '')} onChange={(e) => filter('severity',e.target.value)}><option value="">—</option>{Object.entries(uz.findings.severities).map(([key,label]) => <option value={key} key={key}>{label}</option>)}</select></label><label>{uz.findings.status}<select value={String(filters.status ?? '')} onChange={(e) => filter('status',e.target.value)}><option value="">—</option>{Object.entries(uz.findings.statuses).map(([key,label]) => <option value={key} key={key}>{label}</option>)}</select></label></div>
            {findings.data.length === 0 ? <EmptyState title={uz.findings.empty} description={uz.findings.description} /> : <div className="table-scroll"><table className="data-table"><thead><tr><th>{uz.findings.name}</th><th>{uz.findings.severity}</th><th>{uz.findings.status}</th><th>{uz.findings.asset}</th><th>{uz.findings.assignee}</th><th>{uz.findings.due}</th></tr></thead><tbody>{findings.data.map((finding) => <tr key={finding.id}><td><Link href={`/findings/${finding.id}`}><b>{finding.title}</b></Link><small className="audit-code">{finding.code}</small></td><td><SeverityBadge severity={finding.severity} /></td><td><StatusBadge status={finding.status} /></td><td>{finding.assets.map((asset) => asset.name).join(', ') || '—'}</td><td>{finding.assignee?.name ?? '—'}</td><td><SlaCountdown dueDate={finding.due_date} status={finding.status} /></td></tr>)}</tbody></table></div>}
        </Card>
        {open && <div className="command-overlay"><section className="asset-modal" role="dialog" aria-modal="true" aria-labelledby="finding-form-title"><h2 id="finding-form-title">{uz.findings.add}</h2><form onSubmit={submit}>
            <label>{uz.findings.name}<input required value={form.data.title} onChange={(e) => form.setData('title',e.target.value)} /></label>
            <label>{uz.findings.descriptionField}<textarea required value={form.data.description} onChange={(e) => form.setData('description',e.target.value)} /></label>
            <label>{uz.findings.impact}<textarea value={form.data.impact} onChange={(e) => form.setData('impact',e.target.value)} /></label>
            <label>{uz.findings.recommendation}<textarea required value={form.data.recommendation} onChange={(e) => form.setData('recommendation',e.target.value)} /></label>
            <label>{uz.findings.remediationPlan}<textarea value={form.data.remediation_plan} onChange={(e) => form.setData('remediation_plan',e.target.value)} /></label>
            <fieldset className="cvss-fieldset"><legend>{uz.findings.cvss}</legend><div className="cvss-grid">{(Object.keys(cvssOptions) as Array<keyof CvssValues>).map((key) => <label key={key}>{uz.findings.cvssMetrics[key]}<select value={cvss[key]} onChange={(event) => setMetric(key, event.target.value as CvssValues[typeof key])}>{cvssOptions[key].map((value) => <option key={value} value={value}>{cvssLabel(key, value)}</option>)}</select></label>)}</div><p className="cvss-score">{currentScore === null ? uz.findings.cvssNotCalculated : `${currentScore.toFixed(1)} / 10 · ${uz.findings.severities[form.data.severity as keyof typeof uz.findings.severities]}`}</p><code>{form.data.cvss_vector || uz.findings.manualSeverity}</code></fieldset>
            <label>{uz.findings.severity}<select value={form.data.severity} onChange={(e) => form.setData((data) => ({ ...data, severity: e.target.value, cvss_vector: '' }))}>{Object.entries(uz.findings.severities).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select></label>
            <label>{uz.findings.assignee}<select value={form.data.assignee_id} onChange={(e) => form.setData('assignee_id',e.target.value)}><option value="">—</option>{engineers.map((user) => <option key={user.id} value={user.id}>{user.name}</option>)}</select></label>
            <label>{uz.findings.due}<input type="date" value={form.data.due_date} onChange={(e) => form.setData('due_date',e.target.value)} /></label>
            <label>{uz.findings.cve}<input placeholder={uz.findings.cvePlaceholder} value={form.data.cve_ids} onChange={(e) => form.setData('cve_ids',e.target.value)} /></label>
            <label>{uz.findings.cwe}<input placeholder={uz.findings.cwePlaceholder} value={form.data.cwe} onChange={(e) => form.setData('cwe',e.target.value)} /></label>
            <label>{uz.findings.asset}<select required value={form.data.asset_id} onChange={(e) => form.setData('asset_id',e.target.value)}>{assets.map((asset) => <option key={asset.id} value={asset.id}>{asset.name}</option>)}</select></label>
            {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
            <div className="form-actions"><Button type="button" onClick={() => setOpen(false)}>{uz.actions.cancel}</Button><Button type="submit" variant="primary" loading={form.processing}>{uz.actions.save}</Button></div>
        </form></section></div>}
    </div></AppShell>;
}
