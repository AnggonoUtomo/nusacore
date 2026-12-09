type Visit = { async: boolean; only: string[]; preserveState: unknown; preserveUrl: boolean };

// Hanya penyimpanan preferensi parsial yang mempertahankan halaman boleh lewat.
export function shouldProtectVisit(visit: Visit): boolean {
    return !(visit.async && visit.preserveState === true && visit.preserveUrl && visit.only.length === 1 && visit.only[0] === 'ui');
}

export function focusFirstInvalid(form: HTMLFormElement | null) {
    form?.querySelector<HTMLElement>('[aria-invalid="true"]:not(:disabled)')?.focus();
}
