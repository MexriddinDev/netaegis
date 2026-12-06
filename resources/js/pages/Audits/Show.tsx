import { useState } from 'react';
import { Link, router, useForm } from '@inertiajs/react';
import { ArrowLeft, Check, Radar } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

type Control = { id: number; code: string; category: string; title: string; description: string; guidance: string; severity_if_failed: string; pivot: { id: number; status: keyof typeof uz.audits.controlStatuses; note: string | null; finding_id: number | null } };
type Audit = { id: number; code: string; title: string; status: keyof typeof uz.audits.statuses; standard: keyof typeof uz.audits.standards; scope_description: string | null; start_date: string; end_date: string; final_score: number | null; assets: Array<{ id: number; name: string; ip_address: string | null }>; controls: Control[] };

type Evidence = Array<{ id: number; name: string; size: number; uploaded_by: string | null; download_url: string }>
export default function Show({ audit, controlEvidence, canUpdate }: { audit: Audit; controlEvidence: Record<number, Evidence>; canUpdate: boolean }) {
    const completed = audit.controls.filter((control) => control.pivot.status !== 'not_checked').length;
    const nextStatus = ({ planned: 'in_progress', in_progress: 'reporting', reporting: 'completed', completed: 'archived' } as const)[audit.status as 'planned' | 'in_progress' | 'reporting' | 'completed'];
    const nextActions: Partial<Record<keyof typeof uz.audits.statuses, string>> = { in_progress: uz.audits.begin, reporting: uz.audits.reportStage, completed: uz.audits.complete, archived: uz.audits.archive };
    const nextStatusLabel = nextStatus ? nextActions[nextStatus] : undefined;
    return <AppShell title={uz.navigation.audits}><div className="page-shell">
        <Link href="/audits" className="back-link"><ArrowLeft size={16} />{uz.navigation.audits}</Link>
        <div className="dashboard-heading audit-heading"><div><span className="audit-code">{audit.code} · {uz.audits.standards[audit.standard]}</span><h1 className="page-title">{audit.title}</h1><p className="body-muted">{uz.audits.statuses[audit.status]} · {audit.start_date} — {audit.end_date}</p>{audit.final_score !== null && audit.final_score !== undefined && <p className="body-muted">{uz.audits.finalScore}: {audit.final_score} / 100</p>}</div><div className="dashboard-heading-actions">{canUpdate && audit.status === 'in_progress' && <Link className="button button-secondary" href={`/scans/create?audit_id=${audit.id}`}><Radar size={16} />{uz.actions.newScan}</Link>}{canUpdate && nextStatus && <Button variant="primary" onClick={() => router.patch(`/audits/${audit.id}/status`, { status: nextStatus }, { preserveScroll: true })}>{nextStatusLabel}</Button>}</div></div>
        <Card title={uz.audits.checklist} action={<span>{completed}/{audit.controls.length} · {uz.audits.progress}</span>}>
            <div className="checklist-list">{audit.controls.map((control) => <ControlRow key={control.id} control={control} assets={audit.assets} evidence={controlEvidence[control.pivot.id] ?? []} canUpdate={canUpdate} />)}</div>
        </Card>
    </div></AppShell>;
}

function ControlRow({ control, assets, evidence, canUpdate }: { control: Control; assets: Audit['assets']; evidence: Evidence; canUpdate: boolean }) {
    const [note, setNote] = useState(control.pivot.note ?? '');
    const [status, setStatus] = useState(control.pivot.status);
    const [showFindingForm, setShowFindingForm] = useState(false);
    const findingForm = useForm({ asset_ids: [] as number[] });
    const evidenceForm = useForm<{ file: File | null }>({ file: null });
    const save = (nextStatus = status, nextNote = note) => router.patch(`/audit-controls/${control.pivot.id}`, { status: nextStatus, note: nextNote }, { preserveScroll: true });
    return <article className="checklist-row"><div className="checklist-main"><span className="control-code">{control.code}</span><h3>{control.title}</h3><small>{control.category} · {control.severity_if_failed}</small><p className="control-guidance">{control.description}</p><details className="control-guidance-details"><summary>{uz.audits.guidance}</summary><p>{control.guidance}</p></details></div><div className="checklist-edit"><select aria-label={control.code} value={status} disabled={!canUpdate} onChange={(event) => { const value = event.target.value as keyof typeof uz.audits.controlStatuses; setStatus(value); save(value); }}>{Object.entries(uz.audits.controlStatuses).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select><textarea aria-label={`${uz.audits.note}: ${control.code}`} placeholder={uz.audits.note} value={note} disabled={!canUpdate} onChange={(event) => setNote(event.target.value)} onBlur={() => save()} /><button className="button button-ghost button-sm" disabled={!canUpdate} onClick={() => save()} aria-label={`${uz.audits.save}: ${control.code}`}><Check size={15} />{uz.audits.save}</button><div className="control-evidence">{evidence.map((file) => <a key={file.id} href={file.download_url}>{file.name}</a>)}</div>{canUpdate && <form onSubmit={(event) => { event.preventDefault(); if (evidenceForm.data.file) evidenceForm.post(`/audit-controls/${control.pivot.id}/evidence`, { forceFormData: true, preserveScroll: true, onSuccess: () => evidenceForm.reset() }); }}><label>{uz.audits.uploadEvidence}<input required type="file" accept=".pdf,.png,.jpg,.jpeg,.txt,.csv,.docx,.xlsx,.log" onChange={(event) => evidenceForm.setData('file',event.target.files?.[0] ?? null)} /></label><Button type="submit" size="sm" variant="secondary" loading={evidenceForm.processing}>{uz.audits.attachEvidence}</Button></form>}{control.pivot.finding_id ? <Link href={`/findings/${control.pivot.finding_id}`} className="text-link">{uz.audits.linkedFinding}</Link> : ['partial','non_compliant'].includes(status) && <><button className="button button-secondary button-sm" onClick={() => setShowFindingForm((value) => !value)}>{uz.audits.createFinding}</button>{showFindingForm && <form className="checklist-finding-form" onSubmit={(event) => { event.preventDefault(); findingForm.post(`/audit-controls/${control.pivot.id}/findings`, { preserveScroll: true }); }}><label>{uz.audits.affectedAssets}<select multiple value={findingForm.data.asset_ids.map(String)} onChange={(event) => findingForm.setData('asset_ids',Array.from(event.target.selectedOptions, (option) => Number(option.value)))}>{assets.map((asset) => <option key={asset.id} value={asset.id}>{asset.name} · {asset.ip_address ?? '—'}</option>)}</select></label>{Object.values(findingForm.errors).map((error) => <p className="form-error" key={error}>{error}</p>)}<Button type="submit" size="sm" variant="primary" loading={findingForm.processing}>{uz.actions.save}</Button></form>}</>}</div></article>;
}
