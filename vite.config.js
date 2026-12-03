import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/css/dev/paged-preview.css',
                'resources/js/dev/paged-preview.js',
                'resources/css/kotakproses/suratkeluar/isi-paged-viewer.css',
                'resources/js/kotakproses/suratkeluar/isi-paged-viewer.js',
            ],
            refresh: true,
        }),
    ],
});
