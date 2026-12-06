import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import { Tooltip } from '@/components/ui/Tooltip';
import { uz } from '@/locales/uz';

export function Modal({ open, onOpenChange, title, description, children, footer, size = 'md' }: {
    open: boolean; onOpenChange: (open: boolean) => void; title: string; description?: string;
    children: ReactNode; footer?: ReactNode; size?: 'sm' | 'md' | 'lg';
}) {
    return <Dialog.Root open={open} onOpenChange={onOpenChange}>
        <Dialog.Portal><Dialog.Overlay className="ui-dialog-overlay" />
            <Dialog.Content className={`ui-dialog ui-dialog-${size}`}>
                <header className="ui-dialog-header"><div><Dialog.Title className="ui-dialog-title">{title}</Dialog.Title>{description && <Dialog.Description className="ui-dialog-description">{description}</Dialog.Description>}</div><Tooltip label={uz.actions.close}><Dialog.Close className="icon-button icon-button-ghost" aria-label={uz.actions.close}><X size={17} /></Dialog.Close></Tooltip></header>
                <div className="ui-dialog-body">{children}</div>{footer && <footer className="ui-dialog-footer">{footer}</footer>}
            </Dialog.Content>
        </Dialog.Portal>
    </Dialog.Root>;
}
