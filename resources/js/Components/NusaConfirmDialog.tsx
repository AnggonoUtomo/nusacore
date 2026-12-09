import { TriangleAlert } from 'lucide-react';
import { AlertDialog } from 'radix-ui';
import { useEffect, useRef, type ReactElement, type RefObject } from 'react';

type Props = { open: boolean; onOpenChange: (open: boolean) => void; title: string; description: string; confirmLabel: string; pendingLabel?: string; pending?: boolean; disabled?: boolean; severity?: 'danger' | 'warning' | 'info'; error?: string; trigger?: ReactElement; onConfirm: () => void; fallbackFocusRef?: RefObject<HTMLElement | null> };

export default function NusaConfirmDialog({ open, onOpenChange, title, description, confirmLabel, pendingLabel = 'Memproses…', pending = false, disabled = false, severity = 'danger', error, trigger, onConfirm, fallbackFocusRef }: Props) {
    const triggerRef = useRef<HTMLButtonElement>(null);
    const contentRef = useRef<HTMLDivElement>(null);
    const confirmRef = useRef<HTMLButtonElement>(null);
    useEffect(() => {
        if (open && pending) contentRef.current?.focus();
        else if (open && error) confirmRef.current?.focus();
    }, [open, pending, error]);
    return <AlertDialog.Root open={open} onOpenChange={next => { if (!pending) onOpenChange(next); }}>
        {trigger && <AlertDialog.Trigger asChild ref={triggerRef}>{trigger}</AlertDialog.Trigger>}
        <AlertDialog.Portal><AlertDialog.Overlay className="workspace-dialog-overlay" /><AlertDialog.Content ref={contentRef} className="nusa-confirm-dialog" data-severity={severity} aria-busy={pending}
            onEscapeKeyDown={event => { if (pending) event.preventDefault(); }}
            onCloseAutoFocus={event => { if (!triggerRef.current?.isConnected && fallbackFocusRef?.current) { event.preventDefault(); fallbackFocusRef.current.focus(); } }}>
            <span className="confirm-dialog-symbol" aria-hidden="true"><TriangleAlert size={23} /></span>
            <AlertDialog.Title>{title}</AlertDialog.Title><AlertDialog.Description>{description}</AlertDialog.Description>
            {error && <p className="field-error" role="alert">{error}</p>}
            {pending && <p className="confirm-dialog-status" role="status">{pendingLabel}</p>}
            <div className="confirm-dialog-actions"><AlertDialog.Cancel asChild><button className="secondary-button" disabled={pending}>Batal</button></AlertDialog.Cancel>
                <AlertDialog.Action asChild><button ref={confirmRef} className={severity === 'danger' ? 'danger-button' : 'primary-button'} disabled={pending || disabled} onClick={event => { event.preventDefault(); onConfirm(); }}>{pending ? pendingLabel : confirmLabel}</button></AlertDialog.Action>
            </div>
        </AlertDialog.Content></AlertDialog.Portal>
    </AlertDialog.Root>;
}
