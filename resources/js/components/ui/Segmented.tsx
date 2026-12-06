import type { ReactNode } from 'react';

export type SegmentOption<Value extends string> = { value: Value; label: ReactNode; disabled?: boolean };

export function Segmented<Value extends string>({ options, value, onChange, label }: { options: SegmentOption<Value>[]; value: Value; onChange: (value: Value) => void; label: string }) {
    return <div className="ui-segmented" role="group" aria-label={label}>{options.map((option) => <button type="button" key={option.value} disabled={option.disabled} aria-pressed={value === option.value} className={value === option.value ? 'ui-segmented-active' : ''} onClick={() => onChange(option.value)}>{option.label}</button>)}</div>;
}
