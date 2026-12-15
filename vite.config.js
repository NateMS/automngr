import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue';
import tailwindcss from '@tailwindcss/vite';

export default defineConfig({
    plugins: [
        laravel({
            input: ['resources/css/app.css', 'resources/js/app.js'],
            refresh: true,
        }),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
        tailwindcss(),
    ],
    server: {
        // Reached through devdoor at vite.automngr.test; this origin goes into
        // public/hot, so modules and HMR load over https, never as mixed content.
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        origin: 'https://vite.automngr.test',
        hmr: {
            protocol: 'wss',
            host: 'vite.automngr.test',
            clientPort: 443,
        },
        cors: {
            origin: 'https://automngr.test',
        },
    },
    resolve: {
        alias: {
            '@': '/resources/js',
        },
        extensions: ['.mjs', '.js', '.ts', '.jsx', '.tsx', '.json', '.vue'],
    },
});
