import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['sites/css/app.css', 'sites/js/app.js'],
            // site:watch rebuilds .site.sqlite when content changes; the browser reloads after it
            refresh: ['.site.sqlite', 'sites/views/**', 'sites/app/**', 'sites/routes/**'],
        }),
        tailwindcss(),
    ],
    build: {
        assetsInlineLimit: 0,
    },
    server: {
        watch: {
            ignored: ['**/.site.sqlite.building', '**/public/media/**'],
        },
    },
});
