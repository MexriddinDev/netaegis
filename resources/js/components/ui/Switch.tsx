import * as SwitchPrimitive from '@radix-ui/react-switch';
import { useId, type ReactNode } from 'react';

type Props = Omit<SwitchPrimitive.SwitchProps, 'checked' | 'onCheckedChange' | 'children'> & {
    checked: boolean;
    onCheckedChange: (checked: boolean) => void;
    label: ReactNode;
};

export function Switch({ checked, onCheckedChange, label, className = '', ...props }: Props) {
    const labelId = useId();
    return <label className={`ui-switch ${className}`.trim()}>
        <SwitchPrimitive.Root {...props} aria-labelledby={labelId} checked={checked} onCheckedChange={onCheckedChange} className="ui-switch-root">
            <SwitchPrimitive.Thumb className="ui-switch-thumb" />
        </SwitchPrimitive.Root>
        <span id={labelId}>{label}</span>
    </label>;
}
