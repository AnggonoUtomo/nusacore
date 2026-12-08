import '../css/app.css';
import { createInertiaApp } from '@inertiajs/react';

createInertiaApp({
    strictMode: true,
    pages: { path: './Pages', extension: '.tsx' },
    title: (title) => title ? `${title} — NusaCore` : 'NusaCore',
});
