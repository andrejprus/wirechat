import tailwindcss from '@tailwindcss/vite';
import { defineConfig } from 'vite';

// Builds the two entries that the package layout loads through @vite().
export default defineConfig({
    base: '/build/',
    publicDir: false,
    plugins: [tailwindcss()],
    build: {
        outDir: '../public/build',
        emptyOutDir: true,
        manifest: 'manifest.json',
        rollupOptions: {
            input: ['resources/css/app.css', 'resources/js/app.js'],
        },
    },
});
