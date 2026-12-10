import { X } from 'lucide-react';
import { Dialog } from 'radix-ui';
import { useEffect, useRef, useState, type ReactElement, type ReactNode, type RefObject } from 'react';
import NusaConfirmDialog from './NusaConfirmDialog';
import { focusFirstInvalid } from '../Support/FormNavigation';

type Props = { open: boolean; onOpenChange: (open: boolean) => void; mode: 'create' | 'edit' | 'view'; presentation?: 'sheet' | 'dialog'; submitDisabled?: boolean; onEdit?: () => void; title: string; description: string; children: ReactNode; trigger?: ReactElement; fallbackFocusRef?: RefObject<HTMLElement | null>; onSubmit: () => void; onDiscard: () => void; dirty?: boolean; pending?: boolean; disabled?: boolean; error?: string; errors?: object; submitLabel?: string; pendingLabel?: string };

export default function NusaFormSheet({ open, onOpenChange, mode, title, description, children, trigger, fallbackFocusRef, onSubmit, onDiscard, presentation = 'sheet', onEdit, submitDisabled = false, dirty = false, pending = false, disabled = false, error, errors, submitLabel = mode === 'create' ? 'Buat' : 'Simpan perubahan', pendingLabel = 'Menyimpan…' }: Props) {
    const [confirming, setConfirming] = useState(false);
    const formRef = useRef<HTMLFormElement>(null);
    const contentRef = useRef<HTMLDivElement>(null);
    const lastFocus = useRef<HTMLElement | null>(null);
    const requestClose = () => {
        if (pending) return;
        if (dirty) { lastFocus.current = document.activeElement as HTMLElement; setConfirming(true); }
        else onOpenChange(false);
    };
    useEffect(() => { if (open && errors && Object.keys(errors).length) focusFirstInvalid(formRef.current); }, [open, errors]);
    useEffect(() => { if (open && pending) contentRef.current?.focus(); }, [open, pending]);
    return <Dialog.Root open={open} onOpenChange={next => next ? onOpenChange(true) : requestClose()}>
        {trigger && <Dialog.Trigger asChild>{trigger}</Dialog.Trigger>}
        <Dialog.Portal><Dialog.Overlay className="workspace-dialog-overlay" /><Dialog.Content ref={contentRef} className={`nusa-form-sheet ${presentation === 'dialog' ? 'nusa-form-dialog' : ''}`} data-presentation={presentation} data-mode={mode} aria-busy={pending}
            onKeyDown={event => { if (mode === 'view' && onEdit && event.key.toLowerCase() === 'e' && !event.ctrlKey && !event.metaKey && !event.altKey && !event.shiftKey && !event.repeat && !event.nativeEvent.isComposing && event.target instanceof HTMLElement && event.target.closest('[role="dialog"]') === event.currentTarget && !event.target.closest('input,textarea,select,[contenteditable]')) { event.preventDefault(); onEdit(); } }}
            onCloseAutoFocus={event => { if (!trigger && fallbackFocusRef?.current?.isConnected) { event.preventDefault(); fallbackFocusRef.current.focus(); } }}
            onOpenAutoFocus={event => { event.preventDefault(); (formRef.current?.querySelector<HTMLElement>('[aria-invalid="true"],input:not(:disabled),select:not(:disabled),textarea:not(:disabled)') ?? contentRef.current)?.focus(); }}
            onEscapeKeyDown={event => { event.preventDefault(); if (!confirming) requestClose(); }}
            onInteractOutside={event => { event.preventDefault(); if (!confirming) requestClose(); }}>
            <header className="form-sheet-header"><div><span className="form-sheet-eyebrow">{mode === 'create' ? 'DATA BARU' : mode === 'view' ? 'DETAIL DATA' : 'UBAH DATA'}</span><Dialog.Title>{title}</Dialog.Title><Dialog.Description>{description}</Dialog.Description></div><button type="button" className="icon-button" disabled={pending} onClick={requestClose} aria-label="Tutup formulir"><X size={19} /></button></header>
            <form ref={formRef} method="post" noValidate onSubmit={event => { event.preventDefault(); if (!pending && !disabled && !submitDisabled && mode !== 'view') onSubmit(); }}>
                <div className="form-sheet-body">{error && <p className="form-submit-error" role="alert">{error}</p>}<fieldset className="form-sheet-fields" disabled={pending || disabled}>{children}</fieldset></div>
                <footer className="form-sheet-footer"><p role="status">{pending ? pendingLabel : dirty ? 'Ada perubahan belum disimpan' : mode === 'view' ? 'Informasi pengguna' : 'Lengkapi formulir untuk melanjutkan'}</p><div><button type="button" className="secondary-button" onClick={requestClose} disabled={pending}>{mode === 'view' ? 'Tutup' : 'Batal'}</button>{mode !== 'view' && <button type="submit" className="primary-button" disabled={pending || disabled || submitDisabled}>{pending ? pendingLabel : submitLabel}</button>}</div></footer>
            </form>
            <NusaConfirmDialog open={confirming} onOpenChange={setConfirming} title="Buang perubahan?" description="Isian yang belum disimpan akan dihapus. Pilih Batal untuk melanjutkan pengisian." confirmLabel="Ya, buang perubahan" severity="warning" fallbackFocusRef={lastFocus} onConfirm={() => { setConfirming(false); onDiscard(); onOpenChange(false); }} />
        </Dialog.Content></Dialog.Portal>
    </Dialog.Root>;
}
