import { Check } from 'lucide-react';
import { uz } from '@/locales/uz';

export function Stepper({ steps, activeStep, label = uz.uiGallery.stepper }: { steps: string[]; activeStep: number; label?: string }) {
    return <nav className="ui-stepper" aria-label={label}>
        <ol>{steps.map((step, index) => <li key={`${step}-${index}`} className={index === activeStep ? 'ui-stepper-current' : index < activeStep ? 'ui-stepper-complete' : ''} aria-current={index === activeStep ? 'step' : undefined}>
            {index > 0 && <span className="ui-stepper-connector" aria-hidden="true"><i /></span>}
            <span className="ui-stepper-dot">{index < activeStep ? <Check size={15} aria-hidden="true" /> : index + 1}</span>
            <span className="ui-stepper-label">{step}</span>
        </li>)}</ol>
    </nav>;
}
