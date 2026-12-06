export type RadioOption = { value: string; label: string; disabled?: boolean };
export function RadioGroup({ value, onValueChange, options, label }: { value: string; onValueChange: (value: string) => void; options: RadioOption[]; label: string }) {
    return <div className="ui-radio-group" role="radiogroup" aria-label={label}>
        {options.map((option) => <label className={`ui-radio-option${option.disabled ? ' ui-radio-disabled' : ''}`} key={option.value}>
            <input className="ui-radio-input" type="radio" name={label} value={option.value} checked={value === option.value} disabled={option.disabled} onChange={() => onValueChange(option.value)} />
            <span className="ui-radio-root" aria-hidden="true"><i /></span><span>{option.label}</span>
        </label>)}
    </div>;
}
