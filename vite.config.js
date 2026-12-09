import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                // Public community theme bundle
                'resources/css/app.css',
                'resources/js/app.js',
                'resources/js/charts.js',
                // Admin Control Panel bundle (never loaded by public pages, never affected by themes)
                'resources/admin/admin.css',
                'resources/admin/admin.js',
            ],
            refresh: true,
        }),
    ],
});
