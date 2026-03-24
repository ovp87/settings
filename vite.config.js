import { defineConfig } from 'vite';
import vue from '@vitejs/plugin-vue';
import { fileURLToPath } from 'url';
import { resolve, dirname } from 'path';

const __dirname = dirname(fileURLToPath(import.meta.url));

export default defineConfig({
    plugins: [vue()],
    build: {
        lib: {
            entry: {
                components: resolve(__dirname, 'resources/js/components.js'),
                useSettings: resolve(__dirname, 'resources/js/useSettings.js'),
            },
            formats: ['es'],
        },
        rollupOptions: {
            // All peer dependencies must be external — never bundled
            external: ['vue', '@headlessui/vue', /@heroicons\/vue/, 'axios'],
        },
    },
});
