import type { ReactNode } from 'react';

type Control = { id: string; required?: boolean; 'aria-invalid'?: true; 'aria-describedby'?: string };
type Props = { id: string; label: string; description?: string; error?: string; required?: boolean; group?: boolean; children: (control: Control) => ReactNode };

export default function NusaFormField({ id, label, description, error, required, group = false, children }: Props) {
    const describedBy = [description && `${id}-description`, error && `${id}-error`].filter(Boolean).join(' ') || undefined;
    const control: Control = { id, required: required || undefined, 'aria-invalid': error ? true : undefined, 'aria-describedby': describedBy };
    const title = <>{label}{required && <span className="field-required">Wajib</span>}</>;
    const content = <>{description && <p id={`${id}-description`} className="field-description">{description}</p>}{children(control)}{error && <p id={`${id}-error`} className="field-error" role="alert">{error}</p>}</>;
    return group ? <fieldset className="field nusa-form-field field-group" aria-describedby={describedBy}><legend>{title}</legend>{content}</fieldset> : <div className="field nusa-form-field"><label htmlFor={id}>{title}</label>{content}</div>;
}
