import { useId, type TextareaHTMLAttributes } from 'react';
import { AlertCircle } from 'lucide-react';

type Props = TextareaHTMLAttributes<HTMLTextAreaElement> & { label?: string; hint?: string; error?: string; showCount?: boolean };

export function Textarea({ label, hint, error, showCount = false, id, className = '', required, value, defaultValue, maxLength, ...props }: Props) {
    const generatedId = useId();
    const textareaId = id ?? generatedId;
    const currentLength = String(value ?? defaultValue ?? '').length;
    return <div className={`ui-field${error ? ' ui-field-error' : ''}`}>
        {label && <label className="ui-field-label" htmlFor={textareaId}>{label}{required && <span className="ui-required" aria-hidden="true">*</span>}</label>}
        <textarea {...props} id={textareaId} required={required} value={value} defaultValue={defaultValue} maxLength={maxLength} aria-invalid={error ? true : undefined} className={`ui-textarea ${className}`.trim()} />
        <div className="ui-field-meta">{error ? <small className="ui-field-error-text"><AlertCircle size={14} aria-hidden="true" />{error}</small> : hint ? <small className="ui-field-hint">{hint}</small> : <span />}{showCount && <small className="ui-field-hint">{currentLength}{maxLength ? ` / ${maxLength}` : ''}</small>}</div>
    </div>;
}
