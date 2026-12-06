import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { LoaderCircle } from 'lucide-react';

type Variant = 'primary' | 'secondary' | 'ghost' | 'danger' | 'danger-ghost' | 'success';
type Size = 'sm' | 'md' | 'lg';

interface ButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    variant?: Variant;
    size?: Size;
    loading?: boolean;
    icon?: ReactNode;
    children: ReactNode;
}

export function Button({ variant = 'secondary', size = 'md', loading = false, icon, className = '', children, disabled, ...props }: ButtonProps) {
    return (
        <button
            className={`button button-${variant} button-${size} ${className}`.trim()}
            disabled={disabled || loading}
            aria-busy={loading}
            {...props}
        >
            {loading ? <LoaderCircle className="button-spinner" aria-hidden="true" /> : icon}
            <span>{children}</span>
        </button>
    );
}
