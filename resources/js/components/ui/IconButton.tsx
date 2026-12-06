import type { ButtonHTMLAttributes, ReactNode } from 'react';

interface IconButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    label: string;
    children: ReactNode;
    variant?: 'ghost' | 'secondary';
}

export function IconButton({ label, children, variant = 'ghost', className = '', ...props }: IconButtonProps) {
    return (
        <button className={`icon-button icon-button-${variant} ${className}`.trim()} aria-label={label} title={label} {...props}>
            {children}
        </button>
    );
}
