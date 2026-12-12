import { router } from '@inertiajs/react';
import { useEffect, useRef, useState, type ComponentProps } from 'react';
import NusaFormSheet from '../../../Components/NusaFormSheet';
import { focusFirstInvalid } from '../../../Support/FormNavigation';

type Props = ComponentProps<typeof NusaFormSheet> & { page?: boolean; backUrl?: string; submitUrl?: string };
export default function UserFormContainer({ page = false, backUrl, submitUrl, ...props }: Props) {
    const form = useRef<HTMLFormElement>(null);
    const [mounted, setMounted] = useState(false);
    useEffect(() => setMounted(true), []);
    useEffect(() => { if (page && props.errors && Object.keys(props.errors).length) focusFirstInvalid(form.current); }, [page, props.errors]);
    if (!page) return <NusaFormSheet {...props} />;
    const busy = props.pending || !mounted;
    return <section className="shell-card user-form-page" aria-label={props.title} aria-busy={!!props.pending}>
        <div className="user-form-intro"><h2>Informasi pengguna</h2><p>{props.description}</p></div>
        <form ref={form} method="post" action={submitUrl} noValidate onSubmit={event => { event.preventDefault(); if (!busy && !props.disabled && !props.submitDisabled) props.onSubmit(); }}>
            {props.error && <p className="form-submit-error" role="alert">{props.error}</p>}
            <fieldset className="form-sheet-fields" disabled={busy || props.disabled}>{props.children}</fieldset>
            <footer className="user-form-footer"><p role="status">{props.pending ? props.pendingLabel ?? 'Menyimpan…' : props.dirty ? 'Ada perubahan belum disimpan' : 'Periksa informasi sebelum menyimpan.'}</p><div>
                <button type="button" className="secondary-button" disabled={busy} onClick={() => backUrl && router.visit(backUrl)}>Batal</button>
                <button type="submit" className="primary-button" disabled={busy || props.disabled || props.submitDisabled}>{props.pending ? props.pendingLabel ?? 'Menyimpan…' : props.submitLabel}</button>
            </div></footer>
        </form><noscript>Aktifkan JavaScript untuk mengisi dan menyimpan formulir.</noscript>
    </section>;
}
