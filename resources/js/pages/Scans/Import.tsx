import { useForm } from '@inertiajs/react';
import { FileUp } from 'lucide-react';
import { AppShell } from '@/components/layout/AppShell';
import { Button } from '@/components/ui/Button';
import { Card } from '@/components/ui/Card';
import { uz } from '@/locales/uz';

function ImportCard({ title, endpoint, accept }: { title: string; endpoint: string; accept: string }) {
    const form = useForm<{ file: File | null }>({ file: null });
    const submit = (event: React.FormEvent) => { event.preventDefault(); form.post(endpoint, { forceFormData: true }); };
    return <Card title={title} className="import-card"><form onSubmit={submit}>
        <label className="dropzone"><FileUp size={22} /><span>{form.data.file?.name ?? uz.scan.upload}</span><small>{uz.scan.maxFile}</small><input type="file" accept={accept} onChange={(event) => form.setData('file',event.target.files?.[0] ?? null)} /></label>
        {form.errors.file && <p className="form-error" role="alert">{form.errors.file}</p>}
        <Button type="submit" variant="primary" loading={form.processing} disabled={!form.data.file}>{uz.scan.import}</Button>
    </form></Card>;
}

export default function Import() {
    return <AppShell title={uz.scan.import}><div className="page-shell"><h1 className="page-title">{uz.scan.import}</h1><p className="body-muted">{uz.scan.description}</p><div className="import-grid"><ImportCard title={uz.scan.nmapImport} endpoint="/scans/import/nmap" accept=".xml,text/xml,application/xml" /><ImportCard title={uz.scan.csvImport} endpoint="/scans/import/csv" accept=".csv,text/csv" /></div></div></AppShell>;
}
