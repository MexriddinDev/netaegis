import { router, useForm } from '@inertiajs/react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { uz } from '@/locales/uz';

export default function Create({ audits }: { audits: Array<{ id: number; code: string; title: string }> }) {
    const form = useForm({ title: '', type: 'executive', format: 'pdf', audit_id: '' });
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.post('/reports'); };
    return <AppShell title={uz.reports.create}><div className="page-shell"><h1 className="page-title">{uz.reports.create}</h1><Card className="report-form-card"><form onSubmit={submit}>
        <label>{uz.reports.titleField}<input required maxLength={180} value={form.data.title} onChange={(e) => form.setData('title',e.target.value)} /></label>
        <label>{uz.reports.type}<select value={form.data.type} onChange={(e) => form.setData('type',e.target.value)}>{Object.entries(uz.reports.types).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select></label>
        <label>{uz.reports.format}<select value={form.data.format} onChange={(e) => form.setData('format',e.target.value)}>{Object.entries(uz.reports.formats).map(([key,label]) => <option key={key} value={key}>{label}</option>)}</select></label>
        <label>{uz.reports.audit}<select value={form.data.audit_id} onChange={(e) => form.setData('audit_id',e.target.value)}><option value="">—</option>{audits.map((audit) => <option key={audit.id} value={audit.id}>{audit.code} · {audit.title}</option>)}</select></label>
        {Object.values(form.errors).map((error) => <p className="form-error" role="alert" key={error}>{error}</p>)}
        <div className="form-actions"><Button type="button" onClick={() => router.visit('/reports')}>{uz.actions.cancel}</Button><Button type="submit" variant="primary" loading={form.processing}>{uz.reports.create}</Button></div>
    </form></Card></div></AppShell>;
}
