import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';

createInertiaApp({
    strictMode: true,
    nonce: typeof document === 'undefined' ? undefined : document.querySelector<HTMLMetaElement>('meta[name="csp-nonce"]')?.content,
    pages: { path: './Pages', extension: '.tsx' },
    title: (title) => title ? `${title} — NusaCore` : 'NusaCore',
});
