import { useMemo, useState } from 'react';
import { Link, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { EmptyState } from '@/components/ui/EmptyState';
import { uz } from '@/locales/uz';

type AuditRow = { id: number; code: string; title: string; status: keyof typeof uz.audits.statuses; lead: { name: string }; assets_count: number; controls_count: number };
type AssetOption = { id: number; name: string; ip_address: string | null };
type ControlOption = { id: number; code: string; category: string; title: string; severity_if_failed: keyof typeof uz.findings.severities };
type Page<T> = { data: T[] };
const steps = ['basic', 'scope', 'controls', 'team', 'review'] as const;

export default function Index({ audits, assets, leads, controls, members }: { audits: Page<AuditRow>; assets: AssetOption[]; leads: Array<{ id: number; name: string }>; controls: ControlOption[]; members: Array<{ id: number; name: string; role: keyof typeof uz.roles }> }) {
    const [open, setOpen] = useState(false);
    const [step, setStep] = useState(0);
    const [wizardError, setWizardError] = useState('');
    const form = useForm({ title: '', description: '', standard: 'cis', lead_id: String(leads[0]?.id ?? ''), start_date: new Date().toISOString().slice(0,10), end_date: '', scope_description: '', asset_ids: [] as number[], control_ids: controls.map((control) => control.id), member_ids: [] as number[] });
    const categories = useMemo(() => [...new Set(controls.map((control) => control.category))], [controls]);
    const stepNames = [uz.audits.wizardBasic, uz.audits.wizardScope, uz.audits.wizardControls, uz.audits.wizardTeam, uz.audits.wizardReview];
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.post('/audits', { onSuccess: () => { setOpen(false); setStep(0); form.reset(); } }); };
    const next = () => {
        if (step === 0 && (!form.data.title.trim() || !form.data.standard || !form.data.lead_id)) { setWizardError(uz.audits.wizardRequired); return; }
        if (step === 1 && form.data.asset_ids.length === 0) { setWizardError(uz.audits.wizardRequired); return; }
        if (step === 3 && (!form.data.start_date || !form.data.end_date || form.data.end_date < form.data.start_date)) { setWizardError(uz.audits.wizardRequired); return; }
        setWizardError('');
        setStep((current) => Math.min(4, current + 1));
    };
    const toggleId = (field: 'asset_ids' | 'member_ids' | 'control_ids', id: number, checked: boolean) => form.setData(field, checked ? [...form.data[field], id] : form.data[field].filter((value) => value !== id));

    return <AppShell title={uz.navigation.audits}><div className="page-shell">
        <div className="dashboard-heading"><div><h1 className="page-title">{uz.audits.title}</h1><p className="body-muted">{uz.audits.description}</p></div><Button variant="primary" onClick={() => { setStep(0); setOpen(true); }}><Plus size={17} />{uz.audits.add}</Button></div>
        <Card>{audits.data.length === 0 ? <EmptyState title={uz.audits.noAudits} description={uz.audits.description} action={<Button onClick={() => setOpen(true)}><Plus size={16} />{uz.audits.add}</Button>} /> : <div className="table-scroll"><table className="data-table"><thead><tr><th>{uz.audits.titleField}</th><th>{uz.audits.status}</th><th>{uz.audits.lead}</th><th>{uz.audits.assets}</th><th>{uz.audits.controls}</th></tr></thead><tbody>{audits.data.map((audit) => <tr key={audit.id}><td><Link href={`/audits/${audit.id}`}><b>{audit.title}</b></Link><small className="audit-code">{audit.code}</small></td><td>{uz.audits.statuses[audit.status] ?? audit.status}</td><td>{audit.lead?.name}</td><td>{audit.assets_count}</td><td>{audit.controls_count}</td></tr>)}</tbody></table></div>}</Card>
        {open && <div className="command-overlay"><section className="asset-modal audit-modal" role="dialog" aria-modal="true" aria-labelledby="audit-form-title"><h2 id="audit-form-title">{uz.audits.add}</h2>
            <ol className="wizard-steps">{steps.map((item, index) => <li key={item} className={index === step ? 'wizard-step-active' : index < step ? 'wizard-step-done' : ''}><span>{index + 1}</span>{stepNames[index]}</li>)}</ol>
            <form onSubmit={submit}>
                {step === 0 && <div className="wizard-panel"><label>{uz.audits.titleField}<input required value={form.data.title} onChange={(event) => form.setData('title', event.target.value)} /></label><label>{uz.audits.description}<textarea value={form.data.description} onChange={(event) => form.setData('description', event.target.value)} /></label><label>{uz.audits.standard}<select value={form.data.standard} onChange={(event) => form.setData('standard', event.target.value)}>{Object.entries(uz.audits.standards).map(([key, label]) => <option key={key} value={key}>{label}</option>)}</select></label><label>{uz.audits.lead}<select required value={form.data.lead_id} onChange={(event) => form.setData('lead_id', event.target.value)}>{leads.map((lead) => <option key={lead.id} value={lead.id}>{lead.name}</option>)}</select></label></div>}
                {step === 1 && <div className="wizard-panel"><div className="wizard-select-all"><b>{uz.audits.assets}: {form.data.asset_ids.length}</b><button type="button" onClick={() => form.setData('asset_ids', form.data.asset_ids.length === assets.length ? [] : assets.map((asset) => asset.id))}>{form.data.asset_ids.length === assets.length ? uz.audits.clearSelection : uz.audits.selectAll}</button></div><fieldset className="asset-picker"><legend>{uz.audits.assets}</legend>{assets.map((asset) => <label className="checkbox-label" key={asset.id}><input type="checkbox" checked={form.data.asset_ids.includes(asset.id)} onChange={(event) => toggleId('asset_ids', asset.id, event.target.checked)} />{asset.name}<small>{asset.ip_address}</small></label>)}</fieldset><label>{uz.audits.scope}<textarea value={form.data.scope_description} onChange={(event) => form.setData('scope_description', event.target.value)} /></label></div>}
                {step === 2 && <div className="wizard-panel"><div className="wizard-select-all"><b>{uz.audits.controls}: {form.data.control_ids.length} / {controls.length}</b><button type="button" onClick={() => form.setData('control_ids', form.data.control_ids.length === controls.length ? [] : controls.map((control) => control.id))}>{form.data.control_ids.length === controls.length ? uz.audits.clearSelection : uz.audits.selectAll}</button></div><div className="control-picker">{categories.map((category) => { const items = controls.filter((control) => control.category === category); const selected = items.filter((control) => form.data.control_ids.includes(control.id)).length; return <section key={category}><h3>{category}<small>{selected}/{items.length}</small></h3>{items.map((control) => <label className="checkbox-label" key={control.id}><input type="checkbox" checked={form.data.control_ids.includes(control.id)} onChange={(event) => toggleId('control_ids', control.id, event.target.checked)} /><code>{control.code}</code>{control.title}<small>{uz.findings.severities[control.severity_if_failed]}</small></label>)}</section>; })}</div></div>}
                {step === 3 && <div className="wizard-panel"><div className="audit-dates"><label>{uz.audits.start}<input type="date" required value={form.data.start_date} onChange={(event) => form.setData('start_date', event.target.value)} /></label><label>{uz.audits.end}<input type="date" required min={form.data.start_date} value={form.data.end_date} onChange={(event) => form.setData('end_date', event.target.value)} /></label></div><fieldset className="asset-picker"><legend>{uz.audits.members}</legend>{members.map((member) => <label className="checkbox-label" key={member.id}><input type="checkbox" checked={form.data.member_ids.includes(member.id)} onChange={(event) => toggleId('member_ids', member.id, event.target.checked)} />{member.name}<small>{uz.roles[member.role]}</small></label>)}</fieldset></div>}
                {step === 4 && <div className="wizard-panel audit-review"><h3>{form.data.title}</h3><p>{uz.audits.standards[form.data.standard as keyof typeof uz.audits.standards]} · {leads.find((lead) => String(lead.id) === form.data.lead_id)?.name}</p><p>{form.data.asset_ids.length} {uz.audits.assets.toLocaleLowerCase('uz')} · {form.data.control_ids.length} {uz.audits.controls.toLocaleLowerCase('uz')}</p><p>{form.data.start_date} — {form.data.end_date}</p><p>{form.data.member_ids.length} {uz.audits.members.toLocaleLowerCase('uz')}</p></div>}
                {wizardError && <p className="form-error" role="alert">{wizardError}</p>}{Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
                <div className="form-actions"><Button type="button" onClick={() => step === 0 ? setOpen(false) : setStep((current) => current - 1)}>{step === 0 ? uz.actions.cancel : uz.audits.back}</Button>{step < 4 ? <Button type="button" variant="primary" onClick={next}>{uz.audits.next}</Button> : <Button type="submit" variant="primary" loading={form.processing}>{uz.audits.confirmCreate}</Button>}</div>
            </form>
        </section></div>}
    </div></AppShell>;
}
