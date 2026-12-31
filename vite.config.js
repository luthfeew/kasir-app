import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { svelte } from '@sveltejs/vite-plugin-svelte';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        svelte({
            onwarn(warning, handler) {
                // State yang diinisialisasi dari props memang disengaja (initial value).
                if (warning.code === 'state_referenced_locally') return;
                handler(warning);
            },
        }),
        tailwindcss(),
    ],
});
