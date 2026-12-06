import { useForm } from '@inertiajs/react';
import { AppShell } from '@/components/layout/AppShell';
import { Card } from '@/components/ui/Card';
import { Button } from '@/components/ui/Button';
import { uz } from '@/locales/uz';

type Settings = { org_name: string; allow_public_scan: boolean; sla_days: { critical: number; high: number; medium: number; low: number } };
export default function Index({ settings }: { settings: Settings }) {
    const form = useForm(settings);
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.patch('/settings'); };
    return <AppShell title={uz.navigation.settings}><div className="page-shell"><h1 className="page-title">{uz.settings.title}</h1><p className="body-muted">{uz.settings.description}</p><Card className="profile-form-card"><form onSubmit={submit}>
        <label>{uz.settings.orgName}<input required value={form.data.org_name} onChange={(e) => form.setData('org_name',e.target.value)} /></label>
        <label className="checkbox-label"><input type="checkbox" checked={form.data.allow_public_scan} onChange={(e) => form.setData('allow_public_scan',e.target.checked)} />{uz.settings.allowPublic}</label>
        <p className="warning-note">{uz.settings.publicWarning}</p>
        <fieldset className="sla-fields"><legend>{uz.settings.sla}</legend>{(['critical','high','medium','low'] as const).map((severity) => <label key={severity}><span>{uz.findings.severities[severity]}</span><input type="number" min={1} max={365} value={form.data.sla_days[severity]} onChange={(e) => form.setData('sla_days',{ ...form.data.sla_days,[severity]:Number(e.target.value) })} /></label>)}</fieldset>
        {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
        <div className="form-actions"><Button variant="primary" type="submit" loading={form.processing}>{uz.settings.save}</Button></div>
    </form></Card></div></AppShell>;
}
