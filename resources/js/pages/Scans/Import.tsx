import { useForm } from '@inertiajs/react';
import axios from 'axios';
import { FileUp } from 'lucide-react';
import { useState } from 'react';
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

const csvFields = ['host', 'port', 'name', 'severity', 'description', 'solution', 'cve'] as const;
type CsvField = typeof csvFields[number];
type CsvPreview = { headers: string[]; preview: string[][] };

function CsvImportCard() {
    const form = useForm<{ file: File | null; mapping: Record<CsvField, string> }>({ file: null, mapping: { host: '', port: '', name: '', severity: '', description: '', solution: '', cve: '' } });
    const [preview, setPreview] = useState<CsvPreview | null>(null);
    const [previewError, setPreviewError] = useState('');
    const [loading, setLoading] = useState(false);
    const selectFile = async (file: File | null) => {
        form.setData('file', file);
        setPreview(null);
        setPreviewError('');
        if (!file) return;
        const data = new FormData();
        data.append('file', file);
        setLoading(true);
        try {
            const response = await axios.post<CsvPreview>('/scans/import/csv/preview', data, { headers: { Accept: 'application/json' } });
            setPreview(response.data);
            const lower = response.data.headers.map((header) => header.trim().toLowerCase());
            const mapping = Object.fromEntries(csvFields.map((field) => [field, response.data.headers[lower.indexOf(field)] ?? ''])) as Record<CsvField, string>;
            form.setData('mapping', mapping);
        } catch {
            setPreviewError(uz.scan.csvMappingError);
        } finally {
            setLoading(false);
        }
    };
    const submit = (event: React.FormEvent) => { event.preventDefault(); if (csvFields.some((field) => !form.data.mapping[field])) { setPreviewError(uz.scan.csvMappingError); return; } form.post('/scans/import/csv', { forceFormData: true }); };
    return <Card title={uz.scan.csvImport} className="import-card"><form onSubmit={submit}>
        <label className="dropzone"><FileUp size={22} /><span>{form.data.file?.name ?? uz.scan.upload}</span><small>{uz.scan.maxFile}</small><input type="file" accept=".csv,text/csv" onChange={(event) => void selectFile(event.target.files?.[0] ?? null)} /></label>
        {form.errors.file && <p className="form-error" role="alert">{form.errors.file}</p>}
        {preview && <section className="csv-mapping"><h3>{uz.scan.csvPreview}</h3><p>{uz.scan.csvPreviewHint}</p><div className="csv-mapping-grid">{csvFields.map((field) => <label key={field}>{uz.scan.csvFields[field]}<select required value={form.data.mapping[field]} onChange={(event) => form.setData('mapping', { ...form.data.mapping, [field]: event.target.value })}><option value="">{uz.scan.csvNoColumn}</option>{preview.headers.map((header, index) => <option key={`${index}-${header}`} value={header}>{header || `Ustun ${index + 1}`}</option>)}</select></label>)}</div><h4>{uz.scan.csvRows}</h4><div className="csv-preview-table"><table><thead><tr>{preview.headers.map((header, index) => <th key={`${header}-${index}`}>{header}</th>)}</tr></thead><tbody>{preview.preview.map((row, index) => <tr key={index}>{preview.headers.map((_, column) => <td key={column}>{row[column] ?? ''}</td>)}</tr>)}</tbody></table></div></section>}
        {previewError && <p className="form-error" role="alert">{previewError}</p>}
        <Button type="submit" variant="primary" loading={loading || form.processing} disabled={!form.data.file || !preview || loading}>{uz.scan.import}</Button>
    </form></Card>;
}

export default function Import() {
    return <AppShell title={uz.scan.import}><div className="page-shell"><h1 className="page-title">{uz.scan.import}</h1><p className="body-muted">{uz.scan.description}</p><div className="import-grid"><ImportCard title={uz.scan.nmapImport} endpoint="/scans/import/nmap" accept=".xml,text/xml,application/xml" /><CsvImportCard /></div></div></AppShell>;
}
