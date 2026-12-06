import type { ButtonHTMLAttributes, ReactNode } from 'react';
import { Tooltip } from '@/components/ui/Tooltip';

interface IconButtonProps extends ButtonHTMLAttributes<HTMLButtonElement> {
    label: string;
    children: ReactNode;
    variant?: 'ghost' | 'secondary';
}

export function IconButton({ label, children, variant = 'ghost', className = '', ...props }: IconButtonProps) {
    return (
        <Tooltip label={label}><button className={`icon-button icon-button-${variant} ${className}`.trim()} aria-label={label} {...props}>
            {children}
        </button></Tooltip>
    );
}
