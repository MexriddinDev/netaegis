import * as Dialog from '@radix-ui/react-dialog';
import { X } from 'lucide-react';
import type { ReactNode } from 'react';
import { Tooltip } from '@/components/ui/Tooltip';
import { uz } from '@/locales/uz';

export function Drawer({ open, onOpenChange, title, children, footer, size = 'md' }: {
    open: boolean; onOpenChange: (open: boolean) => void; title: string; children: ReactNode;
    footer?: ReactNode; size?: 'md' | 'lg';
}) {
    return <Dialog.Root open={open} onOpenChange={onOpenChange}>
        <Dialog.Portal><Dialog.Overlay className="ui-dialog-overlay" />
            <Dialog.Content className={`ui-drawer ui-drawer-${size}`}>
                <header className="ui-drawer-header"><Dialog.Title className="ui-dialog-title">{title}</Dialog.Title><Tooltip label={uz.actions.close}><Dialog.Close className="icon-button icon-button-ghost" aria-label={uz.actions.close}><X size={17} /></Dialog.Close></Tooltip></header>
                <div className="ui-drawer-body">{children}</div>{footer && <footer className="ui-drawer-footer">{footer}</footer>}
            </Dialog.Content>
        </Dialog.Portal>
    </Dialog.Root>;
}
