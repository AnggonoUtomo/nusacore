import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';
import { setNonce } from 'get-nonce';
import { UiPreferencesProvider } from './Components/UiPreferencesProvider';
import installPrivateHistory from './Support/installPrivateHistory';

const nonce = typeof document === 'undefined' ? undefined : document.querySelector<HTMLMetaElement>('meta[name="csp-nonce"]')?.content;
if (nonce) setNonce(nonce);
const privacyReady = typeof document === 'undefined' ? undefined : installPrivateHistory();

createInertiaApp({
    strictMode: true,
    nonce,
    pages: { path: './Pages', extension: '.tsx' },
    withApp: app => <UiPreferencesProvider>{app}</UiPreferencesProvider>,
    title: (title) => title ? `${title} — NusaCore` : 'NusaCore',
}).then(result => { privacyReady?.(); return result; });
