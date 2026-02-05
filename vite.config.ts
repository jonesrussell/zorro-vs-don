import { wayfinder } from '@laravel/vite-plugin-wayfinder';
import tailwindcss from '@tailwindcss/vite';
import vue from '@vitejs/plugin-vue';
import laravel from 'laravel-vite-plugin';
import { dirname, resolve } from 'path';
import { fileURLToPath } from 'url';
import { defineConfig } from 'vite';

const __dirname = dirname(fileURLToPath(import.meta.url));

export default defineConfig({
    resolve: {
        alias: {
            '@': resolve(__dirname, 'resources/js'),
        },
    },
    plugins: [
        ...(process.env.VITEST
            ? []
            : [
                  laravel({
                      input: ['resources/js/app.ts'],
                      ssr: 'resources/js/ssr.ts',
                      refresh: true,
                  }),
                  wayfinder({
                      formVariants: true,
                  }),
              ]),
        tailwindcss(),
        vue({
            template: {
                transformAssetUrls: {
                    base: null,
                    includeAbsolute: false,
                },
            },
        }),
    ],
    server: {
        host: '0.0.0.0',
        port: 5173,
        strictPort: true,
        ...(process.env.DDEV_PRIMARY_URL_WITHOUT_PORT && {
            origin: `${process.env.DDEV_PRIMARY_URL_WITHOUT_PORT}:5173`,
            cors: {
                origin: /https?:\/\/([A-Za-z0-9\-\.]+)?(\.ddev\.site)(?::\d+)?$/,
            },
        }),
    },
    test: {
        environment: 'jsdom',
        globals: true,
        include: ['resources/js/**/*.{test,spec}.{ts,vue}'],
        coverage: {
            provider: 'v8',
            reporter: ['text', 'html'],
            include: ['resources/js/**/*.{ts,vue}'],
            exclude: [
                'resources/js/**/*.d.ts',
                'resources/js/**/*.{test,spec}.{ts,vue}',
                'resources/js/ssr.ts',
                'resources/js/app.ts',
                'resources/js/actions/**',
                'resources/js/routes/**',
                'resources/js/wayfinder/**',
            ],
        },
    },
});
