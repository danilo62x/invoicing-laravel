import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            // `print.css` é um entry separado de propósito: `app.css` é
            // compartilhado byte a byte com os demais templates do monorepo
            // e não deve ser tocado para acomodar o CSS de impressão.
            input: ['resources/css/app.css', 'resources/css/print.css', 'resources/js/app.js'],
            refresh: true,
        }),
        tailwindcss(),
    ],
});
