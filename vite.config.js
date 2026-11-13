import {defineConfig} from 'vite';
import laravel, {refreshPaths} from 'laravel-vite-plugin';
import tailwindcss from '@tailwindcss/vite';

import path from 'path';
import {resolve} from 'node:path';
import vue from '@vitejs/plugin-vue';
import Components from 'unplugin-vue-components/vite';
import {PrimeVueResolver} from '@primevue/auto-import-resolver';
import collectModuleAssetsPaths from './vite-module-loader.js';

// import findMingles from './vendor/ijpatricio/mingle/resources/js/autoImport.js'
import findMingles from './resources/js/autoImport.js'
const mingles = [
    ...findMingles('Modules/Cash/resources/js'),
    ...findMingles('Modules/Inventory/resources/js'),
    ...findMingles('Modules/Trade/resources/js'),
]

async function getConfig() {

    const paths = [
        'resources/css/app.css',
        // 'resources/css/filament/theme.css',
        'resources/css/filament/sleek-theme/theme.css',
        'resources/js/app.js',
        ...mingles,
    ];
    const allPaths = await collectModuleAssetsPaths(paths, 'Modules');

    return defineConfig({
        build: {
            // Mingle ilovalari Vue va PrimeVue'ni bitta umumiy chunk orqali baham
            // ko'radi, u minifikatsiyadan keyin ~820 kB (gzip ~190 kB) chiqadi.
            chunkSizeWarningLimit: 1000,
        },
        plugins: [
            laravel({
                input: allPaths,
                refresh: [
                    ...refreshPaths
                ]
            }),
            tailwindcss(),
            vue({
                template: {
                    transformAssetUrls: {
                        // The Vue plugin will re-write asset URLs, when referenced
                        // in Single File Components, to point to the Laravel web
                        // server. Setting this to `null` allows the Laravel plugin
                        // to instead re-write asset URLs to point to the Vite
                        // server instead.
                        base: null,

                        // The Vue plugin will parse absolute URLs and treat them
                        // as absolute paths to files on disk. Setting this to
                        // `false` will leave absolute URLs un-touched so they can
                        // reference assets in the public directory as expected.
                        includeAbsolute: false,
                    },
                },
            }),
            Components({
                resolvers: [PrimeVueResolver()]
            })
        ],
        resolve: {
            alias: {
                '@': path.resolve(import.meta.dirname, './resources'),
                "@mingle": path.resolve(import.meta.dirname, "vendor/ijpatricio/mingle/resources/js"),
                'ziggy-js': resolve(import.meta.dirname, 'vendor/tightenco/ziggy'),
            },
        },
    });
}
export default getConfig();
