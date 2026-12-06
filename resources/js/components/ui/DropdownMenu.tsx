import * as Menu from '@radix-ui/react-dropdown-menu';
import { Fragment, type ReactNode } from 'react';

export type MenuItem = { label: string; onSelect: () => void; danger?: boolean; disabled?: boolean; separatorBefore?: boolean };

export function DropdownMenu({ label, trigger, items }: { label: string; trigger: ReactNode; items: MenuItem[] }) {
    return <Menu.Root><Menu.Trigger asChild>{trigger}</Menu.Trigger><Menu.Portal>
        <Menu.Content className="ui-menu-content" aria-label={label} align="end" sideOffset={6}>
            {items.map((item, index) => <Fragment key={`${item.label}-${index}`}>
                {item.separatorBefore && <Menu.Separator className="ui-menu-separator" />}
                <Menu.Item className={`ui-menu-item${item.danger ? ' ui-menu-item-danger' : ''}`} disabled={item.disabled} onSelect={item.onSelect}>{item.label}</Menu.Item>
            </Fragment>)}
        </Menu.Content>
    </Menu.Portal></Menu.Root>;
}
