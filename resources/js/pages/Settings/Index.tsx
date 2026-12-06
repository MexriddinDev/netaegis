import { useState } from 'react';
import { useForm } from '@inertiajs/react';
import { Building2, Bell, Radar, ShieldCheck } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { Modal } from '@/components/ui/Modal';
import { Segmented } from '@/components/ui/Segmented';
import { Switch } from '@/components/ui/Switch';
import { uz } from '@/locales/uz';

type Settings = { org_name: string; allow_public_scan: boolean; sla_days: { critical: number; high: number; medium: number; low: number }; scan_mode: 'simulated' | 'real'; scan_concurrency: number; scan_timeout: number; email_notifications: boolean };
type Tab = 'organization' | 'sla' | 'scanner' | 'notifications';
const tabs: Array<{ id: Tab; icon: typeof Building2; label: string }> = [
    { id: 'organization', icon: Building2, label: uz.settings.tabs.organization },
    { id: 'sla', icon: ShieldCheck, label: uz.settings.tabs.sla },
    { id: 'scanner', icon: Radar, label: uz.settings.tabs.scanner },
    { id: 'notifications', icon: Bell, label: uz.settings.tabs.notifications },
];

export default function Index({ settings }: { settings: Settings }) {
    const form = useForm(settings);
    const [tab, setTab] = useState<Tab>('organization');
    const [pendingMode, setPendingMode] = useState<Settings['scan_mode'] | null>(null);
    const [confirmPublic, setConfirmPublic] = useState(false);
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.patch('/settings'); };
    const selectPublicScan = (enabled: boolean) => { if (enabled) setConfirmPublic(true); else form.setData('allow_public_scan', false); };

    return <AppShell title={uz.navigation.settings}><div className="page-shell">
        <div><h1 className="page-title">{uz.settings.title}</h1><p className="body-muted">{uz.settings.description}</p></div>
        <form className="settings-layout" onSubmit={submit}>
            <nav className="settings-tabs" aria-label={uz.settings.title}>{tabs.map(({ id, icon: Icon, label }) => <button type="button" key={id} className={tab === id ? 'settings-tab is-active' : 'settings-tab'} aria-current={tab === id ? 'page' : undefined} onClick={() => setTab(id)}><Icon size={17} />{label}</button>)}</nav>
            <Card className="settings-panel">
                <div className="settings-panel-heading"><h2>{tabs.find((item) => item.id === tab)?.label}</h2><p>{uz.settings.tabDescriptions[tab]}</p></div>
                {tab === 'organization' && <label>{uz.settings.orgName}<input required maxLength={160} value={form.data.org_name} onChange={(e) => form.setData('org_name', e.target.value)} /></label>}
                {tab === 'sla' && <><fieldset className="sla-fields"><legend>{uz.settings.sla}</legend>{(['critical', 'high', 'medium', 'low'] as const).map((severity) => <label key={severity}><span>{uz.findings.severities[severity]}</span><div className="sla-input-unit"><input type="number" min={1} max={365} value={form.data.sla_days[severity]} onChange={(e) => form.setData('sla_days', { ...form.data.sla_days, [severity]: Number(e.target.value) })} /><span>{uz.settings.days}</span></div></label>)}</fieldset><p className="body-muted">{uz.settings.slaHelp}</p></>}
                {tab === 'scanner' && <div className="settings-fields">
                    <div><span className="settings-field-label">{uz.settings.scanMode}</span><Segmented label={uz.settings.scanMode} value={form.data.scan_mode} onChange={(value) => value === 'real' ? setPendingMode('real') : form.setData('scan_mode', 'simulated')} options={[{ value: 'simulated', label: uz.scan.drivers.simulated }, { value: 'real', label: uz.scan.drivers.real }]} /></div>
                    {form.data.scan_mode === 'real' && <p className="warning-note">{uz.settings.realModeWarning}</p>}
                    <Switch checked={form.data.allow_public_scan} onCheckedChange={selectPublicScan} label={uz.settings.allowPublic} />
                    <p className="warning-note">{uz.settings.publicWarning}</p>
                    <label>{uz.settings.concurrency}<input type="number" min={1} max={64} value={form.data.scan_concurrency} onChange={(e) => form.setData('scan_concurrency', Number(e.target.value))} /></label>
                    <label>{uz.settings.timeout}<input type="number" min={0.5} max={5} step={0.5} value={form.data.scan_timeout} onChange={(e) => form.setData('scan_timeout', Number(e.target.value))} /></label>
                </div>}
                {tab === 'notifications' && <Switch checked={form.data.email_notifications} onCheckedChange={(value) => form.setData('email_notifications', value)} label={uz.settings.emailNotifications} />}
                {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
                <div className="form-actions"><Button variant="primary" type="submit" loading={form.processing}>{uz.settings.save}</Button></div>
            </Card>
        </form>
        <Modal open={pendingMode !== null} onOpenChange={(open) => { if (!open) setPendingMode(null); }} title={uz.settings.realModeConfirm} description={uz.settings.realModeWarning} size="sm" footer={<><Button onClick={() => setPendingMode(null)}>{uz.actions.cancel}</Button><Button variant="danger" onClick={() => { form.setData('scan_mode', 'real'); setPendingMode(null); }}>{uz.uiGallery.confirm}</Button></>}><p>{uz.settings.authorizedUseOnly}</p></Modal>
        <Modal open={confirmPublic} onOpenChange={setConfirmPublic} title={uz.settings.allowPublic} description={uz.settings.publicWarning} size="sm" footer={<><Button onClick={() => setConfirmPublic(false)}>{uz.actions.cancel}</Button><Button variant="danger" onClick={() => { form.setData('allow_public_scan', true); setConfirmPublic(false); }}>{uz.uiGallery.confirm}</Button></>}><p>{uz.settings.authorizedUseOnly}</p></Modal>
    </div></AppShell>;
}
