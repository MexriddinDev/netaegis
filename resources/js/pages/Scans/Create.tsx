import { router, useForm } from '@inertiajs/react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { uz } from '@/locales/uz';

type AssetOption = { id: number; name: string; type: string; ip_address: string | null; scan_authorized: boolean; criticality: number };
type AuditOption = { id: number; code: string; title: string };
export default function Create({ assets, audits, selectedAssetId, selectedAssetIds, selectedAuditId, defaultDriver, defaultTimeout }: { assets: AssetOption[]; audits: AuditOption[]; selectedAssetId: number | null; selectedAssetIds: number[]; selectedAuditId: number | null; defaultDriver: 'simulated' | 'real'; defaultTimeout: number }) {
    const form = useForm({ name: '', type: 'full', driver: defaultDriver, asset_ids: selectedAssetIds.length ? selectedAssetIds : selectedAssetId ? [selectedAssetId] : [] as number[], audit_id: selectedAuditId ? String(selectedAuditId) : '', ports_preset: 'top100', ports: '22,80,443', timeout: defaultTimeout });
    const submit = (event: React.FormEvent) => {
        event.preventDefault();
        let parsedPorts: number[] = [];
        if (form.data.ports_preset === 'custom') {
            for (const part of form.data.ports.split(',')) {
                const values = part.trim().split('-').map(Number);
                if (values.some((port) => !Number.isInteger(port) || port < 1 || port > 65535) || values.length > 2 || values.length === 2 && values[1] < values[0]) { form.setError('ports', uz.scan.invalidPorts); return; }
                parsedPorts.push(...(values.length === 2 ? Array.from({ length: values[1] - values[0] + 1 }, (_, index) => values[0] + index) : values));
                if (parsedPorts.length > 1024) { form.setError('ports', uz.scan.invalidPorts); return; }
            }
            parsedPorts = [...new Set(parsedPorts)];
            if (parsedPorts.length === 0) { form.setError('ports', uz.scan.invalidPorts); return; }
        }
        form.clearErrors('ports');
        form.transform((data) => ({ ...data, ports: parsedPorts }));
        form.post('/scans', { onFinish: () => form.transform((data) => data) });
    };
    return <AppShell title={uz.scan.create}><div className="page-shell"><h1 className="page-title">{uz.scan.create}</h1><p className="body-muted">{uz.scan.description}</p><Card className="scan-form-card"><form className="scan-form" onSubmit={submit}>
        <label>{uz.scan.name}<input required value={form.data.name} onChange={(e) => form.setData('name',e.target.value)} /></label>
        <label>{uz.scan.types[form.data.type as keyof typeof uz.scan.types]}<select value={form.data.type} onChange={(e) => form.setData('type',e.target.value)}>{Object.entries(uz.scan.types).map(([key,label]) => <option value={key} key={key}>{label}</option>)}</select></label>
        <label>{uz.scan.driver}<select value={form.data.driver} onChange={(e) => form.setData('driver',e.target.value as 'simulated' | 'real')}><option value="simulated">{uz.scan.drivers.simulated}</option><option value="real">{uz.scan.drivers.real}</option></select></label>
        {audits.length > 0 && <label>{uz.scan.audit}<select value={form.data.audit_id} onChange={(e) => form.setData('audit_id',e.target.value)}><option value="">{uz.scan.noAudit}</option>{audits.map((audit) => <option key={audit.id} value={audit.id}>{audit.code} · {audit.title}</option>)}</select></label>}
        <label>{uz.scan.timeout}<input type="number" min="0.5" max="5" step="0.1" value={form.data.timeout} onChange={(e) => form.setData('timeout',Number(e.target.value))} /></label>
        <label>{uz.scan.portsPreset}<select value={form.data.ports_preset} onChange={(e) => form.setData('ports_preset',e.target.value)}>{Object.entries(uz.scan.presets).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select></label>
        {form.data.ports_preset === 'custom' && <label>{uz.scan.ports}<input value={form.data.ports} onChange={(e) => form.setData('ports',e.target.value)} /><small>{uz.scan.invalidPorts}</small></label>}
        <fieldset className="asset-picker scan-target-picker"><legend>{uz.scan.targets}</legend>{assets.map((asset) => <label className="checkbox-label" key={asset.id}><input type="checkbox" checked={form.data.asset_ids.includes(asset.id)} onChange={(e) => form.setData('asset_ids',e.target.checked ? [...form.data.asset_ids,asset.id] : form.data.asset_ids.filter((id) => id !== asset.id))} />{asset.name}<small>{asset.ip_address} · {asset.scan_authorized ? uz.scan.authorized : uz.scan.skipped}</small></label>)}</fieldset>
        {Object.values(form.errors).map((error) => <p role="alert" className="form-error" key={error}>{error}</p>)}
        <div className="form-actions"><Button type="button" onClick={() => router.visit('/scans')}>{uz.actions.cancel}</Button><Button variant="primary" type="submit" loading={form.processing}>{uz.scan.create}</Button></div>
    </form></Card></div></AppShell>;
}
