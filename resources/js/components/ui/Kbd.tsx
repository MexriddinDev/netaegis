import type { HTMLAttributes } from 'react';

export function Kbd({ children, className = '', ...props }: HTMLAttributes<HTMLElement>) {
    return <kbd className={`ui-kbd ${className}`.trim()} {...props}>{children}</kbd>;
}
