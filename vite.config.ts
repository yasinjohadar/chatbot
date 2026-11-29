import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import react from '@vitejs/plugin-react';
import { resolve } from 'node:path';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/js/app.tsx'],
            refresh: true,
        }),
        react(),
    ],
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources/js'),
            'ziggy-js': resolve(__dirname, 'vendor/tightenco/ziggy'),
        },
    },
    build: {
        rollupOptions: {
            output: {
                // Keep framework code in one long-cached chunk; pages are split per route.
                // A single vendor chunk: splitting libraries further creates circular chunk imports.
                manualChunks: (id) => (id.includes('node_modules') ? 'vendor' : undefined),
            },
        },
    },
});
