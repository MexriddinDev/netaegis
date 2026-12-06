import { useRef, useState } from 'react';
import { FileText, UploadCloud, X } from 'lucide-react';
import { uz } from '@/locales/uz';

type Props = { files: File[]; onFilesChange: (files: File[]) => void; accept?: string; multiple?: boolean; disabled?: boolean; maxSizeMb?: number; label?: string; hint?: string };

export function Dropzone({ files, onFilesChange, accept, multiple = false, disabled = false, maxSizeMb = 10, label = uz.files.dropzone, hint = uz.files.types }: Props) {
    const input = useRef<HTMLInputElement>(null);
    const [dragging, setDragging] = useState(false);
    const [error, setError] = useState('');
    const addFiles = (incoming: FileList | File[]) => {
        const chosen = Array.from(incoming);
        const tooLarge = chosen.find((file) => file.size > maxSizeMb * 1024 * 1024);
        if (tooLarge) { setError(uz.files.tooLarge(tooLarge.name, maxSizeMb)); return; }
        setError('');
        const unique = chosen.filter((file) => !files.some((current) => current.name === file.name && current.size === file.size && current.lastModified === file.lastModified));
        onFilesChange(multiple ? [...files, ...unique] : unique.slice(0, 1));
    };

    return <div className="ui-dropzone-wrap">
        <button type="button" className={`ui-dropzone${dragging ? ' is-dragging' : ''}`} disabled={disabled} onClick={() => input.current?.click()} onKeyDown={(event) => { if (event.key === 'Enter' || event.key === ' ') { event.preventDefault(); input.current?.click(); } }} onDragOver={(event) => { event.preventDefault(); if (!disabled) setDragging(true); }} onDragLeave={() => setDragging(false)} onDrop={(event) => { event.preventDefault(); setDragging(false); if (!disabled) addFiles(event.dataTransfer.files); }}>
            <UploadCloud size={28} aria-hidden="true" /><b>{label}</b><span>{hint} · {maxSizeMb} MB</span>
        </button>
        <input ref={input} className="ui-dropzone-input" type="file" accept={accept} multiple={multiple} disabled={disabled} onChange={(event) => { if (event.target.files) addFiles(event.target.files); event.currentTarget.value = ''; }} aria-label={label} />
        {error && <p className="form-error" role="alert">{error}</p>}
        {files.length > 0 && <ul className="ui-dropzone-files">{files.map((file, index) => <li key={`${file.name}-${file.lastModified}-${index}`}><FileText size={16} aria-hidden="true" /><span title={file.name}>{file.name}</span><small>{file.size < 1024 * 1024 ? `${(file.size / 1024).toFixed(0)} KB` : `${(file.size / (1024 * 1024)).toFixed(1)} MB`}</small><button type="button" aria-label={`${uz.files.remove}: ${file.name}`} onClick={() => onFilesChange(files.filter((_, fileIndex) => fileIndex !== index))}><X size={15} /></button></li>)}</ul>}
    </div>;
}
