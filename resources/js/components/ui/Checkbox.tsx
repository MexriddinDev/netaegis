import * as CheckboxPrimitive from '@radix-ui/react-checkbox';
import { Check, Minus } from 'lucide-react';
import { useId, type ReactNode } from 'react';

type Props = Omit<CheckboxPrimitive.CheckboxProps, 'checked' | 'onCheckedChange'> & {
    label: ReactNode;
    description?: string;
    checked?: boolean | 'indeterminate';
    onCheckedChange?: (checked: boolean | 'indeterminate') => void;
};

export function Checkbox({ label, description, id, checked, onCheckedChange, ...props }: Props) {
    const generatedId = useId();
    const inputId = id ?? generatedId;
    return <div className="ui-checkbox-row">
        <CheckboxPrimitive.Root {...props} id={inputId} checked={checked} onCheckedChange={onCheckedChange} className="ui-checkbox-root">
            <CheckboxPrimitive.Indicator className="ui-checkbox-indicator">{checked === 'indeterminate' ? <Minus size={13} strokeWidth={2.5} /> : <Check size={14} strokeWidth={2.5} />}</CheckboxPrimitive.Indicator>
        </CheckboxPrimitive.Root>
        <label className="ui-checkbox-copy" htmlFor={inputId}><span>{label}</span>{description && <small>{description}</small>}</label>
    </div>;
}
