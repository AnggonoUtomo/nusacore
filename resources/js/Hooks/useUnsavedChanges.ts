import { router } from '@inertiajs/react';
import { useEffect, useRef } from 'react';
import { shouldProtectVisit } from '../Support/FormNavigation';

export default function useUnsavedChanges(dirty: boolean, pending = false) {
    const submitting = useRef(false);
    const ended = useRef(false);
    useEffect(() => {
        if (!dirty && !pending) return;
        const remove = router.on('before', event => {
            if (ended.current || submitting.current || !shouldProtectVisit(event.detail.visit)) return;
            if (pending) return false;
            return window.confirm('Perubahan belum disimpan. Tinggalkan formulir ini?');
        });
        const beforeUnload = (event: BeforeUnloadEvent) => { if (!ended.current) { event.preventDefault(); event.returnValue = ''; } };
        const sessionEnded = () => { ended.current = true; };
        document.addEventListener('nusacore:session-ended', sessionEnded);
        window.addEventListener('beforeunload', beforeUnload);
        return () => { remove(); window.removeEventListener('beforeunload', beforeUnload); document.removeEventListener('nusacore:session-ended', sessionEnded); };
    }, [dirty, pending]);
    return (submit: () => void) => {
        submitting.current = true;
        try { submit(); } finally { submitting.current = false; }
    };
}
