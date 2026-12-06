import { useId, type InputHTMLAttributes, type ReactNode } from 'react';
import { AlertCircle } from 'lucide-react';

type InputProps = InputHTMLAttributes<HTMLInputElement> & { label?: string; hint?: string; error?: string; leadingIcon?: ReactNode };

export function Input({ label, hint, error, leadingIcon, id, className = '', required, ...props }: InputProps) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    const hintId = `${inputId}-hint`;
    const errorId = `${inputId}-error`;
    return <div className={`ui-field${error ? ' ui-field-error' : ''}`}>
        {label && <label className="ui-field-label" htmlFor={inputId}>{label}{required && <span className="ui-required" aria-hidden="true">*</span>}</label>}
        <span className={`ui-input-wrap${leadingIcon ? ' ui-input-with-icon' : ''}`}>{leadingIcon && <span className="ui-input-leading" aria-hidden="true">{leadingIcon}</span>}<input {...props} id={inputId} required={required} aria-invalid={error ? true : undefined} aria-describedby={[hint ? hintId : null, error ? errorId : null].filter(Boolean).join(' ') || undefined} className={`ui-input ${className}`.trim()} /></span>
        {hint && !error && <small className="ui-field-hint" id={hintId}>{hint}</small>}
        {error && <small className="ui-field-error-text" id={errorId}><AlertCircle size={14} aria-hidden="true" />{error}</small>}
    </div>;
}
