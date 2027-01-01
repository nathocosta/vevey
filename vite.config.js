import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import react from '@vitejs/plugin-react';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';
import { fileURLToPath } from 'node:url';
import { defineConfig } from 'vite';

const path = (relative) => fileURLToPath(new URL(relative, import.meta.url));

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'app-modules/panel-admin/resources/js/app.tsx',
                'app-modules/panel-admin/resources/js/auth.tsx',
            ],
            refresh: ['resources/views/**', 'app-modules/*/resources/views/**'],
            fonts: [bunny('Instrument Sans', { weights: [400, 500, 600] })],
        }),
        wayfinder({ path: 'resources/js/wayfinder', actions: false }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@admin': path('./app-modules/panel-admin/resources/js'),
            '@': path('./resources/js'),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**', '**/vendor/**'],
        },
    },
});
