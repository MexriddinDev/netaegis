import type { HTMLAttributes, ReactNode } from 'react';

interface CardProps extends HTMLAttributes<HTMLElement> {
    children: ReactNode;
    title?: string;
    action?: ReactNode;
}

export function Card({ children, title, action, className = '', ...props }: CardProps) {
    return (
        <section className={`panel card ${className}`.trim()} {...props}>
            {(title || action) && <header className="card-header"><h2>{title}</h2>{action}</header>}
            {children}
        </section>
    );
}
