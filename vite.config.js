import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/themes/aether.css',
                'resources/css/themes/devias.css',
                'resources/css/themes/noria.css',
                'resources/css/themes/noria-blue.css',
                'resources/css/themes/noria-red.css',
                'resources/css/themes/noria-orange.css',
                'resources/js/app.js',
            ],
            refresh: true,
        }),
        tailwindcss(),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
