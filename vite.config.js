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
                'app-modules/panel-admin/resources/js/app.tsx',
                'app-modules/panel-admin/resources/js/auth.tsx',
                'app-modules/panel-site/resources/js/app.tsx',
            ],
            // One line for each panel: with `app-modules/*` Vite stops watching the rest of app-modules, and no edit shows up.
            refresh: [
                'resources/views/**',
                'app-modules/panel-admin/resources/views/**',
                'app-modules/panel-site/resources/views/**',
            ],
            fonts: [
                bunny('Instrument Sans', { weights: [400, 500, 600] }),
                bunny('Inter', { weights: [400, 500, 600] }),
                bunny('Plus Jakarta Sans', { weights: [600, 700, 800] }),
            ],
        }),
        wayfinder({ path: 'resources/js/wayfinder', actions: false }),
        react(),
        tailwindcss(),
    ],
    resolve: {
        alias: {
            '@admin': path('./app-modules/panel-admin/resources/js'),
            '@site': path('./app-modules/panel-site/resources/js'),
            '@': path('./resources/js'),
        },
    },
    server: {
        watch: {
            ignored: ['**/storage/**', '**/vendor/**', '**/.rector.cache/**'],
        },
    },
});
