import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js', 'resources/js/transfer/transfer-ui.js', 'resources/js/kids.js'],
            refresh: true,
        }),
    ],
    server: {
        host: '0.0.0.0', // chạy trong Docker, mở cổng 5173 ra máy host
        hmr: { host: 'localhost' },
    },
});
