import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import { bunny } from 'laravel-vite-plugin/fonts';

export default defineConfig({
    plugins: [
        laravel({
            input: [
                'resources/css/app.css',
                'resources/css/lost-items.css',
                'resources/css/pages/home.css',
                'resources/css/pages/auth.css',
                'resources/css/pages/reports-list.css',
                'resources/css/pages/report-detail.css',
                'resources/css/pages/report-form.css',
                'resources/css/pages/user-dashboard.css',
                'resources/css/pages/user-profile.css',
                'resources/css/pages/user-pages.css',
                'resources/css/pages/admin.css',
                'resources/css/pages/admin-dashboard.css',
                'resources/css/pages/admin-detail.css',
                'resources/js/app.js',
            ],
            refresh: true,
            fonts: [
                bunny('Plus Jakarta Sans', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                }),
                bunny('Inter', {
                    weights: [400, 500, 600, 700],
                    optimizedFallbacks: false,
                }),
            ],
        }),
    ],
    server: {
        watch: {
            ignored: ['**/storage/framework/views/**'],
        },
    },
});
