import * as SelectPrimitive from '@radix-ui/react-select';
import { AlertCircle, Check, ChevronDown } from 'lucide-react';
import { useId } from 'react';

export type SelectOption = { value: string; label: string };
type Props = {
    label?: string;
    hint?: string;
    error?: string;
    options: SelectOption[];
    value?: string;
    onValueChange?: (value: string) => void;
    placeholder?: string;
    disabled?: boolean;
    name?: string;
};

export function Select({ label, hint, error, options, value, onValueChange, placeholder, disabled, name }: Props) {
    const generatedId = useId();
    const selectId = useId();
    return <div className={`ui-field${error ? ' ui-field-error' : ''}`}>
        {label && <label className="ui-field-label" htmlFor={selectId}>{label}</label>}
        <SelectPrimitive.Root value={value} onValueChange={onValueChange} disabled={disabled} name={name}>
            <SelectPrimitive.Trigger id={selectId} aria-invalid={error ? true : undefined} aria-describedby={error ? `${generatedId}-error` : hint ? `${generatedId}-hint` : undefined} className="ui-select-trigger">
                <SelectPrimitive.Value placeholder={placeholder} />
                <SelectPrimitive.Icon><ChevronDown size={16} aria-hidden="true" /></SelectPrimitive.Icon>
            </SelectPrimitive.Trigger>
            <SelectPrimitive.Portal>
                <SelectPrimitive.Content className="ui-select-content" position="popper" sideOffset={5}>
                    <SelectPrimitive.Viewport className="ui-select-viewport">
                        {options.map((option) => <SelectPrimitive.Item className="ui-select-item" key={option.value} value={option.value}>
                            <SelectPrimitive.ItemText>{option.label}</SelectPrimitive.ItemText>
                            <SelectPrimitive.ItemIndicator className="ui-select-item-indicator"><Check size={15} aria-hidden="true" /></SelectPrimitive.ItemIndicator>
                        </SelectPrimitive.Item>)}
                    </SelectPrimitive.Viewport>
                </SelectPrimitive.Content>
            </SelectPrimitive.Portal>
        </SelectPrimitive.Root>
        {error && <small className="ui-field-error-text" id={`${generatedId}-error`}><AlertCircle size={14} aria-hidden="true" />{error}</small>}
        {!error && hint && <small className="ui-field-hint" id={`${generatedId}-hint`}>{hint}</small>}
    </div>;
}
