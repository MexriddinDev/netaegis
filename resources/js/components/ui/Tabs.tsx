import * as TabsPrimitive from '@radix-ui/react-tabs';
import type { ReactNode } from 'react';

export type TabItem<Value extends string> = { value: Value; label: ReactNode; count?: number; content: ReactNode };

export function Tabs<Value extends string>({ items, value, onChange, label }: { items: TabItem<Value>[]; value: Value; onChange: (value: Value) => void; label: string }) {
    return <TabsPrimitive.Root className="ui-tabs" value={value} onValueChange={(next) => onChange(next as Value)}>
        <TabsPrimitive.List className="ui-tab-list" aria-label={label}>
            {items.map((item) => <TabsPrimitive.Trigger className="ui-tab-trigger" value={item.value} key={item.value}>{item.label}{item.count != null && <span>{item.count}</span>}</TabsPrimitive.Trigger>)}
        </TabsPrimitive.List>
        {items.map((item) => <TabsPrimitive.Content className="ui-tab-panel" value={item.value} key={item.value}>{item.content}</TabsPrimitive.Content>)}
    </TabsPrimitive.Root>;
}
