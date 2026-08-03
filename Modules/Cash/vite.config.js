import { defineConfig } from 'vite';
import laravel from 'laravel-vite-plugin';
import vue from '@vitejs/plugin-vue'
import { readdirSync, statSync } from 'fs';
import path, { join,relative,dirname } from 'path';
import { fileURLToPath } from 'url';

export default defineConfig({
    // resolve: {
    //     alias: {
    //         "@mingle": path.resolve(__dirname, "/vendor/ijpatricio/mingle/resources/js"),
    //     },
    // },
    // build: {
    //     outDir: '../../public/build-cash',
    //     emptyOutDir: true,
    //     manifest: true,
    // },
    plugins: [
        // vue({
        //     template: {
        //         transformAssetUrls: {
        //             base: null,
        //             includeAbsolute: false,
        //         },
        //     },
        // }),
        laravel({
            publicDirectory: '../../public',
            buildDirectory: 'build-cash',
            input: [
                import.meta.dirname + '/resources/assets/sass/app.scss',
                import.meta.dirname + '/resources/assets/js/app.js',
                import.meta.dirname + '/resources/js/CashApp/index.js',
            ],
            refresh: true,
        }),
    ],
});
// Scen all resources for assets file. Return array
//function getFilePaths(dir) {
//    const filePaths = [];
//
//    function walkDirectory(currentPath) {
//        const files = readdirSync(currentPath);
//        for (const file of files) {
//            const filePath = join(currentPath, file);
//            const stats = statSync(filePath);
//            if (stats.isFile() && !file.startsWith('.')) {
//                const relativePath = 'Modules/Cash/'+relative(__dirname, filePath);
//                filePaths.push(relativePath);
//            } else if (stats.isDirectory()) {
//                walkDirectory(filePath);
//            }
//        }
//    }
//
//    walkDirectory(dir);
//    return filePaths;
//}

//const __filename = fileURLToPath(import.meta.url);
//const __dirname = dirname(__filename);

//const assetsDir = join(__dirname, 'resources/assets');
//export const paths = getFilePaths(assetsDir);


//export const paths = [
//    'Modules/Cash/resources/assets/sass/app.scss',
//    'Modules/Cash/resources/assets/js/app.js',
//];
