import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import inertia from '@inertiajs/vite';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
    plugins: [
        {
            name: 'nusacore-sonner-csp',
            enforce: 'pre',
            transform(code, id) {
                if (!id.replaceAll('\\', '/').split('?')[0].endsWith('/sonner/dist/index.mjs')) return null;
                // Gaya paket dimuat sebagai CSS eksternal; tidak melonggarkan CSP.
                const adapted = code.replace(/__insertCSS\("(?:[^"\\]|\\.)*"\);/, '');
                if (adapted === code) this.error('Adaptor CSP Sonner perlu ditinjau setelah perubahan paket.');
                return { code: adapted, map: null };
            },
        },
        laravel({ input: ['resources/js/app.tsx'], refresh: true }),
        react(),
        inertia({ ssr: { host: '127.0.0.1', port: 13715 } }),
        tailwindcss(),
    ],
    optimizeDeps: { exclude: ['sonner'] },
    resolve: {
        alias: { 'ziggy-js': fileURLToPath(new URL('./vendor/tightenco/ziggy', import.meta.url)) },
    },
    server: { watch: { ignored: ['**/storage/**', '**/docsNusacore/**'] } },
});
