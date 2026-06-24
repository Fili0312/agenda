import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

// CSS 100% personalizzato + JavaScript vanilla. Nessun framework frontend.
export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/agenda.css', 'resources/js/agenda.js', 'resources/js/management.js'],
            refresh: true,
        }),
    ],
});
