import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { setNonce } from 'get-nonce';
import { UiPreferencesProvider } from './Components/UiPreferencesProvider';

const nonce = typeof document === 'undefined' ? undefined : document.querySelector<HTMLMetaElement>('meta[name="csp-nonce"]')?.content;
if (nonce) setNonce(nonce);

createInertiaApp({
    strictMode: true,
    nonce,
    pages: { path: './Pages', extension: '.tsx' },
    withApp: app => <UiPreferencesProvider>{app}</UiPreferencesProvider>,
    title: (title) => title ? `${title} — NusaCore` : 'NusaCore',
});
