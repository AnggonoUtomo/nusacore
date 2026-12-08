import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import inertia from '@inertiajs/vite';
import tailwindcss from '@tailwindcss/vite';
import { fileURLToPath, URL } from 'node:url';

export default defineConfig({
    plugins: [
        laravel({ input: ['resources/js/app.tsx'], refresh: true }),
        react(),
        inertia({ ssr: { host: '127.0.0.1', port: 13715 } }),
        tailwindcss(),
    ],
    resolve: {
        alias: { 'ziggy-js': fileURLToPath(new URL('./vendor/tightenco/ziggy', import.meta.url)) },
    },
    server: { watch: { ignored: ['**/storage/**', '**/docsNusacore/**'] } },
});
